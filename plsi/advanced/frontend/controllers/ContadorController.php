<?php

declare(strict_types=1);

namespace frontend\controllers;

use common\models\Contador;
use common\models\Empresa;
use common\models\Subscricao;
use Yii;
use yii\data\ActiveDataProvider;
use yii\db\Query;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

final class ContadorController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    ['allow' => true, 'roles' => ['@']],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['post'],
                    'create-zone' => ['post'],
                ],
            ],
        ];
    }

    public function actionIndex(): string
    {
        $company = $this->findCurrentCompany();

        $provider = new ActiveDataProvider([
            'query' => $this->companyCountersQuery((int) $company->id)
                ->orderBy(['c.numero_serie' => SORT_ASC]),
            'pagination' => ['pageSize' => 20],
        ]);

        return $this->render('index', [
            'dataProvider' => $provider,
            'zones' => $this->companyZones((int) $company->id),
        ]);
    }

    public function actionCreate(): Response|string
    {
        $company = $this->findCurrentCompany();
        $zones = $this->companyZones((int) $company->id);

        $model = new Contador();
        if ($model->load(Yii::$app->request->post()) && $this->validateAndSave($model, $zones)) {
            Yii::$app->session->setFlash('success', 'Contador registado.');
            return $this->redirect(['index']);
        }

        return $this->render('create', ['model' => $model, 'zones' => $zones]);
    }

    public function actionUpdate(int $id): Response|string
    {
        $company = $this->findCurrentCompany();
        $zones = $this->companyZones((int) $company->id);
        $model = $this->findOwnedCounter($id, (int) $company->id);

        if ($model->load(Yii::$app->request->post()) && $this->validateAndSave($model, $zones)) {
            Yii::$app->session->setFlash('success', 'Contador atualizado.');
            return $this->redirect(['index']);
        }

        return $this->render('update', ['model' => $model, 'zones' => $zones]);
    }

    public function actionDelete(int $id): Response
    {
        $company = $this->findCurrentCompany();
        $model = $this->findOwnedCounter($id, (int) $company->id);

        $inUse = (new Query())
            ->from(['sc' => '{{%subscricao_contador}}'])
            ->innerJoin(['s' => '{{%subscricao}}'], 's.id = sc.subscricao_id')
            ->where(['sc.contador_id' => $model->id])
            ->andWhere(['in', 's.estado', [
                Subscricao::ESTADO_ATIVA,
                Subscricao::ESTADO_PENDENTE,
                Subscricao::ESTADO_SUSPENSA,
            ]])
            ->exists();
        if ($inUse) {
            Yii::$app->session->setFlash('error', 'Este contador está associado a uma subscrição em vigor. Retire-o da subscrição antes de o eliminar.');
            return $this->redirect(['index']);
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            Yii::$app->db->createCommand()
                ->delete('{{%subscricao_contador}}', ['contador_id' => $model->id])
                ->execute();
            $model->delete();
            $transaction->commit();
            Yii::$app->session->setFlash('success', 'Contador eliminado.');
        } catch (\Throwable $exception) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            Yii::$app->session->setFlash('error', 'Não foi possível eliminar o contador.');
        }

        return $this->redirect(['index']);
    }

    /**
     * Cria uma zona simples (só com nome) para a empresa do utilizador.
     */
    public function actionCreateZone(): Response
    {
        $company = $this->findCurrentCompany();
        $name = trim((string) Yii::$app->request->post('nome', ''));
        if ($name === '' || mb_strlen($name) > 100) {
            Yii::$app->session->setFlash('error', 'Indique um nome de zona com até 100 caracteres.');
            return $this->redirect(['index']);
        }

        $readings = filter_var(Yii::$app->request->post('num_leituras_ano'), FILTER_VALIDATE_INT);
        if ($readings === false || $readings < 0) {
            Yii::$app->session->setFlash('error', 'Indique o número de leituras por ano da zona (0 ou mais).');
            return $this->redirect(['index']);
        }

        Yii::$app->db->createCommand()->insert('{{%zona}}', [
            'empresa_id' => $company->id,
            'nome' => $name,
            'num_leituras_ano' => $readings,
        ])->execute();

        Yii::$app->session->setFlash('success', 'Zona criada. Já pode registar contadores nela.');
        return $this->redirect(['index']);
    }

    /**
     * @param array<int, string> $zones id => nome das zonas da empresa
     */
    private function validateAndSave(Contador $model, array $zones): bool
    {
        $valid = $model->validate();

        if (!array_key_exists((int) $model->zona_id, $zones)) {
            $model->addError('zona_id', 'Selecione uma zona da sua empresa.');
            $valid = false;
        }

        if ($valid && $model->numero_serie !== null && $model->numero_serie !== '') {
            $duplicate = Contador::find()
                ->where(['numero_serie' => $model->numero_serie])
                ->andFilterWhere(['<>', 'id', $model->id])
                ->exists();
            if ($duplicate) {
                $model->addError('numero_serie', 'Já existe um contador com este número de série.');
                $valid = false;
            }
        }

        return $valid && $model->save(false);
    }

    private function companyCountersQuery(int $companyId): \yii\db\ActiveQuery
    {
        return Contador::find()
            ->alias('c')
            ->innerJoin(['z' => '{{%zona}}'], 'z.id = c.zona_id')
            ->where(['z.empresa_id' => $companyId]);
    }

    /**
     * @return array<int, string> id => nome
     */
    private function companyZones(int $companyId): array
    {
        $rows = (new Query())
            ->select(['id', 'nome'])
            ->from('{{%zona}}')
            ->where(['empresa_id' => $companyId])
            ->orderBy(['nome' => SORT_ASC])
            ->all();

        $zones = [];
        foreach ($rows as $row) {
            $zones[(int) $row['id']] = (string) $row['nome'];
        }

        return $zones;
    }

    private function findOwnedCounter(int $id, int $companyId): Contador
    {
        $model = $this->companyCountersQuery($companyId)->andWhere(['c.id' => $id])->one();
        if ($model === null) {
            throw new NotFoundHttpException('Contador não encontrado.');
        }

        return $model;
    }

    private function findCurrentCompany(): Empresa
    {
        $company = Empresa::find()->where(['user_id' => Yii::$app->user->id])->one();
        if ($company === null) {
            throw new ForbiddenHttpException('Esta conta ainda não está associada a uma empresa cliente.');
        }

        return $company;
    }
}
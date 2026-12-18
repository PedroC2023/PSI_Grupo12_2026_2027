<?php

declare(strict_types=1);

namespace frontend\controllers;

use common\models\Empresa;
use common\models\Zona;
use Yii;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

final class ZonaController extends Controller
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
                ],
            ],
        ];
    }

    public function actionIndex(): string
    {
        $company = $this->findCurrentCompany();

        $provider = new ActiveDataProvider([
            'query' => Zona::find()
                ->where(['empresa_id' => $company->id])
                ->orderBy(['nome' => SORT_ASC]),
            'pagination' => ['pageSize' => 20],
        ]);

        return $this->render('index', [
            'dataProvider' => $provider,
            'counterCounts' => $this->counterCounts((int) $company->id),
        ]);
    }

    public function actionCreate(): Response|string
    {
        $company = $this->findCurrentCompany();

        $model = new Zona();
        if ($model->load(Yii::$app->request->post()) && $this->validateAndSave($model, (int) $company->id)) {
            Yii::$app->session->setFlash('success', 'Zona criada.');
            return $this->redirect(['index']);
        }

        return $this->render('create', ['model' => $model]);
    }

    public function actionUpdate(int $id): Response|string
    {
        $company = $this->findCurrentCompany();
        $model = $this->findOwnedZone($id, (int) $company->id);

        if ($model->load(Yii::$app->request->post()) && $this->validateAndSave($model, (int) $company->id)) {
            Yii::$app->session->setFlash('success', 'Zona atualizada.');
            return $this->redirect(['index']);
        }

        return $this->render('update', ['model' => $model]);
    }

    public function actionDelete(int $id): Response
    {
        $company = $this->findCurrentCompany();
        $model = $this->findOwnedZone($id, (int) $company->id);

        // A BD apaga em cascata contadores e leituras, por isso só se elimina zonas vazias.
        $hasCounters = (new \yii\db\Query())
            ->from('{{%contador}}')
            ->where(['zona_id' => $model->id])
            ->exists();
        if ($hasCounters) {
            Yii::$app->session->setFlash('error', 'Esta zona ainda tem contadores. Elimine ou mova os contadores antes de eliminar a zona.');
            return $this->redirect(['index']);
        }

        $model->delete();
        Yii::$app->session->setFlash('success', 'Zona eliminada.');

        return $this->redirect(['index']);
    }

    private function validateAndSave(Zona $model, int $companyId): bool
    {
        // A empresa vem sempre da sessão, nunca do formulário.
        $model->empresa_id = $companyId;
        $valid = $model->validate();

        if ($valid) {
            $duplicate = Zona::find()
                ->where(['empresa_id' => $companyId, 'nome' => $model->nome])
                ->andFilterWhere(['<>', 'id', $model->id])
                ->exists();
            if ($duplicate) {
                $model->addError('nome', 'Já existe uma zona com este nome.');
                $valid = false;
            }
        }

        return $valid && $model->save(false);
    }

    /**
     * @return array<int, int> zona_id => número de contadores
     */
    private function counterCounts(int $companyId): array
    {
        $rows = (new \yii\db\Query())
            ->select(['c.zona_id', 'total' => 'COUNT(*)'])
            ->from(['c' => '{{%contador}}'])
            ->innerJoin(['z' => '{{%zona}}'], 'z.id = c.zona_id')
            ->where(['z.empresa_id' => $companyId])
            ->groupBy('c.zona_id')
            ->all();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row['zona_id']] = (int) $row['total'];
        }

        return $counts;
    }

    private function findOwnedZone(int $id, int $companyId): Zona
    {
        $model = Zona::findOne(['id' => $id, 'empresa_id' => $companyId]);
        if ($model === null) {
            throw new NotFoundHttpException('Zona não encontrada.');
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
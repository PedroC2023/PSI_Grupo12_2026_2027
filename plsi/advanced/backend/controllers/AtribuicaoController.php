<?php

declare(strict_types=1);

namespace backend\controllers;

use backend\models\AtribuicaoForm;
use Yii;
use yii\data\ActiveDataProvider;
use yii\db\Query;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

final class AtribuicaoController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    ['allow' => true, 'actions' => ['index'], 'roles' => ['readAtribuicoes']],
                    ['allow' => true, 'actions' => ['create'], 'roles' => ['createAtribuicoes']],
                    ['allow' => true, 'actions' => ['update', 'end'], 'roles' => ['updateAtribuicoes']],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['end' => ['post']],
            ],
        ];
    }

    public function actionIndex(): string
    {
        $query = (new Query())
            ->select([
                'mc.id', 'mc.data_inicio', 'mc.data_fim',
                'numero_serie' => 'c.numero_serie',
                'zona' => 'z.nome',
                'empresa' => 'e.nome_empresa',
                'moderador' => 'u.username',
            ])
            ->from(['mc' => '{{%moderador_contador}}'])
            ->innerJoin(['c' => '{{%contador}}'], 'c.id = mc.contador_id')
            ->innerJoin(['z' => '{{%zona}}'], 'z.id = c.zona_id')
            ->innerJoin(['e' => '{{%empresa}}'], 'e.id = z.empresa_id')
            ->leftJoin(['u' => '{{%user}}'], 'u.id = mc.moderador_id')
            ->orderBy(['mc.data_inicio' => SORT_DESC, 'mc.id' => SORT_DESC]);

        return $this->render('index', [
            'dataProvider' => new ActiveDataProvider([
                'query' => $query,
                'key' => 'id',
                'pagination' => ['pageSize' => 20],
            ]),
            'today' => date('Y-m-d'),
        ]);
    }

    public function actionCreate(): Response|string
    {
        $model = new AtribuicaoForm();
        $model->data_inicio = date('Y-m-d');
        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Moderador atribuído ao contador.');
            return $this->redirect(['index']);
        }

        return $this->render('create', [
            'model' => $model,
            'contadores' => AtribuicaoForm::contadorOptions(),
            'moderadores' => AtribuicaoForm::moderadorOptions(),
        ]);
    }

    public function actionUpdate(int $id): Response|string
    {
        $row = $this->findRow($id);
        $model = new AtribuicaoForm([
            'id' => (int) $row['id'],
            'contador_id' => (int) $row['contador_id'],
            'moderador_id' => (int) $row['moderador_id'],
            'data_inicio' => $row['data_inicio'],
            'data_fim' => $row['data_fim'],
        ]);
        if ($model->load(Yii::$app->request->post())) {
            // Contador e moderador não se alteram; para trocar de moderador, termine esta atribuição e crie outra.
            $model->contador_id = (int) $row['contador_id'];
            $model->moderador_id = (int) $row['moderador_id'];
            if ($model->save()) {
                Yii::$app->session->setFlash('success', 'Atribuição atualizada.');
                return $this->redirect(['index']);
            }
        }

        return $this->render('update', [
            'model' => $model,
            'contadores' => AtribuicaoForm::contadorOptions(),
            'moderadores' => AtribuicaoForm::moderadorOptions(),
        ]);
    }

    public function actionEnd(int $id): Response
    {
        $row = $this->findRow($id);
        $today = date('Y-m-d');

        if ($row['data_fim'] !== null && $row['data_fim'] < $today) {
            Yii::$app->session->setFlash('error', 'Esta atribuição já terminou.');
        } elseif ($row['data_inicio'] > $today) {
            Yii::$app->session->setFlash('error', 'Esta atribuição ainda não começou. Edite as datas em vez de a terminar.');
        } else {
            $pending = AtribuicaoForm::countScheduledOutside(
                (int) $row['contador_id'],
                (int) $row['moderador_id'],
                (string) $row['data_inicio'],
                $today
            );
            if ($pending > 0) {
                Yii::$app->session->setFlash('error', "Existem {$pending} leitura(s) agendada(s) futuras para este moderador. Reagende-as para outro moderador antes de terminar.");
            } else {
                Yii::$app->db->createCommand()
                    ->update('{{%moderador_contador}}', ['data_fim' => $today], ['id' => $id])
                    ->execute();
                Yii::$app->session->setFlash('success', 'Atribuição terminada.');
            }
        }

        return $this->redirect(['index']);
    }

    private function findRow(int $id): array
    {
        $row = (new Query())->from('{{%moderador_contador}}')->where(['id' => $id])->one();
        if ($row === false) {
            throw new NotFoundHttpException('Atribuição não encontrada.');
        }

        return $row;
    }
}
<?php

declare(strict_types=1);

namespace backend\controllers;

use backend\models\AgendamentoForm;
use Yii;
use yii\data\ActiveDataProvider;
use yii\db\Query;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

final class AgendamentoController extends Controller
{
    private const ESTADOS = [
        'agendada' => 'Agendada',
        'concluida' => 'Concluída',
        'nao_realizada' => 'Não realizada',
        'cancelada' => 'Cancelada',
    ];

    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    ['allow' => true, 'actions' => ['index'], 'roles' => ['readLeituras']],
                    ['allow' => true, 'actions' => ['create'], 'roles' => ['createAtribuicoes']],
                    ['allow' => true, 'actions' => ['update', 'cancel'], 'roles' => ['updateLeituras']],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['cancel' => ['post']],
            ],
        ];
    }

    public function actionIndex(?string $estado = null): string
    {
        $query = (new Query())
            ->select([
                'l.id', 'l.data_leitura', 'l.estado', 'l.motivo',
                'numero_serie' => 'c.numero_serie',
                'zona' => 'z.nome',
                'empresa' => 'e.nome_empresa',
                'moderador' => 'u.username',
            ])
            ->from(['l' => '{{%leitura}}'])
            ->innerJoin(['c' => '{{%contador}}'], 'c.id = l.contador_id')
            ->innerJoin(['z' => '{{%zona}}'], 'z.id = c.zona_id')
            ->innerJoin(['e' => '{{%empresa}}'], 'e.id = z.empresa_id')
            ->leftJoin(['u' => '{{%user}}'], 'u.id = l.moderador_id')
            ->orderBy(['l.data_leitura' => SORT_DESC, 'l.id' => SORT_DESC]);
        if ($estado !== null && array_key_exists($estado, self::ESTADOS)) {
            $query->andWhere(['l.estado' => $estado]);
        } else {
            $estado = null;
        }

        return $this->render('index', [
            'dataProvider' => new ActiveDataProvider([
                'query' => $query,
                'key' => 'id',
                'pagination' => ['pageSize' => 20],
            ]),
            'estados' => self::ESTADOS,
            'estado' => $estado,
        ]);
    }

    public function actionCreate(): Response|string
    {
        $model = new AgendamentoForm();
        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Leitura agendada.');
            return $this->redirect(['index']);
        }

        return $this->render('create', [
            'model' => $model,
            'atribuicoes' => AgendamentoForm::atribuicaoOptions(),
        ]);
    }

    public function actionUpdate(int $id): Response|string
    {
        $row = $this->findScheduled($id);
        if ($row === null) {
            Yii::$app->session->setFlash('error', 'Só é possível editar leituras agendadas.');
            return $this->redirect(['index']);
        }

        $atribuicaoId = (new Query())
            ->select('id')
            ->from('{{%moderador_contador}}')
            ->where(['contador_id' => $row['contador_id'], 'moderador_id' => $row['moderador_id']])
            ->andWhere(['<=', 'data_inicio', $row['data_leitura']])
            ->andWhere(['or', ['data_fim' => null], ['>=', 'data_fim', $row['data_leitura']]])
            ->scalar();

        $model = new AgendamentoForm([
            'id' => (int) $row['id'],
            'data_leitura' => $row['data_leitura'],
            'originalDate' => $row['data_leitura'],
            'atribuicao_id' => $atribuicaoId === false ? null : (int) $atribuicaoId,
        ]);
        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Leitura atualizada.');
            return $this->redirect(['index']);
        }

        return $this->render('update', [
            'model' => $model,
            'atribuicoes' => AgendamentoForm::atribuicaoOptions(),
        ]);
    }

    public function actionCancel(int $id): Response
    {
        if ($this->findScheduled($id) === null) {
            Yii::$app->session->setFlash('error', 'Só é possível cancelar leituras agendadas.');
        } else {
            Yii::$app->db->createCommand()
                ->update('{{%leitura}}', ['estado' => 'cancelada'], ['id' => $id, 'estado' => 'agendada'])
                ->execute();
            Yii::$app->session->setFlash('success', 'Leitura cancelada.');
        }

        return $this->redirect(['index']);
    }

    /** @return array<string, mixed>|null */
    private function findScheduled(int $id): ?array
    {
        $row = (new Query())->from('{{%leitura}}')->where(['id' => $id])->one();
        if ($row === false) {
            throw new NotFoundHttpException('Leitura não encontrada.');
        }

        return $row['estado'] === 'agendada' ? $row : null;
    }
}
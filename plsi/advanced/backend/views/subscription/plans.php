<?php

use common\models\Plano;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
$this->title = 'Planos de subscrição';
$this->params['breadcrumbs'][] = ['label' => 'Subscrições e faturação', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="subscription-page">
    <div class="backend-page-intro">
        <div>
            <p>GESTÃO COMERCIAL</p>
            <h2>Planos de subscrição</h2>
            <span>Defina o preço e o limite de contadores de cada plano. Preços contratados existentes não são alterados.</span>
        </div>
        <div class="backend-page-actions">
            <?= Html::a('Voltar à faturação', ['index'], ['class' => 'btn dashboard-secondary-button']) ?>
            <?php if (Yii::$app->user->can('createPlanos')): ?>
                <?= Html::a('<i class="fas fa-plus mr-2" aria-hidden="true"></i>Novo plano', ['create-plan'], [
                    'class' => 'btn dashboard-primary-button',
                    'encode' => false,
                ]) ?>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($message = Yii::$app->session->getFlash('success')): ?>
        <div class="alert alert-success" role="alert"><?= Html::encode($message) ?></div>
    <?php endif; ?>

    <section class="backend-page-card subscription-table-card">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'tableOptions' => ['class' => 'table table-hover backend-users-table subscription-table'],
            'summary' => '',
            'emptyText' => 'Ainda não existem planos. Crie um plano e defina o preço antes de registar subscrições.',
            'columns' => [
                ['attribute' => 'nome', 'label' => 'Plano'],
                ['attribute' => 'num_contadores_max', 'label' => 'Máximo de contadores'],
                ['attribute' => 'num_leituras_max_ano', 'label' => 'Máximo de leituras/ano'],
                ['label' => 'Preço contratado', 'value' => static fn(Plano $model): string => Yii::$app->formatter->asCurrency($model->preco, 'EUR')],
                ['attribute' => 'periodicidade', 'label' => 'Periodicidade'],
                [
                    'label' => 'Disponibilidade',
                    'value' => static fn(Plano $model): string => $model->num_contadores_max > 0 ? 'Disponível' : 'Requer configuração',
                ],
                [
                    'class' => 'yii\grid\ActionColumn',
                    'header' => 'Ações',
                    'template' => '{update}',
                    'urlCreator' => static fn(string $action, Plano $model): string => Url::toRoute([$action . '-plan', 'id' => $model->id]),
                    'buttons' => [
                        'update' => static fn(string $url): string => Html::a('Editar', $url, ['class' => 'btn btn-sm user-action-button']),
                    ],
                    'visibleButtons' => ['update' => static fn(): bool => Yii::$app->user->can('updatePlanos')],
                ],
            ],
        ]) ?>
    </section>
</div>

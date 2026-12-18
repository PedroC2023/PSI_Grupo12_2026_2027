<?php

use common\models\Zona;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array<int, int> $counterCounts */

$this->title = 'As minhas zonas';
$this->params['breadcrumbs'][] = ['label' => 'A minha subscrição', 'url' => ['subscription/index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="zona-index">
    <h1><?= Html::encode($this->title) ?></h1>

    <?php foreach (['success', 'error'] as $type): ?>
        <?php if ($message = Yii::$app->session->getFlash($type)): ?>
            <div class="alert alert-<?= $type === 'error' ? 'danger' : 'success' ?>" role="alert">
                <?= Html::encode($message) ?>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>

    <p>
        <?= Html::a('Criar zona', ['create'], ['class' => 'btn btn-success']) ?>
        <?= Html::a('Os meus contadores', ['contador/index'], ['class' => 'btn btn-outline-secondary']) ?>
    </p>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'summary' => '',
        'emptyText' => 'Ainda não criou nenhuma zona.',
        'tableOptions' => ['class' => 'table table-hover align-middle'],
        'columns' => [
            'nome',
            [
                'label' => 'Morada',
                'value' => static fn(Zona $model): string => trim(implode(', ', array_filter([
                    $model->morada,
                    trim(($model->codigo_postal ?? '') . ' ' . ($model->localidade ?? '')),
                ]))) ?: '—',
            ],
            'num_leituras_ano',
            [
                'label' => 'Contadores',
                'value' => static fn(Zona $model): int => $counterCounts[(int) $model->id] ?? 0,
            ],
            [
                'class' => ActionColumn::class,
                'template' => '{update} {delete}',
                'urlCreator' => static fn(string $action, Zona $model): string => Url::to([$action, 'id' => $model->id]),
                'buttons' => [
                    'update' => static fn(string $url): string => Html::a('Editar', $url, ['class' => 'btn btn-sm btn-outline-primary']),
                    'delete' => static fn(string $url): string => Html::a('Eliminar', $url, [
                        'class' => 'btn btn-sm btn-outline-danger',
                        'data' => ['method' => 'post', 'confirm' => 'Eliminar esta zona?'],
                    ]),
                ],
            ],
        ],
    ]) ?>
</div>
<?php

use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array<string, string> $estados */
/** @var string|null $estado */

$this->title = 'Leituras agendadas';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="agendamento-index">
    <h1><?= Html::encode($this->title) ?></h1>

    <?php foreach (['success', 'error'] as $type): ?>
        <?php if ($message = Yii::$app->session->getFlash($type)): ?>
            <div class="alert alert-<?= $type === 'error' ? 'danger' : 'success' ?>" role="alert">
                <?= Html::encode($message) ?>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>

    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
        <?php if (Yii::$app->user->can('createAtribuicoes')): ?>
            <?= Html::a('Agendar leitura', ['create'], ['class' => 'btn btn-success']) ?>
        <?php endif; ?>
        <?= Html::a('Atribuições', ['atribuicao/index'], ['class' => 'btn btn-outline-secondary']) ?>

        <?= Html::beginForm(['index'], 'get', ['class' => 'ms-auto d-flex gap-2']) ?>
            <?= Html::dropDownList('estado', $estado, $estados, ['prompt' => 'Todos os estados', 'class' => 'form-select']) ?>
            <?= Html::submitButton('Filtrar', ['class' => 'btn btn-outline-primary']) ?>
        <?= Html::endForm() ?>
    </div>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'summary' => '',
        'emptyText' => 'Não existem leituras para mostrar.',
        'tableOptions' => ['class' => 'table table-hover align-middle'],
        'columns' => [
            ['label' => 'Data', 'attribute' => 'data_leitura'],
            ['label' => 'Contador', 'attribute' => 'numero_serie'],
            ['label' => 'Empresa', 'attribute' => 'empresa'],
            ['label' => 'Zona', 'attribute' => 'zona'],
            ['label' => 'Moderador', 'value' => static fn(array $row): string => $row['moderador'] ?? '—'],
            ['label' => 'Estado', 'value' => static fn(array $row): string => $estados[$row['estado']] ?? $row['estado']],
            ['label' => 'Motivo', 'value' => static fn(array $row): string => $row['motivo'] ?? '—'],
            [
                'class' => ActionColumn::class,
                'template' => '{update} {cancel}',
                'visible' => Yii::$app->user->can('updateLeituras'),
                'urlCreator' => static fn(string $action, array $row, $key): string => Url::to([$action, 'id' => $key]),
                'visibleButtons' => [
                    'update' => static fn(array $row): bool => $row['estado'] === 'agendada',
                    'cancel' => static fn(array $row): bool => $row['estado'] === 'agendada',
                ],
                'buttons' => [
                    'update' => static fn(string $url): string => Html::a('Editar', $url, ['class' => 'btn btn-sm btn-outline-primary']),
                    'cancel' => static fn(string $url): string => Html::a('Cancelar', $url, [
                        'class' => 'btn btn-sm btn-outline-danger',
                        'data' => ['method' => 'post', 'confirm' => 'Cancelar esta leitura agendada?'],
                    ]),
                ],
            ],
        ],
    ]) ?>
</div>
<?php

use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var string $today */

$this->title = 'Atribuições de moderadores';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="atribuicao-index">
    <h1><?= Html::encode($this->title) ?></h1>

    <?php foreach (['success', 'error'] as $type): ?>
        <?php if ($message = Yii::$app->session->getFlash($type)): ?>
            <div class="alert alert-<?= $type === 'error' ? 'danger' : 'success' ?>" role="alert">
                <?= Html::encode($message) ?>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>

    <p>
        <?php if (Yii::$app->user->can('createAtribuicoes')): ?>
            <?= Html::a('Atribuir moderador', ['create'], ['class' => 'btn btn-success']) ?>
        <?php endif; ?>
        <?= Html::a('Leituras agendadas', ['agendamento/index'], ['class' => 'btn btn-outline-secondary']) ?>
    </p>

    <?php
    $stateOf = static function (array $row) use ($today): string {
        if ($row['data_inicio'] > $today) {
            return 'Futura';
        }
        if ($row['data_fim'] !== null && $row['data_fim'] < $today) {
            return 'Terminada';
        }

        return 'Vigente';
    };
    ?>
    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'summary' => '',
        'emptyText' => 'Ainda não existem atribuições.',
        'tableOptions' => ['class' => 'table table-hover align-middle'],
        'columns' => [
            ['label' => 'Contador', 'attribute' => 'numero_serie'],
            ['label' => 'Empresa', 'attribute' => 'empresa'],
            ['label' => 'Zona', 'attribute' => 'zona'],
            ['label' => 'Moderador', 'value' => static fn(array $row): string => $row['moderador'] ?? '—'],
            ['label' => 'Início', 'attribute' => 'data_inicio'],
            ['label' => 'Fim', 'value' => static fn(array $row): string => $row['data_fim'] ?? '—'],
            ['label' => 'Estado', 'value' => static fn(array $row): string => $stateOf($row)],
            [
                'class' => ActionColumn::class,
                'template' => '{update} {end}',
                'visible' => Yii::$app->user->can('updateAtribuicoes'),
                'urlCreator' => static fn(string $action, array $row, $key): string => Url::to([$action, 'id' => $key]),
                'visibleButtons' => [
                    'end' => static fn(array $row): bool => $stateOf($row) === 'Vigente',
                ],
                'buttons' => [
                    'update' => static fn(string $url): string => Html::a('Editar', $url, ['class' => 'btn btn-sm btn-outline-primary']),
                    'end' => static fn(string $url): string => Html::a('Terminar', $url, [
                        'class' => 'btn btn-sm btn-outline-danger',
                        'data' => ['method' => 'post', 'confirm' => 'Terminar esta atribuição a partir de hoje?'],
                    ]),
                ],
            ],
        ],
    ]) ?>
</div>
<?php

use common\models\Contador;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array<int, string> $zones */

$this->title = 'Os meus contadores';
$this->params['breadcrumbs'][] = ['label' => 'A minha subscrição', 'url' => ['subscription/index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="contador-index">
    <h1><?= Html::encode($this->title) ?></h1>

    <?php foreach (['success', 'error'] as $type): ?>
        <?php if ($message = Yii::$app->session->getFlash($type)): ?>
            <div class="alert alert-<?= $type === 'error' ? 'danger' : 'success' ?>" role="alert">
                <?= Html::encode($message) ?>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>

    <?php if ($zones === []): ?>
        <div class="card mb-4">
            <div class="card-body">
                <h2 class="h5">Crie primeiro uma zona</h2>
                <p>Cada contador pertence a uma zona da sua empresa (por exemplo, "Edifício A" ou "Jardim"). Indique o nome e o número de leituras por ano da zona.</p>
                <?= Html::beginForm(['create-zone'], 'post', ['class' => 'row g-2']) ?>
                    <div class="col-auto">
                        <?= Html::textInput('nome', '', [
                            'class' => 'form-control',
                            'placeholder' => 'Nome da zona',
                            'maxlength' => 100,
                            'required' => true,
                        ]) ?>
                    </div>
                    <div class="col-auto">
                        <?= Html::input('number', 'num_leituras_ano', 12, ['class' => 'form-control', 'min' => 0, 'required' => true, 'title' => 'Leituras por ano']) ?>
                    </div>
                    <div class="col-auto">
                        <?= Html::submitButton('Criar zona', ['class' => 'btn btn-primary']) ?>
                    </div>
                <?= Html::endForm() ?>
            </div>
        </div>
    <?php else: ?>
        <p>
            <?= Html::a('Registar contador', ['create'], ['class' => 'btn btn-success']) ?>
            <?= Html::a('Gerir zonas', ['zona/index'], ['class' => 'btn btn-outline-primary']) ?>
            <?= Html::a('Voltar à subscrição', ['subscription/index'], ['class' => 'btn btn-outline-secondary']) ?>
        </p>
    <?php endif; ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'summary' => '',
        'emptyText' => 'Ainda não registou nenhum contador.',
        'tableOptions' => ['class' => 'table table-hover align-middle'],
        'columns' => [
            'numero_serie',
            'localizacao_na_zona',
            'estado',
            [
                'label' => 'Zona',
                'value' => static fn(Contador $model): string => $zones[(int) $model->zona_id] ?? '—',
            ],
            [
                'class' => ActionColumn::class,
                'template' => '{update} {delete}',
                'urlCreator' => static fn(string $action, Contador $model): string => Url::to([$action, 'id' => $model->id]),
                'buttons' => [
                    'delete' => static fn(string $url): string => Html::a('Eliminar', $url, [
                        'class' => 'btn btn-sm btn-outline-danger',
                        'data' => ['method' => 'post', 'confirm' => 'Eliminar este contador? As leituras registadas nele também serão apagadas.'],
                    ]),
                    'update' => static fn(string $url): string => Html::a('Editar', $url, [
                        'class' => 'btn btn-sm btn-outline-primary',
                    ]),
                ],
            ],
        ],
    ]) ?>

    <?php if ($zones !== []): ?>
        <details class="mt-4">
            <summary>Adicionar outra zona</summary>
            <?= Html::beginForm(['create-zone'], 'post', ['class' => 'row g-2 mt-2']) ?>
                <div class="col-auto">
                    <?= Html::textInput('nome', '', ['class' => 'form-control', 'placeholder' => 'Nome da zona', 'maxlength' => 100, 'required' => true]) ?>
                </div>
                <div class="col-auto">
                    <?= Html::input('number', 'num_leituras_ano', 12, ['class' => 'form-control', 'min' => 0, 'required' => true, 'title' => 'Leituras por ano']) ?>
                </div>
                <div class="col-auto">
                    <?= Html::submitButton('Criar zona', ['class' => 'btn btn-outline-primary']) ?>
                </div>
            <?= Html::endForm() ?>
        </details>
    <?php endif; ?>
</div>
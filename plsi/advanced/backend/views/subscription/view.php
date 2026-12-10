<?php

use common\models\FaturaSubscricao;
use common\models\Subscricao;
use yii\grid\GridView;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var Subscricao $model */
/** @var yii\data\ActiveDataProvider $invoiceProvider */
/** @var string $today */
/** @var bool $hasLegacyInvoices */
$this->title = 'Subscrição SUB-' . str_pad((string) $model->id, 5, '0', STR_PAD_LEFT);
$this->params['breadcrumbs'][] = ['label' => 'Subscrições e faturação', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
$states = [
    Subscricao::ESTADO_ATIVA => 'Ativa',
    Subscricao::ESTADO_PENDENTE => 'Pendente',
    Subscricao::ESTADO_SUSPENSA => 'Suspensa',
    Subscricao::ESTADO_CANCELADA => 'Cancelada',
    Subscricao::ESTADO_EXPIRADA => 'Expirada',
];
?>
<div class="subscription-page">
    <div class="backend-page-intro">
        <div>
            <p>DETALHE DA SUBSCRIÇÃO</p>
            <h2><?= Html::encode($this->title) ?></h2>
            <span><?= Html::encode($model->empresa->nome_empresa) ?> · <?= Html::encode($model->plano->nome) ?></span>
        </div>
        <div class="backend-page-actions">
            <?= Html::a('Editar', ['update', 'id' => $model->id], ['class' => 'btn dashboard-secondary-button']) ?>
            <?php if ($model->estado === Subscricao::ESTADO_ATIVA && !$hasLegacyInvoices): ?>
                <?= Html::a('Emitir próxima fatura', ['generate-invoice', 'id' => $model->id], [
                    'class' => 'btn dashboard-primary-button',
                    'data' => ['method' => 'post', 'confirm' => 'Emitir a fatura do próximo período?'],
                ]) ?>
            <?php endif; ?>
        </div>
    </div>

    <?php foreach (['success', 'error'] as $type): ?>
        <?php if ($message = Yii::$app->session->getFlash($type)): ?>
            <div class="alert alert-<?= $type === 'error' ? 'danger' : 'success' ?>" role="alert"><?= Html::encode($message) ?></div>
        <?php endif; ?>
    <?php endforeach; ?>

    <?php if ($hasLegacyInvoices): ?>
        <div class="alert alert-warning" role="alert">
            Existem faturas históricas sem período faturado. Confirme esses registos antes de emitir novas faturas para evitar duplicação.
        </div>
    <?php endif; ?>

    <section class="subscription-detail-grid">
        <article class="backend-page-card subscription-detail-card">
            <h3>Contrato</h3>
            <dl class="subscription-details">
                <dt>Cliente</dt><dd><?= Html::encode($model->empresa->nome_empresa) ?></dd>
                <dt>Plano</dt><dd><?= Html::encode($model->plano->nome) ?></dd>
                <dt>Estado</dt><dd><span class="subscription-state subscription-state--<?= Html::encode($model->estado) ?>"><?= Html::encode($states[$model->estado] ?? $model->estado) ?></span></dd>
                <dt>Início</dt><dd><?= Yii::$app->formatter->asDate($model->data_inicio) ?></dd>
                <dt>Fim</dt><dd><?= $model->data_fim ? Yii::$app->formatter->asDate($model->data_fim) : '—' ?></dd>
                <dt>Preço acordado</dt><dd><?= Yii::$app->formatter->asCurrency($model->preco_acordado, 'EUR') ?> / <?= Html::encode($model->periodicidade_acordada) ?></dd>
                <dt>Valor mensal equivalente</dt><dd><?= Yii::$app->formatter->asCurrency($model->getPrecoMensal(), 'EUR') ?></dd>
                <dt>Contadores contratados</dt><dd><?= count($model->contadors) ?> / <?= (int) $model->num_contadores_acordado ?></dd>
            </dl>
        </article>

        <article class="backend-page-card subscription-detail-card">
            <h3>Contadores associados</h3>
            <?php if ($model->contadors === []): ?>
                <p class="subscription-empty-counters">Não há contadores associados a esta subscrição.</p>
            <?php else: ?>
                <ul class="subscription-counter-list">
                    <?php foreach ($model->contadors as $counter): ?>
                        <li>
                            <span class="subscription-counter-icon"><i class="fas fa-tachometer-alt" aria-hidden="true"></i></span>
                            <span><strong><?= Html::encode($counter->numero_serie) ?></strong><small><?= Html::encode($counter->localizacao_na_zona) ?></small></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </article>
    </section>

    <section class="backend-page-card subscription-table-card">
        <div class="backend-card-heading">
            <div><h3>Faturas da subscrição</h3><p>Exclusivamente referentes à utilização da plataforma.</p></div>
            <i class="fas fa-receipt" aria-hidden="true"></i>
        </div>
        <?= GridView::widget([
            'dataProvider' => $invoiceProvider,
            'tableOptions' => ['class' => 'table table-hover backend-users-table subscription-table'],
            'summary' => '',
            'emptyText' => 'Ainda não foram emitidas faturas.',
            'columns' => [
                [
                    'label' => 'Fatura',
                    'format' => 'raw',
                    'value' => static fn(FaturaSubscricao $invoice): string => Html::a($invoice->getNumeroFatura(), ['view-invoice', 'id' => $invoice->id]),
                ],
                ['label' => 'Período', 'value' => static fn(FaturaSubscricao $invoice): string => $invoice->periodo_inicio && $invoice->periodo_fim ? Yii::$app->formatter->asDate($invoice->periodo_inicio) . ' – ' . Yii::$app->formatter->asDate($invoice->periodo_fim) : '—'],
                ['label' => 'Valor', 'value' => static fn(FaturaSubscricao $invoice): string => Yii::$app->formatter->asCurrency($invoice->valor, 'EUR')],
                ['attribute' => 'data_emissao', 'label' => 'Emissão', 'format' => ['date', 'php:d/m/Y']],
                [
                    'label' => 'Pagamento',
                    'format' => 'raw',
                    'value' => static function (FaturaSubscricao $invoice) use ($today): string {
                        $state = $invoice->estado_pagamento === FaturaSubscricao::ESTADO_PAGAMENTO_PENDENTE && $invoice->data_vencimento < $today
                            ? FaturaSubscricao::ESTADO_PAGAMENTO_ATRASADA
                            : $invoice->estado_pagamento;
                        return Html::tag('span', Html::encode(ucfirst($state)), ['class' => 'subscription-state subscription-state--' . $state]);
                    },
                ],
            ],
        ]) ?>
    </section>
</div>

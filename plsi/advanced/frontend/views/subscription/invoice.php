<?php

use common\models\FaturaSubscricao;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var FaturaSubscricao $model */
/** @var string $today */

$this->title = 'Fatura ' . $model->getNumeroFatura();
$this->params['breadcrumbs'][] = ['label' => 'A minha subscrição', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
$state = $model->estado_pagamento === FaturaSubscricao::ESTADO_PAGAMENTO_PENDENTE && $model->data_vencimento < $today
    ? FaturaSubscricao::ESTADO_PAGAMENTO_ATRASADA
    : $model->estado_pagamento;
$paymentStates = [
    FaturaSubscricao::ESTADO_PAGAMENTO_PENDENTE => 'Pendente',
    FaturaSubscricao::ESTADO_PAGAMENTO_PAGA => 'Paga',
    FaturaSubscricao::ESTADO_PAGAMENTO_ATRASADA => 'Atrasada',
    FaturaSubscricao::ESTADO_PAGAMENTO_CANCELADA => 'Cancelada',
];
?>
<div class="client-subscription-page">
    <header class="client-subscription-hero">
        <div>
            <p class="client-subscription-eyebrow">FATURA DA SUBSCRIÇÃO</p>
            <h1><?= Html::encode($this->title) ?></h1>
            <p><?= Html::encode($model->subscricao->empresa->nome_empresa) ?> · <?= Html::encode($model->plano_nome ?? 'Plano não registado na fatura histórica') ?></p>
        </div>
        <div class="client-subscription-hero-actions">
            <?= Html::a('Ver PDF', ['view-invoice-pdf', 'id' => $model->id], [
                'class' => 'btn btn-outline-primary',
                'target' => '_blank',
                'rel' => 'noopener',
            ]) ?>
            <?= Html::a('Descarregar PDF', ['download-invoice-pdf', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
            <?= Html::a('Voltar à subscrição', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
    </header>

    <?php foreach (['success', 'error'] as $type): ?>
        <?php if ($message = Yii::$app->session->getFlash($type)): ?>
            <div class="alert alert-<?= $type === 'error' ? 'danger' : 'success' ?>" role="alert">
                <?= Html::encode($message) ?>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>

    <div class="client-billing-notice">
        <i class="fas fa-info-circle" aria-hidden="true"></i>
        Esta fatura cobre exclusivamente a subscrição da plataforma. A faturação do consumo de água é da responsabilidade da empresa de abastecimento.
    </div>

    <section class="client-subscription-section">
        <div class="client-invoice-summary card">
            <h2>Detalhes da fatura</h2>
            <dl class="client-subscription-details">
                <div><dt>Número</dt><dd><?= Html::encode($model->getNumeroFatura()) ?></dd></div>
                <div><dt>Cliente</dt><dd><?= Html::encode($model->subscricao->empresa->nome_empresa) ?></dd></div>
                <div><dt>NIF</dt><dd><?= Html::encode($model->subscricao->empresa->nif) ?></dd></div>
                <div><dt>Plano faturado</dt><dd><?= Html::encode($model->plano_nome ?? 'Não registado (fatura histórica)') ?></dd></div>
                <div><dt>Periodicidade</dt><dd><?= Html::encode($model->periodicidade ?? 'Não registada (fatura histórica)') ?></dd></div>
                <div><dt>Período</dt><dd><?= $model->periodo_inicio && $model->periodo_fim
                    ? Yii::$app->formatter->asDate($model->periodo_inicio) . ' – ' . Yii::$app->formatter->asDate($model->periodo_fim)
                    : 'Não disponível na fatura histórica' ?></dd></div>
                <div><dt>Emissão</dt><dd><?= Yii::$app->formatter->asDate($model->data_emissao) ?></dd></div>
                <div><dt>Vencimento</dt><dd><?= Yii::$app->formatter->asDate($model->data_vencimento) ?></dd></div>
                <div><dt>Valor</dt><dd><strong><?= Yii::$app->formatter->asCurrency($model->valor, 'EUR') ?></strong></dd></div>
                <div><dt>Estado do pagamento</dt><dd><?= Html::encode($paymentStates[$state] ?? $state) ?></dd></div>
                <?php if ($model->data_pagamento): ?>
                    <div><dt>Pagamento registado em</dt><dd><?= Yii::$app->formatter->asDate($model->data_pagamento) ?></dd></div>
                <?php endif; ?>
            </dl>
        </div>
    </section>

    <section class="client-subscription-section">
        <div class="client-section-heading">
            <div>
                <p class="client-subscription-eyebrow">HISTÓRICO</p>
                <h2>Pagamentos desta fatura</h2>
                <p>Os pagamentos são registados pela administração e ficam associados a esta fatura.</p>
            </div>
        </div>
        <div class="table-responsive client-invoice-table-wrap">
            <table class="table table-hover align-middle client-invoice-table">
                <thead><tr><th>Data e hora</th><th>Valor</th><th>Método</th><th>Referência</th></tr></thead>
                <tbody>
                    <?php if ($model->pagamentos === []): ?>
                        <tr><td colspan="4" class="text-center">Ainda não existem pagamentos registados.</td></tr>
                    <?php else: ?>
                        <?php foreach ($model->pagamentos as $payment): ?>
                            <tr>
                                <td><?= Yii::$app->formatter->asDatetime($payment->data_pagamento) ?></td>
                                <td><?= Yii::$app->formatter->asCurrency($payment->valor, 'EUR') ?></td>
                                <td><?= Html::encode($payment->metodo ?: '—') ?></td>
                                <td><?= Html::encode($payment->referencia ?: '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

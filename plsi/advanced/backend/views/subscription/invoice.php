<?php

use common\models\FaturaSubscricao;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var FaturaSubscricao $model */
/** @var string $today */
$this->title = 'Fatura ' . $model->getNumeroFatura();
$this->params['breadcrumbs'][] = ['label' => 'Subscrições e faturação', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => 'Subscrição', 'url' => ['view', 'id' => $model->subscricao_id]];
$this->params['breadcrumbs'][] = $this->title;
$state = $model->estado_pagamento === FaturaSubscricao::ESTADO_PAGAMENTO_PENDENTE && $model->data_vencimento < $today
    ? FaturaSubscricao::ESTADO_PAGAMENTO_ATRASADA
    : $model->estado_pagamento;
?>
<div class="subscription-page">
    <div class="backend-page-intro">
        <div>
            <p>FATURA DE SUBSCRIÇÃO</p>
            <h2><?= Html::encode($this->title) ?></h2>
            <span><?= Html::encode($model->subscricao->empresa->nome_empresa) ?> · <?= Html::encode($model->plano_nome ?? 'Plano não registado na fatura histórica') ?></span>
        </div>
        <div class="backend-page-actions">
            <?= Html::a('Ver PDF', ['view-invoice-pdf', 'id' => $model->id], [
                'class' => 'btn dashboard-secondary-button',
                'target' => '_blank',
                'rel' => 'noopener',
            ]) ?>
            <?= Html::a('Descarregar PDF', ['download-invoice-pdf', 'id' => $model->id], ['class' => 'btn dashboard-primary-button']) ?>
            <?= Html::a('Ver subscrição', ['view', 'id' => $model->subscricao_id], ['class' => 'btn dashboard-secondary-button']) ?>
        </div>
    </div>

    <?php foreach (['success', 'error'] as $type): ?>
        <?php if ($message = Yii::$app->session->getFlash($type)): ?>
            <div class="alert alert-<?= $type === 'error' ? 'danger' : 'success' ?>" role="alert"><?= Html::encode($message) ?></div>
        <?php endif; ?>
    <?php endforeach; ?>

    <div class="subscription-billing-notice">
        <i class="fas fa-info-circle" aria-hidden="true"></i>
        Esta fatura cobre apenas a subscrição da plataforma. O consumo de água é faturado pela empresa fornecedora.
    </div>

    <section class="subscription-detail-grid">
        <article class="backend-page-card subscription-detail-card">
            <h3>Resumo da fatura</h3>
            <dl class="subscription-details">
                <dt>Cliente</dt><dd><?= Html::encode($model->subscricao->empresa->nome_empresa) ?></dd>
                <dt>Plano faturado</dt><dd><?= Html::encode($model->plano_nome ?? 'Não registado (fatura histórica)') ?></dd>
                <dt>Periodicidade</dt><dd><?= Html::encode($model->periodicidade ?? 'Não registada (fatura histórica)') ?></dd>
                <dt>Valor</dt><dd><strong><?= Yii::$app->formatter->asCurrency($model->valor, 'EUR') ?></strong></dd>
                <dt>Período faturado</dt><dd><?= $model->periodo_inicio && $model->periodo_fim ? Yii::$app->formatter->asDate($model->periodo_inicio) . ' – ' . Yii::$app->formatter->asDate($model->periodo_fim) : 'Não disponível (fatura histórica)' ?></dd>
                <dt>Data de emissão</dt><dd><?= Yii::$app->formatter->asDate($model->data_emissao) ?></dd>
                <dt>Data de vencimento</dt><dd><?= Yii::$app->formatter->asDate($model->data_vencimento) ?></dd>
                <dt>Estado</dt><dd><span class="subscription-state subscription-state--<?= Html::encode($state) ?>"><?= Html::encode(ucfirst($state)) ?></span></dd>
            </dl>
        </article>

        <article class="backend-page-card subscription-detail-card">
            <h3>Registar pagamento</h3>
            <?php if (in_array($model->estado_pagamento, [FaturaSubscricao::ESTADO_PAGAMENTO_PENDENTE, FaturaSubscricao::ESTADO_PAGAMENTO_ATRASADA], true)): ?>
                <p>O registo confirma o pagamento integral de <?= Yii::$app->formatter->asCurrency($model->valor, 'EUR') ?>.</p>
                <?php $form = ActiveForm::begin(['action' => ['record-payment', 'id' => $model->id], 'method' => 'post']); ?>
                    <?= $form->field($paymentModel = new \common\models\PagamentoFaturaSubscricao(), 'metodo')->dropDownList([
                        '' => 'Não especificado',
                        'transferencia' => 'Transferência bancária',
                        'cartao' => 'Cartão',
                        'outro' => 'Outro',
                    ]) ?>
                    <?= $form->field($paymentModel, 'referencia')->textInput(['maxlength' => true]) ?>
                    <?= Html::submitButton('Confirmar pagamento', [
                        'class' => 'btn dashboard-primary-button',
                        'data' => ['confirm' => 'Registar o pagamento integral desta fatura?'],
                    ]) ?>
                <?php ActiveForm::end(); ?>
            <?php else: ?>
                <p>Esta fatura não aceita novos pagamentos.</p>
            <?php endif; ?>
        </article>
    </section>

    <section class="backend-page-card subscription-table-card">
        <div class="backend-card-heading">
            <div><h3>Histórico de pagamentos</h3><p>Registos preservados de forma independente da fatura.</p></div>
            <i class="fas fa-history" aria-hidden="true"></i>
        </div>
        <div class="table-responsive">
            <table class="table table-hover backend-users-table subscription-table">
                <thead><tr><th>Data e hora</th><th>Valor</th><th>Método</th><th>Referência</th></tr></thead>
                <tbody>
                    <?php if ($model->pagamentos === []): ?>
                        <tr><td colspan="4" class="text-center">Ainda não foram registados pagamentos.</td></tr>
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

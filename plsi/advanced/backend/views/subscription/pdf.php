<?php

use common\models\FaturaSubscricao;
use yii\helpers\Html;

/** @var FaturaSubscricao $model */
/** @var array{name: string, taxId: string, address: string, email?: string} $issuer */
$client = $model->subscricao->empresa;
$planName = $model->plano_nome ?? 'Não registado (fatura histórica)';
$billingFrequency = $model->periodicidade
    ? ucfirst($model->periodicidade)
    : 'Não registada (fatura histórica)';
$period = $model->periodo_inicio && $model->periodo_fim
    ? Yii::$app->formatter->asDate($model->periodo_inicio) . ' a ' . Yii::$app->formatter->asDate($model->periodo_fim)
    : 'Não registado (fatura histórica)';
$paymentState = [
    FaturaSubscricao::ESTADO_PAGAMENTO_PENDENTE => 'Pendente',
    FaturaSubscricao::ESTADO_PAGAMENTO_PAGA => 'Paga',
    FaturaSubscricao::ESTADO_PAGAMENTO_ATRASADA => 'Atrasada',
    FaturaSubscricao::ESTADO_PAGAMENTO_CANCELADA => 'Cancelada',
][$model->estado_pagamento] ?? $model->estado_pagamento;
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <title><?= Html::encode($model->getNumeroFatura()) ?></title>
    <style>
        @page { margin: 34px 42px; }
        body { color: #233247; font-family: "DejaVu Sans", sans-serif; font-size: 10px; line-height: 1.5; }
        h1 { color: #1c6078; font-size: 25px; margin: 0; }
        h2 { color: #233247; font-size: 12px; margin: 0 0 8px; }
        p { margin: 3px 0; }
        .header { border-bottom: 2px solid #45a7c3; margin-bottom: 24px; padding-bottom: 14px; }
        .header-table, .parties, .items, .totals { border-collapse: collapse; width: 100%; }
        .header-table td { vertical-align: top; }
        .number { color: #64748b; font-size: 11px; text-align: right; }
        .parties { margin-bottom: 24px; }
        .parties td { background: #f5f8fa; border: 1px solid #e2e8f0; padding: 12px; vertical-align: top; width: 50%; }
        .label { color: #64748b; font-size: 8px; font-weight: bold; letter-spacing: .5px; text-transform: uppercase; }
        .items th { background: #edf5f8; color: #35485d; font-size: 9px; text-align: left; }
        .items th, .items td { border-bottom: 1px solid #dfe7ed; padding: 10px 8px; }
        .items .amount { text-align: right; white-space: nowrap; }
        .totals { margin-top: 14px; }
        .totals td { padding: 5px 8px; text-align: right; }
        .grand-total { color: #1c6078; font-size: 15px; font-weight: bold; }
        .details { margin-top: 18px; }
        .notice { background: #f0f8fb; border-left: 3px solid #45a7c3; margin-top: 24px; padding: 10px 12px; }
        .footer { border-top: 1px solid #dfe7ed; color: #64748b; font-size: 8px; margin-top: 28px; padding-top: 9px; }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td>
                    <h1>Fatura</h1>
                    <p>Subscrição da plataforma de gestão de leituras</p>
                </td>
                <td class="number">
                    <strong><?= Html::encode($model->getNumeroFatura()) ?></strong><br>
                    Emitida em <?= Yii::$app->formatter->asDate($model->data_emissao) ?><br>
                    Vencimento <?= Yii::$app->formatter->asDate($model->data_vencimento) ?>
                </td>
            </tr>
        </table>
    </div>

    <table class="parties">
        <tr>
            <td>
                <div class="label">Entidade emissora</div>
                <h2><?= Html::encode($issuer['name']) ?></h2>
                <p>NIF: <?= Html::encode($issuer['taxId']) ?></p>
                <p><?= nl2br(Html::encode($issuer['address'])) ?></p>
                <?php if (!empty($issuer['email'])): ?>
                    <p><?= Html::encode($issuer['email']) ?></p>
                <?php endif; ?>
            </td>
            <td>
                <div class="label">Cliente</div>
                <h2><?= Html::encode($client->nome_empresa) ?></h2>
                <p>NIF: <?= Html::encode($client->nif) ?></p>
                <p><?= nl2br(Html::encode($client->morada_fiscal)) ?></p>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr><th>Descrição</th><th>Período faturado</th><th>Periodicidade</th><th class="amount">Valor</th></tr>
        </thead>
        <tbody>
            <tr>
                <td><?= Html::encode('Subscrição do plano ' . $planName) ?></td>
                <td><?= Html::encode($period) ?></td>
                <td><?= Html::encode($billingFrequency) ?></td>
                <td class="amount"><?= Yii::$app->formatter->asCurrency($model->valor, 'EUR') ?></td>
            </tr>
        </tbody>
    </table>

    <table class="totals">
        <tr><td class="label">Total</td></tr>
        <tr><td class="grand-total"><?= Yii::$app->formatter->asCurrency($model->valor, 'EUR') ?></td></tr>
    </table>

    <div class="details">
        <p><strong>Estado do pagamento:</strong> <?= Html::encode($paymentState) ?></p>
        <?php if ($model->data_pagamento): ?>
            <p><strong>Data do pagamento:</strong> <?= Yii::$app->formatter->asDate($model->data_pagamento) ?></p>
        <?php endif; ?>
    </div>

    <div class="notice">
        Esta fatura diz respeito exclusivamente à subscrição da plataforma. O consumo de água não está incluído e é faturado pela respetiva empresa de abastecimento.
    </div>
    <div class="footer">Documento gerado eletronicamente · <?= Html::encode($model->getNumeroFatura()) ?></div>
</body>
</html>

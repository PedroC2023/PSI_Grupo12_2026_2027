<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Subscricao $model */
/** @var array<int|string, string> $companyOptions */
/** @var array<int|string, string> $planOptions */
/** @var int[] $selectedCounterIds */
/** @var common\models\Contador[] $counters */
/** @var bool $isNew */
/** @var bool $invoiceIssuerConfigured */
$this->title = $isNew ? 'Nova subscrição' : 'Editar subscrição';
$this->params['breadcrumbs'][] = ['label' => 'Subscrições e faturação', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="subscription-page">
    <div class="backend-page-intro">
        <div>
            <p>GESTÃO COMERCIAL</p>
            <h2><?= Html::encode($this->title) ?></h2>
            <span>O preço e o limite de contadores ficam guardados no contrato.</span>
        </div>
    </div>
    <?php if (!$invoiceIssuerConfigured): ?>
        <div class="alert alert-warning" role="alert">
            Para emitir automaticamente a fatura PDF, configure os dados reais da entidade emissora em <code>common/config/params-local.php</code>.
        </div>
    <?php endif; ?>
    <?= $this->render('_form', [
        'model' => $model,
        'companyOptions' => $companyOptions,
        'planOptions' => $planOptions,
        'selectedCounterIds' => $selectedCounterIds,
        'counters' => $counters,
        'isNew' => $isNew,
        'invoiceIssuerConfigured' => $invoiceIssuerConfigured,
    ]) ?>
</div>

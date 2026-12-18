<?php

use common\models\Contador;
use common\models\Empresa;
use common\models\FaturaSubscricao;
use common\models\Plano;
use common\models\Subscricao;
use yii\grid\GridView;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var Empresa $company */
/** @var Subscricao|null $subscription */
/** @var Plano[] $plans */
/** @var Contador[] $counters */
/** @var int[] $selectedCounterIds */
/** @var yii\data\ActiveDataProvider $invoiceProvider */
/** @var string $today */
/** @var bool $billingIssuerConfigured */
/** @var string|null $renewalPeriodStart */
/** @var bool $hasLegacyInvoices */

$this->title = 'A minha subscrição';
$this->params['breadcrumbs'][] = $this->title;
$subscriptionStates = [
    Subscricao::ESTADO_ATIVA => 'Ativa',
    Subscricao::ESTADO_PENDENTE => 'Pendente',
    Subscricao::ESTADO_SUSPENSA => 'Suspensa',
    Subscricao::ESTADO_CANCELADA => 'Cancelada',
    Subscricao::ESTADO_EXPIRADA => 'Expirada',
];
$paymentStates = [
    FaturaSubscricao::ESTADO_PAGAMENTO_PENDENTE => 'Pendente',
    FaturaSubscricao::ESTADO_PAGAMENTO_PAGA => 'Paga',
    FaturaSubscricao::ESTADO_PAGAMENTO_ATRASADA => 'Atrasada',
    FaturaSubscricao::ESTADO_PAGAMENTO_CANCELADA => 'Cancelada',
];
$usedCounters = count($selectedCounterIds);
$counterLimit = $subscription === null ? 0 : (int) $subscription->num_contadores_acordado;
$availableCounters = max(0, $counterLimit - $usedCounters);
$usagePercent = $counterLimit > 0 ? min(100, (int) round($usedCounters * 100 / $counterLimit)) : 0;
$canRenew = $subscription !== null
    && $subscription->estado === Subscricao::ESTADO_ATIVA
    && !$hasLegacyInvoices
    && $renewalPeriodStart !== null
    && $renewalPeriodStart <= $today;
$canEditPlan = $subscription !== null && $subscription->estado === Subscricao::ESTADO_ATIVA;
$selectedPlanId = $subscription === null
    ? ($plans === [] ? null : (int) $plans[0]->id)
    : (int) $subscription->plano_id;
?>
<div class="client-subscription-page">
    <header class="client-subscription-hero">
        <div>
            <p class="client-subscription-eyebrow">ÁREA DE CLIENTE</p>
            <h1>A minha subscrição</h1>
            <p>Consulte os seus planos, contadores e faturas da plataforma.</p>
        </div>
        <div class="client-subscription-hero-icon" aria-hidden="true"><i class="fas fa-file-invoice-dollar"></i></div>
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
        As faturas abaixo dizem respeito apenas à subscrição da plataforma. O consumo de água é faturado pela empresa de abastecimento.
    </div>

    <?php if (!$billingIssuerConfigured): ?>
        <div class="alert alert-warning" role="alert">
            A compra e a emissão de faturas PDF estão temporariamente indisponíveis enquanto a entidade emissora não estiver configurada.
        </div>
    <?php endif; ?>

    <?php if ($subscription !== null): ?>
        <section class="client-subscription-current card">
            <div class="client-subscription-current-heading">
                <div>
                    <p class="client-subscription-eyebrow">CONTRATO ATUAL</p>
                    <h2><?= Html::encode($subscription->plano->nome) ?></h2>
                    <span class="client-subscription-state client-subscription-state--<?= Html::encode($subscription->estado) ?>">
                        <?= Html::encode($subscriptionStates[$subscription->estado] ?? $subscription->estado) ?>
                    </span>
                </div>
                <div class="client-subscription-price">
                    <strong><?= Yii::$app->formatter->asCurrency($subscription->getPrecoMensal(), 'EUR') ?></strong>
                    <span>equivalente mensal</span>
                </div>
            </div>

            <dl class="client-subscription-details">
                <div><dt>Valor faturado</dt><dd><?= Yii::$app->formatter->asCurrency($subscription->preco_acordado, 'EUR') ?> / <?= Html::encode($subscription->periodicidade_acordada) ?></dd></div>
                <div><dt>Início</dt><dd><?= Yii::$app->formatter->asDate($subscription->data_inicio) ?></dd></div>
                <div><dt>Contadores em utilização</dt><dd><?= $usedCounters ?> de <?= $counterLimit ?></dd></div>
                <div><dt>Contadores disponíveis</dt><dd><?= $availableCounters ?></dd></div>
                <?php if ($subscription->data_fim !== null): ?>
                    <div><dt>Fim</dt><dd><?= Yii::$app->formatter->asDate($subscription->data_fim) ?></dd></div>
                <?php endif; ?>
            </dl>

            <div class="client-meter-usage" role="progressbar"
                aria-label="Utilização de contadores"
                aria-valuenow="<?= $usagePercent ?>"
                aria-valuemin="0" aria-valuemax="100">
                <div style="width: <?= $usagePercent ?>%"></div>
            </div>

            <?php if ($canRenew): ?>
                <div class="client-renewal-action">
                    <span>O próximo período começa em <?= Yii::$app->formatter->asDate($renewalPeriodStart) ?>.</span>
                    <?= Html::beginForm(['renew'], 'post') ?>
                        <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->getCsrfToken()) ?>
                        <?= Html::submitButton('Emitir fatura da renovação', ['class' => 'btn btn-primary']) ?>
                    <?= Html::endForm() ?>
                </div>
            <?php elseif ($hasLegacyInvoices): ?>
                <p class="client-renewal-note">Há faturas históricas sem período registado. Contacte o apoio ao cliente para confirmar os dados antes da renovação.</p>
            <?php elseif ($renewalPeriodStart !== null): ?>
                <p class="client-renewal-note">Próxima faturação a partir de <?= Yii::$app->formatter->asDate($renewalPeriodStart) ?>.</p>
            <?php endif; ?>
        </section>
    <?php else: ?>
        <section class="client-subscription-empty card">
            <i class="fas fa-file-contract" aria-hidden="true"></i>
            <div>
                <h2>Ainda não tem uma subscrição</h2>
                <p>Compare os planos disponíveis e escolha o que corresponde à utilização da sua empresa.</p>
            </div>
        </section>
    <?php endif; ?>

    <section class="client-subscription-section">
        <div class="client-section-heading">
            <div>
                <p class="client-subscription-eyebrow">PLANOS DISPONÍVEIS</p>
                <h2><?= $subscription === null ? 'Escolha o seu plano' : 'Comparar e alterar plano' ?></h2>
                <p>Os preços e limites apresentados são os definidos pela administração.</p>
            </div>
        </div>

        <?php if ($plans === []): ?>
            <div class="alert alert-info" role="status">Não existem planos disponíveis para subscrição neste momento.</div>
        <?php else: ?>
            <?php if ($subscription === null || $canEditPlan): ?>
                <?= Html::beginForm([$subscription === null ? 'buy' : 'change-plan'], 'post', ['class' => 'client-plan-form']) ?>
                    <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->getCsrfToken()) ?>
                    <div class="client-plan-grid">
                        <?php foreach ($plans as $index => $plan): ?>
                            <?php $isSelected = (int) $plan->id === $selectedPlanId || ($selectedPlanId === null && $index === 0); ?>
                            <label class="client-plan-option<?= $isSelected ? ' is-selected' : '' ?>">
                                <?= Html::radio('planId', $isSelected, [
                                    'value' => (int) $plan->id,
                                    'class' => 'client-plan-radio',
                                    'aria-label' => 'Selecionar plano ' . $plan->nome,
                                ]) ?>
                                <span class="client-plan-name"><?= Html::encode($plan->nome) ?></span>
                                <span class="client-plan-monthly"><?= Yii::$app->formatter->asCurrency($plan->getPrecoMensal(), 'EUR') ?><small> / mês</small></span>
                                <span class="client-plan-period-price"><?= Yii::$app->formatter->asCurrency($plan->preco, 'EUR') ?> por <?= Html::encode($plan->periodicidade === Plano::PERIODICIDADE_ANUAL ? 'ano' : 'mês') ?></span>
                                <span class="client-plan-limit"><?= (int) $plan->num_contadores_max ?> contadores</span>
                                <span class="client-plan-limit"><?= (int) $plan->num_leituras_max_ano ?> leituras / ano</span>
                                <?php if ($plan->descricao): ?>
                                    <span class="client-plan-description"><?= Html::encode($plan->descricao) ?></span>
                                <?php endif; ?>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <fieldset class="client-counter-picker">
                        <legend>Contadores a associar <span>(selecione até ao limite do plano)</span></legend>
                        <p class="small">
                            <?= Html::a('Gerir zonas', ['zona/index']) ?> ·
                            <?= Html::a('Gerir contadores', ['contador/index']) ?>
                        </p>
                        <?php if ($counters === []): ?>
                            <p>
                                A sua empresa ainda não tem contadores registados.
                                <?= Html::a('Criar zonas', ['zona/index']) ?> e depois
                                <?= Html::a('registar contadores', ['contador/index']) ?>.
                            </p>
                        <?php else: ?>
                            <div class="client-counter-grid">
                                <?php foreach ($counters as $counter): ?>
                                    <?php $counterId = (int) $counter->id; ?>
                                    <label class="client-counter-option">
                                        <?= Html::checkbox('counterIds[]', in_array($counterId, $selectedCounterIds, true), [
                                            'value' => $counterId,
                                            'class' => 'form-check-input',
                                        ]) ?>
                                        <span><strong><?= Html::encode($counter->numero_serie) ?></strong><small><?= Html::encode($counter->localizacao_na_zona) ?></small></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </fieldset>

                    <?php if ($subscription === null): ?>
                        <?= Html::submitButton('Comprar subscrição', [
                            'class' => 'btn btn-primary client-subscription-submit',
                            'disabled' => !$billingIssuerConfigured,
                        ]) ?>
                    <?php else: ?>
                        <div class="client-plan-change-note">
                            A alteração é imediata, sem pró-rata. O novo preço será aplicado à próxima fatura completa; as faturas existentes não são alteradas.
                        </div>
                        <?= Html::submitButton('Guardar alteração de plano', ['class' => 'btn btn-primary client-subscription-submit']) ?>
                    <?php endif; ?>
                <?= Html::endForm() ?>
            <?php else: ?>
                <div class="alert alert-info" role="status">A alteração de plano fica disponível quando a subscrição estiver ativa.</div>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <section class="client-subscription-section client-invoice-history">
        <div class="client-section-heading">
            <div>
                <p class="client-subscription-eyebrow">DOCUMENTOS</p>
                <h2>Faturas e pagamentos</h2>
                <p>Histórico da faturação da subscrição da plataforma; não inclui o consumo de água.</p>
            </div>
        </div>

        <?= GridView::widget([
            'dataProvider' => $invoiceProvider,
            'tableOptions' => ['class' => 'table table-hover align-middle client-invoice-table'],
            'summary' => '',
            'emptyText' => 'Ainda não existem faturas associadas à sua subscrição.',
            'columns' => [
                [
                    'label' => 'Fatura',
                    'format' => 'raw',
                    'value' => static fn(FaturaSubscricao $model): string => Html::a(
                        Html::encode($model->getNumeroFatura()),
                        ['invoice', 'id' => $model->id],
                        ['class' => 'client-invoice-link']
                    ),
                ],
                ['label' => 'Plano', 'value' => static fn(FaturaSubscricao $model): string => $model->plano_nome ?? 'Não registado (fatura histórica)'],
                [
                    'label' => 'Período',
                    'value' => static fn(FaturaSubscricao $model): string => $model->periodo_inicio && $model->periodo_fim
                        ? Yii::$app->formatter->asDate($model->periodo_inicio) . ' – ' . Yii::$app->formatter->asDate($model->periodo_fim)
                        : 'Não disponível',
                ],
                ['label' => 'Valor', 'value' => static fn(FaturaSubscricao $model): string => Yii::$app->formatter->asCurrency($model->valor, 'EUR')],
                ['label' => 'Emissão', 'value' => static fn(FaturaSubscricao $model): string => Yii::$app->formatter->asDate($model->data_emissao)],
                [
                    'label' => 'Pagamento',
                    'format' => 'raw',
                    'value' => static function (FaturaSubscricao $model) use ($paymentStates, $today): string {
                        $state = $model->estado_pagamento;
                        if ($state === FaturaSubscricao::ESTADO_PAGAMENTO_PENDENTE && $model->data_vencimento < $today) {
                            $state = FaturaSubscricao::ESTADO_PAGAMENTO_ATRASADA;
                        }
                        return Html::tag('span', Html::encode($paymentStates[$state] ?? $state), [
                            'class' => 'client-payment-state client-payment-state--' . $state,
                        ]);
                    },
                ],
                [
                    'label' => 'PDF',
                    'format' => 'raw',
                    'value' => static fn(FaturaSubscricao $model): string => Html::a(
                        'Descarregar',
                        ['download-invoice-pdf', 'id' => $model->id],
                        ['class' => 'btn btn-sm btn-outline-primary']
                    ),
                ],
            ],
        ]) ?>
    </section>
</div>

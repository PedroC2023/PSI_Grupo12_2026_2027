<?php

use common\models\FaturaSubscricao;
use common\models\Subscricao;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;


/** @var yii\web\View $this */
/** @var backend\models\SubscriptionSearch $subscriptionSearch */
/** @var backend\models\InvoiceSearch $invoiceSearch */
/** @var yii\data\ActiveDataProvider $subscriptionProvider */
/** @var yii\data\ActiveDataProvider $invoiceProvider */
/** @var int $activeCount */
/** @var float $monthlyRevenue */
/** @var int $pendingPaymentCount */
/** @var bool $invoiceIssuerConfigured */
/** @var string $today */
$this->title = 'Subscrições e faturação';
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
?>
<div class="subscription-page">
    <div class="backend-page-intro">
        <div>
            <p>GESTÃO COMERCIAL</p>
            <h2>Subscrições e faturação</h2>
            <span>Planos da plataforma de leituras. A faturação do consumo de água é da responsabilidade da empresa fornecedora.</span>
        </div>
        <div class="backend-page-actions">
            <?= Html::a('<i class="fas fa-layer-group mr-2" aria-hidden="true"></i>Planos', ['plans'], [
                'class' => 'btn dashboard-secondary-button',
                'encode' => false,
            ]) ?>
            <?= Html::a('<i class="fas fa-plus mr-2" aria-hidden="true"></i>Nova subscrição', ['create'], [
                'class' => 'btn dashboard-primary-button',
                'encode' => false,
            ]) ?>
        </div>
    </div>

    <?php foreach (['success', 'error'] as $type): ?>
        <?php if ($message = Yii::$app->session->getFlash($type)): ?>
            <div class="alert alert-<?= $type === 'error' ? 'danger' : 'success' ?>" role="alert">
                <?= Html::encode($message) ?>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>

    <?php if (!$invoiceIssuerConfigured): ?>
        <div class="alert alert-warning" role="alert">
            Configure o nome, NIF e morada reais da entidade emissora em <code>common/config/params-local.php</code> (parâmetro <code>billingIssuer</code>) para gerar PDFs de fatura.
        </div>
    <?php endif; ?>

    <section class="subscription-summary" aria-label="Resumo de faturação de subscrições">
        <article class="subscription-summary-card">
            <span>Subscrições ativas</span>
            <strong><?= Yii::$app->formatter->asInteger($activeCount) ?></strong>
            <i class="fas fa-file-contract" aria-hidden="true"></i>
        </article>
        <article class="subscription-summary-card">
            <span>Receita mensal contratada</span>
            <strong><?= Yii::$app->formatter->asCurrency($monthlyRevenue, 'EUR') ?></strong>
            <i class="fas fa-chart-line" aria-hidden="true"></i>
        </article>
        <article class="subscription-summary-card">
            <span>Pagamentos por regularizar</span>
            <strong><?= Yii::$app->formatter->asInteger($pendingPaymentCount) ?></strong>
            <i class="fas fa-clock" aria-hidden="true"></i>
        </article>
    </section>

    <section class="backend-page-card subscription-table-card">
        <div class="backend-card-heading">
            <div>
                <h3>Subscrições</h3>
                <p>Utilização de contadores face ao limite acordado.</p>
            </div>
            <i class="fas fa-file-contract" aria-hidden="true"></i>
        </div>

        <?= Html::beginForm(['index'], 'get', ['class' => 'subscription-filter-form']) ?>
            <?= Html::textInput($subscriptionSearch->formName() . '[cliente]', $subscriptionSearch->cliente, [
                'class' => 'form-control',
                'placeholder' => 'Pesquisar cliente',
                'aria-label' => 'Pesquisar cliente',
            ]) ?>
            <?= Html::textInput($subscriptionSearch->formName() . '[plano]', $subscriptionSearch->plano, [
                'class' => 'form-control',
                'placeholder' => 'Pesquisar plano',
                'aria-label' => 'Pesquisar plano',
            ]) ?>
            <?= Html::dropDownList(
                $subscriptionSearch->formName() . '[estado]',
                $subscriptionSearch->estado,
                ['' => 'Todos os estados'] + $subscriptionStates,
                ['class' => 'form-control', 'aria-label' => 'Filtrar por estado']
            ) ?>
            <?= Html::submitButton('Filtrar', ['class' => 'btn dashboard-primary-button']) ?>
            <?= Html::a('Limpar', ['index'], ['class' => 'btn dashboard-secondary-button']) ?>
        <?= Html::endForm() ?>

        <?= GridView::widget([
            'dataProvider' => $subscriptionProvider,
            'tableOptions' => ['class' => 'table table-hover backend-users-table subscription-table'],
            'summary' => '',
            'emptyText' => 'Ainda não existem subscrições registadas.',
            'columns' => [
                [
                    'attribute' => 'id',
                    'label' => 'N.º',
                    'value' => static fn(Subscricao $model): string => 'SUB-' . str_pad((string) $model->id, 5, '0', STR_PAD_LEFT),
                ],
                ['label' => 'Cliente', 'value' => static fn(Subscricao $model): string => $model->empresa->nome_empresa],
                [
                    'label' => 'Plano',
                    'value' => static fn(Subscricao $model): string => $model->plano->nome,
                ],
                [
                    'label' => 'Contadores',
                    'format' => 'raw',
                    'value' => static function (Subscricao $model): string {
                        $used = count($model->contadors);
                        $limit = (int) $model->num_contadores_acordado;
                        $percent = $limit > 0 ? min(100, (int) round($used * 100 / $limit)) : 0;
                        return '<div class="meter-usage"><strong>' . $used . ' / ' . $limit . '</strong>'
                            . '<div class="progress" role="progressbar" aria-valuenow="' . $percent . '" aria-valuemin="0" aria-valuemax="100">'
                            . '<div class="progress-bar" style="width:' . $percent . '%"></div></div></div>';
                    },
                ],
                [
                    'label' => 'Valor mensal',
                    'value' => static fn(Subscricao $model): string => Yii::$app->formatter->asCurrency($model->getPrecoMensal(), 'EUR'),
                ],
                [
                    'attribute' => 'estado',
                    'label' => 'Estado',
                    'format' => 'raw',
                    'value' => static function (Subscricao $model) use ($subscriptionStates): string {
                        $class = 'subscription-state--' . $model->estado;
                        return Html::tag('span', Html::encode($subscriptionStates[$model->estado] ?? $model->estado), [
                            'class' => 'subscription-state ' . $class,
                        ]);
                    },
                ],
                [
                    'label' => 'Início',
                    'attribute' => 'data_inicio',
                    'format' => ['date', 'php:d/m/Y'],
                ],
                [
                    'class' => 'yii\grid\ActionColumn',
                    'header' => 'Ações',
                    'template' => '{view} {update} {cancel}',
                    'urlCreator' => static function (string $action, Subscricao $model): string {
                        return Url::toRoute([$action, 'id' => $model->id]);
                    },
                    'buttons' => [
                        'view' => static fn(string $url): string => Html::a('Ver', $url, ['class' => 'btn btn-sm user-action-button']),
                        'update' => static fn(string $url): string => Html::a('Editar', $url, ['class' => 'btn btn-sm user-action-button']),
                        'cancel' => static function (string $url, Subscricao $model): string {
                            if (in_array($model->estado, [Subscricao::ESTADO_CANCELADA, Subscricao::ESTADO_EXPIRADA], true)) {
                                return '';
                            }
                            return Html::a('Cancelar', $url, [
                                'class' => 'btn btn-sm user-action-button user-action-button--danger',
                                'data' => ['method' => 'post', 'confirm' => 'Cancelar esta subscrição? O histórico será preservado.'],
                            ]);
                        },
                    ],
                    'visibleButtons' => ['cancel' => static fn(Subscricao $model): bool => !in_array($model->estado, [Subscricao::ESTADO_CANCELADA, Subscricao::ESTADO_EXPIRADA], true)],
                ],
            ],
        ]) ?>
    </section>

    <section class="backend-page-card subscription-table-card">
        <div class="backend-card-heading">
            <div>
                <h3>Faturação de subscrições</h3>
                <p>Não inclui nem calcula o consumo ou o tarifário de água.</p>
            </div>
            <i class="fas fa-receipt" aria-hidden="true"></i>
        </div>

        <?= Html::beginForm(['index'], 'get', ['class' => 'subscription-filter-form']) ?>
            <?= Html::textInput($invoiceSearch->formName() . '[cliente]', $invoiceSearch->cliente, [
                'class' => 'form-control',
                'placeholder' => 'Pesquisar cliente',
                'aria-label' => 'Pesquisar cliente nas faturas',
            ]) ?>
            <?= Html::dropDownList(
                $invoiceSearch->formName() . '[estado_pagamento]',
                $invoiceSearch->estado_pagamento,
                ['' => 'Todos os pagamentos'] + $paymentStates,
                ['class' => 'form-control', 'aria-label' => 'Filtrar estado do pagamento']
            ) ?>
            <?= Html::submitButton('Filtrar', ['class' => 'btn dashboard-primary-button']) ?>
            <?= Html::a('Limpar', ['index'], ['class' => 'btn dashboard-secondary-button']) ?>
        <?= Html::endForm() ?>

        <?= GridView::widget([
            'dataProvider' => $invoiceProvider,
            'tableOptions' => ['class' => 'table table-hover backend-users-table subscription-table'],
            'summary' => '',
            'emptyText' => 'Ainda não existem faturas de subscrição.',
            'columns' => [
                [
                    'label' => 'Fatura',
                    'format' => 'raw',
                    'value' => static fn(FaturaSubscricao $model): string => Html::a($model->getNumeroFatura(), ['view-invoice', 'id' => $model->id]),
                ],
                ['label' => 'Cliente', 'value' => static fn(FaturaSubscricao $model): string => $model->subscricao->empresa->nome_empresa],
                ['label' => 'Plano', 'value' => static fn(FaturaSubscricao $model): string => $model->plano_nome ?? 'Não registado (fatura histórica)'],
                [
                    'label' => 'Período faturado',
                    'value' => static fn(FaturaSubscricao $model): string => $model->periodo_inicio && $model->periodo_fim
                        ? Yii::$app->formatter->asDate($model->periodo_inicio) . ' – ' . Yii::$app->formatter->asDate($model->periodo_fim)
                        : '—',
                ],
                ['label' => 'Valor', 'value' => static fn(FaturaSubscricao $model): string => Yii::$app->formatter->asCurrency($model->valor, 'EUR')],
                ['attribute' => 'data_emissao', 'label' => 'Emissão', 'format' => ['date', 'php:d/m/Y']],
                [
                    'label' => 'Pagamento',
                    'format' => 'raw',
                    'value' => static function (FaturaSubscricao $model) use ($paymentStates, $today): string {
                        $state = $model->estado_pagamento;
                        if ($state === FaturaSubscricao::ESTADO_PAGAMENTO_PENDENTE && $model->data_vencimento < $today) {
                            $state = FaturaSubscricao::ESTADO_PAGAMENTO_ATRASADA;
                        }
                        return Html::tag('span', Html::encode($paymentStates[$state] ?? $state), [
                            'class' => 'subscription-state subscription-state--' . $state,
                        ]);
                    },
                ],
            ],
        ]) ?>
    </section>
</div>

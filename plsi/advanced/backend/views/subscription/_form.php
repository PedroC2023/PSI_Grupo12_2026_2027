<?php

use common\models\Subscricao;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var Subscricao $model */
/** @var array<int|string, string> $companyOptions */
/** @var array<int|string, string> $planOptions */
/** @var common\models\Contador[] $counters */
/** @var int[] $selectedCounterIds */
/** @var bool $isNew */
$planLabels = $planOptions;
$counterOptions = [];
foreach ($counters as $counter) {
    $counterOptions[$counter->id] = $counter->numero_serie . ' — ' . $counter->localizacao_na_zona;
}
$stateLabels = [
    Subscricao::ESTADO_ATIVA => 'Ativa',
    Subscricao::ESTADO_PENDENTE => 'Pendente',
    Subscricao::ESTADO_SUSPENSA => 'Suspensa',
    Subscricao::ESTADO_CANCELADA => 'Cancelada',
    Subscricao::ESTADO_EXPIRADA => 'Expirada',
];
?>
<div class="backend-page-card subscription-form-card">
    <?php $form = ActiveForm::begin(); ?>

    <?php if ($isNew): ?>
        <?= $form->field($model, 'empresa_id')->dropDownList($companyOptions, [
            'prompt' => 'Selecione um cliente',
            'id' => 'subscription-company',
        ]) ?>
    <?php else: ?>
        <div class="form-group field-subscription-company">
            <label class="control-label">Cliente</label>
            <div class="form-control-plaintext"><?= Html::encode($model->empresa->nome_empresa) ?></div>
            <?= Html::activeHiddenInput($model, 'empresa_id') ?>
        </div>
    <?php endif; ?>

    <?= $form->field($model, 'plano_id')->dropDownList($planLabels, [
        'prompt' => 'Selecione um plano',
        'id' => 'subscription-plan',
    ]) ?>

    <div class="subscription-plan-note">
        <i class="fas fa-info-circle" aria-hidden="true"></i>
        O preço e o limite ficam registados como condições contratadas. Alterações futuras ao plano não alteram esta subscrição.
    </div>

    <div class="subscription-meter-picker">
        <div class="subscription-meter-picker-heading">
            <div>
                <label class="control-label" for="subscription-counters">Contadores associados</label>
                <p>Selecione apenas contadores pertencentes ao cliente.</p>
            </div>
            <span id="subscription-counter-count">Selecione um plano para ver o limite.</span>
        </div>
        <div id="subscription-counters" class="subscription-counter-options">
            <?php if ($counterOptions === []): ?>
                <p class="subscription-empty-counters">Selecione primeiro um cliente para carregar os seus contadores.</p>
            <?php else: ?>
                <?= Html::checkboxList(
                    'contadorIds',
                    array_map('strval', $selectedCounterIds),
                    $counterOptions,
                    [
                        'separator' => '',
                        'item' => static function (int $index, string $label, string $name, bool $checked, string $value): string {
                            return Html::tag(
                                'label',
                                Html::checkbox($name, $checked, ['value' => $value, 'class' => 'form-check-input'])
                                    . Html::tag('span', Html::encode($label), ['class' => 'subscription-counter-label']),
                                ['class' => 'subscription-counter-option']
                            );
                        },
                    ]
                ) ?>
            <?php endif; ?>
        </div>
        <?= Html::error($model, 'plano_id', ['class' => 'invalid-feedback d-block']) ?>
        <?= Html::error($model, 'empresa_id', ['class' => 'invalid-feedback d-block']) ?>
    </div>

    <div class="row">
        <div class="col-md-4"><?= $form->field($model, 'estado')->dropDownList($stateLabels) ?></div>
        <div class="col-md-4"><?= $form->field($model, 'data_inicio')->input('date') ?></div>
        <div class="col-md-4"><?= $form->field($model, 'data_fim')->input('date') ?></div>
    </div>

    <div class="subscription-form-actions">
        <?= Html::submitButton($isNew ? 'Criar subscrição' : 'Guardar alterações', ['class' => 'btn dashboard-primary-button']) ?>
        <?= Html::a('Voltar', $isNew ? ['index'] : ['view', 'id' => $model->id], ['class' => 'btn dashboard-secondary-button']) ?>
    </div>

    <?php ActiveForm::end(); ?>
</div>
<?php
$counterUrl = Url::to(['counter-options']);
$counterUrlJson = json_encode($counterUrl, JSON_THROW_ON_ERROR);
$this->registerJs(<<<JS
(function () {
    const company = document.getElementById('subscription-company');
    const plan = document.getElementById('subscription-plan');
    const list = document.getElementById('subscription-counters');
    const count = document.getElementById('subscription-counter-count');
    if (!list || !count) return;

    function updateCount() {
        const selected = list.querySelectorAll('input[type="checkbox"]:checked').length;
        const option = plan && plan.selectedIndex >= 0 ? plan.options[plan.selectedIndex] : null;
        const limitMatch = option ? option.text.match(/\((\d+) cont\.\)$/) : null;
        if (!limitMatch) {
            count.textContent = selected + ' selecionados';
            return;
        }
        const limit = Number(limitMatch[1]);
        count.textContent = selected + ' / ' + limit + ' contadores';
        list.querySelectorAll('input[type="checkbox"]').forEach(function (checkbox) {
            checkbox.disabled = !checkbox.checked && selected >= limit;
        });
    }

    function renderCounters(items, selected) {
        list.replaceChildren();
        if (!items.length) {
            const empty = document.createElement('p');
            empty.className = 'subscription-empty-counters';
            empty.textContent = 'Este cliente ainda não tem contadores registados.';
            list.appendChild(empty);
            updateCount();
            return;
        }
        items.forEach(function (item) {
            const label = document.createElement('label');
            label.className = 'subscription-counter-option';
            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.name = 'contadorIds[]';
            checkbox.value = item.id;
            checkbox.checked = selected.includes(Number(item.id));
            checkbox.className = 'form-check-input';
            checkbox.addEventListener('change', updateCount);
            const text = document.createElement('span');
            text.className = 'subscription-counter-label';
            text.textContent = item.label;
            label.append(checkbox, text);
            list.appendChild(label);
        });
        updateCount();
    }

    list.addEventListener('change', updateCount);
    if (plan) plan.addEventListener('change', updateCount);
    if (company) {
        company.addEventListener('change', function () {
            if (!company.value) {
                renderCounters([], []);
                return;
            }
            const url = new URL({$counterUrlJson}, window.location.origin);
            url.searchParams.set('empresa_id', company.value);
            fetch(url, {headers: {'X-Requested-With': 'XMLHttpRequest'}})
                .then(function (response) {
                    if (!response.ok) throw new Error('Não foi possível carregar os contadores.');
                    return response.json();
                })
                .then(function (items) { renderCounters(items, []); })
                .catch(function () {
                    list.textContent = 'Erro ao carregar contadores. Atualize a página e tente novamente.';
                    updateCount();
                });
        });
    }
    updateCount();
})();
JS);
?>

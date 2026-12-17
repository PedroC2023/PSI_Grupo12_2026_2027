<?php

use common\models\Plano;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var Plano $model */
/** @var bool $isNew */
$this->title = $isNew ? 'Criar plano' : 'Editar plano';
$this->params['breadcrumbs'][] = ['label' => 'Subscrições e faturação', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => 'Planos', 'url' => ['plans']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="subscription-page">
    <div class="backend-page-intro">
        <div>
            <p>CONFIGURAÇÃO</p>
            <h2><?= Html::encode($this->title) ?></h2>
            <span>O preço e o limite passam a aplicar-se a novas subscrições.</span>
        </div>
    </div>
    <section class="backend-page-card subscription-form-card">
        <?php $form = ActiveForm::begin(); ?>
            <?= $form->field($model, 'nome')->textInput(['maxlength' => true]) ?>
            <div class="row">
                <div class="col-md-6"><?= $form->field($model, 'num_contadores_max')->input('number', ['min' => 1]) ?></div>
                <div class="col-md-6"><?= $form->field($model, 'num_leituras_max_ano')->input('number', ['min' => 1]) ?></div>
            </div>
            <div class="row">
                <div class="col-md-6"><?= $form->field($model, 'preco')->input('number', ['min' => 0, 'step' => '0.01']) ?></div>
                <div class="col-md-6"><?= $form->field($model, 'periodicidade')->dropDownList([
                    Plano::PERIODICIDADE_MENSAL => 'Mensal',
                    Plano::PERIODICIDADE_ANUAL => 'Anual',
                ]) ?></div>
            </div>
            <?= $form->field($model, 'descricao')->textInput(['maxlength' => true]) ?>
            <div class="subscription-plan-note">
                <i class="fas fa-info-circle" aria-hidden="true"></i>
                A faturação desta aplicação refere-se apenas à subscrição e nunca ao consumo de água.
            </div>
            <div class="subscription-form-actions">
                <?= Html::submitButton($isNew ? 'Criar plano' : 'Guardar alterações', ['class' => 'btn dashboard-primary-button']) ?>
                <?= Html::a('Cancelar', ['plans'], ['class' => 'btn dashboard-secondary-button']) ?>
            </div>
        <?php ActiveForm::end(); ?>
    </section>
</div>

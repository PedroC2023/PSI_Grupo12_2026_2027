<?php

use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;

/** @var yii\web\View $this */
/** @var \common\models\Empresa $model */

$this->title = 'Conta de cliente';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="client-subscription-page">
    <header class="client-subscription-hero">
        <div>
            <p class="client-subscription-eyebrow">ÁREA DE CLIENTE</p>
            <h1>Associe a sua conta à empresa</h1>
            <p>Não foi encontrado um perfil de empresa associado a esta conta.</p>
        </div>
        <div class="client-subscription-hero-icon" aria-hidden="true"><i class="fas fa-building"></i></div>
    </header>
    <section class="client-subscription-empty card">
        <i class="fas fa-user-shield" aria-hidden="true"></i>
        <div>
            <h2>Registe os dados da sua empresa</h2>
            <p>O registo de acesso e a empresa são dados separados. Preencha os dados abaixo para criar o perfil empresarial associado apenas à sua conta e continuar para as subscrições.</p>

            <?php $form = ActiveForm::begin(['action' => ['create-company'], 'method' => 'post']); ?>
            <?= $form->field($model, 'nome_empresa')->textInput(['maxlength' => true])->label('Nome da empresa') ?>
            <?= $form->field($model, 'nif')->textInput(['maxlength' => true])->label('NIF') ?>
            <?= $form->field($model, 'morada_fiscal')->textInput(['maxlength' => true])->label('Morada fiscal') ?>
            <div class="d-flex flex-wrap gap-2">
                <?= Html::submitButton('Guardar dados da empresa', ['class' => 'btn btn-primary']) ?>
                <?= Html::a('Voltar ao início', ['/site/index'], ['class' => 'btn btn-outline-primary']) ?>
            </div>
            <?php ActiveForm::end(); ?>
        </div>
    </section>
</div>

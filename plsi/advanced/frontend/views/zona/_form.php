<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\Zona $model */
?>
<div class="zona-form">
    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'nome')->textInput(['maxlength' => true])->label('Nome da zona') ?>

    <?= $form->field($model, 'morada')->textInput(['maxlength' => true])->label('Morada') ?>

    <div class="row">
        <div class="col-md-4">
            <?= $form->field($model, 'codigo_postal')->textInput(['maxlength' => true, 'placeholder' => '0000-000'])->label('Código postal') ?>
        </div>
        <div class="col-md-8">
            <?= $form->field($model, 'localidade')->textInput(['maxlength' => true])->label('Localidade') ?>
        </div>
    </div>

    <?= $form->field($model, 'num_leituras_ano')->input('number', ['min' => 0])->label('Leituras por ano') ?>

    <div class="form-group">
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-success']) ?>
        <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>
</div>
<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\Contador $model */
/** @var array<int, string> $zones */
?>
<div class="contador-form">
    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'zona_id')->dropDownList($zones, ['prompt' => 'Selecione a zona'])->label('Zona') ?>

    <?= $form->field($model, 'numero_serie')->textInput(['maxlength' => true])->label('Número de série') ?>

    <?= $form->field($model, 'localizacao_na_zona')->textInput(['maxlength' => true])->label('Localização na zona') ?>

    <div class="form-group">
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-success']) ?>
        <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>
</div>
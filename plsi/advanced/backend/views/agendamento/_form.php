<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var backend\models\AgendamentoForm $model */
/** @var array<int, string> $atribuicoes */
?>
<div class="agendamento-form">
    <?php if ($atribuicoes === []): ?>
        <div class="alert alert-warning" role="alert">
            Ainda não há moderadores atribuídos a contadores. <?= Html::a('Crie primeiro uma atribuição', ['atribuicao/create']) ?>.
        </div>
    <?php endif; ?>

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'atribuicao_id')->dropDownList($atribuicoes, ['prompt' => 'Selecione o contador e o moderador']) ?>

    <?= $form->field($model, 'data_leitura')->input('date', ['min' => date('Y-m-d')]) ?>

    <div class="form-group">
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-success']) ?>
        <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>
</div>
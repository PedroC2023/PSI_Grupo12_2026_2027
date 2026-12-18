<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var backend\models\AgendamentoForm $model */
/** @var array<int, string> $atribuicoes */

$this->title = 'Agendar leitura';
$this->params['breadcrumbs'][] = ['label' => 'Leituras agendadas', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="agendamento-create">
    <h1><?= Html::encode($this->title) ?></h1>
    <?= $this->render('_form', ['model' => $model, 'atribuicoes' => $atribuicoes]) ?>
</div>
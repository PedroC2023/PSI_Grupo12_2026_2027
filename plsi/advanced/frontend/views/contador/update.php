<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Contador $model */
/** @var array<int, string> $zones */

$this->title = 'Editar contador ' . $model->numero_serie;
$this->params['breadcrumbs'][] = ['label' => 'Os meus contadores', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="contador-update">
    <h1><?= Html::encode($this->title) ?></h1>
    <?= $this->render('_form', ['model' => $model, 'zones' => $zones]) ?>
</div>
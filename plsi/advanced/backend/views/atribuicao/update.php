<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var backend\models\AtribuicaoForm $model */
/** @var array<int, string> $contadores */
/** @var array<int, string> $moderadores */

$this->title = 'Editar atribuição';
$this->params['breadcrumbs'][] = ['label' => 'Atribuições de moderadores', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="atribuicao-update">
    <h1><?= Html::encode($this->title) ?></h1>
    <?= $this->render('_form', ['model' => $model, 'contadores' => $contadores, 'moderadores' => $moderadores]) ?>
</div>
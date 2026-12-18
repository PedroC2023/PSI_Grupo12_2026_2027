<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var backend\models\AtribuicaoForm $model */
/** @var array<int, string> $contadores */
/** @var array<int, string> $moderadores */

$this->title = 'Atribuir moderador a contador';
$this->params['breadcrumbs'][] = ['label' => 'Atribuições de moderadores', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="atribuicao-create">
    <h1><?= Html::encode($this->title) ?></h1>

    <?php if ($moderadores === []): ?>
        <div class="alert alert-warning" role="alert">
            Não existe nenhum utilizador ativo com o papel <code>moderador</code>. Atribua esse papel a um utilizador antes de continuar.
        </div>
    <?php endif; ?>

    <?= $this->render('_form', ['model' => $model, 'contadores' => $contadores, 'moderadores' => $moderadores]) ?>
</div>
<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\bootstrap5\ActiveForm $form */
/** @var \frontend\models\SignupForm $model */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$this->title = 'Criar conta';
$this->params['breadcrumbs'][] = $this->title;
$this->params['meta_description'] = 'Crie a sua conta Watertrack para aceder à área de cliente.';
$this->params['meta_keywords'] = 'Watertrack, criar conta, registo';
$htmlIcon = <<<HTML
{label}<div class="input-group"><span class="input-group-text" aria-hidden="true">%s</span>{input}</div>{error}{hint}
HTML;
$labelOptions = ['class' => 'form-label fw-semibold small'];
?>
<div class="site-signup d-flex align-items-center justify-content-center py-5">
    <div class="card border-0 overflow-hidden login-split-card">
        <div class="row g-0">

            <!-- Brand panel -->
            <div class="col-md-5 d-none d-md-flex login-brand-panel text-white">
                <div class="d-flex flex-column justify-content-between p-4 p-lg-5 w-100">
                    <h2 class="h3 text-white"><i class="fas fa-hand-holding-water text-primary me-2"></i>Watertrack</h2>
                    <div>
                        <h2 class="fw-bold mb-3 login-brand-title">
                            Crie a sua<br>conta
                        </h2>
                        <p class="opacity-75 mb-0 login-brand-text">
                            Registe-se para aceder à sua área de cliente.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Form panel -->
            <div class="col-md-7">
                <div class="p-4 p-lg-5">
                    <div class="text-center mb-4">
                        <div class="d-md-none mb-3"><span class="h4 text-primary"><i class="fas fa-hand-holding-water me-2"></i>Watertrack</span></div>
                        <h1 class="h3 fw-bold mb-1"><?= Html::encode($this->title) ?></h1>
                        <p class="text-body-secondary small">Crie o acesso e registe os dados da sua empresa.</p>
                    </div>

                    <?php $form = ActiveForm::begin(['id' => 'form-signup']); ?>

                    <div class="mb-3">
                        <?= $form->field($model, 'username', [
                            'options' => ['class' => 'mb-0'],
                            'template' => sprintf($htmlIcon, '&#128100;'),
                            'inputOptions' => [
                                'autofocus' => true,
                                'class' => 'form-control',
                                'placeholder' => 'Utilizador',
                            ],
                        ])->textInput()->label('Nome de utilizador', $labelOptions) ?>
                    </div>

                    <div class="mb-3">
                        <?= $form->field($model, 'email', [
                            'options' => ['class' => 'mb-0'],
                            'template' => sprintf($htmlIcon, '&#9993;'),
                            'inputOptions' => [
                                'class' => 'form-control',
                                'placeholder' => 'email@exemplo.pt',
                            ],
                        ])->textInput()->label('O seu e-mail', $labelOptions) ?>
                    </div>

                    <div class="mb-4">
                        <?= $form->field($model, 'password', [
                            'options' => ['class' => 'mb-0'],
                            'template' => sprintf($htmlIcon, '&#128274;'),
                            'inputOptions' => [
                                'class' => 'form-control',
                                'placeholder' => 'Palavra-passe',
                            ],
                        ])->passwordInput()->label('Palavra-passe', $labelOptions) ?>
                    </div>

                    <div class="border-top pt-4 mb-4">
                        <h2 class="h5 fw-bold">Dados da empresa cliente</h2>
                        <p class="text-body-secondary small">Estes dados associam a sua conta à empresa para gerir subscrições e faturas.</p>

                        <div class="mb-3">
                            <?= $form->field($model, 'nome_empresa', [
                                'options' => ['class' => 'mb-0'],
                                'template' => sprintf($htmlIcon, '&#127970;'),
                                'inputOptions' => [
                                    'class' => 'form-control',
                                    'placeholder' => 'Nome legal da empresa',
                                ],
                            ])->textInput(['maxlength' => true])->label('Nome da empresa', $labelOptions) ?>
                        </div>

                        <div class="mb-3">
                            <?= $form->field($model, 'nif', [
                                'options' => ['class' => 'mb-0'],
                                'template' => sprintf($htmlIcon, '&#35;'),
                                'inputOptions' => [
                                    'class' => 'form-control',
                                    'placeholder' => 'NIF',
                                ],
                            ])->textInput(['maxlength' => true])->label('NIF', $labelOptions) ?>
                        </div>

                        <div class="mb-3">
                            <?= $form->field($model, 'morada_fiscal', [
                                'options' => ['class' => 'mb-0'],
                                'template' => sprintf($htmlIcon, '&#127968;'),
                                'inputOptions' => [
                                    'class' => 'form-control',
                                    'placeholder' => 'Morada fiscal completa',
                                ],
                            ])->textInput(['maxlength' => true])->label('Morada fiscal', $labelOptions) ?>
                        </div>
                    </div>

                    <div class="d-grid">
                        <?= Html::submitButton(
                            'Registar',
                            [
                                'class' => 'btn login-btn btn-lg rounded-3 text-white',
                                'name' => 'signup-button',
                            ],
                        ) ?>
                    </div>

                    <?php ActiveForm::end(); ?>

                    <div class="text-body-secondary text-center mt-3 small">
                        Já tem conta? <?= Html::a('Iniciar sessão', ['site/login']) ?>
                    </div>

                </div>
            </div>

        </div>
    </div>
</div>

<?php

declare(strict_types=1);

namespace frontend\tests\Functional;

use common\models\User;
use frontend\tests\Support\FunctionalTester;

final class SignupCest
{
    protected string $formId = '#form-signup';
    public function _before(FunctionalTester $I): void
    {
        $I->amOnRoute('site/signup');
    }

    public function signupWithEmptyFields(FunctionalTester $I): void
    {
        $I->see('Criar conta', 'h1');
        $I->see('Crie o acesso e registe os dados da sua empresa.');
        $I->submitForm($this->formId, []);
        $I->seeValidationError('“Nome de utilizador” não pode ficar em branco.');
        $I->seeValidationError('“E-mail” não pode ficar em branco.');
        $I->seeValidationError('“Palavra-passe” não pode ficar em branco.');
        $I->seeValidationError('“Nome da empresa” não pode ficar em branco.');
        $I->seeValidationError('“NIF” não pode ficar em branco.');
        $I->seeValidationError('“Morada fiscal” não pode ficar em branco.');
    }

    public function signupWithWrongEmail(FunctionalTester $I): void
    {
        $I->submitForm(
            $this->formId,
            [
                'SignupForm[username]' => 'tester',
                'SignupForm[email]' => 'ttttt',
                'SignupForm[password]' => 'tester_password',
                'SignupForm[nome_empresa]' => 'Empresa de Teste',
                'SignupForm[nif]' => 'PT123456780',
                'SignupForm[morada_fiscal]' => 'Rua de Teste, 1',
            ]
        );
        $I->dontSee('“Nome de utilizador” não pode ficar em branco.', '.invalid-feedback');
        $I->dontSee('“Palavra-passe” não pode ficar em branco.', '.invalid-feedback');
        $I->see('“E-mail” não é um endereço de e-mail válido.', '.invalid-feedback');
    }

    public function signupSuccessfully(FunctionalTester $I): void
    {
        $I->submitForm(
            $this->formId,
            [
                'SignupForm[username]' => 'tester',
                'SignupForm[email]' => 'tester.email@example.com',
                'SignupForm[password]' => 'tester_password',
                'SignupForm[nome_empresa]' => 'Empresa de Teste',
                'SignupForm[nif]' => 'PT123456789',
                'SignupForm[morada_fiscal]' => 'Rua de Teste, 1',
            ],
        );

        $I->seeRecord(
            User::class,
            [
                'username' => 'tester',
                'email' => 'tester.email@example.com',
                'status' => User::STATUS_INACTIVE,
            ],
        );

        $I->see('Obrigado pelo registo. Consulte o seu e-mail para confirmar a conta.', '.alert-success');
    }
}

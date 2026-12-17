<?php

declare(strict_types=1);

namespace frontend\models;

use common\models\Empresa;
use common\models\User;
use Yii;
use yii\base\Model;
use yii\mail\MailerInterface;

/**
 * Signup form
 */
class SignupForm extends Model
{
    public string $username = '';
    public string $email = '';
    public string $password = '';
    public string $nome_empresa = '';
    public string $nif = '';
    public string $morada_fiscal = '';
    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            ['username', 'trim'],
            ['username', 'required'],
            ['username', 'unique', 'targetClass' => User::class, 'message' => 'Este nome de utilizador já está a ser utilizado.'],
            ['username', 'string', 'min' => 2, 'max' => 255],

            ['email', 'trim'],
            ['email', 'required'],
            ['email', 'email'],
            ['email', 'string', 'max' => 255],
            ['email', 'unique', 'targetClass' => User::class, 'message' => 'Este endereço de e-mail já está registado.'],

            ['password', 'required'],
            ['password', 'string', 'min' => Yii::$app->params['user.passwordMinLength']],

            [['nome_empresa', 'nif', 'morada_fiscal'], 'trim'],
            [['nome_empresa', 'nif', 'morada_fiscal'], 'required'],
            ['nome_empresa', 'string', 'max' => 150],
            ['nif', 'string', 'max' => 20],
            [
                'nif',
                'unique',
                'targetClass' => Empresa::class,
                'message' => 'Este NIF já está associado a uma empresa.',
            ],
            ['morada_fiscal', 'string', 'max' => 255],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels(): array
    {
        return [
            'username' => 'Nome de utilizador',
            'email' => 'E-mail',
            'password' => 'Palavra-passe',
            'nome_empresa' => 'Nome da empresa',
            'nif' => 'NIF',
            'morada_fiscal' => 'Morada fiscal',
        ];
    }

    /**
     * Signs user up.
     *
     * @param MailerInterface $mailer the mailer component.
     * @param string $supportEmail the support email address.
     * @param string $appName the application name.
     *
     * @return bool|null whether the creating new account was successful and email was sent.
     */
    public function signup(MailerInterface $mailer, string $supportEmail, string $appName): bool|null
    {
        if (!$this->validate()) {
            return null;
        }

        $user = new User();

        $user->username = $this->username;
        $user->email = $this->email;

        $user->setPassword($this->password);
        $user->generateAuthKey();
        $user->generateEmailVerificationToken();

        $user->status = User::STATUS_INACTIVE;
        $transaction = Yii::$app->db->beginTransaction();

        try {
            if (!$user->save()) {
                $transaction->rollBack();
                return null;
            }

            $company = new Empresa([
                'user_id' => $user->getId(),
                'nome_empresa' => $this->nome_empresa,
                'nif' => $this->nif,
                'morada_fiscal' => $this->morada_fiscal,
            ]);
            if (!$company->save()) {
                foreach ($company->getErrors() as $attribute => $attributeErrors) {
                    foreach ($attributeErrors as $error) {
                        $formAttribute = $attribute === 'user_id' ? 'nome_empresa' : $attribute;
                        $this->addError($formAttribute, $error);
                    }
                }
                $transaction->rollBack();
                return null;
            }

            // Atribuir o role por defeito a quem se regista no front-office.
            $auth = Yii::$app->authManager;
            $role = $auth->getRole('cliente');
            if ($role === null) {
                throw new \RuntimeException("O role 'cliente' não existe.");
            }
            $auth->assign($role, $user->getId());

            $transaction->commit();
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }

        return $this->sendEmail($mailer, $user, $supportEmail, $appName);
    }

    /**
     * Sends confirmation email to user.
     *
     * @param MailerInterface $mailer the mailer component.
     * @param User $user user model to which the email should be sent.
     * @param string $supportEmail the support email address.
     * @param string $appName the application name.
     *
     * @return bool whether the email was sent.
     */
    protected function sendEmail(MailerInterface $mailer, User $user, string $supportEmail, string $appName): bool
    {
        return $mailer
            ->compose(
                ['html' => 'emailVerify-html', 'text' => 'emailVerify-text'],
                ['user' => $user],
            )
            ->setFrom([$supportEmail => 'Equipa ' . $appName])
            ->setTo($this->email)
            ->setSubject('Confirmação da conta — ' . $appName)
            ->send();
    }
}

<?php

declare(strict_types=1);

namespace backend\controllers;

use backend\models\InvoiceSearch;
use backend\models\SubscriptionSearch;
use common\models\Contador;
use common\models\Empresa;
use common\models\FaturaSubscricao;
use common\models\PagamentoFaturaSubscricao;
use common\models\Plano;
use common\models\Subscricao;
use Dompdf\Dompdf;
use Dompdf\Options;
use Yii;
use yii\base\InvalidConfigException;
use yii\data\ActiveDataProvider;
use yii\db\Expression;
use yii\db\Query;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;
use yii\helpers\FileHelper;
use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

final class SubscriptionController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    ['actions' => ['index', 'view', 'view-invoice', 'view-invoice-pdf', 'download-invoice-pdf', 'counter-options'], 'allow' => true, 'roles' => ['manageSubscricoes']],
                    ['actions' => ['create', 'generate-invoice', 'record-payment'], 'allow' => true, 'roles' => ['manageSubscricoes']],
                    ['actions' => ['update', 'cancel'], 'allow' => true, 'roles' => ['manageSubscricoes']],
                    ['actions' => ['plans'], 'allow' => true, 'roles' => ['readPlanos']],
                    ['actions' => ['create-plan'], 'allow' => true, 'roles' => ['createPlanos']],
                    ['actions' => ['update-plan'], 'allow' => true, 'roles' => ['updatePlanos']],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'cancel' => ['post'],
                    'generate-invoice' => ['post'],
                    'record-payment' => ['post'],
                ],
            ],
        ];
    }

    public function actionIndex(): string
    {
        $request = Yii::$app->request;
        $subscriptionSearch = new SubscriptionSearch();
        $invoiceSearch = new InvoiceSearch();
        $subscriptionProvider = $subscriptionSearch->search($request->get());
        $invoiceProvider = $invoiceSearch->search($request->get());

        $monthlyRevenue = (float) Subscricao::find()
            ->alias('s')
            ->select(new Expression('COALESCE(SUM(CASE WHEN s.periodicidade_acordada = :annual THEN s.preco_acordado / 12 ELSE s.preco_acordado END), 0)'))
            ->where(['s.estado' => Subscricao::ESTADO_ATIVA])
            ->addParams([':annual' => Subscricao::PERIODICIDADE_ACORDADA_ANUAL])
            ->scalar();

        return $this->render('index', [
            'subscriptionProvider' => $subscriptionProvider,
            'subscriptionSearch' => $subscriptionSearch,
            'invoiceProvider' => $invoiceProvider,
            'invoiceSearch' => $invoiceSearch,
            'activeCount' => Subscricao::find()->where(['estado' => Subscricao::ESTADO_ATIVA])->count(),
            'monthlyRevenue' => $monthlyRevenue,
            'pendingPaymentCount' => FaturaSubscricao::find()
                ->where(['estado_pagamento' => [
                    FaturaSubscricao::ESTADO_PAGAMENTO_PENDENTE,
                    FaturaSubscricao::ESTADO_PAGAMENTO_ATRASADA,
                ]])
                ->count(),
            'today' => date('Y-m-d'),
            'invoiceIssuerConfigured' => $this->isBillingIssuerConfigured(),
        ]);
    }

    public function actionView(int $id): string
    {
        $model = $this->findSubscription($id);
        $invoiceProvider = new ActiveDataProvider([
            'query' => FaturaSubscricao::find()->where(['subscricao_id' => $id])->orderBy(['data_emissao' => SORT_DESC]),
            'pagination' => ['pageSize' => 10],
        ]);
        $hasLegacyInvoices = $this->hasInvoicesWithoutPeriod($id);

        return $this->render('view', [
            'model' => $model,
            'invoiceProvider' => $invoiceProvider,
            'today' => date('Y-m-d'),
            'hasLegacyInvoices' => $hasLegacyInvoices,
        ]);
    }

    public function actionCreate(): Response|string
    {
        $model = new Subscricao([
            'estado' => Subscricao::ESTADO_ATIVA,
            'periodicidade_acordada' => Subscricao::PERIODICIDADE_ACORDADA_MENSAL,
            'data_inicio' => date('Y-m-d'),
        ]);

        if ($model->load(Yii::$app->request->post()) && $this->saveSubscription($model, null)) {
            $message = in_array($model->estado, [
                Subscricao::ESTADO_ATIVA,
                Subscricao::ESTADO_PENDENTE,
            ], true)
                ? 'Subscrição criada e primeira fatura emitida.'
                : 'Subscrição criada.';
            Yii::$app->session->setFlash('success', $message);
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('form', [
            'model' => $model,
            'companyOptions' => $this->companyOptions(),
            'planOptions' => $this->planOptions(),
            'selectedCounterIds' => $this->postedCounterIds(),
            'counters' => $model->empresa_id ? $this->findCompanyCounters((int) $model->empresa_id) : [],
            'isNew' => true,
            'invoiceIssuerConfigured' => $this->isBillingIssuerConfigured(),
        ]);
    }

    public function actionUpdate(int $id): Response|string
    {
        $model = $this->findSubscription($id);
        $existing = clone $model;
        $selectedCounterIds = ArrayHelper::getColumn($model->contadors, 'id');

        if ($model->load(Yii::$app->request->post()) && $this->saveSubscription($model, $existing)) {
            Yii::$app->session->setFlash('success', 'Subscrição atualizada.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        if (Yii::$app->request->isPost) {
            $selectedCounterIds = $this->postedCounterIds();
        }
        $counters = $this->findCompanyCounters((int) $model->empresa_id);
        return $this->render('form', [
            'model' => $model,
            'companyOptions' => $this->companyOptions(),
            'planOptions' => $this->planOptions(),
            'selectedCounterIds' => $selectedCounterIds,
            'counters' => $counters,
            'isNew' => false,
            'invoiceIssuerConfigured' => $this->isBillingIssuerConfigured(),
        ]);
    }

    public function actionCancel(int $id): Response
    {
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $lockedId = Yii::$app->db->createCommand(
                'SELECT [[id]] FROM {{%subscricao}} WHERE [[id]] = :id FOR UPDATE',
                [':id' => $id]
            )->queryScalar();
            $model = $lockedId === false ? null : Subscricao::findOne($id);
            if ($model === null) {
                throw new NotFoundHttpException('Subscrição não encontrada.');
            }
            if ($model->estado !== Subscricao::ESTADO_CANCELADA) {
                $model->estado = Subscricao::ESTADO_CANCELADA;
                $model->data_fim = date('Y-m-d');
                if (!$model->save()) {
                    $errors = implode(' ', $model->getFirstErrors());
                    throw new \RuntimeException('Não foi possível cancelar a subscrição: ' . $errors);
                }
            }
            $transaction->commit();
            Yii::$app->session->setFlash('success', 'Subscrição cancelada. O histórico e as faturas foram preservados.');
        } catch (\Throwable $exception) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            throw $exception;
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    public function actionCounterOptions(int $empresa_id): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $counters = $this->findCompanyCounters($empresa_id);
        return array_map(
            static fn(Contador $counter): array => [
                'id' => (int) $counter->id,
                'label' => $counter->numero_serie . ' — ' . $counter->localizacao_na_zona,
            ],
            $counters
        );
    }

    public function actionGenerateInvoice(int $id): Response
    {
        $this->billingIssuer();
        $transaction = Yii::$app->db->beginTransaction();
        $generatedPdfPath = null;
        try {
            $lockedId = Yii::$app->db->createCommand(
                'SELECT [[id]] FROM {{%subscricao}} WHERE [[id]] = :id FOR UPDATE',
                [':id' => $id]
            )->queryScalar();
            $subscription = $lockedId === false ? null : Subscricao::findOne($id);
            if ($subscription === null) {
                throw new NotFoundHttpException('Subscrição não encontrada.');
            }
            if ($subscription->estado !== Subscricao::ESTADO_ATIVA) {
                throw new BadRequestHttpException('Só é possível emitir faturas para subscrições ativas.');
            }

            $invoice = $this->createNextInvoice($subscription);
            if (!$invoice->save()) {
                throw new \RuntimeException('Não foi possível emitir a fatura: ' . implode(' ', $invoice->getFirstErrors()));
            }
            $generatedPdfPath = $this->storeInvoicePdf($invoice);
            $transaction->commit();
            Yii::$app->session->setFlash('success', 'Fatura ' . $invoice->getNumeroFatura() . ' emitida em PDF para o período ' . $invoice->periodo_inicio . ' a ' . $invoice->periodo_fim . '.');
        } catch (\Throwable $exception) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            $this->removeInvoicePdf($generatedPdfPath);
            throw $exception;
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    public function actionRecordPayment(int $id): Response
    {
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $lockedId = Yii::$app->db->createCommand(
                'SELECT [[id]] FROM {{%fatura_subscricao}} WHERE [[id]] = :id FOR UPDATE',
                [':id' => $id]
            )->queryScalar();
            $invoice = $lockedId === false ? null : FaturaSubscricao::findOne($id);
            if ($invoice === null) {
                throw new NotFoundHttpException('Fatura não encontrada.');
            }
            if (
                !in_array($invoice->estado_pagamento, [
                FaturaSubscricao::ESTADO_PAGAMENTO_PENDENTE,
                FaturaSubscricao::ESTADO_PAGAMENTO_ATRASADA,
                ], true)
            ) {
                throw new BadRequestHttpException('Esta fatura não pode receber um novo pagamento.');
            }

            $payment = new PagamentoFaturaSubscricao([
                'fatura_subscricao_id' => $invoice->id,
                'valor' => $invoice->valor,
                'data_pagamento' => date('Y-m-d H:i:s'),
                'registado_por' => Yii::$app->user->id,
            ]);
            if (!$payment->load(Yii::$app->request->post())) {
                Yii::$app->session->setFlash('error', 'Não foi possível registar o pagamento. Verifique os dados introduzidos.');
                $transaction->rollBack();
                return $this->redirect(['view-invoice', 'id' => $invoice->id]);
            }
            $payment->fatura_subscricao_id = $invoice->id;
            $payment->valor = $invoice->valor;
            $payment->data_pagamento = date('Y-m-d H:i:s');
            $payment->registado_por = Yii::$app->user->id;
            if (!$payment->validate()) {
                $errors = implode(' ', $payment->getFirstErrors());
                Yii::$app->session->setFlash(
                    'error',
                    $errors !== '' ? $errors : 'Não foi possível validar os dados do pagamento.'
                );
                $transaction->rollBack();
                return $this->redirect(['view-invoice', 'id' => $invoice->id]);
            }

            if (!$payment->save(false)) {
                throw new \RuntimeException('Não foi possível guardar o pagamento.');
            }
            $invoice->estado_pagamento = FaturaSubscricao::ESTADO_PAGAMENTO_PAGA;
            $invoice->data_pagamento = date('Y-m-d');
            if (!$invoice->save()) {
                throw new \RuntimeException('Não foi possível atualizar o estado da fatura: ' . implode(' ', $invoice->getFirstErrors()));
            }
            $transaction->commit();
            Yii::$app->session->setFlash('success', 'Pagamento registado no histórico.');
        } catch (\Throwable $exception) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            throw $exception;
        }

        return $this->redirect(['view-invoice', 'id' => $id]);
    }

    public function actionViewInvoice(int $id): string
    {
        $invoice = $this->findInvoice($id);

        return $this->render('invoice', [
            'model' => $invoice,
            'today' => date('Y-m-d'),
        ]);
    }

    public function actionViewInvoicePdf(int $id): Response
    {
        $invoice = $this->findInvoice($id);
        $path = $this->getInvoicePdfPath($invoice);

        return Yii::$app->response->sendFile($path, $invoice->getNumeroFatura() . '.pdf', [
            'mimeType' => 'application/pdf',
            'inline' => true,
        ]);
    }

    public function actionDownloadInvoicePdf(int $id): Response
    {
        $invoice = $this->findInvoice($id);
        $path = $this->getInvoicePdfPath($invoice);

        return Yii::$app->response->sendFile($path, $invoice->getNumeroFatura() . '.pdf', [
            'mimeType' => 'application/pdf',
        ]);
    }

    private function findInvoice(int $id): FaturaSubscricao
    {
        $invoice = FaturaSubscricao::find()
            ->with(['subscricao.empresa', 'subscricao.plano', 'pagamentos'])
            ->where(['fatura_subscricao.id' => $id])
            ->one();
        if ($invoice === null) {
            throw new NotFoundHttpException('Fatura não encontrada.');
        }

        return $invoice;
    }

    private function getInvoicePdfPath(FaturaSubscricao $invoice): string
    {
        $filename = $invoice->getNumeroFatura() . '.pdf';
        $path = Yii::getAlias('@backend/runtime/subscription-invoices') . DIRECTORY_SEPARATOR . $filename;
        if ($invoice->pdf_path === $filename && is_file($path)) {
            return $path;
        }

        return $this->storeInvoicePdf($invoice);
    }

    private function storeInvoicePdf(FaturaSubscricao $invoice): string
    {
        $issuer = $this->billingIssuer();
        $directory = Yii::getAlias('@backend/runtime/subscription-invoices');
        FileHelper::createDirectory($directory, 0750);

        $filename = $invoice->getNumeroFatura() . '.pdf';
        $path = $directory . DIRECTORY_SEPARATOR . $filename;
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $pdf = new Dompdf($options);
        $pdf->loadHtml($this->renderPartial('pdf', ['model' => $invoice, 'issuer' => $issuer]), 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();
        $contents = $pdf->output();
        $bytesWritten = file_put_contents($path, $contents, LOCK_EX);
        if ($bytesWritten === false || $bytesWritten !== strlen($contents)) {
            $this->removeInvoicePdf($path);
            throw new \RuntimeException('Não foi possível guardar o PDF da fatura.');
        }

        try {
            $invoice->pdf_path = $filename;
            if (!$invoice->save(false, ['pdf_path'])) {
                throw new \RuntimeException('Não foi possível associar o PDF à fatura.');
            }
        } catch (\Throwable $exception) {
            $this->removeInvoicePdf($path);
            throw $exception;
        }

        return $path;
    }

    private function billingIssuer(): array
    {
        $issuer = Yii::$app->params['billingIssuer'] ?? [];
        if (!is_array($issuer)) {
            throw new InvalidConfigException('Configure os dados da entidade emissora em billingIssuer.');
        }
        foreach (['name', 'taxId', 'address'] as $requiredField) {
            if (!isset($issuer[$requiredField]) || trim((string) $issuer[$requiredField]) === '') {
                throw new InvalidConfigException(
                    'Configure nome, NIF e morada reais da entidade emissora em common/config/params-local.php (billingIssuer).'
                );
            }
        }

        return $issuer;
    }

    private function isBillingIssuerConfigured(): bool
    {
        $issuer = Yii::$app->params['billingIssuer'] ?? null;
        if (!is_array($issuer)) {
            return false;
        }
        foreach (['name', 'taxId', 'address'] as $requiredField) {
            if (!isset($issuer[$requiredField]) || trim((string) $issuer[$requiredField]) === '') {
                return false;
            }
        }

        return true;
    }

    private function removeInvoicePdf(?string $path): void
    {
        if ($path !== null && is_file($path) && !unlink($path)) {
            Yii::warning('Não foi possível remover um PDF de fatura após o rollback: ' . $path, __METHOD__);
        }
    }

    public function actionPlans(): string
    {
        $provider = new ActiveDataProvider([
            'query' => Plano::find()->orderBy(['nome' => SORT_ASC]),
            'pagination' => ['pageSize' => 20],
        ]);

        return $this->render('plans', ['dataProvider' => $provider]);
    }

    public function actionCreatePlan(): Response|string
    {
        $model = new Plano();
        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Plano criado.');
            return $this->redirect(['plans']);
        }

        return $this->render('plan-form', ['model' => $model, 'isNew' => true]);
    }

    public function actionUpdatePlan(int $id): Response|string
    {
        $model = Plano::findOne($id);
        if ($model === null) {
            throw new NotFoundHttpException('Plano não encontrado.');
        }
        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Plano atualizado. Os preços e limites já contratados mantêm-se inalterados.');
            return $this->redirect(['plans']);
        }

        return $this->render('plan-form', ['model' => $model, 'isNew' => false]);
    }

    private function saveSubscription(Subscricao $model, ?Subscricao $existing): bool
    {
        if (
            $existing === null
            && in_array($model->estado, [Subscricao::ESTADO_ATIVA, Subscricao::ESTADO_PENDENTE], true)
            && !$this->isBillingIssuerConfigured()
        ) {
            $model->addError('estado', 'Configure os dados reais da entidade emissora antes de criar a subscrição e a fatura.');
            return false;
        }

        if ($existing === null) {
            $companyId = filter_var($model->empresa_id, FILTER_VALIDATE_INT);
            if (!$companyId || $companyId < 1) {
                $model->addError('empresa_id', 'Selecione um cliente válido.');
                return false;
            }
        }
        $planId = filter_var($model->plano_id, FILTER_VALIDATE_INT);
        if (!$planId || $planId < 1) {
            $model->addError('plano_id', 'Selecione um plano válido.');
            return false;
        }

        $postedCounters = Yii::$app->request->post('contadorIds', []);
        if (!is_array($postedCounters)) {
            $model->addError('plano_id', 'A seleção de contadores é inválida.');
            return false;
        }
        $counterIds = [];
        foreach ($postedCounters as $value) {
            $counterId = filter_var($value, FILTER_VALIDATE_INT);
            if ($counterId === false || $counterId < 1) {
                $model->addError('plano_id', 'A seleção de contadores contém um identificador inválido.');
                return false;
            }
            $counterIds[] = (int) $counterId;
        }
        $counterIds = array_values(array_unique($counterIds));

        if ($existing !== null) {
            $model->empresa_id = $existing->empresa_id;
        }

        $transaction = Yii::$app->db->beginTransaction();
        $generatedPdfPath = null;
        try {
            $lockedCompanyId = Yii::$app->db->createCommand(
                'SELECT [[id]] FROM {{%empresa}} WHERE [[id]] = :id FOR UPDATE',
                [':id' => $model->empresa_id]
            )->queryScalar();
            $lockedPlanId = Yii::$app->db->createCommand(
                'SELECT [[id]] FROM {{%plano}} WHERE [[id]] = :id FOR UPDATE',
                [':id' => $model->plano_id]
            )->queryScalar();
            $company = $lockedCompanyId ? Empresa::findOne($model->empresa_id) : null;
            $plan = $lockedPlanId ? Plano::findOne($model->plano_id) : null;
            if ($company === null || $plan === null) {
                $model->addError('plano_id', 'Selecione um cliente e um plano existentes.');
                $transaction->rollBack();
                return false;
            }
            if ($plan->num_contadores_max < 1) {
                $model->addError('plano_id', 'Configure o limite de contadores deste plano antes de o contratar.');
                $transaction->rollBack();
                return false;
            }
            if ($existing === null || (int) $model->plano_id !== (int) $existing->plano_id) {
                $model->preco_acordado = $plan->preco;
                $model->periodicidade_acordada = $plan->periodicidade;
                $model->num_contadores_acordado = $plan->num_contadores_max;
            } else {
                $model->preco_acordado = $existing->preco_acordado;
                $model->periodicidade_acordada = $existing->periodicidade_acordada;
                $model->num_contadores_acordado = $existing->num_contadores_acordado;
            }

            $currentSubscription = Subscricao::find()
                ->where(['empresa_id' => $company->id])
                ->andWhere(['in', 'estado', [
                    Subscricao::ESTADO_ATIVA,
                    Subscricao::ESTADO_PENDENTE,
                    Subscricao::ESTADO_SUSPENSA,
                ]])
                ->andFilterWhere(['<>', 'id', $existing === null ? null : $existing->id])
                ->exists();
            if (
                $currentSubscription && in_array($model->estado, [
                Subscricao::ESTADO_ATIVA,
                Subscricao::ESTADO_PENDENTE,
                Subscricao::ESTADO_SUSPENSA,
                ], true)
            ) {
                $model->addError('empresa_id', 'Este cliente já tem uma subscrição ativa, pendente ou suspensa.');
                $transaction->rollBack();
                return false;
            }

            if (count($counterIds) > (int) $model->num_contadores_acordado) {
                $model->addError('plano_id', 'O plano contratado permite no máximo ' . $model->num_contadores_acordado . ' contadores.');
                $transaction->rollBack();
                return false;
            }

            $ownedCounters = [];
            if ($counterIds !== []) {
                $parameters = [':empresa_id' => $company->id];
                $counterParameters = [];
                foreach ($counterIds as $index => $counterId) {
                    $parameter = ':counter_' . $index;
                    $counterParameters[] = $parameter;
                    $parameters[$parameter] = $counterId;
                }
                $ownedCounters = Yii::$app->db->createCommand(
                    'SELECT c.[[id]] FROM {{%contador}} c '
                    . 'INNER JOIN {{%zona}} z ON z.[[id]] = c.[[zona_id]] '
                    . 'WHERE z.[[empresa_id]] = :empresa_id AND c.[[id]] IN (' . implode(', ', $counterParameters) . ') FOR UPDATE',
                    $parameters
                )->queryColumn();
            }
            if (count($ownedCounters) !== count($counterIds)) {
                $model->addError('plano_id', 'Só é possível associar contadores deste cliente.');
                $transaction->rollBack();
                return false;
            }
            if ($counterIds !== []) {
                $assignedCounters = (new Query())
                    ->select('sc.contador_id')
                    ->from(['sc' => '{{%subscricao_contador}}'])
                    ->innerJoin(['s' => '{{%subscricao}}'], 's.id = sc.subscricao_id')
                    ->where(['in', 'sc.contador_id', $counterIds])
                    ->andWhere(['in', 's.estado', [
                        Subscricao::ESTADO_ATIVA,
                        Subscricao::ESTADO_PENDENTE,
                        Subscricao::ESTADO_SUSPENSA,
                    ]])
                    ->andFilterWhere(['<>', 'sc.subscricao_id', $existing === null ? null : $existing->id])
                    ->column();
                if ($assignedCounters !== []) {
                    $model->addError('plano_id', 'Um ou mais contadores já estão associados a outra subscrição em vigor.');
                    $transaction->rollBack();
                    return false;
                }
            }

            if (!$model->save()) {
                $transaction->rollBack();
                return false;
            }

            Yii::$app->db->createCommand()
                ->delete('{{%subscricao_contador}}', ['subscricao_id' => $model->id])
                ->execute();
            if ($counterIds !== []) {
                $rows = array_map(static fn(int $counterId): array => [(int) $model->id, $counterId], $counterIds);
                Yii::$app->db->createCommand()
                    ->batchInsert('{{%subscricao_contador}}', ['subscricao_id', 'contador_id'], $rows)
                    ->execute();
            }
            if (
                $existing === null && in_array($model->estado, [
                Subscricao::ESTADO_ATIVA,
                Subscricao::ESTADO_PENDENTE,
                ], true)
            ) {
                $firstInvoice = $this->makeInvoice($model, $model->data_inicio);
                if (!$firstInvoice->save()) {
                    throw new \RuntimeException('A subscrição foi validada, mas não foi possível emitir a primeira fatura: ' . implode(' ', $firstInvoice->getFirstErrors()));
                }
                $generatedPdfPath = $this->storeInvoicePdf($firstInvoice);
            }

            $transaction->commit();
            return true;
        } catch (\Throwable $exception) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            $this->removeInvoicePdf($generatedPdfPath);
            throw $exception;
        }
    }

    private function createNextInvoice(Subscricao $subscription): FaturaSubscricao
    {
        if ($this->hasInvoicesWithoutPeriod((int) $subscription->id)) {
            throw new BadRequestHttpException(
                'Existem faturas históricas sem período registado. Confirme esses períodos antes de emitir novas faturas.'
            );
        }
        $lastInvoice = FaturaSubscricao::find()
            ->where(['subscricao_id' => $subscription->id])
            ->andWhere(['not', ['periodo_fim' => null]])
            ->orderBy(['periodo_fim' => SORT_DESC])
            ->one();
        $periodStart = $lastInvoice === null
            ? $subscription->data_inicio
            : (new \DateTimeImmutable($lastInvoice->periodo_fim))->modify('+1 day')->format('Y-m-d');
        if ($periodStart > date('Y-m-d')) {
            throw new BadRequestHttpException('Ainda não chegou o próximo período de faturação.');
        }
        return $this->makeInvoice($subscription, $periodStart);
    }

    private function hasInvoicesWithoutPeriod(int $subscriptionId): bool
    {
        return FaturaSubscricao::find()
            ->where(['subscricao_id' => $subscriptionId])
            ->andWhere(['or', ['periodo_inicio' => null], ['periodo_fim' => null]])
            ->exists();
    }

    private function makeInvoice(Subscricao $subscription, string $periodStart): FaturaSubscricao
    {
        $start = new \DateTimeImmutable($periodStart);
        $year = (int) $start->format('Y');
        $month = (int) $start->format('n');
        if ($subscription->periodicidade_acordada === Subscricao::PERIODICIDADE_ACORDADA_ANUAL) {
            $year++;
        } elseif ($month === 12) {
            $year++;
            $month = 1;
        } else {
            $month++;
        }
        $nextPeriodYearMonth = new \DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
        $nextPeriodStart = $start->setDate(
            $year,
            $month,
            min((int) $start->format('j'), (int) $nextPeriodYearMonth->format('t'))
        );
        $periodEnd = $nextPeriodStart->modify('-1 day');
        if ($subscription->data_fim !== null && $subscription->data_fim < $periodEnd->format('Y-m-d')) {
            $periodEnd = new \DateTimeImmutable($subscription->data_fim);
        }
        if ($periodEnd < $start) {
            throw new BadRequestHttpException('O período de faturação não pode começar depois do fim da subscrição.');
        }

        return new FaturaSubscricao([
            'subscricao_id' => $subscription->id,
            'valor' => $subscription->preco_acordado,
            'data_emissao' => date('Y-m-d'),
            'data_vencimento' => date('Y-m-d', strtotime('+14 days')),
            'estado_pagamento' => FaturaSubscricao::ESTADO_PAGAMENTO_PENDENTE,
            'periodo_inicio' => $periodStart,
            'periodo_fim' => $periodEnd->format('Y-m-d'),
            'plano_nome' => $subscription->plano->nome,
            'periodicidade' => $subscription->periodicidade_acordada,
        ]);
    }

    private function findSubscription(int $id): Subscricao
    {
        $model = Subscricao::find()
            ->with(['empresa', 'plano', 'contadors'])
            ->where(['subscricao.id' => $id])
            ->one();
        if ($model === null) {
            throw new NotFoundHttpException('Subscrição não encontrada.');
        }
        return $model;
    }

    private function findCompanyCounters(int $companyId): array
    {
        return Contador::find()
            ->alias('c')
            ->innerJoin(['z' => 'zona'], 'z.id = c.zona_id')
            ->where(['z.empresa_id' => $companyId])
            ->orderBy(['c.numero_serie' => SORT_ASC])
            ->all();
    }

    private function companyOptions(): array
    {
        return ArrayHelper::map(
            Empresa::find()->orderBy(['nome_empresa' => SORT_ASC])->all(),
            'id',
            'nome_empresa'
        );
    }

    private function planOptions(): array
    {
        return ArrayHelper::map(
            Plano::find()->where(['>', 'num_contadores_max', 0])->orderBy(['nome' => SORT_ASC])->all(),
            'id',
            static fn(Plano $plan): string => $plan->nome . ' — ' . Yii::$app->formatter->asCurrency($plan->preco, 'EUR') . '/' . $plan->periodicidade . ' (' . $plan->num_contadores_max . ' cont.)'
        );
    }

    private function postedCounterIds(): array
    {
        $ids = Yii::$app->request->post('contadorIds', []);
        if (!is_array($ids)) {
            return [];
        }
        return array_values(array_filter(
            array_map('intval', $ids),
            static fn(int $id): bool => $id > 0
        ));
    }
}

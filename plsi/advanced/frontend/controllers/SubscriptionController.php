<?php

declare(strict_types=1);

namespace frontend\controllers;

use common\models\Contador;
use common\models\Empresa;
use common\models\FaturaSubscricao;
use common\models\Plano;
use common\models\Subscricao;
use Dompdf\Dompdf;
use Dompdf\Options;
use Yii;
use yii\base\InvalidConfigException;
use yii\data\ActiveDataProvider;
use yii\db\Query;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\helpers\FileHelper;
use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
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
                    ['allow' => true, 'roles' => ['@']],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'buy' => ['post'],
                    'change-plan' => ['post'],
                    'renew' => ['post'],
                    'create-company' => ['post'],
                ],
            ],
        ];
    }

    public function actionIndex(): string
    {
        $company = $this->findCompany();
        if ($company === null) {
            return $this->render('not-linked', ['model' => new Empresa()]);
        }

        $subscription = $this->findCurrentSubscription((int) $company->id);
        $plans = Plano::find()
            ->where(['>', 'num_contadores_max', 0])
            ->orderBy(['preco' => SORT_ASC, 'nome' => SORT_ASC])
            ->all();
        $counters = $this->findCompanyCounters((int) $company->id);
        $selectedCounterIds = $subscription === null
            ? []
            : array_map(
                static fn(Contador $counter): int => (int) $counter->id,
                $subscription->contadors
            );
        $renewalPeriodStart = $subscription === null ? null : $this->nextPeriodStart($subscription);
        $hasLegacyInvoices = $subscription !== null && $this->hasInvoicesWithoutPeriod((int) $subscription->id);
        $invoiceProvider = new ActiveDataProvider([
            'query' => FaturaSubscricao::find()
                ->alias('f')
                ->innerJoin(['s' => '{{%subscricao}}'], 's.id = f.subscricao_id')
                ->with(['pagamentos', 'subscricao.plano'])
                ->where(['s.empresa_id' => $company->id])
                ->orderBy(['f.data_emissao' => SORT_DESC, 'f.id' => SORT_DESC]),
            'pagination' => ['pageSize' => 10],
        ]);

        return $this->render('index', [
            'company' => $company,
            'subscription' => $subscription,
            'plans' => $plans,
            'counters' => $counters,
            'selectedCounterIds' => $selectedCounterIds,
            'invoiceProvider' => $invoiceProvider,
            'today' => date('Y-m-d'),
            'billingIssuerConfigured' => $this->isBillingIssuerConfigured(),
            'renewalPeriodStart' => $renewalPeriodStart,
            'hasLegacyInvoices' => $hasLegacyInvoices,
        ]);
    }

    public function actionCreateCompany(): Response|string
    {
        if ($this->findCompany() !== null) {
            return $this->redirect(['index']);
        }

        $model = new Empresa();
        if ($model->load(Yii::$app->request->post())) {
            $model->user_id = (int) Yii::$app->user->id;
            if ($model->save()) {
                Yii::$app->session->setFlash('success', 'Dados da empresa guardados. Já pode consultar e comprar uma subscrição.');
                return $this->redirect(['index']);
            }
        }

        return $this->render('not-linked', ['model' => $model]);
    }

    public function actionBuy(): Response
    {
        $company = $this->findCurrentCompany();
        if (!$this->isBillingIssuerConfigured()) {
            Yii::$app->session->setFlash('error', 'A compra está temporariamente indisponível: os dados reais da entidade emissora ainda não estão configurados.');
            return $this->redirect(['index']);
        }

        $planId = filter_var(Yii::$app->request->post('planId'), FILTER_VALIDATE_INT);
        $counterIds = $this->postedCounterIds();
        if ($planId === false || $planId < 1 || $counterIds === null) {
            Yii::$app->session->setFlash('error', 'Selecione um plano e uma lista válida de contadores.');
            return $this->redirect(['index']);
        }

        $error = $this->purchase((int) $company->id, $planId, $counterIds);
        if ($error !== null) {
            Yii::$app->session->setFlash('error', $error);
            return $this->redirect(['index']);
        }

        Yii::$app->session->setFlash('success', 'Subscrição criada. A primeira fatura PDF foi emitida e já está disponível no histórico.');
        return $this->redirect(['index']);
    }

    public function actionChangePlan(): Response
    {
        $company = $this->findCurrentCompany();
        $planId = filter_var(Yii::$app->request->post('planId'), FILTER_VALIDATE_INT);
        $counterIds = $this->postedCounterIds();
        if ($planId === false || $planId < 1 || $counterIds === null) {
            Yii::$app->session->setFlash('error', 'Selecione um plano e uma lista válida de contadores.');
            return $this->redirect(['index']);
        }

        $error = $this->changePlan((int) $company->id, $planId, $counterIds);
        if ($error !== null) {
            Yii::$app->session->setFlash('error', $error);
            return $this->redirect(['index']);
        }

        Yii::$app->session->setFlash(
            'success',
            'Plano atualizado. A alteração é imediata, sem pró-rata; o novo preço aplica-se à próxima fatura completa. As faturas anteriores mantêm os valores contratados.'
        );
        return $this->redirect(['index']);
    }

    public function actionRenew(): Response
    {
        $company = $this->findCurrentCompany();
        if (!$this->isBillingIssuerConfigured()) {
            Yii::$app->session->setFlash('error', 'Não é possível emitir a fatura de renovação: os dados reais da entidade emissora não estão configurados.');
            return $this->redirect(['index']);
        }

        $result = $this->renew((int) $company->id);
        if (isset($result['error'])) {
            Yii::$app->session->setFlash('error', $result['error']);
        } else {
            Yii::$app->session->setFlash(
                'success',
                'Fatura ' . $result['number'] . ' emitida para o próximo período de subscrição.'
            );
        }

        return $this->redirect(['index']);
    }

    public function actionInvoice(int $id): string
    {
        $company = $this->findCurrentCompany();
        $invoice = $this->findOwnedInvoice($id, (int) $company->id);

        return $this->render('invoice', [
            'model' => $invoice,
            'today' => date('Y-m-d'),
        ]);
    }

    public function actionViewInvoicePdf(int $id): Response
    {
        $company = $this->findCurrentCompany();
        $invoice = $this->findOwnedInvoice($id, (int) $company->id);
        try {
            $path = $this->getInvoicePdfPath($invoice);
        } catch (InvalidConfigException $exception) {
            Yii::$app->session->setFlash('error', $exception->getMessage());
            return $this->redirect(['invoice', 'id' => $id]);
        }

        return Yii::$app->response->sendFile($path, $invoice->getNumeroFatura() . '.pdf', [
            'mimeType' => 'application/pdf',
            'inline' => true,
        ]);
    }

    public function actionDownloadInvoicePdf(int $id): Response
    {
        $company = $this->findCurrentCompany();
        $invoice = $this->findOwnedInvoice($id, (int) $company->id);
        try {
            $path = $this->getInvoicePdfPath($invoice);
        } catch (InvalidConfigException $exception) {
            Yii::$app->session->setFlash('error', $exception->getMessage());
            return $this->redirect(['invoice', 'id' => $id]);
        }

        return Yii::$app->response->sendFile($path, $invoice->getNumeroFatura() . '.pdf', [
            'mimeType' => 'application/pdf',
        ]);
    }

    private function purchase(int $companyId, int $planId, array $counterIds): ?string
    {
        $transaction = Yii::$app->db->beginTransaction();
        $generatedPdfPath = null;
        try {
            $lockedCompanyId = Yii::$app->db->createCommand(
                'SELECT [[id]] FROM {{%empresa}} WHERE [[id]] = :id FOR UPDATE',
                [':id' => $companyId]
            )->queryScalar();
            $lockedPlanId = Yii::$app->db->createCommand(
                'SELECT [[id]] FROM {{%plano}} WHERE [[id]] = :id FOR UPDATE',
                [':id' => $planId]
            )->queryScalar();
            if ($lockedCompanyId === false || $lockedPlanId === false) {
                throw new BadRequestHttpException('O cliente ou o plano selecionado já não existe.');
            }

            $plan = Plano::findOne($planId);
            $company = Empresa::findOne($companyId);
            if ($plan === null || $company === null || (int) $plan->num_contadores_max < 1) {
                throw new BadRequestHttpException('O plano selecionado não está disponível para compra.');
            }
            $hasCurrentSubscription = Subscricao::find()
                ->where(['empresa_id' => $companyId])
                ->andWhere(['in', 'estado', [
                    Subscricao::ESTADO_ATIVA,
                    Subscricao::ESTADO_PENDENTE,
                    Subscricao::ESTADO_SUSPENSA,
                ]])
                ->exists();
            if ($hasCurrentSubscription) {
                throw new BadRequestHttpException('Já existe uma subscrição em vigor. Altere o plano atual em vez de comprar outra.');
            }
            $this->validateCounterSelection($companyId, (int) $plan->num_contadores_max, $counterIds);

            $subscription = new Subscricao([
                'empresa_id' => $companyId,
                'plano_id' => $planId,
                'preco_acordado' => $plan->preco,
                'periodicidade_acordada' => $plan->periodicidade,
                'num_contadores_acordado' => $plan->num_contadores_max,
                'estado' => Subscricao::ESTADO_ATIVA,
                'data_inicio' => date('Y-m-d'),
            ]);
            if (!$subscription->save()) {
                throw new BadRequestHttpException('Não foi possível guardar a subscrição: ' . implode(' ', $subscription->getFirstErrors()));
            }
            $this->syncCounters($subscription, $counterIds);

            $subscription->populateRelation('empresa', $company);
            $subscription->populateRelation('plano', $plan);
            $invoice = $this->makeInvoice($subscription, $subscription->data_inicio);
            if (!$invoice->save()) {
                throw new \RuntimeException('A subscrição foi criada, mas a primeira fatura não foi guardada: ' . implode(' ', $invoice->getFirstErrors()));
            }
            $invoice->populateRelation('subscricao', $subscription);
            $generatedPdfPath = $this->storeInvoicePdf($invoice);

            $transaction->commit();
            return null;
        } catch (BadRequestHttpException $exception) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            $this->removeInvoicePdf($generatedPdfPath);
            return $exception->getMessage();
        } catch (\Throwable $exception) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            $this->removeInvoicePdf($generatedPdfPath);
            throw $exception;
        }
    }

    private function changePlan(int $companyId, int $planId, array $counterIds): ?string
    {
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $lockedCompanyId = Yii::$app->db->createCommand(
                'SELECT [[id]] FROM {{%empresa}} WHERE [[id]] = :id FOR UPDATE',
                [':id' => $companyId]
            )->queryScalar();
            if ($lockedCompanyId === false) {
                throw new BadRequestHttpException('A empresa associada a esta conta já não existe.');
            }
            $subscription = $this->findCurrentSubscription($companyId);
            if ($subscription === null || $subscription->estado !== Subscricao::ESTADO_ATIVA) {
                throw new BadRequestHttpException('Só é possível alterar o plano de uma subscrição ativa.');
            }
            Yii::$app->db->createCommand(
                'SELECT [[id]] FROM {{%subscricao}} WHERE [[id]] = :id AND [[empresa_id]] = :empresa_id FOR UPDATE',
                [':id' => $subscription->id, ':empresa_id' => $companyId]
            )->queryScalar();

            $lockedPlanId = Yii::$app->db->createCommand(
                'SELECT [[id]] FROM {{%plano}} WHERE [[id]] = :id FOR UPDATE',
                [':id' => $planId]
            )->queryScalar();
            $plan = $lockedPlanId === false ? null : Plano::findOne($planId);
            if ($plan === null || (int) $plan->num_contadores_max < 1) {
                throw new BadRequestHttpException('O plano selecionado não está disponível.');
            }
            $changingPlan = (int) $subscription->plano_id !== (int) $plan->id;
            $counterLimit = $changingPlan
                ? (int) $plan->num_contadores_max
                : (int) $subscription->num_contadores_acordado;
            $this->validateCounterSelection($companyId, $counterLimit, $counterIds, (int) $subscription->id);

            if ($changingPlan) {
                $subscription->plano_id = $plan->id;
                $subscription->preco_acordado = $plan->preco;
                $subscription->periodicidade_acordada = $plan->periodicidade;
                $subscription->num_contadores_acordado = $plan->num_contadores_max;
            }
            if (!$subscription->save()) {
                throw new BadRequestHttpException('Não foi possível alterar a subscrição: ' . implode(' ', $subscription->getFirstErrors()));
            }
            $this->syncCounters($subscription, $counterIds);

            $transaction->commit();
            return null;
        } catch (BadRequestHttpException $exception) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            return $exception->getMessage();
        } catch (\Throwable $exception) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            throw $exception;
        }
    }

    private function renew(int $companyId): array
    {
        $transaction = Yii::$app->db->beginTransaction();
        $generatedPdfPath = null;
        try {
            $lockedCompanyId = Yii::$app->db->createCommand(
                'SELECT [[id]] FROM {{%empresa}} WHERE [[id]] = :id FOR UPDATE',
                [':id' => $companyId]
            )->queryScalar();
            if ($lockedCompanyId === false) {
                throw new BadRequestHttpException('A empresa associada a esta conta já não existe.');
            }
            $subscription = $this->findCurrentSubscription($companyId);
            if ($subscription === null || $subscription->estado !== Subscricao::ESTADO_ATIVA) {
                throw new BadRequestHttpException('Não existe uma subscrição ativa para renovar.');
            }
            Yii::$app->db->createCommand(
                'SELECT [[id]] FROM {{%subscricao}} WHERE [[id]] = :id AND [[empresa_id]] = :empresa_id FOR UPDATE',
                [':id' => $subscription->id, ':empresa_id' => $companyId]
            )->queryScalar();

            if ($this->hasInvoicesWithoutPeriod((int) $subscription->id)) {
                throw new BadRequestHttpException('Existem faturas históricas sem período. Contacte o apoio ao cliente para confirmar os dados antes da renovação.');
            }
            $periodStart = $this->nextPeriodStart($subscription);
            if ($periodStart === null || $periodStart > date('Y-m-d')) {
                throw new BadRequestHttpException('Ainda não chegou a data da próxima renovação.');
            }

            $invoice = $this->makeInvoice($subscription, $periodStart);
            if (!$invoice->save()) {
                throw new \RuntimeException('Não foi possível guardar a fatura de renovação: ' . implode(' ', $invoice->getFirstErrors()));
            }
            $invoice->populateRelation('subscricao', $subscription);
            $generatedPdfPath = $this->storeInvoicePdf($invoice);
            $number = $invoice->getNumeroFatura();

            $transaction->commit();
            return ['number' => $number];
        } catch (BadRequestHttpException $exception) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            $this->removeInvoicePdf($generatedPdfPath);
            return ['error' => $exception->getMessage()];
        } catch (\Throwable $exception) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            $this->removeInvoicePdf($generatedPdfPath);
            throw $exception;
        }
    }

    private function validateCounterSelection(int $companyId, int $counterLimit, array $counterIds, ?int $exceptSubscriptionId = null): void
    {
        if (count($counterIds) > $counterLimit) {
            throw new BadRequestHttpException('O plano contratado permite no máximo ' . $counterLimit . ' contadores.');
        }
        if ($counterIds === []) {
            return;
        }

        $parameters = [':empresa_id' => $companyId];
        $counterParameters = [];
        foreach ($counterIds as $index => $counterId) {
            $parameter = ':counter_' . $index;
            $counterParameters[] = $parameter;
            $parameters[$parameter] = $counterId;
        }
        $ownedCounterIds = Yii::$app->db->createCommand(
            'SELECT c.[[id]] FROM {{%contador}} c '
            . 'INNER JOIN {{%zona}} z ON z.[[id]] = c.[[zona_id]] '
            . 'WHERE z.[[empresa_id]] = :empresa_id AND c.[[id]] IN (' . implode(', ', $counterParameters) . ') FOR UPDATE',
            $parameters
        )->queryColumn();
        if (count($ownedCounterIds) !== count($counterIds)) {
            throw new BadRequestHttpException('Só pode associar contadores pertencentes à sua empresa.');
        }

        $assignedQuery = (new Query())
            ->select('sc.contador_id')
            ->from(['sc' => '{{%subscricao_contador}}'])
            ->innerJoin(['s' => '{{%subscricao}}'], 's.id = sc.subscricao_id')
            ->where(['in', 'sc.contador_id', $counterIds])
            ->andWhere(['in', 's.estado', [
                Subscricao::ESTADO_ATIVA,
                Subscricao::ESTADO_PENDENTE,
                Subscricao::ESTADO_SUSPENSA,
            ]]);
        if ($exceptSubscriptionId !== null) {
            $assignedQuery->andWhere(['<>', 'sc.subscricao_id', $exceptSubscriptionId]);
        }
        if ($assignedQuery->column() !== []) {
            throw new BadRequestHttpException('Um ou mais contadores já estão associados a outra subscrição em vigor.');
        }
    }

    private function syncCounters(Subscricao $subscription, array $counterIds): void
    {
        Yii::$app->db->createCommand()
            ->delete('{{%subscricao_contador}}', ['subscricao_id' => $subscription->id])
            ->execute();
        if ($counterIds !== []) {
            $rows = array_map(
                static fn(int $counterId): array => [(int) $subscription->id, $counterId],
                $counterIds
            );
            Yii::$app->db->createCommand()
                ->batchInsert('{{%subscricao_contador}}', ['subscricao_id', 'contador_id'], $rows)
                ->execute();
        }
    }

    private function postedCounterIds(): ?array
    {
        $posted = Yii::$app->request->post('counterIds', []);
        if (!is_array($posted)) {
            return null;
        }

        $ids = [];
        foreach ($posted as $value) {
            $id = filter_var($value, FILTER_VALIDATE_INT);
            if ($id === false || $id < 1) {
                return null;
            }
            $ids[] = $id;
        }

        return array_values(array_unique($ids));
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

    private function nextPeriodStart(Subscricao $subscription): ?string
    {
        if ($this->hasInvoicesWithoutPeriod((int) $subscription->id)) {
            return null;
        }
        $lastInvoice = FaturaSubscricao::find()
            ->where(['subscricao_id' => $subscription->id])
            ->andWhere(['not', ['periodo_fim' => null]])
            ->orderBy(['periodo_fim' => SORT_DESC])
            ->one();

        return $lastInvoice === null
            ? $subscription->data_inicio
            : (new \DateTimeImmutable($lastInvoice->periodo_fim))->modify('+1 day')->format('Y-m-d');
    }

    private function hasInvoicesWithoutPeriod(int $subscriptionId): bool
    {
        return FaturaSubscricao::find()
            ->where(['subscricao_id' => $subscriptionId])
            ->andWhere(['or', ['periodo_inicio' => null], ['periodo_fim' => null]])
            ->exists();
    }

    private function findCompany(): ?Empresa
    {
        return Empresa::find()->where(['user_id' => Yii::$app->user->id])->one();
    }

    private function findCurrentCompany(): Empresa
    {
        $company = $this->findCompany();
        if ($company === null) {
            throw new ForbiddenHttpException('Esta conta ainda não está associada a uma empresa cliente.');
        }

        return $company;
    }

    private function findCurrentSubscription(int $companyId): ?Subscricao
    {
        return Subscricao::find()
            ->with(['plano', 'contadors'])
            ->where(['empresa_id' => $companyId])
            ->andWhere(['in', 'estado', [
                Subscricao::ESTADO_ATIVA,
                Subscricao::ESTADO_PENDENTE,
                Subscricao::ESTADO_SUSPENSA,
            ]])
            ->orderBy(['id' => SORT_DESC])
            ->one();
    }

    private function findCompanyCounters(int $companyId): array
    {
        return Contador::find()
            ->alias('c')
            ->innerJoin(['z' => '{{%zona}}'], 'z.id = c.zona_id')
            ->where(['z.empresa_id' => $companyId])
            ->orderBy(['c.numero_serie' => SORT_ASC])
            ->all();
    }

    private function findOwnedInvoice(int $id, int $companyId): FaturaSubscricao
    {
        $invoice = FaturaSubscricao::find()
            ->alias('f')
            ->innerJoin(['s' => '{{%subscricao}}'], 's.id = f.subscricao_id')
            ->with(['subscricao.empresa', 'subscricao.plano', 'pagamentos'])
            ->where(['f.id' => $id, 's.empresa_id' => $companyId])
            ->one();
        if ($invoice === null) {
            throw new NotFoundHttpException('Fatura não encontrada.');
        }

        return $invoice;
    }

    private function getInvoicePdfPath(FaturaSubscricao $invoice): string
    {
        $filename = $invoice->getNumeroFatura() . '.pdf';
        if (!preg_match('/\AFAT-\d{4}-\d{6,}\.pdf\z/', $filename)) {
            throw new \RuntimeException('O número da fatura não pode ser utilizado como nome de ficheiro.');
        }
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
        $pdf->loadHtml($this->renderPartial('@backend/views/subscription/pdf', [
            'model' => $invoice,
            'issuer' => $issuer,
        ]), 'UTF-8');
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
            Yii::warning('Não foi possível remover um PDF após o rollback: ' . $path, __METHOD__);
        }
    }
}

<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "fatura_subscricao".
 *
 * @property int $id
 * @property int $subscricao_id
 * @property float $valor
 * @property string $data_emissao
 * @property string $data_vencimento
 * @property string $estado_pagamento
 * @property string|null $data_pagamento
 * @property string|null $periodo_inicio
 * @property string|null $periodo_fim
 * @property string|null $plano_nome
 * @property string|null $periodicidade
 * @property string|null $pdf_path
 *
 * @property Subscricao $subscricao
 * @property PagamentoFaturaSubscricao[] $pagamentos
 */
class FaturaSubscricao extends \yii\db\ActiveRecord
{

    /**
     * ENUM field values
     */
    const ESTADO_PAGAMENTO_PENDENTE = 'pendente';
    const ESTADO_PAGAMENTO_PAGA = 'paga';
    const ESTADO_PAGAMENTO_ATRASADA = 'atrasada';
    const ESTADO_PAGAMENTO_CANCELADA = 'cancelada';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'fatura_subscricao';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['data_pagamento', 'plano_nome', 'periodicidade', 'pdf_path'], 'default', 'value' => null],
            [['estado_pagamento'], 'default', 'value' => 'pendente'],
            [['subscricao_id', 'valor', 'data_emissao', 'data_vencimento'], 'required'],
            [['subscricao_id'], 'integer'],
            [['valor'], 'number', 'min' => 0],
            [['data_emissao', 'data_vencimento', 'data_pagamento', 'periodo_inicio', 'periodo_fim'], 'date', 'format' => 'php:Y-m-d'],
            [['estado_pagamento'], 'string'],
            [['pdf_path'], 'string', 'max' => 255],
            [['plano_nome'], 'string', 'max' => 100],
            [['periodicidade'], 'string', 'max' => 20],
            ['estado_pagamento', 'in', 'range' => array_keys(self::optsEstadoPagamento())],
            [['subscricao_id'], 'exist', 'skipOnError' => true, 'targetClass' => Subscricao::class, 'targetAttribute' => ['subscricao_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'subscricao_id' => 'Subscricao ID',
            'valor' => 'Valor',
            'data_emissao' => 'Data Emissao',
            'data_vencimento' => 'Data Vencimento',
            'estado_pagamento' => 'Estado Pagamento',
            'data_pagamento' => 'Data Pagamento',
            'periodo_inicio' => 'Início do período',
            'periodo_fim' => 'Fim do período',
            'plano_nome' => 'Plano faturado',
            'periodicidade' => 'Periodicidade faturada',
            'pdf_path' => 'Ficheiro PDF',
        ];
    }

    public function getNumeroFatura(): string
    {
        return sprintf('FAT-%s-%06d', substr((string) $this->data_emissao, 0, 4), (int) $this->id);
    }

    /**
     * Gets query for [[Subscricao]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getSubscricao()
    {
        return $this->hasOne(Subscricao::class, ['id' => 'subscricao_id']);
    }

    public function getPagamentos()
    {
        return $this->hasMany(PagamentoFaturaSubscricao::class, ['fatura_subscricao_id' => 'id'])
            ->orderBy(['data_pagamento' => SORT_DESC, 'id' => SORT_DESC]);
    }


    /**
     * column estado_pagamento ENUM value labels
     * @return string[]
     */
    public static function optsEstadoPagamento()
    {
        return [
            self::ESTADO_PAGAMENTO_PENDENTE => 'pendente',
            self::ESTADO_PAGAMENTO_PAGA => 'paga',
            self::ESTADO_PAGAMENTO_ATRASADA => 'atrasada',
            self::ESTADO_PAGAMENTO_CANCELADA => 'cancelada',
        ];
    }

    /**
     * @return string
     */
    public function displayEstadoPagamento()
    {
        return self::optsEstadoPagamento()[$this->estado_pagamento];
    }

    /**
     * @return bool
     */
    public function isEstadoPagamentoPendente()
    {
        return $this->estado_pagamento === self::ESTADO_PAGAMENTO_PENDENTE;
    }

    public function setEstadoPagamentoToPendente()
    {
        $this->estado_pagamento = self::ESTADO_PAGAMENTO_PENDENTE;
    }

    /**
     * @return bool
     */
    public function isEstadoPagamentoPaga()
    {
        return $this->estado_pagamento === self::ESTADO_PAGAMENTO_PAGA;
    }

    public function setEstadoPagamentoToPaga()
    {
        $this->estado_pagamento = self::ESTADO_PAGAMENTO_PAGA;
    }

    /**
     * @return bool
     */
    public function isEstadoPagamentoAtrasada()
    {
        return $this->estado_pagamento === self::ESTADO_PAGAMENTO_ATRASADA;
    }

    public function setEstadoPagamentoToAtrasada()
    {
        $this->estado_pagamento = self::ESTADO_PAGAMENTO_ATRASADA;
    }

    /**
     * @return bool
     */
    public function isEstadoPagamentoCancelada()
    {
        return $this->estado_pagamento === self::ESTADO_PAGAMENTO_CANCELADA;
    }

    public function setEstadoPagamentoToCancelada()
    {
        $this->estado_pagamento = self::ESTADO_PAGAMENTO_CANCELADA;
    }
}

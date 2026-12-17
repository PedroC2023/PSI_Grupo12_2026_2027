<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;

/**
 * Registo imutável de um pagamento de uma fatura de subscrição.
 *
 * @property int $id
 * @property int $fatura_subscricao_id
 * @property float $valor
 * @property string $data_pagamento
 * @property string|null $metodo
 * @property string|null $referencia
 * @property int|null $registado_por
 * @property FaturaSubscricao $faturaSubscricao
 */
class PagamentoFaturaSubscricao extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%pagamento_fatura_subscricao}}';
    }

    public function rules(): array
    {
        return [
            [['metodo', 'referencia', 'registado_por'], 'default', 'value' => null],
            [['fatura_subscricao_id', 'valor', 'data_pagamento'], 'required'],
            [['fatura_subscricao_id', 'registado_por'], 'integer'],
            [['valor'], 'number', 'min' => 0],
            [['data_pagamento'], 'date', 'format' => 'php:Y-m-d H:i:s'],
            [['metodo'], 'string', 'max' => 50],
            ['metodo', 'in', 'range' => ['transferencia', 'cartao', 'outro'], 'skipOnEmpty' => true],
            [['referencia'], 'string', 'max' => 150],
            [
                ['fatura_subscricao_id'],
                'exist',
                'skipOnError' => true,
                'targetClass' => FaturaSubscricao::class,
                'targetAttribute' => ['fatura_subscricao_id' => 'id'],
            ],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'valor' => 'Valor',
            'data_pagamento' => 'Data e hora do pagamento',
            'metodo' => 'Método de pagamento',
            'referencia' => 'Referência',
        ];
    }

    public function getFaturaSubscricao()
    {
        return $this->hasOne(FaturaSubscricao::class, ['id' => 'fatura_subscricao_id']);
    }
}

<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "estimativa".
 *
 * @property int $id
 * @property int $leitura_id
 * @property int $tarifario_id
 * @property float $consumo_estimado_m3
 * @property float $custo_agua
 * @property float $custo_saneamento
 * @property float $taxa_recursos_hidricos
 * @property float $iva
 * @property float $custo_estimado_total
 * @property string $data
 *
 * @property Leitura $leitura
 * @property Tarifario $tarifario
 */
class Estimativa extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'estimativa';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['leitura_id', 'tarifario_id', 'consumo_estimado_m3', 'custo_agua', 'custo_saneamento', 'taxa_recursos_hidricos', 'iva', 'custo_estimado_total', 'data'], 'required'],
            [['leitura_id', 'tarifario_id'], 'integer'],
            [['consumo_estimado_m3', 'custo_agua', 'custo_saneamento', 'taxa_recursos_hidricos', 'iva', 'custo_estimado_total'], 'number'],
            [['data'], 'safe'],
            [['leitura_id'], 'unique'],
            [['leitura_id'], 'exist', 'skipOnError' => true, 'targetClass' => Leitura::class, 'targetAttribute' => ['leitura_id' => 'id']],
            [['tarifario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Tarifario::class, 'targetAttribute' => ['tarifario_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'leitura_id' => 'Leitura ID',
            'tarifario_id' => 'Tarifario ID',
            'consumo_estimado_m3' => 'Consumo Estimado M3',
            'custo_agua' => 'Custo Agua',
            'custo_saneamento' => 'Custo Saneamento',
            'taxa_recursos_hidricos' => 'Taxa Recursos Hidricos',
            'iva' => 'Iva',
            'custo_estimado_total' => 'Custo Estimado Total',
            'data' => 'Data',
        ];
    }

    /**
     * Gets query for [[Leitura]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getLeitura()
    {
        return $this->hasOne(Leitura::class, ['id' => 'leitura_id']);
    }

    /**
     * Gets query for [[Tarifario]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTarifario()
    {
        return $this->hasOne(Tarifario::class, ['id' => 'tarifario_id']);
    }

}

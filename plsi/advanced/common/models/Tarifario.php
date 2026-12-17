<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "tarifario".
 *
 * @property int $id
 * @property int $empresa_id
 * @property string $nome
 * @property float $tarifa_fixa_mensal
 * @property float $taxa_recursos_hidricos
 * @property float $iva_percentagem
 * @property string $data_inicio_vigencia
 * @property string|null $data_fim_vigencia
 *
 * @property Empresa $empresa
 * @property Estimativa[] $estimativas
 * @property TipoTarifario[] $tipoTarifarios
 */
class Tarifario extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'tarifario';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['data_fim_vigencia'], 'default', 'value' => null],
            [['empresa_id', 'nome', 'tarifa_fixa_mensal', 'taxa_recursos_hidricos', 'iva_percentagem', 'data_inicio_vigencia'], 'required'],
            [['empresa_id'], 'integer'],
            [['tarifa_fixa_mensal', 'taxa_recursos_hidricos', 'iva_percentagem'], 'number'],
            [['data_inicio_vigencia', 'data_fim_vigencia'], 'safe'],
            [['nome'], 'string', 'max' => 150],
            [['empresa_id'], 'exist', 'skipOnError' => true, 'targetClass' => Empresa::class, 'targetAttribute' => ['empresa_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'empresa_id' => 'Empresa ID',
            'nome' => 'Nome',
            'tarifa_fixa_mensal' => 'Tarifa Fixa Mensal',
            'taxa_recursos_hidricos' => 'Taxa Recursos Hidricos',
            'iva_percentagem' => 'Iva Percentagem',
            'data_inicio_vigencia' => 'Data Inicio Vigencia',
            'data_fim_vigencia' => 'Data Fim Vigencia',
        ];
    }

    /**
     * Gets query for [[Empresa]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getEmpresa()
    {
        return $this->hasOne(Empresa::class, ['id' => 'empresa_id']);
    }

    /**
     * Gets query for [[Estimativas]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getEstimativas()
    {
        return $this->hasMany(Estimativa::class, ['tarifario_id' => 'id']);
    }

    /**
     * Gets query for [[TipoTarifarios]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTipoTarifarios()
    {
        return $this->hasMany(TipoTarifario::class, ['tarifario_id' => 'id']);
    }

}

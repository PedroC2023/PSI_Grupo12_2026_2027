<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "tipo_tarifario".
 *
 * @property int $id
 * @property int $tarifario_id
 * @property string $tipo
 * @property int $num_escalao
 * @property float $limite_inferior_m3
 * @property float|null $limite_superior_m3
 * @property float $preco_por_m3
 *
 * @property Tarifario $tarifario
 */
class TipoTarifario extends \yii\db\ActiveRecord
{

    /**
     * ENUM field values
     */
    const TIPO_AGUA = 'agua';
    const TIPO_SANEAMENTO = 'saneamento';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'tipo_tarifario';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['limite_superior_m3'], 'default', 'value' => null],
            [['tarifario_id', 'tipo', 'num_escalao', 'limite_inferior_m3', 'preco_por_m3'], 'required'],
            [['tarifario_id', 'num_escalao'], 'integer'],
            [['tipo'], 'string'],
            [['limite_inferior_m3', 'limite_superior_m3', 'preco_por_m3'], 'number'],
            ['tipo', 'in', 'range' => array_keys(self::optsTipo())],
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
            'tarifario_id' => 'Tarifario ID',
            'tipo' => 'Tipo',
            'num_escalao' => 'Num Escalao',
            'limite_inferior_m3' => 'Limite Inferior M3',
            'limite_superior_m3' => 'Limite Superior M3',
            'preco_por_m3' => 'Preco Por M3',
        ];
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


    /**
     * column tipo ENUM value labels
     * @return string[]
     */
    public static function optsTipo()
    {
        return [
            self::TIPO_AGUA => 'agua',
            self::TIPO_SANEAMENTO => 'saneamento',
        ];
    }

    /**
     * @return string
     */
    public function displayTipo()
    {
        return self::optsTipo()[$this->tipo];
    }

    /**
     * @return bool
     */
    public function isTipoAgua()
    {
        return $this->tipo === self::TIPO_AGUA;
    }

    public function setTipoToAgua()
    {
        $this->tipo = self::TIPO_AGUA;
    }

    /**
     * @return bool
     */
    public function isTipoSaneamento()
    {
        return $this->tipo === self::TIPO_SANEAMENTO;
    }

    public function setTipoToSaneamento()
    {
        $this->tipo = self::TIPO_SANEAMENTO;
    }
}

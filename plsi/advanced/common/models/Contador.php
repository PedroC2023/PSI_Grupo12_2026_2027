<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "contador".
 *
 * @property int $id
 * @property int $zona_id
 * @property string $numero_serie
 * @property string $localizacao_na_zona
 * @property string $estado
 *
 * @property Leitura[] $leituras
 * @property ModeradorContador[] $moderadorContadors
 * @property Zona $zona
 */
class Contador extends \yii\db\ActiveRecord
{

    /**
     * ENUM field values
     */
    const ESTADO_PENDENTE_VERIFICACAO = 'pendente_verificacao';
    const ESTADO_OPERACIONAL = 'operacional';
    const ESTADO_INATIVO = 'inativo';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'contador';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['estado'], 'default', 'value' => 'pendente_verificacao'],
            [['zona_id', 'numero_serie', 'localizacao_na_zona'], 'required'],
            [['zona_id'], 'integer'],
            [['estado'], 'string'],
            [['numero_serie'], 'string', 'max' => 100],
            [['localizacao_na_zona'], 'string', 'max' => 255],
            ['estado', 'in', 'range' => array_keys(self::optsEstado())],
            [['numero_serie'], 'unique'],
            [['zona_id'], 'exist', 'skipOnError' => true, 'targetClass' => Zona::class, 'targetAttribute' => ['zona_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'zona_id' => 'Zona ID',
            'numero_serie' => 'Numero Serie',
            'localizacao_na_zona' => 'Localizacao Na Zona',
            'estado' => 'Estado',
        ];
    }

    /**
     * Gets query for [[Leituras]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getLeituras()
    {
        return $this->hasMany(Leitura::class, ['contador_id' => 'id']);
    }

    /**
     * Gets query for [[ModeradorContadors]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getModeradorContadors()
    {
        return $this->hasMany(ModeradorContador::class, ['contador_id' => 'id']);
    }

    /**
     * Gets query for [[Zona]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getZona()
    {
        return $this->hasOne(Zona::class, ['id' => 'zona_id']);
    }


    /**
     * column estado ENUM value labels
     * @return string[]
     */
    public static function optsEstado()
    {
        return [
            self::ESTADO_PENDENTE_VERIFICACAO => 'pendente_verificacao',
            self::ESTADO_OPERACIONAL => 'operacional',
            self::ESTADO_INATIVO => 'inativo',
        ];
    }

    /**
     * @return string
     */
    public function displayEstado()
    {
        return self::optsEstado()[$this->estado];
    }

    /**
     * @return bool
     */
    public function isEstadoPendenteverificacao()
    {
        return $this->estado === self::ESTADO_PENDENTE_VERIFICACAO;
    }

    public function setEstadoToPendenteverificacao()
    {
        $this->estado = self::ESTADO_PENDENTE_VERIFICACAO;
    }

    /**
     * @return bool
     */
    public function isEstadoOperacional()
    {
        return $this->estado === self::ESTADO_OPERACIONAL;
    }

    public function setEstadoToOperacional()
    {
        $this->estado = self::ESTADO_OPERACIONAL;
    }

    /**
     * @return bool
     */
    public function isEstadoInativo()
    {
        return $this->estado === self::ESTADO_INATIVO;
    }

    public function setEstadoToInativo()
    {
        $this->estado = self::ESTADO_INATIVO;
    }
}

<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "leitura".
 *
 * @property int $id
 * @property int $contador_id
 * @property int $moderador_id
 * @property string $data_leitura
 * @property float|null $valor
 * @property string $estado
 * @property string|null $motivo
 * @property string|null $foto
 *
 * @property Contador $contador
 * @property Estimativa $estimativa
 */
class Leitura extends \yii\db\ActiveRecord
{

    /**
     * ENUM field values
     */
    const ESTADO_AGENDADA = 'agendada';
    const ESTADO_CONCLUIDA = 'concluida';
    const ESTADO_NAO_REALIZADA = 'nao_realizada';
    const ESTADO_CANCELADA = 'cancelada';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'leitura';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['valor', 'motivo', 'foto'], 'default', 'value' => null],
            [['estado'], 'default', 'value' => 'agendada'],
            [['contador_id', 'moderador_id', 'data_leitura'], 'required'],
            [['contador_id', 'moderador_id'], 'integer'],
            [['data_leitura'], 'safe'],
            [['valor'], 'number'],
            [['estado'], 'string'],
            [['motivo', 'foto'], 'string', 'max' => 255],
            ['estado', 'in', 'range' => array_keys(self::optsEstado())],
            [['contador_id'], 'exist', 'skipOnError' => true, 'targetClass' => Contador::class, 'targetAttribute' => ['contador_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'contador_id' => 'Contador ID',
            'moderador_id' => 'Moderador ID',
            'data_leitura' => 'Data Leitura',
            'valor' => 'Valor',
            'estado' => 'Estado',
            'motivo' => 'Motivo',
            'foto' => 'Foto',
        ];
    }

    /**
     * Gets query for [[Contador]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getContador()
    {
        return $this->hasOne(Contador::class, ['id' => 'contador_id']);
    }

    /**
     * Gets query for [[Estimativa]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getEstimativa()
    {
        return $this->hasOne(Estimativa::class, ['leitura_id' => 'id']);
    }


    /**
     * column estado ENUM value labels
     * @return string[]
     */
    public static function optsEstado()
    {
        return [
            self::ESTADO_AGENDADA => 'agendada',
            self::ESTADO_CONCLUIDA => 'concluida',
            self::ESTADO_NAO_REALIZADA => 'nao_realizada',
            self::ESTADO_CANCELADA => 'cancelada',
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
    public function isEstadoAgendada()
    {
        return $this->estado === self::ESTADO_AGENDADA;
    }

    public function setEstadoToAgendada()
    {
        $this->estado = self::ESTADO_AGENDADA;
    }

    /**
     * @return bool
     */
    public function isEstadoConcluida()
    {
        return $this->estado === self::ESTADO_CONCLUIDA;
    }

    public function setEstadoToConcluida()
    {
        $this->estado = self::ESTADO_CONCLUIDA;
    }

    /**
     * @return bool
     */
    public function isEstadoNaorealizada()
    {
        return $this->estado === self::ESTADO_NAO_REALIZADA;
    }

    public function setEstadoToNaorealizada()
    {
        $this->estado = self::ESTADO_NAO_REALIZADA;
    }

    /**
     * @return bool
     */
    public function isEstadoCancelada()
    {
        return $this->estado === self::ESTADO_CANCELADA;
    }

    public function setEstadoToCancelada()
    {
        $this->estado = self::ESTADO_CANCELADA;
    }
}

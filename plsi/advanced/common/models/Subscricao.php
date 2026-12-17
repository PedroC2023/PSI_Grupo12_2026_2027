<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "subscricao".
 *
 * @property int $id
 * @property int $empresa_id
 * @property int $plano_id
 * @property float $preco_acordado
 * @property int $num_contadores_acordado
 * @property string $periodicidade_acordada
 * @property string $data_inicio
 * @property string|null $data_fim
 * @property string $estado
 *
 * @property Empresa $empresa
 * @property FaturaSubscricao[] $faturaSubscricaos
 * @property Plano $plano
 * @property Contador[] $contadors
 */
class Subscricao extends \yii\db\ActiveRecord
{

    /**
     * ENUM field values
     */
    const PERIODICIDADE_ACORDADA_MENSAL = 'mensal';
    const PERIODICIDADE_ACORDADA_ANUAL = 'anual';
    const ESTADO_ATIVA = 'ativa';
    const ESTADO_PENDENTE = 'pendente';
    const ESTADO_SUSPENSA = 'suspensa';
    const ESTADO_CANCELADA = 'cancelada';
    const ESTADO_EXPIRADA = 'expirada';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'subscricao';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['data_fim'], 'default', 'value' => null],
            [['estado'], 'default', 'value' => 'ativa'],
            [['empresa_id', 'plano_id', 'preco_acordado', 'num_contadores_acordado', 'periodicidade_acordada', 'data_inicio'], 'required'],
            [['empresa_id', 'plano_id', 'num_contadores_acordado'], 'integer', 'min' => 0],
            [['preco_acordado'], 'number', 'min' => 0],
            [['periodicidade_acordada'], 'string'],
            [['estado'], 'string', 'max' => 20],
            [['data_inicio', 'data_fim'], 'date', 'format' => 'php:Y-m-d'],
            ['data_fim', 'compare', 'compareAttribute' => 'data_inicio', 'operator' => '>=', 'when' => static fn(self $model): bool => $model->data_fim !== null && $model->data_fim !== ''],
            ['periodicidade_acordada', 'in', 'range' => array_keys(self::optsPeriodicidadeAcordada())],
            ['estado', 'in', 'range' => array_keys(self::optsEstado())],
            [['empresa_id'], 'exist', 'skipOnError' => true, 'targetClass' => Empresa::class, 'targetAttribute' => ['empresa_id' => 'id']],
            [['plano_id'], 'exist', 'skipOnError' => true, 'targetClass' => Plano::class, 'targetAttribute' => ['plano_id' => 'id']],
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
            'plano_id' => 'Plano ID',
            'preco_acordado' => 'Preco Acordado',
            'num_contadores_acordado' => 'Limite contratado de contadores',
            'periodicidade_acordada' => 'Periodicidade Acordada',
            'data_inicio' => 'Data Inicio',
            'data_fim' => 'Data Fim',
            'estado' => 'Estado',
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
     * Gets query for [[FaturaSubscricaos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getFaturaSubscricaos()
    {
        return $this->hasMany(FaturaSubscricao::class, ['subscricao_id' => 'id']);
    }

    /**
     * Gets query for [[Plano]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPlano()
    {
        return $this->hasOne(Plano::class, ['id' => 'plano_id']);
    }

    public function getContadors()
    {
        return $this->hasMany(Contador::class, ['id' => 'contador_id'])
            ->viaTable('subscricao_contador', ['subscricao_id' => 'id']);
    }

    public function getPrecoMensal(): float
    {
        return Plano::precoMensalEquivalente($this->preco_acordado, $this->periodicidade_acordada);
    }


    /**
     * column periodicidade_acordada ENUM value labels
     * @return string[]
     */
    public static function optsPeriodicidadeAcordada()
    {
        return [
            self::PERIODICIDADE_ACORDADA_MENSAL => 'mensal',
            self::PERIODICIDADE_ACORDADA_ANUAL => 'anual',
        ];
    }

    /**
     * column estado ENUM value labels
     * @return string[]
     */
    public static function optsEstado()
    {
        return [
            self::ESTADO_ATIVA => 'ativa',
            self::ESTADO_PENDENTE => 'pendente',
            self::ESTADO_SUSPENSA => 'suspensa',
            self::ESTADO_CANCELADA => 'cancelada',
            self::ESTADO_EXPIRADA => 'expirada',
        ];
    }

    /**
     * @return string
     */
    public function displayPeriodicidadeAcordada()
    {
        return self::optsPeriodicidadeAcordada()[$this->periodicidade_acordada];
    }

    /**
     * @return bool
     */
    public function isPeriodicidadeAcordadaMensal()
    {
        return $this->periodicidade_acordada === self::PERIODICIDADE_ACORDADA_MENSAL;
    }

    public function setPeriodicidadeAcordadaToMensal()
    {
        $this->periodicidade_acordada = self::PERIODICIDADE_ACORDADA_MENSAL;
    }

    /**
     * @return bool
     */
    public function isPeriodicidadeAcordadaAnual()
    {
        return $this->periodicidade_acordada === self::PERIODICIDADE_ACORDADA_ANUAL;
    }

    public function setPeriodicidadeAcordadaToAnual()
    {
        $this->periodicidade_acordada = self::PERIODICIDADE_ACORDADA_ANUAL;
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
    public function isEstadoAtiva()
    {
        return $this->estado === self::ESTADO_ATIVA;
    }

    public function setEstadoToAtiva()
    {
        $this->estado = self::ESTADO_ATIVA;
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

    /**
     * @return bool
     */
    public function isEstadoExpirada()
    {
        return $this->estado === self::ESTADO_EXPIRADA;
    }

    public function setEstadoToExpirada()
    {
        $this->estado = self::ESTADO_EXPIRADA;
    }
}

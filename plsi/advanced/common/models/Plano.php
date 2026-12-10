<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "plano".
 *
 * @property int $id
 * @property string $nome
 * @property int $num_leituras_max_ano
 * @property int $num_contadores_max
 * @property string $periodicidade
 * @property float $preco
 * @property string|null $descricao
 *
 * @property Subscricao[] $subscricaos
 */
class Plano extends \yii\db\ActiveRecord
{

    /**
     * ENUM field values
     */
    const PERIODICIDADE_MENSAL = 'mensal';
    const PERIODICIDADE_ANUAL = 'anual';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'plano';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['descricao'], 'default', 'value' => null],
            [['nome', 'num_leituras_max_ano', 'num_contadores_max', 'periodicidade', 'preco'], 'required'],
            [['num_leituras_max_ano', 'num_contadores_max'], 'integer', 'min' => 1],
            [['periodicidade'], 'string'],
            [['preco'], 'number', 'min' => 0, 'max' => 9999999999.99],
            [['preco'], 'match', 'pattern' => '/^\d+(?:\.\d{1,2})?$/D', 'message' => 'Indique um preço com, no máximo, duas casas decimais.'],
            [['nome'], 'string', 'max' => 100],
            [['descricao'], 'string', 'max' => 255],
            ['periodicidade', 'in', 'range' => array_keys(self::optsPeriodicidade())],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'nome' => 'Nome',
            'num_leituras_max_ano' => 'Num Leituras Max Ano',
            'num_contadores_max' => 'Limite de contadores',
            'periodicidade' => 'Periodicidade',
            'preco' => 'Preco',
            'descricao' => 'Descricao',
        ];
    }

    /**
     * Gets query for [[Subscricaos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getSubscricaos()
    {
        return $this->hasMany(Subscricao::class, ['plano_id' => 'id']);
    }

    public function getPrecoMensal(): float
    {
        return self::precoMensalEquivalente($this->preco, $this->periodicidade);
    }

    public static function precoMensalEquivalente(float|int|string $preco, string $periodicidade): float
    {
        return $periodicidade === self::PERIODICIDADE_ANUAL
            ? (float) $preco / 12
            : (float) $preco;
    }


    /**
     * column periodicidade ENUM value labels
     * @return string[]
     */
    public static function optsPeriodicidade()
    {
        return [
            self::PERIODICIDADE_MENSAL => 'mensal',
            self::PERIODICIDADE_ANUAL => 'anual',
        ];
    }

    /**
     * @return string
     */
    public function displayPeriodicidade()
    {
        return self::optsPeriodicidade()[$this->periodicidade];
    }

    /**
     * @return bool
     */
    public function isPeriodicidadeMensal()
    {
        return $this->periodicidade === self::PERIODICIDADE_MENSAL;
    }

    public function setPeriodicidadeToMensal()
    {
        $this->periodicidade = self::PERIODICIDADE_MENSAL;
    }

    /**
     * @return bool
     */
    public function isPeriodicidadeAnual()
    {
        return $this->periodicidade === self::PERIODICIDADE_ANUAL;
    }

    public function setPeriodicidadeToAnual()
    {
        $this->periodicidade = self::PERIODICIDADE_ANUAL;
    }
}

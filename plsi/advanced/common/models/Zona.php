<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "zona".
 *
 * @property int $id
 * @property int $empresa_id
 * @property string $nome
 * @property int $num_leituras_ano
 *
 * @property Contador[] $contadors
 * @property Empresa $empresa
 */
class Zona extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'zona';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['empresa_id', 'nome', 'num_leituras_ano'], 'required'],
            [['empresa_id', 'num_leituras_ano'], 'integer'],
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
            'num_leituras_ano' => 'Num Leituras Ano',
        ];
    }

    /**
     * Gets query for [[Contadors]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getContadors()
    {
        return $this->hasMany(Contador::class, ['zona_id' => 'id']);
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

}

<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "empresa".
 *
 * @property int $id
 * @property int $user_id
 * @property string $nif
 * @property string $nome_empresa
 * @property string $morada_fiscal
 *
 * @property Subscricao[] $subscricaos
 * @property Tarifario[] $tarifarios
 * @property Zona[] $zonas
 */
class Empresa extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'empresa';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['user_id', 'nif', 'nome_empresa', 'morada_fiscal'], 'required'],
            [['user_id'], 'integer'],
            [['nif'], 'string', 'max' => 20],
            [['nome_empresa'], 'string', 'max' => 150],
            [['morada_fiscal'], 'string', 'max' => 255],
            [['user_id'], 'unique'],
            [['nif'], 'unique'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'user_id' => 'User ID',
            'nif' => 'Nif',
            'nome_empresa' => 'Nome Empresa',
            'morada_fiscal' => 'Morada Fiscal',
        ];
    }

    /**
     * Gets query for [[Subscricaos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getSubscricaos()
    {
        return $this->hasMany(Subscricao::class, ['empresa_id' => 'id']);
    }

    /**
     * Gets query for [[Tarifarios]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTarifarios()
    {
        return $this->hasMany(Tarifario::class, ['empresa_id' => 'id']);
    }

    /**
     * Gets query for [[Zonas]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getZonas()
    {
        return $this->hasMany(Zona::class, ['empresa_id' => 'id']);
    }

}

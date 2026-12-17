<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "moderador_contador".
 *
 * @property int $id
 * @property int $contador_id
 * @property int $moderador_id
 * @property string $data_inicio
 * @property string|null $data_fim
 *
 * @property Contador $contador
 */
class ModeradorContador extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'moderador_contador';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['data_fim'], 'default', 'value' => null],
            [['contador_id', 'moderador_id', 'data_inicio'], 'required'],
            [['contador_id', 'moderador_id'], 'integer'],
            [['data_inicio', 'data_fim'], 'safe'],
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
            'data_inicio' => 'Data Inicio',
            'data_fim' => 'Data Fim',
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

}

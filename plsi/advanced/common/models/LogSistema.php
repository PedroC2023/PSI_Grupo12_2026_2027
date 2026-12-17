<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "log_sistema".
 *
 * @property int $id
 * @property int $user_id
 * @property string $acao
 * @property string $data
 */
class LogSistema extends \yii\db\ActiveRecord
{

    /**
     * ENUM field values
     */
    const ACAO_CRIAR_ZONA = 'criar_zona';
    const ACAO_EDITAR_ZONA = 'editar_zona';
    const ACAO_CRIAR_TARIFARIO = 'criar_tarifario';
    const ACAO_EDITAR_TARIFARIO = 'editar_tarifario';
    const ACAO_GERIR_PLANO = 'gerir_plano';
    const ACAO_GERIR_CONTA = 'gerir_conta';
    const ACAO_ATRIBUIR_MODERADOR = 'atribuir_moderador';
    const ACAO_OUTRO = 'outro';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'log_sistema';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['user_id', 'acao'], 'required'],
            [['user_id'], 'integer'],
            [['acao'], 'string'],
            [['data'], 'safe'],
            ['acao', 'in', 'range' => array_keys(self::optsAcao())],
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
            'acao' => 'Acao',
            'data' => 'Data',
        ];
    }


    /**
     * column acao ENUM value labels
     * @return string[]
     */
    public static function optsAcao()
    {
        return [
            self::ACAO_CRIAR_ZONA => 'criar_zona',
            self::ACAO_EDITAR_ZONA => 'editar_zona',
            self::ACAO_CRIAR_TARIFARIO => 'criar_tarifario',
            self::ACAO_EDITAR_TARIFARIO => 'editar_tarifario',
            self::ACAO_GERIR_PLANO => 'gerir_plano',
            self::ACAO_GERIR_CONTA => 'gerir_conta',
            self::ACAO_ATRIBUIR_MODERADOR => 'atribuir_moderador',
            self::ACAO_OUTRO => 'outro',
        ];
    }

    /**
     * @return string
     */
    public function displayAcao()
    {
        return self::optsAcao()[$this->acao];
    }

    /**
     * @return bool
     */
    public function isAcaoCriarzona()
    {
        return $this->acao === self::ACAO_CRIAR_ZONA;
    }

    public function setAcaoToCriarzona()
    {
        $this->acao = self::ACAO_CRIAR_ZONA;
    }

    /**
     * @return bool
     */
    public function isAcaoEditarzona()
    {
        return $this->acao === self::ACAO_EDITAR_ZONA;
    }

    public function setAcaoToEditarzona()
    {
        $this->acao = self::ACAO_EDITAR_ZONA;
    }

    /**
     * @return bool
     */
    public function isAcaoCriartarifario()
    {
        return $this->acao === self::ACAO_CRIAR_TARIFARIO;
    }

    public function setAcaoToCriartarifario()
    {
        $this->acao = self::ACAO_CRIAR_TARIFARIO;
    }

    /**
     * @return bool
     */
    public function isAcaoEditartarifario()
    {
        return $this->acao === self::ACAO_EDITAR_TARIFARIO;
    }

    public function setAcaoToEditartarifario()
    {
        $this->acao = self::ACAO_EDITAR_TARIFARIO;
    }

    /**
     * @return bool
     */
    public function isAcaoGerirplano()
    {
        return $this->acao === self::ACAO_GERIR_PLANO;
    }

    public function setAcaoToGerirplano()
    {
        $this->acao = self::ACAO_GERIR_PLANO;
    }

    /**
     * @return bool
     */
    public function isAcaoGerirconta()
    {
        return $this->acao === self::ACAO_GERIR_CONTA;
    }

    public function setAcaoToGerirconta()
    {
        $this->acao = self::ACAO_GERIR_CONTA;
    }

    /**
     * @return bool
     */
    public function isAcaoAtribuirmoderador()
    {
        return $this->acao === self::ACAO_ATRIBUIR_MODERADOR;
    }

    public function setAcaoToAtribuirmoderador()
    {
        $this->acao = self::ACAO_ATRIBUIR_MODERADOR;
    }

    /**
     * @return bool
     */
    public function isAcaoOutro()
    {
        return $this->acao === self::ACAO_OUTRO;
    }

    public function setAcaoToOutro()
    {
        $this->acao = self::ACAO_OUTRO;
    }
}

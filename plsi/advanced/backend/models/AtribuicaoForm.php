<?php

declare(strict_types=1);

namespace backend\models;

use Yii;
use yii\base\Model;
use yii\db\Query;

/**
 * Atribuição de um moderador a um contador (tabela moderador_contador).
 */
final class AtribuicaoForm extends Model
{
    public $contador_id;
    public $moderador_id;
    public $data_inicio;
    public $data_fim;
    public ?int $id = null;

    public function rules(): array
    {
        return [
            [['contador_id', 'moderador_id', 'data_inicio'], 'required'],
            [['contador_id', 'moderador_id'], 'integer'],
            [['data_inicio', 'data_fim'], 'date', 'format' => 'php:Y-m-d'],
            ['data_fim', 'default', 'value' => null],
            ['data_fim', 'compare', 'compareAttribute' => 'data_inicio', 'operator' => '>=', 'type' => 'string',
                'message' => 'A data de fim não pode ser anterior ao início.'],
            ['contador_id', 'validateContador'],
            ['moderador_id', 'validateModerador'],
            ['data_inicio', 'validatePeriodo'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'contador_id' => 'Contador',
            'moderador_id' => 'Moderador',
            'data_inicio' => 'Início',
            'data_fim' => 'Fim (opcional)',
        ];
    }

    public function validateContador(string $attribute): void
    {
        if ($this->id !== null) {
            return;
        }
        if (!(new Query())->from('{{%contador}}')->where(['id' => (int) $this->contador_id])->exists()) {
            $this->addError($attribute, 'O contador selecionado não existe.');
        }
    }

    public function validateModerador(string $attribute): void
    {
        if ($this->id !== null) {
            return;
        }
        if (!array_key_exists((int) $this->moderador_id, self::moderadorOptions())) {
            $this->addError($attribute, 'Selecione um utilizador ativo com o papel de moderador.');
        }
    }

    public function validatePeriodo(string $attribute): void
    {
        if ($this->hasErrors()) {
            return;
        }
        $fim = $this->data_fim === null || $this->data_fim === '' ? null : (string) $this->data_fim;

        $overlap = (new Query())
            ->from('{{%moderador_contador}}')
            ->where(['contador_id' => (int) $this->contador_id])
            ->andWhere(['or', ['data_fim' => null], ['>=', 'data_fim', $this->data_inicio]]);
        if ($fim !== null) {
            $overlap->andWhere(['<=', 'data_inicio', $fim]);
        }
        if ($this->id !== null) {
            $overlap->andWhere(['<>', 'id', $this->id]);
        }
        if ($overlap->exists()) {
            $this->addError($attribute, 'Este contador já tem um moderador atribuído nesse período.');
            return;
        }

        if ($this->id !== null) {
            $outside = self::countScheduledOutside(
                (int) $this->contador_id,
                (int) $this->moderador_id,
                (string) $this->data_inicio,
                $fim
            );
            if ($outside > 0) {
                $this->addError('data_fim', "Existem {$outside} leitura(s) agendada(s) fora deste período. Reagende-as primeiro.");
            }
        }
    }

    public function save(): bool
    {
        if (!$this->validate()) {
            return false;
        }
        $values = [
            'contador_id' => (int) $this->contador_id,
            'moderador_id' => (int) $this->moderador_id,
            'data_inicio' => $this->data_inicio,
            'data_fim' => $this->data_fim === '' ? null : $this->data_fim,
        ];
        $command = Yii::$app->db->createCommand();
        if ($this->id === null) {
            $command->insert('{{%moderador_contador}}', $values)->execute();
        } else {
            $command->update('{{%moderador_contador}}', $values, ['id' => $this->id])->execute();
        }

        return true;
    }

    /** Leituras agendadas deste par contador/moderador fora do período indicado. */
    public static function countScheduledOutside(int $contadorId, int $moderadorId, string $inicio, ?string $fim): int
    {
        $outside = ['or', ['<', 'data_leitura', $inicio]];
        if ($fim !== null) {
            $outside[] = ['>', 'data_leitura', $fim];
        }

        return (int) (new Query())
            ->from('{{%leitura}}')
            ->where(['contador_id' => $contadorId, 'moderador_id' => $moderadorId, 'estado' => 'agendada'])
            ->andWhere($outside)
            ->count();
    }

    /** @return array<int, string> id => "SN — Empresa / Zona" */
    public static function contadorOptions(): array
    {
        $rows = (new Query())
            ->select(['c.id', 'c.numero_serie', 'zona' => 'z.nome', 'empresa' => 'e.nome_empresa'])
            ->from(['c' => '{{%contador}}'])
            ->innerJoin(['z' => '{{%zona}}'], 'z.id = c.zona_id')
            ->innerJoin(['e' => '{{%empresa}}'], 'e.id = z.empresa_id')
            ->orderBy(['e.nome_empresa' => SORT_ASC, 'z.nome' => SORT_ASC, 'c.numero_serie' => SORT_ASC])
            ->all();

        $options = [];
        foreach ($rows as $row) {
            $options[(int) $row['id']] = sprintf('%s — %s / %s', $row['numero_serie'], $row['empresa'], $row['zona']);
        }

        return $options;
    }

    /** @return array<int, string> id => username (utilizadores ativos com o papel "moderador") */
    public static function moderadorOptions(): array
    {
        $ids = Yii::$app->authManager->getUserIdsByRole('moderador');
        if ($ids === []) {
            return [];
        }
        $rows = (new Query())
            ->select(['id', 'username'])
            ->from('{{%user}}')
            ->where(['id' => array_map('intval', $ids), 'status' => 10])
            ->orderBy(['username' => SORT_ASC])
            ->all();

        $options = [];
        foreach ($rows as $row) {
            $options[(int) $row['id']] = (string) $row['username'];
        }

        return $options;
    }
}
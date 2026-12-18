<?php

declare(strict_types=1);

namespace backend\models;

use Yii;
use yii\base\Model;
use yii\db\Query;

/**
 * Agendamento de uma leitura (tabela leitura, estado "agendada") para o moderador
 * atribuído ao contador.
 */
final class AgendamentoForm extends Model
{
    public $atribuicao_id;
    public $data_leitura;
    public ?int $id = null;
    public ?string $originalDate = null;
    private ?array $atribuicao = null;

    public function rules(): array
    {
        return [
            [['atribuicao_id', 'data_leitura'], 'required'],
            ['atribuicao_id', 'integer'],
            ['data_leitura', 'date', 'format' => 'php:Y-m-d'],
            ['data_leitura', 'validateData'],
            ['atribuicao_id', 'validateAtribuicao'],
            ['data_leitura', 'validateDuplicada'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'atribuicao_id' => 'Contador e moderador',
            'data_leitura' => 'Data da leitura',
        ];
    }

    public function validateData(string $attribute): void
    {
        if ($this->id !== null && $this->data_leitura === $this->originalDate) {
            return;
        }
        if ($this->data_leitura < date('Y-m-d')) {
            $this->addError($attribute, 'A data da leitura não pode estar no passado.');
        }
    }

    public function validateAtribuicao(string $attribute): void
    {
        if ($this->hasErrors('data_leitura')) {
            return;
        }
        $row = (new Query())
            ->from('{{%moderador_contador}}')
            ->where(['id' => (int) $this->atribuicao_id])
            ->one();
        if ($row === false) {
            $this->addError($attribute, 'A atribuição selecionada não existe.');
            return;
        }
        if ($this->data_leitura < $row['data_inicio']
            || ($row['data_fim'] !== null && $this->data_leitura > $row['data_fim'])) {
            $this->addError('data_leitura', 'A data tem de estar dentro do período em que o moderador está atribuído ao contador ('
                . $row['data_inicio'] . ' a ' . ($row['data_fim'] ?? 'sem fim') . ').');
            return;
        }
        $this->atribuicao = $row;
    }

    public function validateDuplicada(string $attribute): void
    {
        if ($this->hasErrors() || $this->atribuicao === null) {
            return;
        }
        $duplicate = (new Query())
            ->from('{{%leitura}}')
            ->where([
                'contador_id' => (int) $this->atribuicao['contador_id'],
                'data_leitura' => $this->data_leitura,
                'estado' => 'agendada',
            ]);
        if ($this->id !== null) {
            $duplicate->andWhere(['<>', 'id', $this->id]);
        }
        if ($duplicate->exists()) {
            $this->addError($attribute, 'Já existe uma leitura agendada para este contador nessa data.');
        }
    }

    public function save(): bool
    {
        if (!$this->validate() || $this->atribuicao === null) {
            return false;
        }
        $values = [
            'contador_id' => (int) $this->atribuicao['contador_id'],
            'moderador_id' => (int) $this->atribuicao['moderador_id'],
            'data_leitura' => $this->data_leitura,
        ];
        $command = Yii::$app->db->createCommand();
        if ($this->id === null) {
            $command->insert('{{%leitura}}', $values + ['estado' => 'agendada'])->execute();
        } else {
            $command->update('{{%leitura}}', $values, ['id' => $this->id, 'estado' => 'agendada'])->execute();
        }

        return true;
    }

    /** @return array<int, string> id da atribuição => descrição (atribuições não terminadas) */
    public static function atribuicaoOptions(): array
    {
        $today = date('Y-m-d');
        $rows = (new Query())
            ->select([
                'mc.id', 'mc.data_inicio', 'mc.data_fim',
                'c.numero_serie', 'zona' => 'z.nome', 'empresa' => 'e.nome_empresa', 'moderador' => 'u.username',
            ])
            ->from(['mc' => '{{%moderador_contador}}'])
            ->innerJoin(['c' => '{{%contador}}'], 'c.id = mc.contador_id')
            ->innerJoin(['z' => '{{%zona}}'], 'z.id = c.zona_id')
            ->innerJoin(['e' => '{{%empresa}}'], 'e.id = z.empresa_id')
            ->leftJoin(['u' => '{{%user}}'], 'u.id = mc.moderador_id')
            ->where(['or', ['mc.data_fim' => null], ['>=', 'mc.data_fim', $today]])
            ->orderBy(['e.nome_empresa' => SORT_ASC, 'z.nome' => SORT_ASC, 'c.numero_serie' => SORT_ASC])
            ->all();

        $options = [];
        foreach ($rows as $row) {
            $options[(int) $row['id']] = sprintf(
                '%s — %s / %s → %s (%s a %s)',
                $row['numero_serie'],
                $row['empresa'],
                $row['zona'],
                $row['moderador'] ?? '?',
                $row['data_inicio'],
                $row['data_fim'] ?? 'sem fim'
            );
        }

        return $options;
    }
}
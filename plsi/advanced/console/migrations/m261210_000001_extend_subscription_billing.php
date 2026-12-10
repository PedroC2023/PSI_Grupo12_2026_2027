<?php

declare(strict_types=1);

use yii\db\Migration;

final class m261210_000001_extend_subscription_billing extends Migration
{
    public function safeUp(): void
    {
        foreach (['plano', 'subscricao', 'fatura_subscricao', 'contador', 'zona', 'user'] as $table) {
            if ($this->db->schema->getTableSchema($table, true) === null) {
                throw new RuntimeException("A tabela {$table} tem de existir antes de atualizar a faturação.");
            }
        }

        $this->alterColumn('{{%plano}}', 'preco', $this->decimal(12, 2)->notNull());
        $this->alterColumn('{{%subscricao}}', 'preco_acordado', $this->decimal(12, 2)->notNull());
        $this->alterColumn('{{%fatura_subscricao}}', 'valor', $this->decimal(12, 2)->notNull());

        // Unknown legacy plans require explicit configuration instead of an assumed capacity.
        $this->addColumn('{{%plano}}', 'num_contadores_max', $this->integer()->unsigned()->notNull()->defaultValue(0));
        $this->execute(
            "UPDATE {{%plano}} SET [[num_contadores_max]] = 1 WHERE LOWER([[nome]]) IN ('starter', 'starter (1 contador)')"
        );
        $this->execute("UPDATE {{%plano}} SET [[num_contadores_max]] = 2 WHERE LOWER([[nome]]) IN ('basic', 'básico')");
        $this->execute("UPDATE {{%plano}} SET [[num_contadores_max]] = 5 WHERE LOWER([[nome]]) IN ('pro', 'profissional')");
        $this->execute("UPDATE {{%plano}} SET [[num_contadores_max]] = 10 WHERE LOWER([[nome]]) IN ('business', 'empresarial')");
        $this->execute("UPDATE {{%plano}} SET [[num_contadores_max]] = 20 WHERE LOWER([[nome]]) IN ('enterprise', 'empresarial avançado')");

        $this->addColumn('{{%subscricao}}', 'num_contadores_acordado', $this->integer()->unsigned()->notNull()->defaultValue(0));
        $this->execute(
            'UPDATE {{%subscricao}} s INNER JOIN {{%plano}} p ON p.id = s.plano_id '
            . 'SET s.num_contadores_acordado = p.num_contadores_max'
        );
        $this->alterColumn('{{%subscricao}}', 'estado', $this->string(20)->notNull()->defaultValue('ativa'));

        $this->addColumn('{{%fatura_subscricao}}', 'periodo_inicio', $this->date()->null());
        $this->addColumn('{{%fatura_subscricao}}', 'periodo_fim', $this->date()->null());
        $this->addColumn('{{%fatura_subscricao}}', 'plano_nome', $this->string(100)->null());
        $this->addColumn('{{%fatura_subscricao}}', 'periodicidade', $this->string(20)->null());
        $this->addColumn('{{%fatura_subscricao}}', 'pdf_path', $this->string(255)->null());
        $this->createIndex(
            'uq_fatura_subscricao_periodo',
            '{{%fatura_subscricao}}',
            ['subscricao_id', 'periodo_inicio', 'periodo_fim'],
            true
        );

        $this->createTable('{{%subscricao_contador}}', [
            'subscricao_id' => $this->integer()->unsigned()->notNull(),
            'contador_id' => $this->integer()->unsigned()->notNull(),
            'PRIMARY KEY(subscricao_id, contador_id)',
        ]);
        $this->addForeignKey(
            'fk_subscricao_contador_subscricao',
            '{{%subscricao_contador}}',
            'subscricao_id',
            '{{%subscricao}}',
            'id',
            'CASCADE',
            'CASCADE'
        );
        $this->addForeignKey(
            'fk_subscricao_contador_contador',
            '{{%subscricao_contador}}',
            'contador_id',
            '{{%contador}}',
            'id',
            'RESTRICT',
            'CASCADE'
        );

        $this->createTable('{{%pagamento_fatura_subscricao}}', [
            'id' => $this->primaryKey()->unsigned(),
            'fatura_subscricao_id' => $this->integer()->unsigned()->notNull(),
            'valor' => $this->decimal(10, 2)->notNull(),
            'data_pagamento' => $this->dateTime()->notNull(),
            'metodo' => $this->string(50)->null(),
            'referencia' => $this->string(150)->null(),
            'registado_por' => $this->integer()->unsigned()->null(),
        ]);
        $this->createIndex(
            'idx_pagamento_fatura_subscricao_data',
            '{{%pagamento_fatura_subscricao}}',
            ['fatura_subscricao_id', 'data_pagamento']
        );
        $this->addForeignKey(
            'fk_pagamento_fatura_subscricao_fatura',
            '{{%pagamento_fatura_subscricao}}',
            'fatura_subscricao_id',
            '{{%fatura_subscricao}}',
            'id',
            'RESTRICT',
            'CASCADE'
        );
        $this->addForeignKey(
            'fk_pagamento_fatura_subscricao_user',
            '{{%pagamento_fatura_subscricao}}',
            'registado_por',
            '{{%user}}',
            'id',
            'SET NULL',
            'CASCADE'
        );
    }

    public function safeDown(): void
    {
        $this->dropForeignKey('fk_pagamento_fatura_subscricao_user', '{{%pagamento_fatura_subscricao}}');
        $this->dropForeignKey('fk_pagamento_fatura_subscricao_fatura', '{{%pagamento_fatura_subscricao}}');
        $this->dropTable('{{%pagamento_fatura_subscricao}}');

        $this->dropForeignKey('fk_subscricao_contador_contador', '{{%subscricao_contador}}');
        $this->dropForeignKey('fk_subscricao_contador_subscricao', '{{%subscricao_contador}}');
        $this->dropTable('{{%subscricao_contador}}');

        $this->dropIndex('uq_fatura_subscricao_periodo', '{{%fatura_subscricao}}');
        $this->dropColumn('{{%fatura_subscricao}}', 'pdf_path');
        $this->dropColumn('{{%fatura_subscricao}}', 'periodicidade');
        $this->dropColumn('{{%fatura_subscricao}}', 'plano_nome');
        $this->dropColumn('{{%fatura_subscricao}}', 'periodo_fim');
        $this->dropColumn('{{%fatura_subscricao}}', 'periodo_inicio');
        $this->update('{{%subscricao}}', ['estado' => 'ativa'], ['in', 'estado', ['pendente', 'suspensa']]);
        $this->alterColumn(
            '{{%subscricao}}',
            'estado',
            "ENUM('ativa','cancelada','expirada') NOT NULL DEFAULT 'ativa'"
        );
        $this->dropColumn('{{%subscricao}}', 'num_contadores_acordado');
        $this->dropColumn('{{%plano}}', 'num_contadores_max');
        $this->alterColumn('{{%fatura_subscricao}}', 'valor', $this->float()->notNull());
        $this->alterColumn('{{%subscricao}}', 'preco_acordado', $this->float()->notNull());
        $this->alterColumn('{{%plano}}', 'preco', $this->float()->notNull());
    }
}

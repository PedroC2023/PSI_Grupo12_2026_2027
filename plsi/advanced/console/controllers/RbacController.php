<?php
namespace console\controllers;

use Yii;
use yii\console\Controller;
use yii\db\Query;
use common\rbac\EmpresaDonaRule;

class RbacController extends Controller
{
    public function actionInit()
    {
        $auth = Yii::$app->authManager;

        // removeAll() apaga as atribuições, por isso guardo-as para repor no fim
        $old = (new Query())->from($auth->assignmentTable)->all();

        $auth->removeAll();

        // ---------- REGRA DE PROPRIEDADE ----------
        $rule = new EmpresaDonaRule();
        $auth->add($rule);

        // ---------- PERMISSÕES ----------
        $perms = [
            // back-office
            'acederBackOffice'    => 'Aceder ao back-office',
            'createUtilizadores'  => 'Criar utilizadores',
            'readUtilizadores'    => 'Ler utilizadores',
            'updateUtilizadores'  => 'Atualizar utilizadores',
            'deleteUtilizadores'  => 'Eliminar utilizadores',
            'createPlanos'        => 'Criar planos de subscrição',
            'readPlanos'          => 'Ler planos de subscrição',
            'updatePlanos'        => 'Atualizar planos de subscrição',
            'deletePlanos'        => 'Eliminar planos de subscrição',
            'readEmpresas'        => 'Ler empresas clientes',
            'updateEmpresas'      => 'Ativar/bloquear empresas clientes',
            'updateConfiguracao'  => 'Definir o mínimo de leituras anuais',
            'readLogs'            => 'Consultar o log de atividade',
            'manageSubscricoes'   => 'Gerir subscrições e faturação da plataforma',
            // gestor
            'createAtribuicoes'   => 'Atribuir moderador a contador',
            'readAtribuicoes'     => 'Ler atribuições',
            'updateAtribuicoes'   => 'Reatribuir moderador',
            // leituras (moderador e gestor)
            'createLeituras'      => 'Registar leituras',
            'readLeituras'        => 'Ler leituras',
            'updateLeituras'      => 'Editar estado da leitura',
            // front-office (cliente, só da própria empresa)
            'createZonas'         => 'Criar zonas',
            'readZonas'           => 'Ler zonas',
            'updateZonas'         => 'Atualizar zonas',
            'deleteZonas'         => 'Eliminar zonas',
            'createContadores'    => 'Criar contadores',
            'readContadores'      => 'Ler contadores',
            'updateContadores'    => 'Atualizar contadores',
            'deleteContadores'    => 'Eliminar contadores',
            'createTarifarios'    => 'Criar tarifários',
            'readTarifarios'      => 'Ler tarifários',
            'updateTarifarios'    => 'Atualizar tarifários',
            'deleteTarifarios'    => 'Eliminar tarifários',
            'createSubscricao'    => 'Subscrever um plano',
            'readSubscricao'      => 'Ler subscrição',
            'updateSubscricao'    => 'Trocar de plano',
            'readFaturas'         => 'Consultar faturas',
            'readEstimativas'     => 'Consultar estimativas de consumo e custo',
        ];
        $p = [];
        foreach ($perms as $nome => $descricao) {
            $p[$nome] = $auth->createPermission($nome);
            $p[$nome]->description = $descricao;
            $auth->add($p[$nome]);
        }

        // Versões "só da própria empresa" (com regra de propriedade).
        // Os planos são globais, por isso o cliente usa readPlanos diretamente.
        $own = [];
        foreach (['readZonas', 'updateZonas', 'deleteZonas',
                  'readContadores', 'updateContadores', 'deleteContadores',
                  'readTarifarios', 'updateTarifarios', 'deleteTarifarios',
                  'readSubscricao', 'updateSubscricao',
                  'readFaturas', 'readEstimativas'] as $nome) {
            $own[$nome] = $auth->createPermission($nome . 'Propria');
            $own[$nome]->description = $perms[$nome] . ' (apenas da própria empresa)';
            $own[$nome]->ruleName = $rule->name;
            $auth->add($own[$nome]);
            $auth->addChild($own[$nome], $p[$nome]);
        }

        // ---------- ROLES ----------
        $cliente = $auth->createRole('cliente');
        $auth->add($cliente);
        foreach ($own as $perm) {
            $auth->addChild($cliente, $perm);
        }
        $auth->addChild($cliente, $p['createZonas']);
        $auth->addChild($cliente, $p['createContadores']);
        $auth->addChild($cliente, $p['createTarifarios']);
        $auth->addChild($cliente, $p['createSubscricao']);
        $auth->addChild($cliente, $p['readPlanos']);

        $moderador = $auth->createRole('moderador');
        $auth->add($moderador);
        $auth->addChild($moderador, $p['readContadores']);
        $auth->addChild($moderador, $p['readLeituras']);
        $auth->addChild($moderador, $p['createLeituras']);

        $gestor = $auth->createRole('gestor');
        $auth->add($gestor);
        $auth->addChild($gestor, $p['acederBackOffice']);
        $auth->addChild($gestor, $p['readContadores']);
        $auth->addChild($gestor, $p['createAtribuicoes']);
        $auth->addChild($gestor, $p['readAtribuicoes']);
        $auth->addChild($gestor, $p['updateAtribuicoes']);
        $auth->addChild($gestor, $p['readLeituras']);
        $auth->addChild($gestor, $p['updateLeituras']);

        $admin = $auth->createRole('admin');
        $auth->add($admin);
        $auth->addChild($admin, $p['acederBackOffice']);
        $auth->addChild($admin, $p['createUtilizadores']);
        $auth->addChild($admin, $p['readUtilizadores']);
        $auth->addChild($admin, $p['updateUtilizadores']);
        $auth->addChild($admin, $p['deleteUtilizadores']);
        $auth->addChild($admin, $p['createPlanos']);
        $auth->addChild($admin, $p['readPlanos']);
        $auth->addChild($admin, $p['updatePlanos']);
        $auth->addChild($admin, $p['deletePlanos']);
        $auth->addChild($admin, $p['readEmpresas']);
        $auth->addChild($admin, $p['updateEmpresas']);
        $auth->addChild($admin, $p['updateConfiguracao']);
        $auth->addChild($admin, $p['readLogs']);
        $auth->addChild($admin, $p['manageSubscricoes']);
        // supervisão global (só leitura)
        $auth->addChild($admin, $p['readZonas']);
        $auth->addChild($admin, $p['readContadores']);
        $auth->addChild($admin, $p['readAtribuicoes']);
        $auth->addChild($admin, $p['readLeituras']);
        $auth->addChild($admin, $p['readFaturas']);

        // ---------- REPOR ATRIBUIÇÕES ----------
        foreach ($old as $row) {
            $nome = $row['item_name'] === 'empresa' ? 'cliente' : $row['item_name'];
            $role = $auth->getRole($nome);
            if ($role && !$auth->getAssignment($nome, $row['user_id'])) {
                $auth->assign($role, $row['user_id']);
            }
        }

        if (\common\models\User::findOne(1) && !$auth->getAssignment('admin', 1)) {
            $auth->revokeAll(1);
            $auth->assign($admin, 1);
        }

        echo "RBAC WaterTrack criado.\n";
    }

    public function actionAssign($role, $userId)
    {
        $auth = Yii::$app->authManager;
        $r = $auth->getRole($role);
        if (!$r) {
            echo "Role '$role' não existe.\n";
            return;
        }
        $auth->revokeAll($userId); // Remove o role anterior (ex.: 'cliente')
        $auth->assign($r, $userId);
        echo "Role '$role' atribuído ao utilizador $userId.\n";
    }
}
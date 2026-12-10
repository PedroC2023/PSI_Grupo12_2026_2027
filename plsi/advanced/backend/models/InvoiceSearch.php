<?php

declare(strict_types=1);

namespace backend\models;

use common\models\FaturaSubscricao;
use yii\base\Model;
use yii\data\ActiveDataProvider;

final class InvoiceSearch extends Model
{
    public $cliente = '';
    public $estado_pagamento = '';

    public function rules(): array
    {
        return [
            [['cliente', 'estado_pagamento'], 'safe'],
            ['estado_pagamento', 'in', 'range' => array_keys(FaturaSubscricao::optsEstadoPagamento()), 'skipOnEmpty' => true],
        ];
    }

    public function search(array $params): ActiveDataProvider
    {
        $query = FaturaSubscricao::find()->alias('f')->with(['subscricao.empresa', 'subscricao.plano'])
            ->joinWith(['subscricao.empresa', 'subscricao.plano']);
        $provider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['data_emissao' => SORT_DESC],
                'attributes' => [
                    'id' => ['asc' => ['f.id' => SORT_ASC], 'desc' => ['f.id' => SORT_DESC]],
                    'data_emissao' => ['asc' => ['f.data_emissao' => SORT_ASC], 'desc' => ['f.data_emissao' => SORT_DESC]],
                    'valor' => ['asc' => ['f.valor' => SORT_ASC], 'desc' => ['f.valor' => SORT_DESC]],
                ],
            ],
            'pagination' => ['pageSize' => 10],
        ]);

        $this->load($params);
        if (!$this->validate()) {
            $query->where('0=1');
            return $provider;
        }

        $query->andFilterWhere(['like', 'empresa.nome_empresa', $this->cliente]);
        if ($this->estado_pagamento === FaturaSubscricao::ESTADO_PAGAMENTO_ATRASADA) {
            $query->andWhere([
                'or',
                ['f.estado_pagamento' => FaturaSubscricao::ESTADO_PAGAMENTO_ATRASADA],
                [
                    'and',
                    ['f.estado_pagamento' => FaturaSubscricao::ESTADO_PAGAMENTO_PENDENTE],
                    ['<', 'f.data_vencimento', date('Y-m-d')],
                ],
            ]);
        } elseif ($this->estado_pagamento === FaturaSubscricao::ESTADO_PAGAMENTO_PENDENTE) {
            $query->andWhere([
                'and',
                ['f.estado_pagamento' => FaturaSubscricao::ESTADO_PAGAMENTO_PENDENTE],
                ['>=', 'f.data_vencimento', date('Y-m-d')],
            ]);
        } else {
            $query->andFilterWhere(['f.estado_pagamento' => $this->estado_pagamento]);
        }

        return $provider;
    }
}

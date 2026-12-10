<?php

declare(strict_types=1);

namespace backend\models;

use common\models\Subscricao;
use yii\base\Model;
use yii\data\ActiveDataProvider;

final class SubscriptionSearch extends Model
{
    public $cliente = '';
    public $plano = '';
    public $estado = '';

    public function rules(): array
    {
        return [
            [['cliente', 'plano', 'estado'], 'safe'],
            ['estado', 'in', 'range' => array_keys(Subscricao::optsEstado()), 'skipOnEmpty' => true],
        ];
    }

    public function search(array $params): ActiveDataProvider
    {
        $query = Subscricao::find()->alias('s')->joinWith(['empresa', 'plano'])->with('contadors');
        $provider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['id' => SORT_DESC],
                'attributes' => [
                    'id' => ['asc' => ['s.id' => SORT_ASC], 'desc' => ['s.id' => SORT_DESC]],
                    'estado' => ['asc' => ['s.estado' => SORT_ASC], 'desc' => ['s.estado' => SORT_DESC]],
                    'data_inicio' => ['asc' => ['s.data_inicio' => SORT_ASC], 'desc' => ['s.data_inicio' => SORT_DESC]],
                ],
            ],
            'pagination' => ['pageSize' => 10],
        ]);

        $this->load($params);
        if (!$this->validate()) {
            $query->where('0=1');
            return $provider;
        }

        $query->andFilterWhere(['s.estado' => $this->estado])
            ->andFilterWhere(['like', 'empresa.nome_empresa', $this->cliente])
            ->andFilterWhere(['like', 'plano.nome', $this->plano]);

        return $provider;
    }
}

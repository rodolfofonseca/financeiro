<?php
require_once 'classes/bancoDeDados.php';
require_once 'modelos/Interface.php';

class CustoMedio implements InterfaceModelo
{
    private int $codigo_custo_medio;
    private int $codigo_empresa;
    private int $codigo_pedido;
    private int $codigo_item_pedido;
    private int $codigo_produto;
    private string $data_custo;
    private float $valor_custo;
    private bool $ignorar;

    private float $valor_custo_parametro;

    function tabela()
    {
        return (string) 'custo_medio';
    }

    function modelo()
    {
        return (array) ['codigo_custo_medio' => (int) 0, 'codigo_empresa' => (int) 0, 'codigo_pedido' => (int) 0, 'codigo_item_pedido' => (int) 0, 'codigo_produto' => (int) 0, 'data_custo' => (string) '', 'valor_custo' => (float) 0, 'ignorar' => (bool) false];
    }

    /**
     * Função responsável por colcoar os dados nas variáveis correspondentes
     * @param array $dados
     * @return void
     */
    function colocar_dados($dados)
    {
        $this->codigo_custo_medio = (int) (isset($dados['codigo_custo_medido']) ? (int) intval($dados['codigo_custo_medio'], 10):0);
        $this->codigo_empresa = (int) (isset($dados['codigo_empresa']) ? (int) intval($dados['codigo_empresa'], 10):0);
        $this->codigo_pedido = (int) (isset($dados['codigo_pedido']) ? (int) intval($dados['codigo_pedido'], 10):0);
        $this->codigo_item_pedido = (int) (isset($dados['codigo_item_pedido']) ? (int) intval($dados['codigo_item_pedido'], 10):0);
        $this->codigo_produto = (int) (isset($dados['codigo_produto']) ? (int) intval($dados['codigo_produto'], 10):0);
        
        $this->data_custo = (isset($dados['data_custo']) ? model_date($dados['data_custo']) : model_date());
        $this->ignorar = (bool) (isset($dados['ignorar']) ? (bool) $dados['ignorar'] : false);

        $this->valor_custo_parametro = (float) (isset($dados['valor_custo_parametro']) ? (float) floatval(str_replace(',', '.', $dados['valor_custo_parametro'])) : 0);
    }

    /**
     * Função resposável por salvar os dados do custo médio
     * @param array $dados
     * @return bool
     */
    function salvar_dados($dados)
    {
        $this->colocar_dados($dados);
        $this->calcular_custo_medio();

        if ($this->codigo_custo_medio != null) {
            return (bool) model_update((string) $this->tabela(), (array) ['where' => (array) [(array) ['codigo_custo_medido', '==', $this->codigo_custo_medio]]], (array) $this->montar_array());
        } else {
            return (bool) model_insert((string) $this->tabela(), (array) $this->montar_array());
            // return (array) model_insert_return((string) $this->tabela(), (array) $this->montar_array(), false, 'codigo_custo_medio');
        }
    }

    /**
     * Função responsável por pesqusiar os dados de um custo médio específico
     * @param array $filtro
     * @return array
     */
    function pesquisar($filtro)
    {
        return (array) model_one((string) $this->tabela(), (array) $filtro['filtro']);
    }

    /**
     * Summary of pesquisar_todos
     * @param array $filtro
     * @return array
     */
    function pesquisar_todos($filtro)
    {
        return (array) model_all((string) $this->tabela(), (array) $filtro['filtro'], (array) $filtro['ordenacao'], (int) $filtro['limite']);
    }

    /** 
     * Função responsável por realizar o calculo do custo médio do produto
     */
    public function calcular_custo_medio()
    {
        $filtro = (array) [];

        array_push($filtro, (array) ['codigo_empresa', '==', $this->codigo_empresa]);
        array_push($filtro, (array) ['codigo_produto', '==', $this->codigo_produto]);
        array_push($filtro, (array) ['data_custo', '<=', $this->data_custo]);
        array_push($filtro, (array) ['ignorar', '==', (bool) $this->ignorar]);

        $filtro_pesquisa = (array) ['filtro' => (array) ['where' => (array) $filtro], 'ordenacao' => (array) [], 'limite' => (int) 0];
        $retorno_pesquisa = $this->pesquisar_todos($filtro_pesquisa);

        $quantidade_itens_custo = (int) 0;
        $valor_custo_temp = (float) 0;

        if (empty($retorno_pesquisa) == false) {
            foreach ($retorno_pesquisa as $custo) {
                $valor_custo_temp = (float) arredondar((float) $valor_custo_temp, (string) '+', (float) $custo['valor_custo'], (int) 2);
                $quantidade_itens_custo++;
            }

            $valor_custo_temp = arredondar((float) $valor_custo_temp, (string) '+', (float) $this->valor_custo_parametro, (int) 2);
            $quantidade_itens_custo++;
        } else {
            $valor_custo_temp = (float) $this->valor_custo_parametro;
            $quantidade_itens_custo++;
        }

        if ($quantidade_itens_custo == 0 || $quantidade_itens_custo == 1) {
            $this->valor_custo = (float) $valor_custo_temp;
        } else {
            $this->valor_custo = (float) arredondar((float) $valor_custo_temp, (string) '/', (int) $quantidade_itens_custo, (int) 2);
        }
    }

    public function montar_array()
    {
        $dados = (array) [];

        if($this->codigo_empresa != 0){
            $dados['codigo_empresa'] = (int) $this->codigo_empresa;
        }

        if($this->codigo_pedido != 0){
            $dados['codigo_pedido'] = (int) $this->codigo_pedido;
        }

        if($this->codigo_item_pedido != 0){
            $dados['codigo_item_pedido'] = (int) $this->codigo_item_pedido;
        }

        if($this->codigo_produto != 0){
            $dados['codigo_produto'] = (int) $this->codigo_produto;
        }

        if($this->valor_custo_parametro != 0){
            $dados['valor_custo'] = (float) $this->valor_custo_parametro;
        }

        $dados['data_custo'] = (string) $this->data_custo;
        $dados['ignorar'] = (bool) $this->ignorar;

        return (array) $dados;
    }
}
?>
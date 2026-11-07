<?php
require_once 'classes/bancoDeDados.php';
require_once 'modelos/Interface.php';

class MovimentacaoEstoque implements InterfaceModelo
{
    private int $codigo_movimentacao_estoque;
    private int $codigo_produto;
    private int $codigo_pedido;
    private string $data_movimentacao;
    private float $quantidade;
    private bool $tipo_movimentacao;

    /*
    ! TRUE ENTRADA
    ! FALSE SAÍDA
    */

    public function tabela()
    {
        return (string) 'movimentacao_estoque';
    }
    public function modelo()
    {
        return (array) ['codigo_movimentacao_estoque' => (int) 0, 'codigo_produto' => (int) 0, 'codigo_pedido' => (int) 0, 'data_movimentacao' => 'date', 'quantidade' => (float) 0, 'tipo_movimentacao' => (bool) false];
    }

    /**
     * Função responsável por colocar os dados nas variáveis
     * @param array $dados
     * @return void
     */
    public function colocar_dados($dados)
    {
        $this->codigo_movimentacao_estoque = (int) (isset($dados['codigo_movimentacao_estoque']) ? (int) intval($dados['codigo_movimentacao_estoque'], 10): 0);
        $this->codigo_produto = (int) (isset($dados['codigo_produto']) ? (int) intval($dados['codigo_produto'], 10):0);
        $this->codigo_pedido = (int) (isset($dados['codigo_pedido']) ? (int) intval($dados['codigo_pedido'], 10):0);
        $this->data_movimentacao = (isset($dados['data_movimentacao']) ? model_date($dados['data_movimentacao']) : model_date());
        $this->quantidade = (float) (isset($dados['quantidade']) ? (float) floatval(str_replace(',', '.', $dados['quantidade'])) : 0);
        $this->tipo_movimentacao = (bool) (isset($dados['tipo_movimentacao']) ? (bool) filter_var($dados['tipo_movimentacao'], FILTER_VALIDATE_BOOLEAN) : false);
    }

    /**
     * Função responsável por salvar no banco de dados os dados
     * @param array $dados
     * @return bool
     */
    public function salvar_dados($dados)
    {
        $this->colocar_dados($dados);

        if ($this->codigo_movimentacao_estoque != 0) {
            return (bool) model_update((string) $this->tabela(), (array) ['where' => (array) [(array) ['codigo_movimentacao_estoque', '==', $this->codigo_movimentacao_estoque]]], (array) $this->montar_array());
        } else {
            return (bool) model_insert((string) $this->tabela(), (array) $this->montar_array());
        }
    }

    /**
     * Função responsável por pesquisar apenas produto.
     * @param array $filtro
     * @return array
     */
    public function pesquisar($filtro)
    {
        return (array) model_one((string) $this->tabela(), (array) $filtro['filtro']);
    }
    /**
     * Função responsável por pesquisar todos os itens do banco de dados
     * @param array $filtro
     * @return array
     */
    public function pesquisar_todos($filtro)
    {
        return (array) model_all((string) $this->tabela(), (array) $filtro['filtro'], (array) $filtro['ordenacao'], (int) $filtro['limite']);
    }

    /** 
     * Função responsável por retornar todas as entradas e todas as saídas para o produto
     * @param array $dados
     * @return array
     */
    public function retornar_estoque($dados)
    {
        $sql = (string) "  SELECT  COALESCE(SUM(quantidade) FILTER (WHERE tipo_movimentacao = true), 0) AS quantidade_entrada, COALESCE(SUM(quantidade) FILTER (WHERE tipo_movimentacao = false), 0) AS quantidade_saida, COALESCE(SUM(CASE WHEN tipo_movimentacao = true THEN quantidade WHEN tipo_movimentacao = false THEN - quantidade ELSE 0 END), 0) AS quantidade_atual FROM movimentacao_estoque WHERE codigo_produto = :codigo_produto;";
        
        $retorno_banco = (array) model_query($sql, $dados);

        return (array) $retorno_banco[0];
    }

    /**
     * Função responsável por deletar as movimentações de estoque, caso possuam
     * @param mixed $filtro
     * @return bool
     */
    public function deletar_movimentacao($filtro)
    {
        return (bool) model_delete((string) $this->tabela(), (array) $filtro['filtro']);
    }

    public function montar_array(){
        $dados = (array) [];

        if($this->codigo_produto != 0){
            $dados['codigo_produto'] = (int) $this->codigo_produto;
        }

        if($this->codigo_pedido != 0){
            $dados['codigo_pedido'] = (int) $this->codigo_pedido;
        }

        if($this->quantidade != 0){
            $dados['quantidade'] = (int) $this->quantidade;
        }

        $dados['data_movimentacao'] = (string) $this->data_movimentacao;
        $dados['tipo_movimentacao'] = (bool) $this->tipo_movimentacao;

        return (array) $dados;
    }
}
?>
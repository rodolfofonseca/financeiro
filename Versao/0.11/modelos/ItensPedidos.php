<?php
require_once 'classes/bancoDeDados.php';
require_once 'modelos/Interface.php';

class ItensPedidos implements InterfaceModelo
{
    private int $codigo_itens_pedido;
    private int $codigo_empresa;
    private int $codigo_pedido;
    private int $codigo_produto;
    private int $quantidade;
    private float $valor_unitario;
    private float $valor_bruto;
    private float $valor_desconto;
    private float $valor_frete;
    private float $valor_liquido;
    private bool $tipo_item_pedido;
    private string $data_cadastro;

    public function tabela()
    {
        return (string) 'item_pedido';
    }

    public function modelo()
    {
        return (array) ['codigo_item_pedido' => (int) 0, 'codigo_empresa' => (int) 0, 'codigo_pedido' => (int) 0, 'codigo_produto' => (int) 0, 'quantidade' => (int) 0, 'valor_unitario' => (float) 0, 'valor_bruto' => (float) 0, 'valor_desconto' => (float) 0, 'valor_frete' => (float) 0, 'valor_liquido' => (float) 0, 'tipo_item_pedido' => (bool) false, 'data_cadastro' => (string) ''];
    }

    public function colocar_dados($dados)
    {
        $this->codigo_itens_pedido = (int) (isset($dados['codigo_item_pedido']) ? (int) intval($dados['codigo_item_pedido'], 10):0);
        $this->codigo_empresa = (int) (isset($dados['codigo_empresa']) ? (int) intval($dados['codigo_empresa'], 10):0);
        $this->codigo_pedido = (int) (isset($dados['codigo_pedido']) ? (int) intval($dados['codigo_pedido'], 10):0);
        $this->codigo_produto = (int) (isset($dados['codigo_produto']) ? (int) intval($dados['codigo_produto'], 10):0);
        
        $this->quantidade = (float) (isset($dados['quantidade']) ? (float) floatval(str_replace(',', '.', $dados['quantidade'])) : 0);
        $this->valor_unitario = (float) (isset($dados['valor_unitario']) ? (float) floatval(str_replace(',', '.', $dados['valor_unitario'])) : 0);
        $this->valor_bruto = (float) (isset($dados['valor_bruto']) ? (float) floatval(str_replace(',', '.', $dados['valor_bruto'])) : 0);
        $this->valor_desconto = (float) (isset($dados['valor_desconto']) ? (float) floatval(str_replace(',', '.', $dados['valor_desconto'])) : 0);
        $this->valor_frete = (float) (isset($dados['valor_frete']) ? (float) floatval(str_replace(',', '.', $dados['valor_frete'])) : 0);
        $this->valor_liquido = (float) (isset($dados['valor_liquido']) ? (float) floatval(str_replace(',', '.', $dados['valor_liquido'])) : 0);

        $this->tipo_item_pedido = (bool) (isset($dados['tipo_item_pedido']) ? (bool) $dados['tipo_item_pedido'] : true);
        $this->data_cadastro = (isset($dados['data_cadastro']) ? model_date($dados['data_cadastro']) : model_date());
    }

    public function salvar_dados($dados)
    {
        $this->colocar_dados($dados);

        if ($this->codigo_itens_pedido != 0) {
            return (bool) model_update((string) $this->tabela(), (array) ['where' => (array) [(array) ['codigo_item_pedido', '==', $this->codigo_itens_pedido]]], (array) $this->montar_array());
        } else {
            $retorno_insert = (array) model_insert_return((string) $this->tabela(), (array) $this->montar_array(), false, 'codigo_item_pedido');

            if(empty($retorno_insert) == false){
                $this->codigo_itens_pedido = (int) intval($retorno_insert['id'], 10);
                return (bool) $retorno_insert['status'];
            }else{
                return (bool) false;
            }

            // return (array) $retorno_insert;
        }
    }

    public function pesquisar($filtro)
    {
        return (array) model_one((string) $this->tabela(), (array) $filtro['filtro']);
    }

    public function pesquisar_todos($filtro)
    {
        return (array) model_all((string) $this->tabela(), (array) $filtro['filtro'], (array) $filtro['ordenacao'], (int) $filtro['limite']);
    }

    /**
     * Função responsável por deletar os itens do pedido
     * @param mixed $filtro
     * @return bool
     */
    public function deletar_itens_pedido($filtro)
    {
        return (bool) model_delete((string) $this->tabela(), (array) $filtro['filtro']);
    }

    /** 
     * Função responsável por retornar o código do item do pedido
     */
    public function get_codigo_item_pedido()
    {
        return $this->codigo_itens_pedido;
    }

    public function montar_array(){
        $dados = (array) [];

        if($this->codigo_pedido != 0){
            $dados['codigo_pedido'] = (int) $this->codigo_pedido;
        }

        if($this->codigo_empresa != 0){
            $dados['codigo_empresa'] = (int) $this->codigo_empresa;
        }

        if($this->codigo_produto != 0){
            $dados['codigo_produto'] = (int) $this->codigo_produto;
        }

        if($this->quantidade != 0){
            $dados['quantidade'] = (int) $this->quantidade;
        }

        if($this->valor_unitario != 0){
            $dados['valor_unitario'] = (float) $this->valor_unitario;
        }

        if($this->valor_bruto != 0){
            $dados['valor_bruto'] = (float) $this->valor_bruto;
        }

        if($this->valor_desconto != 0){
            $dados['valor_desconto'] = (float) $this->valor_desconto;
        }

        if($this->valor_frete != 0){
            $dados['valor_frete'] = (float) $this->valor_frete;
        }

        if($this->valor_liquido != 0){
            $dados['valor_liquido'] = (float) $this->valor_liquido;
        }

        $dados['tipo_item_pedido'] = (bool) $this->tipo_item_pedido;
        $dados['data_cadastro'] = (string) $this->data_cadastro;

        return (array) $dados;
    }
}
?>
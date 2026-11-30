<?php
require_once 'classes/bancoDeDados.php';
require_once 'Interface.php';

class Notificacao implements InterfaceModelo{
    private int $codigo_notificacao;
    private int $codigo_usuario;
    private string $descricao_curta;
    private string $descricao_longa;
    private bool $status_notifacao;
    private mixed $data_notificacao;
    private mixed $data_leitura;

    function tabela(){
        return (string) 'notificacao';
    }

    function modelo(){
        return (array) ['codigo_notificacao' => (int) 0, 'codigo_usuario' => (int) 0, 'descricao_curta' => (string) '', 'descricao_longa' => (string) '', 'status_notificacao' => (bool) false, 'data_leitura' => (string) '', 'data_notificacao' => (string) ''];
    }

    public function colocar_dados($dados)
    {
        $this->codigo_notificacao = (int) (isset($dados['codigo_notificacao']) ? (int) intval($dados['codigo_notificacao'], 10):0);
        $this->codigo_usuario = (int) (isset($dados['codigo_usuario']) ? (int) intval($dados['codigo_usuario'], 10):0);
        $this->descricao_curta = (string) (isset($dados['descricao_curta']) ? (string) $dados['descricao_curta']:'');
        $this->descricao_longa = (string) (isset($dados['descricao_longa']) ? (string) $dados['descricao_longa']:'');
        $this->status_notifacao = (bool)(isset($dados['status_notificacao']) ? (bool) filter_var($dados['status_notificacao'], FILTER_VALIDATE_BOOLEAN):false);
        $this->data_notificacao = (isset($dados['data_notificacao']) ? model_date($dados['data_notificacao']):'');
        $this->data_leitura = (isset($dados['data_leitura']) ? (string) model_date($dados['data_leitura']):'');
    }

    public function salvar_dados($dados)
    {
        $this->colocar_dados($dados);

        if($this->codigo_notificacao != 0){
            return (bool) model_update((string) $this->tabela(), (array) ['where' => (array) [(array) ['codigo_notificacao', '==', (int) $this->codigo_notificacao]]], (array) $this->montar_array());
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
     * Função responsável por alterar o status da notificação para lida.
     * @param mixed $codigo_notificacao
     * @return bool
     */
    public function marcar_notificacao_como_lida($codigo_notificacao){
        return (bool) model_update((string) $this->tabela(), (array) ['where' => (array) [(array) ['codigo_notificacao', '==', $codigo_notificacao]]], (array) ['status_notificacao' => (bool) true, 'data_leitura' => model_date()]);
    }

    /**
     * Função responsável por contar a quantidade de notificação, retornando a mesma
     * @param mixed $codigo_usuario
     * @return array
     */
    public function quantidade_notificacao($codigo_usuario){
        $sql = (string) "SELECT COUNT(*) AS quantidade FROM notificacao WHERE codigo_usuario = :usuario AND status_notificacao = false;";

        return (array) model_query($sql, (array) ['usuario' => $codigo_usuario]);
    }

    public function montar_array()
    {
        $dados = (array) [];

        if($this->codigo_usuario != 0){
            $dados['codigo_usuario'] = (int) $this->codigo_usuario;
        }

        if($this->descricao_curta != ''){
            $dados['descricao_curta'] = (string) $this->descricao_curta;
        }

        if($this->descricao_longa != ''){
            $dados['descricao_longa'] = (string) $this->descricao_longa;
        }

        if($this->data_notificacao != ''){
            $dados['data_notificacao'] = (string) $this->data_notificacao;
        }

        if($this->data_leitura != ''){
            $dados['data_leitura'] = (string) $this->data_leitura;
        }

        $dados['status_notificacao'] = (bool) $dados['status_notificacao'];

        return (array) $dados;
    }
}
?>
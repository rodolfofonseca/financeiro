<?php
class Usuario
{

    public function tabela()
    {
        return (string) 'usuario';
    }

    /**
     * Função responsável por pesquisar os dados de todos os usuários no bacno de dados
     * @param array $dados
     * @return array
     */
    public function pesquisar_todos($dados)
    {
        return (array) model_all($this->tabela(), $dados['filtro'], $dados['ordenacao']);
    }

    /**
     * Função responsável por pesquisar apenas um usuário
     * @param mixed $dados
     * @return array
     */
    public function pesquisar($dados){
        return (array) model_one((string) $this->tabela(), (array) $dados['filtro']);
    }
}

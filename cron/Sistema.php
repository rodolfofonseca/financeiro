<?php
class Sistema
{
    public function tabela()
    {
        return (string) 'sistema';
    }

    /**
     * Função responsável por pesquisar um registro no banco de dados
     * @param array $filtro
     * @return array
     */
    public function pesquisar($filtro)
    {
        return (array) model_one((string) $this->tabela(), (array) $filtro['filtro']);
    }
}
?>
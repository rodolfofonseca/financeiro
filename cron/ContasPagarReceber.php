<?php
class ContasPagarReceber
{
    public function tabela()
    {
        return (string) 'conta_pagar_receber';
    }
    public function pesquisar($filtro = [])
    {
        return (array) model_one((string) $this->tabela(), (array) $filtro['filtro']);
    }

    public function pesquisar_todos($filtro = [])
    {
        $retorno_contas = (array) model_all((string) $this->tabela(), (array) $filtro['filtro'], (array) $filtro['ordenacao'], (int) $filtro['limite']);
        return (array) $retorno_contas;
    }

}
?>
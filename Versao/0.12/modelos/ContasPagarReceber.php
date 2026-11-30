<?php
require_once 'classes/bancoDeDados.php';
require_once 'classes/CodigoBarras/EAN13.php';

require_once 'modelos/Interface.php';
require_once 'modelos/Movimentacao.php';
require_once 'modelos/Usuario.php';
require_once 'modelos/Sistema.php';
require_once 'modelos/ContasFornecedores.php';
require_once 'modelos/ContaPagarReceberHistorico.php';

class ContasPagarReceber implements InterfaceModelo
{
    private int $codigo_conta_pagar_receber;
    private int $empresa;
    private int $cliente_fornecedor;
    private int $conta_fornecedor;
    private int $codigo_usuario;
    private string $nome_conta;
    private string $descricao;
    private float $valor_conta;
    private float $valor_pago;
    private float $valor_juro_desconto;
    private string $tipo_juro_desconto;
    private bool $tipo_conta;
    private string $data_cadastro;
    private string $data_cadastro_fim;
    private string $data_vencimento;
    private string $data_vencimento_fim;
    private string $data_baixa;
    private string $data_baixa_fim;
    private string $status_conta;
    private string $comprovante;
    private string $boleto;
    private string $transacao;
    private string $tipo_pagamento;
    private string $invoice_url;
    private string $bank_slip_url;
    private string $bank_status;

    public function tabela()
    {
        return (string) 'conta_pagar_receber';
    }

    public function modelo()
    {
        return (array) [];
    }

    public function colocar_dados($dados = [])
    {
        if (array_key_exists('codigo_conta_pagar_receber', $dados) == true) {
            if ($dados['codigo_conta_pagar_receber'] != 0) {
                $this->codigo_conta_pagar_receber = (int) intval($dados['codigo_conta_pagar_receber'], 10);
            } else {
                $this->codigo_conta_pagar_receber = 0;
            }
        } else {
            $this->codigo_conta_pagar_receber = 0;
        }

        $objeto_codigo_barras = new EAN13();
        $transacao = (string) $objeto_codigo_barras->getFullCode('');

        $this->empresa = (int) (isset($dados['empresa']) ? (int) intval($dados['empresa'], 10) : 0);
        $this->cliente_fornecedor = (int) (isset($dados['cliente_fornecedor']) ? (int) intval($dados['cliente_fornecedor'], 10) : 0);
        $this->conta_fornecedor = (int) (isset($dados['conta_fornecedor']) ? (int) intval($dados['conta_fornecedor']) : 0);
        $this->codigo_usuario = (int) (isset($dados['codigo_usuario']) ? (int) intval($dados['codigo_usuario'], 10) : 0);
        $this->nome_conta = (string) (isset($dados['nome_conta']) ? strtoupper($dados['nome_conta']) : '');
        $this->descricao = (string) (isset($dados['descricao']) ? (string) strtoupper($dados['descricao']) : '');
        $this->valor_conta = (float) (isset($dados['valor_conta']) ? (float) floatval(str_replace(',', '.', $dados['valor_conta'])) : 0);
        $this->valor_pago = (float) (isset($dados['valor_pago']) ? (float) floatval(str_replace(',', '.', $dados['valor_pago'])) : 0);
        $this->valor_juro_desconto = (float) (isset($dados['valor_juro_desconto']) ? (float) floatval(str_replace(',', '.', $dados['valor_juro_desconto'])) : 0);
        $this->tipo_juro_desconto = (bool) (isset($dados['tipo_juro_desconto']) ? (bool) filter_var($dados['tipo_juro_desconto'], FILTER_VALIDATE_BOOLEAN) : false);
        $this->tipo_conta = (bool) (isset($dados['tipo_conta']) ? (bool) filter_var($dados['tipo_conta'], FILTER_VALIDATE_BOOLEAN) : false);
        $this->data_cadastro = (isset($dados['data_cadastro']) ? model_date($dados['data_cadastro']) : '');
        $this->data_vencimento = (isset($dados['data_vencimento']) ? model_date($dados['data_vencimento']) : '');
        $this->data_baixa = (isset($dados['data_baixa']) ? model_date($dados['data_baixa']) : '');
        $this->status_conta = (string) (isset($dados['status_conta']) ? (string) $dados['status_conta'] : 'AGUARDANDO');
        $this->comprovante = (string) (isset($dados['anexa_documentos']) ? (string) $dados['anexa_documentos'] : 'NAO');
        $this->boleto = (string) (isset($dados['boleto']) ? (string) $dados['boleto'] : 'NAO');
        $this->transacao = (string) (isset($dados['transacao']) ? (string) $dados['transacao'] : $transacao);
        $this->tipo_pagamento = (string) (isset($dados['tipo_pagamento']) ? (string) $dados['tipo_pagamento']:'');
        $this->invoice_url = (string) (isset($dados['invoice_url']) ? (string) $dados['invoice_url']:'');
        $this->bank_slip_url = (string) (isset($dados['bank_slip_url']) ? (string) $dados['bank_slip_url']:'');
        $this->bank_status = (string) (isset($dados['bank_status']) ? (string) $dados['bank_status']:'');
    }

    public function salvar_dados($dados = [])
    {
        $objeto_contas_pagar_receber_historico = new ContaPagarReceberHistorico();
        $this->colocar_dados($dados);

        if ($this->codigo_conta_pagar_receber != 0) {
            $texto_alteracao = (string) $this->validar_diferenca('');
            $retorno_alteracao = (bool) model_update((string) $this->tabela(), (array) ['where' => [['codigo_conta_pagar_receber', '=', $this->codigo_conta_pagar_receber]]], (array) $this->montar_array());

            if ($retorno_alteracao == true) {
                if($this->codigo_usuario != 0){
                    return (bool) $objeto_contas_pagar_receber_historico->salvar_dados((array) ['codigo_usuario' => (int) $this->codigo_usuario, 'codigo_conta_pagar_receber' => (int) $this->codigo_conta_pagar_receber, 'descricao_conta_pagar_receber_historico' => (string) $texto_alteracao]);
                }
            } else {
                return (bool) $retorno_alteracao;
            }
        } else {
            $retorno_insercao = (array) model_insert_return((string) $this->tabela(), (array) $this->montar_array(), false, 'codigo_conta_pagar_receber');

            if (empty($retorno_insercao) == false) {
                if ($retorno_insercao['status'] == true) {
                    return (bool) $objeto_contas_pagar_receber_historico->salvar_dados((array) ['codigo_usuario' => (int) $this->codigo_usuario, 'codigo_conta_pagar_receber' => (int) intval($retorno_insercao['id'], 10), 'descricao_conta_pagar_receber_historico' => (string) 'Cadastrou a conta']);
                } else {
                    return (bool) false;
                }
            } else {
                return (bool) false;
            }
        }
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

    /**
     * Função para baixar uma conta a pagar ou receber, realizando a movimentação financeira e atualizando o status da conta para "PAGO".
     * @param array $dados - Array contendo os dados necessários para o processo de baixa, incluindo o código da conta a pagar ou receber, o código da conta bancária para a movimentação, o valor pago, o valor de juros ou desconto, o tipo de juros ou desconto e a data de baixa.
     * @return bool - Retorna true se a baixa for realizada com sucesso, ou false caso ocorra algum erro durante o processo.
     */
    public function baixar_contas($dados)
    {
        $this->colocar_dados($dados);

        $conta = (array) $this->pesquisar((array) ['filtro' => (array) ['where' => [['codigo_conta_pagar_receber', '=', $this->codigo_conta_pagar_receber]]]]);


        if (empty($conta) == false) {
            $this->status_conta = (string) 'PAGO';
            $this->transacao = (string) $conta['transacao'];
            
            $objeto_conta_pagar_receber_historico = new ContaPagarReceberHistorico();
            $texto_diferenca = $this->validar_diferenca('Baixou a conta e alterou os seguintes dados');
                
            $retorno = $objeto_conta_pagar_receber_historico->salvar_dados((array) ['codigo_usuario' => (int) $this->codigo_usuario, 'codigo_conta_pagar_receber' => (int) $this->codigo_conta_pagar_receber, 'descricao_conta_pagar_receber_historico' => (string) $texto_diferenca]);

            $dados_update = (array) $this->montar_array();

            $retorno_update = (bool) model_update((string) $this->tabela(), ['where' => [['codigo_conta_pagar_receber', '=', $this->codigo_conta_pagar_receber]]], (array) $this->montar_array());


            if ($retorno_update == true) {
                $objeto_movimentacao = new Movimentacao();
                $objeto_usuario = new Usuario();

                $dados_movimentacao = (array) ['empresa' => $this->empresa, 'conta' => (int) intval($dados['codigo_conta_bancaria'], 10), 'valor_lancamento' => (float) $this->valor_pago, 'data_lancamento' => (string) $dados['data_baixa']];

                if ($this->tipo_conta == false) {
                    $dados_movimentacao['tipo_lancamento'] = (bool) false;
                    $dados_movimentacao['descricao'] = (string) 'Pagamento da conta ' . $this->nome_conta;
                } else {
                    $dados_movimentacao['tipo_lancamento'] = (bool) true;
                    $dados_movimentacao['descricao'] = (string) 'Recebimento da conta ' . $this->nome_conta;
                }

                $retorno_movimentacao = (bool) $objeto_movimentacao->salvar_dados($dados_movimentacao);

                $retorno_update_usuario = (bool) $objeto_usuario->update_ultimo_login((array) ['codigo_usuario' => (int) intval($conta['codigo_usuario'], 10)]);
                return (bool) true;
            } else {
                return (bool) false;
            }
        } else {
            return (bool) false;
        }
    }

    /**
     * Função para alterar o status das contas a pagar ou receber para "VENCIDA" caso a data de vencimento seja menor ou igual à data atual e o status da conta seja "AGUARDANDO".
     * @param array $dados - Array contendo os dados necessários para a alteração do status, incluindo o código da empresa.
     * @return bool - Retorna true se o status for alterado com sucesso, ou false caso ocorra algum erro durante o processo.
     */
    public function alterar_status($dados)
    {
        $retorno = (bool) model_update((string) 'conta_pagar_receber', (array) ['where' => [['codigo_empresa', '=', $dados['codigo_empresa']], ['status_conta', '=', 'AGUARDANDO'], ['data_vencimento', '<=', model_date($dados['data_vencimento'], '23:59:59')]]], (array) ['status_conta' => (string) 'VENCIDA']);
        return (bool) $retorno
        ;
    }

    /**
     * Função para alterar o campo de anexo de documentos para "SIM" em uma conta a pagar ou receber específica, indicando que há documentos anexados à conta.
     * @param int $codigo_conta - O código da conta a pagar ou receber que terá o campo de anexo de documentos alterado para "SIM".
     * @return bool - Retorna true se o campo de anexo de documentos for alterado com sucesso, ou false caso ocorra algum erro durante o processo.
     */
    public function alterar_anexo_documento($codigo_conta)
    {
        $retorno = (array) $this->pesquisar((array) ['filtro' => (array) ['where' => [['codigo_conta_pagar_receber', '==', $codigo_conta]]]]);

        if (empty($retorno) == false) {
            return (bool) $this->salvar_dados((array) ['codigo_conta_pagar_receber' => (int) $retorno['codigo_conta_pagar_receber'], 'comprovante' => (string) 'SIM', 'transacao' => (string) $retorno['transacao'], 'anexa_documentos' => (string) 'SIM', 'status_conta' => (string) $retorno['status_conta'], 'boleto' => (string) $retorno['boleto'], 'tipo_conta' => (bool) $retorno['tipo_conta']]);
        }else{
            return (bool) false;
        }
    }

    /**
     * Função para alterar o campo de boleto para "SIM" em uma conta a pagar ou receber específica, indicando que há um boleto associado à conta.
     * @param string $codigo_conta - O código da conta a pagar ou receber que terá o campo de boleto alterado para "SIM".
     * @return bool - Retorna true se o campo de boleto for alterado com sucesso, ou false caso ocorra algum erro durante o processo.
     */
    public function alterar_anexo_boleto($codigo_conta)
    {
        $retorno = (array) $this->pesquisar((array) ['filtro' => (array) ['where' => [['codigo_conta_pagar_receber', '==', $codigo_conta]]]]);

        if (empty($retorno) == false) {
            return (bool) $this->salvar_dados((array) ['codigo_conta_pagar_receber' => (int) $retorno['codigo_conta_pagar_receber'], 'comprovante' => (string) $retorno['comprovante'], 'transacao' => (string) $retorno['transacao'], 'anexa_documentos' => (string) 'SIM', 'status_conta' => (string) $retorno['status_conta'], 'boleto' => (string) 'SIM', 'tipo_conta' => (bool) $retorno['tipo_conta']]);
        }else{
            return (bool) false;
        }

    }

    /**
     * Função para gerar um relatório de contas a pagar mensal, agrupando as contas por mês e status e calculando a quantidade total de contas e o valor total para cada grupo.
     * @param string $codigo_empresa - O código da empresa para a qual o relatório de contas a pagar mensal será gerado.
     * @param string $data - A data de vencimento das contas a serem incluídas no relatório.
     * @return array - Retorna um array contendo o relatório de contas a pagar mensal, onde cada elemento do array representa um grupo de contas e inclui a quantidade total de contas e o valor total para esse grupo.
     */
    public function relatorio_contas_pagar_mensal($codigo_empresa, $data)
    {
        $sql = "SELECT EXTRACT(YEAR FROM data_vencimento) AS ano, EXTRACT(MONTH FROM data_vencimento) AS mes, TO_CHAR(data_vencimento, 'MM/YYYY') AS mes_ano, CASE WHEN tipo_conta = TRUE THEN 'RECEBER' ELSE 'PAGAR' END AS tipo_conta, status_conta, COUNT(*) AS quantidade, SUM(CASE WHEN status_conta IN ('PAGO', 'CANCELADO') THEN COALESCE(valor_pago, 0) ELSE COALESCE(valor_conta, 0) END) AS valor_total FROM conta_pagar_receber WHERE codigo_empresa = :empresa AND data_vencimento >= MAKE_TIMESTAMP(:ano, 1, 1, 0, 0, 0) GROUP BY EXTRACT(YEAR FROM data_vencimento), EXTRACT(MONTH FROM data_vencimento), TO_CHAR(data_vencimento, 'MM/YYYY'), tipo_conta, status_conta ORDER BY ano, mes, tipo_conta, status_conta;";

        return (array) model_query($sql, ['empresa' => $codigo_empresa, 'ano' => $data]);
    }

    /**
     * Função responsável por deletar a conta cadastrada, esta função não remove a movimentação, caso a mesma já tenha sido cadastrada
     * @param mixed $filtro
     * @return bool
     */
    public function deletar_conta($filtro)
    {
        return (bool) model_delete((string) $this->tabela(), (array) $filtro['filtro']);
    }

    /** 
     * Função responsável por pesquisar as contas vencidas no banco de dados
     * @param array $dados - array contendo a 'empresa', 'data_vencimento', 'status_conta'
     * @return array return - com as contas vencidas;
     */
    public function pesquisar_contas_vencidas($dados)
    {
        $this->colocar_dados($dados);

        $filtro = ['filtro' => (array) [], 'ordenacao' => (array) [['data_vencimento', 'ASC']], 'limite' => (int) 0];
        $filtro_montando = (array) [];

        array_push($filtro_montando, ['codigo_empresa', '=', $this->empresa]);
        array_push($filtro_montando, ['data_vencimento', '<=', $this->data_vencimento]);
        array_push($filtro_montando, ['status_conta', '===', (string) $this->status_conta]);

        $filtro['filtro'] = (array) ['where' => (array) $filtro_montando];

        return (array) $this->pesquisar_todos($filtro);
    }

    /**
     * Função responsável por pegar a data atual, tirar 5 anos e excluir as contas baixadas.
     * Sejam elas Pagas ou recebidas
     * @param mixed $dados - Da empresa que será excluída a conta
     * @return bool - com o resultado
     */
    public function deletar_contas_pagar_receber_antigas($dados)
    {
        $this->colocar_dados($dados);

        $data_atual = (new DateTime())->modify('-5 years')->format(('Y-m-d'));
        $filtro = (array) [];

        if ($this->empresa != '') {
            array_push($filtro, (array) ['empresa', '===', $this->empresa]);
        } else {
            return (bool) false;
        }

        array_push($filtro, (array) ['data_baixa', '<=', model_date($data_atual)]);
        array_push($filtro, (array) ['status_conta', '===', (string) 'PAGO']);

        return (bool) model_delete((string) $this->tabela(), (array) ['and' => (array) $filtro]);
    }

    
    /**
     * Função responsável por pesquisar todas as contas com o vencimento dentro do mês e retornar o seu status para montar o relatório
     * @param mixed $codigo_empresa
     * @param mixed $data_inicial
     * @param mixed $data_final
     * @return array
     */
    public function relatorio_conta_pagar_mes($codigo_empresa, $data_inicial, $data_final)
    {
        $sql = (string) "SELECT CASE WHEN tipo_conta = TRUE THEN 'RECEBER' ELSE 'PAGAR' END AS tipo_conta, status_conta, COUNT(*) AS quantidade, SUM(CASE WHEN status_conta NOT IN ('PAGO', 'CANCELADO')THEN COALESCE(valor_conta, 0) ELSE 0 END) AS total_previsto, SUM(CASE WHEN status_conta IN ('PAGO', 'CANCELADO') THEN COALESCE(valor_pago, 0)ELSE 0 END) AS total_baixado, SUM(CASE WHEN status_conta IN('PAGO', 'CANCELADO') THEN COALESCE(valor_conta, 0) ELSE 0 END) AS total_baixado FROM conta_pagar_receber WHERE codigo_empresa = :empresa AND data_vencimento BETWEEN :inicio AND :fim GROUP BY tipo_conta, status_conta ORDER BY tipo_conta, status_conta;";

        return (array) model_query($sql, ['empresa' => $codigo_empresa, 'inicio' => model_date($data_inicial, '00:00:00'), 'fim' => model_date($data_final, '23:59:59')]);
    }

    /**
     * Função que retorna as contas em aberto independentemente da data
     * @param mixed $codigo_empresa
     * @return array
     */
    public function relatorio_contas_futuras($codigo_empresa)
    {
        $sql = (string) "SELECT CASE WHEN tipo_conta = TRUE THEN 'RECEBER' ELSE 'PAGAR' END AS tipo_conta, status_conta, COUNT(*) AS quantidade, SUM(COALESCE(valor_conta, 0)) AS total_previsto FROM conta_pagar_receber WHERE codigo_empresa = :empresa AND status_conta NOT IN ('PAGO', 'CANCELADO') GROUP BY tipo_conta, status_conta ORDER BY tipo_conta, status_conta;";

        return (array) model_query($sql, ['empresa' => $codigo_empresa]);
    }

    /**
     * Função responsável por pesquisar as contas a pagar ou receber com base em diversos filtros, como nome da conta, descrição, status, tipo, datas de cadastro, vencimento e baixa, empresa e cliente/fornecedor. A função monta um filtro dinâmico com base nos dados fornecidos e retorna as contas que correspondem aos critérios de pesquisa.
     * @param mixed $dados
     * @return array
     */
    public function pesquisar_contas($dados)
    {
        $this->nome_conta = (string) (isset($dados['nome_conta']) ? (string) $dados['nome_conta'] : '');
        $this->descricao = (string) (isset($dados['descricao']) ? (string) $dados['descricao'] : '');

        $this->status_conta = (string) (isset($dados['status_conta']) ? (string) $dados['status_conta'] : 'TODOS');
        // $this->tipo_conta = (string) (isset($dados['tipo_conta']) ? (string) $dados['tipo_conta'] : 'TODOS');

        $this->data_cadastro = (string) (isset($dados['data_cadastro_inicio']) ? (string) $dados['data_cadastro_inicio'] : '');
        $this->data_cadastro_fim = (string) (isset($dados['data_cadastro_fim']) ? (string) $dados['data_cadastro_fim'] : '');
        $this->data_vencimento = (string) (isset($dados['data_vencimento_inicio']) ? (string) $dados['data_vencimento_inicio'] : '');
        $this->data_vencimento_fim = (string) (isset($dados['data_vencimento_fim']) ? (string) $dados['data_vencimento_fim'] : '');
        $this->data_baixa = (string) (isset($dados['data_baixa_inicio']) ? (string) $dados['data_baixa_inicio'] : '');
        $this->data_baixa_fim = (string) (isset($dados['data_baixa_fim']) ? (string) $dados['data_baixa_fim'] : '');

        $this->empresa = (int) (isset($dados['empresa']) ? (int) intval($dados['empresa'], 10) : 0);
        $this->cliente_fornecedor = (int) (isset($dados['cliente_fornecedor']) ? (int) intval($dados['cliente_fornecedor'], 10) : 0);

        $filtro = (array) ['filtro' => (array) [], 'ordenacao' => (array) [['data_vencimento', 'ASC']], 'limite' => (int) 0];
        $filtro_montando = (array) [];

        if ($this->nome_conta != '') {
            array_push($filtro_montando, ['nome_conta', 'LIKE', (string) $this->nome_conta]);
        }

        if ($this->descricao != '') {
            array_push($filtro_montando, ['descricao', 'LIKE', (string) $this->descricao]);
        }

        if ($this->status_conta != 'TODOS') {
            array_push($filtro_montando, ['status_conta', '=', (string) $this->status_conta]);
        }

        if ($this->empresa != 0) {
            array_push($filtro_montando, ['codigo_empresa', '=', $this->empresa]);
        }

        if ($this->data_cadastro != '') {
            array_push($filtro_montando, ['data_cadastro', '>=', model_date($this->data_cadastro, '00:00:00')]);
        }

        if ($this->data_cadastro_fim != '') {
            array_push($filtro_montando, ['data_cadastro', '<=', model_date($this->data_cadastro_fim, '23:59:59')]);
        }

        if ($this->data_vencimento != '') {
            array_push($filtro_montando, ['data_vencimento', '>=', model_date($this->data_vencimento, '00:00:00')]);
        }

        if ($this->data_vencimento_fim != '') {
            array_push($filtro_montando, ['data_vencimento', '<=', model_date($this->data_vencimento_fim, '23:59:59')]);
        }

        if ($this->data_baixa != '') {
            array_push($filtro_montando, ['data_baixa', '>=', model_date($this->data_baixa, '00:00:00')]);
        }

        if ($this->data_baixa_fim != '') {
            array_push($filtro_montando, ['data_baixa', '<=', model_date($this->data_baixa_fim, '23:59:59')]);
        }

        if ($this->cliente_fornecedor != 0) {
            array_push($filtro_montando, ['codigo_usuario', '=', $this->cliente_fornecedor]);
        }

        $filtro['filtro'] = (array) ['where' => (array) $filtro_montando];

        $retorno_contas = (array) $this->pesquisar_todos($filtro);

        if (empty($retorno_contas) == false) {
            $objeto_cliente_fornecedor = new Usuario();
            $contas = (array) [];

            foreach ($retorno_contas as $contas_retorno) {
                $filtro_cliente_fornecedor = (array) [];

                $filtro_cliente_fornecedor = (array) ['filtro' => (array) ['where' => [['codigo_usuario', '=', $contas_retorno['codigo_usuario']]]]];

                $pessoa = (array) $objeto_cliente_fornecedor->pesquisar($filtro_cliente_fornecedor);

                if (empty($pessoa) == false) {
                    $contas_retorno['pessoa'] = (array) $pessoa;
                } else {
                    $contas_retorno['pessoa'] = (array) [];
                }

                array_push($contas, $contas_retorno);
            }

            return (array) $contas;
        } else {
            return (array) [];
        }
    }

    public function montar_array()
    {
        $dados = (array) [];

        if ($this->cliente_fornecedor != 0) {
            $dados['codigo_usuario'] = (int) $this->cliente_fornecedor;
        }

        if ($this->conta_fornecedor != 0) {
            $dados['codigo_conta_fornecedor'] = (int) $this->conta_fornecedor;
        }

        if ($this->empresa != 0) {
            $dados['codigo_empresa'] = (int) $this->empresa;
        }

        if ($this->nome_conta != '') {
            $dados['nome_conta'] = (string) $this->nome_conta;
        }

        if ($this->descricao != '') {
            $dados['descricao'] = (string) $this->descricao;
        }

        if ($this->valor_conta != 0) {
            $dados['valor_conta'] = (float) formatar_numero($this->valor_conta, 2, '.');
        }

        if ($this->valor_pago != 0) {
            $dados['valor_pago'] = (float) formatar_numero($this->valor_pago, 2, '.');
        }

        if ($this->valor_juro_desconto != 0) {
            $dados['valor_juro_desconto'] = (float) formatar_numero($this->valor_juro_desconto, 2, '.');
        }

        if ($this->data_cadastro != '') {
            $dados['data_cadastro'] = (string) $this->data_cadastro;
        }

        if ($this->data_vencimento != '') {
            $dados['data_vencimento'] = (string) $this->data_vencimento;
        }

        if ($this->status_conta != '') {
            $dados['status_conta'] = (string) $this->status_conta;

            if ($this->status_conta != 'AGUARDANDO') {
                if ($this->data_baixa != '') {
                    $dados['data_baixa'] = (string) $this->data_baixa;
                }
            }
        }

        if ($this->comprovante != '') {
            $dados['comprovante'] = (string) $this->comprovante;
        }

        if ($this->boleto != '') {
            $dados['boleto'] = (string) $this->boleto;
        }

        if ($this->transacao != '') {
            $dados['transacao'] = (string) $this->transacao;
        }

        if($this->tipo_pagamento != ''){
            $dados['tipo_pagamento'] = (string) $this->tipo_pagamento;
        }

        if($this->invoice_url != ''){
            $dados['invoice_url'] = (string) $this->invoice_url;
        }

        if($this->bank_slip_url != ''){
            $dados['bank_slip_url'] = (string) $this->bank_slip_url;
        }

        if($this->bank_status != ''){
            $dados['bank_status'] = (string) $this->bank_status;
        }

        $dados['tipo_juro_desconto'] = (bool) $this->tipo_juro_desconto;
        $dados['tipo_conta'] = (bool) $this->tipo_conta;

        return (array) $dados;
    }

    /**
     * Função responsável por somar as contas vencidas, mostrando a notificação para o usuário
     * @param mixed $codigo_empresa
     * @return array
     */
    public function somar_conta_vencida($codigo_empresa)
    {
        $query = (string) "SELECT SUM(valor_conta) AS valor_total_contas, COUNT(*) AS quantidade_contas, CASE WHEN tipo_conta THEN 'RECEBER' ELSE 'PAGAR' END AS tipo_conta FROM conta_pagar_receber WHERE codigo_empresa = :empresa AND status_conta = 'VENCIDA' GROUP BY tipo_conta;";

        $dados = (array) model_query($query, (array) ['empresa' => $codigo_empresa]);

        return (array) $dados;
    }

    /**
     * Função responsável por validar a diferença das contas na hora da alteração
     * @param string $texto_diferenca
     * @return string
     */
    private function validar_diferenca($texto_diferenca)
    {
        $dados_atuais = (array) $this->pesquisar((array) ['filtro' => (array) ['where' => (array) [(array) ['codigo_conta_pagar_receber', '==', (int) $this->codigo_conta_pagar_receber]]]]);
        $dados_alteracao = (array) $this->montar_array();

        $texto_diferenca = comparar_campo($texto_diferenca, $dados_atuais, $dados_alteracao, 'codigo_usuario', 'o Cliente/Fornecedor');
        $texto_diferenca = comparar_campo($texto_diferenca, $dados_atuais, $dados_alteracao, 'codigo_conta_fornecedor', 'a conta');
        $texto_diferenca = comparar_campo($texto_diferenca, $dados_atuais, $dados_alteracao, 'nome_conta', 'o nome da conta' );
        $texto_diferenca = comparar_campo($texto_diferenca, $dados_atuais, $dados_alteracao, 'descricao', 'a descrição da conta' );
        $texto_diferenca = comparar_campo($texto_diferenca, $dados_atuais, $dados_alteracao, 'valor_conta', 'o valor da conta' );
        $texto_diferenca = comparar_campo($texto_diferenca, $dados_atuais, $dados_alteracao, 'valor_pago', 'o valor pago');
        $texto_diferenca = comparar_campo($texto_diferenca, $dados_atuais, $dados_alteracao, 'valor_juro_desconto', 'o valor do Juro/Desconto');
        $texto_diferenca = comparar_campo($texto_diferenca, $dados_atuais, $dados_alteracao, 'tipo_juro_desconto', 'o tipo de Juro/Desconto');
        $texto_diferenca = comparar_campo($texto_diferenca, $dados_atuais, $dados_alteracao, 'data_cadastro', 'a data de cadastro', true);
        $texto_diferenca = comparar_campo($texto_diferenca, $dados_atuais, $dados_alteracao, 'data_vencimento', 'a data de vecimento', true);
        $texto_diferenca = comparar_campo($texto_diferenca, $dados_atuais, $dados_alteracao, 'data_baixa', 'a data da baixa', true);
        $texto_diferenca = comparar_campo($texto_diferenca, $dados_atuais, $dados_alteracao, 'status_conta', 'o status da conta' );
        $texto_diferenca = comparar_campo($texto_diferenca, $dados_atuais, $dados_alteracao, 'transacao', 'a transacao' );
        $texto_diferenca = comparar_campo($texto_diferenca, $dados_atuais, $dados_alteracao, 'tipo_conta', 'o tipo de conta');
        $texto_diferenca = comparar_campo($texto_diferenca, $dados_atuais, $dados_alteracao, 'boleto', 'o boleto');
        $texto_diferenca = comparar_campo($texto_diferenca, $dados_atuais, $dados_alteracao, 'comprovate', 'o comprovante');
        $texto_diferenca = comparar_campo($texto_diferenca, $dados_atuais, $dados_alteracao, 'tipo_pagamento', 'o tipo de pagamento');
        $texto_diferenca = comparar_campo($texto_diferenca, $dados_atuais, $dados_alteracao, 'invoice_url', 'o link da conta');
        $texto_diferenca = comparar_campo($texto_diferenca, $dados_atuais, $dados_alteracao, 'bank_slip_url', 'o boleto');
        $texto_diferenca = comparar_campo($texto_diferenca, $dados_atuais, $dados_alteracao, 'bank_status', 'o status no banco');

        return (string) $texto_diferenca;
    }
}
?>
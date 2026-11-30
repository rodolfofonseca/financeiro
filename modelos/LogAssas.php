<?php
require_once __DIR__ .'/../classes/bancoDeDados.php';
require_once __DIR__ .'/Interface.php';

class LogAssas implements InterfaceModelo{
    private int $codigo_log_assas;
    private string $evento;
    private string $payload;
    private string $data_log;
    private array $retorno_api;

    public function tabela(){
        return (string) 'log_assas';
    }

    public function modelo(){
        return (array) [];
    }

    public function colocar_dados($dados){
        $this->codigo_log_assas = (int) (isset($dados['codigo_log_assas']) ? (int) intval($dados['codigo_log_assas'], 10):0);
        $this->payload = (string) (isset($dados['payload']) ? (string) $dados['payload']:'');
        $this->data_log = (string) (isset($dados['data_log']) ? (string) $dados['data_log']:'');

        if($this->payload != ''){
            $assas = (array) json_decode($this->payload, true);

            $this->retorno_api = (array) $assas;

            if(empty($assas) == false){
                $this->evento = (string) (isset($assas['event']) ? $assas['event']:'unknown_event');
            }
        } 
    }

    public function salvar_dados($dados)
    {
        $this->colocar_dados($dados);

        if($this->codigo_log_assas == 0){
            return (bool) model_insert((string) $this->tabela(), (array) $this->montar_array());
        }
    }

    public function pesquisar($filtro)
    {
        throw new \Exception('Not implemented');
    }

    public function pesquisar_todos($filtro)
    {
        throw new \Exception('Not implemented');
    }

    public function montar_array()
    {
        $dados = (array) [];

        if($this->payload != ''){
            $dados['payload'] = (string) $this->payload;
        }

        if($this->evento != ''){
            $dados['evento'] = (string) $this->evento;
        }

        if($this->data_log != ''){
            $dados['data_log'] = (string) $this->data_log;
        }

        return (array) $dados;
    }

    /**
     * Função responsável por verificar qual o evento está sendo chamado e depois chamar a rota responsável
     * @return void
     */
    public function validar_evento(){
        if($this->evento == 'PAYMENT_OVERDUE'){
            $this->payment_overdue();
        }else if($this->evento == 'PAYMENT_RECEIVED'){
            $this->payment_received();
        }
    }

    /**
     * Função responsável por pegar os dados necessários para executar função
     * @return void
     */
    private function payment_overdue(){
        $payment = (array) $this->retorno_api['payment'];

        $transacao = (string) $payment['externalReference'];
        $bank_status = (string) $payment['status'];
        $status_conta = (string) 'VENCIDA';

        $dados = (array) ['status_conta' => (string) $status_conta, 'bank_status' => (string) $bank_status, 'transacao' => (string) $transacao];

        $retorno_update = (bool) model_update((string) 'conta_pagar_receber', (array) ['where' => (array) [(array) ['transacao', '==', (string) $dados['transacao']]]], (array) ['status_conta' => (string) 'VENCIDA', 'bank_status' => (string) $dados['bank_status']]);
    }

    private function payment_received(){
        $payment = (array) $this->retorno_api['payment'];

        $transacao = (string) $payment['externalReference'];

        $conta_pagar_receber = (array) model_one((string) 'conta_pagar_receber', (array) ['where' => (array) [(array) ['transacao', '==', (string) $transacao]]]);

        if(empty($conta_pagar_receber) == false){
            $empresa = (array) model_one((string) 'empresa', (array) ['where' => (array) [(array) ['codigo_empresa', '==', (int) intval($conta_pagar_receber['codigo_empresa'], 10)]]]);

            if(empty($empresa) == false){
                $conta = (array) model_one((string) 'conta', (array) ['where' => (array) [(array) ['codigo_conta', '==', (int) intval($empresa['assas_conta_id'], 10)]]]);
                
                if(empty($conta) == false){
                    $valor_original = (float) floatval($payment['value']);
                    $valor_com_desconto = (float) floatval($payment['netValue']);
                    $valor_desconto = (float) $valor_original - $valor_com_desconto;
                    $recibo_pagamento = (string) $payment['transactionReceiptUrl'];
                    $tipo_pagamento = (string) $payment['billingType'];
                    $banco_status = (string) $payment['status'];

                    $retorno = (bool) model_update((string) 'conta_pagar_receber', (array) ['where' => (array) [(array) ['codigo_conta_pagar_receber', '==', intval($conta_pagar_receber['codigo_conta_pagar_receber'], 10)]]], (array) ['valor_pago' => (float) $valor_original, 'valor_juro_desconto' => (float) $valor_desconto, 'tipo_juro_desconto' => (bool) true, 'data_baixa' => model_date(), 'status_conta' => (string) 'PAGO', 'comprovante' => (string) 'SIM', 'boleto' => (string) 'SIM', 'tipo_pagamento' => (string) $tipo_pagamento, 'bank_status' => (string) $banco_status, 'transaction_receipt_url' => (string) $recibo_pagamento]);

                    $saldo_atual_conta = (float) arredondar($conta['saldo_conta'], '+', $valor_original);

                    $retorno = (bool) model_update((string) 'conta', (array) ['where' => (array) [(array) ['codigo_conta', '==', (int) intval($conta['codigo_conta'], 10)]]], (array) ['saldo_conta' => (float) $saldo_atual_conta]);

                    $retorno = (bool) model_insert((string) 'movimentacao', (array) ['codigo_empresa' => (int) intval($empresa['codigo_empresa'], 10), 'codigo_conta' => (int) intval($conta['codigo_conta'], 10), 'valor_lancamento' => (float) $valor_original, 'tipo_lancamento' => (bool) true, 'data_lancamento' => model_date(), 'descricao' => (string) 'Movimentação automática pelo recebimento da fatura Nº: '.$transacao]);

                    $saldo_atual_conta = (float) arredondar($saldo_atual_conta, '-', $valor_desconto);

                    $retorno = (bool) model_update((string) 'conta', (array) ['where' => (array) [(array) ['codigo_conta', '==', (int) intval($conta['codigo_conta'], 10)]]], (array) ['saldo_conta' => (float) $saldo_atual_conta]);

                    $retorno = (bool) model_insert((string) 'movimentacao', (array) ['codigo_empresa' => (int) intval($empresa['codigo_empresa'], 10), 'codigo_conta' => (int) intval($conta['codigo_conta'], 10), 'valor_lancamento' => (float) $valor_desconto, 'tipo_lancamento' => (bool) false, 'data_lancamento' => model_date(), 'descricao' => (string) 'Movimentação automática pelo recebimento da fatura Nº: '.$transacao]);

                    $retorno = (bool) model_update((string) 'usuario', (array) ['where' => (array) [(array) ['codigo_usuario', '==', (int) (int) intval($conta_pagar_receber['codigo_usuario'], 10)]]], (array) ['ultimo_login' => model_date()]);

                    $retorno_usuarios = (array) model_all((string) 'usuario', (array) ['where' => (array) [(array) ['codigo_empresa', '==', $conta_pagar_receber['codigo_empresa']], (array) ['tipo_usuario', '==', (string) 'Administrador']]]);

                    if(empty($retorno_usuarios) == false){
                        foreach($retorno_usuarios as $usuario){
                            $retorno = (bool) model_insert((string) 'notificacao', (array) ['codigo_usuario' => (int) intval($usuario['codigo_usuario'], 10), 'descricao_curta' => (string) 'Novo Recebimento', 'descricao_longa' => (string)'Pagamento reconhecido da fatura Nº: '.$conta_pagar_receber['transacao'].' no valor de R$: '.number_format($valor_original, 2, ',', '.'), 'status_notificacao' => (bool) false, 'data_notificacao' => model_date()]);
                        }
                    }
                }
            }
        }
    }
}
?>
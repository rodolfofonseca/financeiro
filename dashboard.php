<?php
require_once 'classes/bancoDeDados.php';
require_once 'modelos/Contas.php';
require_once 'modelos/ContasPagarReceber.php';
require_once 'modelos/FechamentoContabilGeral.php';
require_once 'modelos/ModalAlerta.php';
require_once 'modelos/Movimentacao.php';

router_add('index', function () {
    require_once 'includes/head.php';
    $objeto_conta = new Contas();
    $objeto_contas_pagar_receber = new ContasPagarReceber();
    $objeto_fechamento_contabil_geral = new FechamentoContabilGeral();
    $objeto_modal_alerta = new ModalAlerta();
    $objeto_movimentacao = new Movimentacao();

    $ano_atual = $data->format('Y');
    $data_atual = $data->format('Y-m-01');
    $data_final = $data->format('Y-m-t');
    $ano_conta_futura = $ano_atual - 1;
    $mes_atual = $data->format('m');
    $mes_anterior = $mes_atual - 1;
    $mes_proximo = $mes_atual + 1;
    $ano_relatorio = $ano_atual;
    $ano_relatorio_mes_anterior = $ano_atual;

    if($mes_anterior == 0){
        $mes_anterior = 12;
        $ano_relatorio_mes_anterior = $ano_relatorio_mes_anterior - 1;
    }

    $data_inicio_mes_anterior = $ano_atual . '-' . str_pad($mes_anterior, 2, '0', STR_PAD_LEFT) . '-01';
    $data_final_mes_anterior = $ano_atual . '-' . str_pad($mes_anterior, 2, '0', STR_PAD_LEFT) . '-' . cal_days_in_month(CAL_GREGORIAN, $mes_anterior, $ano_relatorio_mes_anterior);

    if ($mes_proximo == 13) {
        $mes_proximo = (int) 1;
        $ano_atual++;
    }

    $data_inicio_mes_proximo = $ano_atual . '-' . str_pad($mes_proximo, 2, '0', STR_PAD_LEFT) . '-01';
    $data_final_mes_proximo = $ano_atual . '-' . str_pad($mes_proximo, 2, '0', STR_PAD_LEFT) . '-' . cal_days_in_month(CAL_GREGORIAN, $mes_proximo, $ano_atual);
    $quantidade_notificacoes = (int) 0;
    $dados_alerta = (array) [];

    $retorno_conta = (array) $objeto_conta->pesquisar_todos((array) ['filtro' => (array) ['where' => [['codigo_empresa', '==', EMPRESA, 'data_vencimento']]]]);
    $retorno_contas_pagar = (array) $objeto_contas_pagar_receber->relatorio_contas_futuras(EMPRESA);
    $retorno_contas_pagar_mes = (array) $objeto_contas_pagar_receber->relatorio_conta_pagar_mes(EMPRESA, $data_atual, $data_final);
    $retorno_contas_pagar_mes_anterior = (array) $objeto_contas_pagar_receber->relatorio_conta_pagar_mes(EMPRESA, $data_inicio_mes_anterior, $data_final_mes_anterior);
    $retorno_contas_pagar_mes_proximo = (array) $objeto_contas_pagar_receber->relatorio_conta_pagar_mes(EMPRESA, $data_inicio_mes_proximo, $data_final_mes_proximo);
    $retorno_contas_futuras = (array) $objeto_contas_pagar_receber->relatorio_contas_pagar_mensal(EMPRESA, $ano_relatorio);
    $retorno_contas_vencidas = (array) $objeto_contas_pagar_receber->somar_conta_vencida(EMPRESA);
    $retorno_movimentacao = (array) $objeto_movimentacao->relatorio_movimentacao_diaria(EMPRESA);
    $retorno_fechamento_contabil = (array) $objeto_fechamento_contabil_geral->pesquisar_todos((array) ['filtro' => ['where' => [['codigo_empresa', '==', EMPRESA]]], 'ordenacao' => (array) [['codigo_fechamento_contabil_geral', 'ASC']], 'limite' => (int) 12]);

    $retorno_quantidade = (array) $objeto_modal_alerta->quantidade_alerta(CODIGO_USUARIO);

    if (empty($retorno_quantidade) == false) {
        $quantidade_notificacoes = (int) intval($retorno_quantidade[0]['quantidade_alerta']);

        if ($quantidade_notificacoes > 0) {
            $dados_alerta = $objeto_modal_alerta->pesquisar((array) ['filtro' => (array) ['where' => (array) [(array) ['codigo_usuario', '==', (int) CODIGO_USUARIO]]], 'ordenacao' => (array) [['codigo_modal_alerta', 'ASC']]]);
        }
    }
    ?>
    <script>
        const CORES = {
            data1: '#664dc9',
            data2: '#44c4fa',
            data3: '#2dce89',
            data4: '#ff5b51',
            data5: '#f7b924',
            data6: '#20c997',
            data7: '#6f42c1',
            data8: '#e83e8c',
            data9: '#fd7e14',
            data10: '#17a2b8',
            data11: '#6610f2',
            data12: '#28a745',
            data13: '#dc3545',
            data14: '#ffc107',
            data15: '#343a40',
            data16: '#007bff',
            data17: '#6c757d',
            data18: '#ff6f61',
            data19: '#845ef7',
            data20: '#339af0',
            data21: '#22b8cf',
            data22: '#51cf66',
            data23: '#fcc419',
            data24: '#ff922b',
            data25: '#ff6b6b',
            data26: '#f06595',
            data27: '#cc5de8',
            data28: '#5c7cfa',
            data29: '#4dabf7',
            data30: '#15aabf',
            data31: '#12b886',
            data32: '#40c057',
            data33: '#82c91e',
            data34: '#fab005',
            data35: '#fd7e14',
            data36: '#e03131',
            data37: '#c2255c',
            data38: '#9c36b5',
            data39: '#6741d9',
            data40: '#3b5bdb',
            data41: '#364fc7',
            data42: '#1864ab',
            data43: '#0b7285',
            data44: '#087f5b',
            data45: '#2f9e44',
            data46: '#5c940d',
            data47: '#e67700',
            data48: '#d9480f',
            data49: '#c92a2a',
            data50: '#a61e4d'
        };

        const CONTAS = <?php echo json_encode($retorno_conta, JSON_UNESCAPED_UNICODE); ?>;
        const CONTAS_PAGAR_RECEBER = <?php echo json_encode($retorno_contas_pagar, JSON_UNESCAPED_UNICODE); ?>;
        const FECHAMENTO_CONTABIL = <?php echo json_encode($retorno_fechamento_contabil, JSON_UNESCAPED_UNICODE); ?>;
        const CONTAS_FUTURAS = <?php echo json_encode($retorno_contas_futuras, JSON_UNESCAPED_UNICODE); ?>;
        const CONTAS_PAGAR_MES = <?php echo json_encode($retorno_contas_pagar_mes, JSON_UNESCAPED_UNICODE) ?>;
        const CONTAS_PAGAR_MES_ANTERIOR = <?php echo json_encode($retorno_contas_pagar_mes_anterior, JSON_UNESCAPED_UNICODE) ?>;
        const CONTAS_PAGAR_MES_PROXIMO = <?php echo json_encode($retorno_contas_pagar_mes_proximo, JSON_UNESCAPED_UNICODE) ?>;
        const RELATORIO_MOVIMENTACAO = <?php echo json_encode($retorno_movimentacao, JSON_UNESCAPED_UNICODE); ?>;

        const QUANTIDADE_NOTIFICACAO = <?php echo json_encode($quantidade_notificacoes, JSON_UNESCAPED_UNICODE); ?>;
        /** 
         * Função responsável por montar o relatório de saldo nas contas
        */
        function montar_relatorio_contas() {
            let saldo_contas = [];
            let nomes = {};

            sistema.each(CONTAS, function (contador, conta) {
                let soma_contador = (contador + 1);

                if (conta.saldo_conta == 0 || conta.saldo_conta == null) {
                    nomes['data' + soma_contador] = conta.nome_conta + ' ( = ) 0';
                } else if (conta.saldo_conta < 0) {
                    nomes['data' + soma_contador] = conta.nome_conta + ' ( - ) ' + conta.saldo_conta;
                } else if (conta.saldo_conta > 0) {
                    nomes['data' + soma_contador] = conta.nome_conta + ' ( + ) ' + conta.saldo_conta;
                }

                saldo_contas.push(['data' + soma_contador, conta.saldo_conta]);
            });

            var chart = c3.generate({
                bindto: '#saldo_nas_contas',
                data: {
                    columns: saldo_contas,
                    type: 'pie',
                    colors: CORES,
                    names: nomes
                },
                axis: {},
                legend: {
                    show: true,
                },
                padding: {
                    bottom: 0,
                    top: 0
                },
            });
        }

        /** 
         * Função responsável por montar o relatório de contas a pagar e receber
        */
        function montar_relatorio_contas_pagar() {
            let valor_contas = [];
            let nomes = {};

            sistema.each(CONTAS_PAGAR_RECEBER, function (contador, conta) {
                let soma_contador = (contador + 1);

                nomes['data' + soma_contador] = conta['tipo_conta'] + ' ' + conta['status_conta'] + ' (' + conta['quantidade'] + ') R$: ' + sistema.number_format(conta['total_previsto']);
                valor_contas.push(['data' + soma_contador, conta['total_previsto']]);
            });

            var chart = c3.generate({
                bindto: '#contas_a_pagar',
                data: {
                    columns: valor_contas,
                    type: 'pie',
                    colors: CORES,
                    names: nomes
                },
                axis: {},
                legend: {
                    show: true,
                },
                padding: {
                    bottom: 0,
                    top: 0
                },
            });
        }

        /** 
         * Função responsável por montar o relatório de contas do mês atual
        */
        function montar_relatorio_contas_pagar_mes() {
            let valor_contas = [];
            let nomes = {};

            sistema.each(CONTAS_PAGAR_MES, function (contador, conta) {
                let soma_contador = (contador + 1);

                if (conta['total_baixado'] != 0) {
                    nomes['data' + soma_contador] = conta['tipo_conta'] + ' ' + conta['status_conta'] + ' ' + sistema.number_format(conta['total_baixado']);
                    valor_contas.push(['data' + soma_contador, conta['total_baixado']]);
                } else if (conta['total_previso'] != 0) {
                    nomes['data' + soma_contador] = conta['tipo_conta'] + ' ' + conta['status_conta'] + ' ' + sistema.number_format(conta['total_previsto']);
                    valor_contas.push(['data' + soma_contador, conta['total_previsto']]);
                } else {
                    nomes['data' + soma_contador] = conta['tipo_conta'] + ' ' + conta['status_conta'] + ' ' + sistema.number_format(conta['conta_valor_soma']);
                    valor_contas.push(['data' + soma_contador, conta['conta_valor_soma']]);
                }
            });

            var chart = c3.generate({
                bindto: '#contas_mes_atual',
                data: {
                    columns: valor_contas,
                    type: 'pie',
                    colors: CORES,
                    names: nomes
                },
                axis: {},
                legend: {
                    show: true,
                },
                padding: {
                    bottom: 0,
                    top: 0
                },
            });
        }

        /**  
         * Função responsável por montar o relatório de contas do mês anterior
        */
        function montar_relatorio_contas_pagar_mes_anterior() {
            let valor_contas = [];
            let nomes = {};

            sistema.each(CONTAS_PAGAR_MES_ANTERIOR, function (contador, conta) {
                let soma_contador = (contador + 1);

                if (conta['total_baixado'] != 0) {
                    nomes['data' + soma_contador] = conta['tipo_conta'] + ' ' + conta['status_conta'] + ' ' + sistema.number_format(conta['total_baixado']);
                    valor_contas.push(['data' + soma_contador, conta['total_baixado']]);
                } else {
                    nomes['data' + soma_contador] = conta['tipo_conta'] + ' ' + conta['status_conta'] + ' ' + sistema.number_format(conta['total_previsto']);
                    valor_contas.push(['data' + soma_contador, conta['total_previsto']]);
                }
            });

            var chart = c3.generate({
                bindto: '#contas_mes_anterior',
                data: {
                    columns: valor_contas,
                    type: 'pie',
                    colors: CORES,
                    names: nomes
                },
                axis: {},
                legend: {
                    show: true,
                },
                padding: {
                    bottom: 0,
                    top: 0
                },
            });
        }

        /** 
         * Função responsável por montar o relatório de contas do próximo mês
        */
        function montar_relatorio_contas_pagar_mes_proximo() {
            let valor_contas = [];
            let nomes = {};

            sistema.each(CONTAS_PAGAR_MES_PROXIMO, function (contador, conta) {
                let soma_contador = (contador + 1);

                if (conta['total_baixado'] != 0) {
                    nomes['data' + soma_contador] = conta['tipo_conta'] + ' ' + conta['status_conta'] + ' ' + sistema.number_format(conta['total_baixado']);
                    valor_contas.push(['data' + soma_contador, conta['total_baixado']]);
                } else {
                    nomes['data' + soma_contador] = conta['tipo_conta'] + ' ' + conta['status_conta'] + ' ' + sistema.number_format(conta['total_previsto']);
                    valor_contas.push(['data' + soma_contador, conta['total_previsto']]);
                }
            });

            var chart = c3.generate({
                bindto: '#contas_mes_proximo',
                data: {
                    columns: valor_contas,
                    type: 'pie',
                    colors: CORES,
                    names: nomes
                },
                axis: {},
                legend: {
                    show: true,
                },
                padding: {
                    bottom: 0,
                    top: 0
                },
            });
        }

        /** 
         * Função responsável por montar o relatório de fechamento contábil
        */
        function relatorio_fechamento_contabil() {

            let debito = ['data1'];
            let credito = ['data2'];
            let resultado = ['data3'];
            let categorias = [];

            const meses = [
                '',
                'JANEIRO',
                'FEVEREIRO',
                'MARÇO',
                'ABRIL',
                'MAIO',
                'JUNHO',
                'JULHO',
                'AGOSTO',
                'SETEMBRO',
                'OUTUBRO',
                'NOVEMBRO',
                'DEZEMBRO'
            ];

            let names = {
                data1: 'DÉBITO',
                data2: 'CRÉDITO',
                data3: 'RESULTADO'
            };

            sistema.each(FECHAMENTO_CONTABIL, function (contador, fechamento) {

                categorias.push(meses[fechamento.mes_referencia]);

                debito.push(fechamento.total_debito || 0);
                credito.push(fechamento.total_credito || 0);
                resultado.push(fechamento.valor_resultado || 0);
            });

            c3.generate({
                bindto: '#fechamento_contabil',
                data: {
                    columns: [
                        debito,
                        credito,
                        resultado
                    ],
                    labels: true,
                    type: 'spline',
                    colors: {
                        CORES
                    },
                    names
                },
                axis: {
                    x: {
                        type: 'category',
                        categories: categorias
                    }
                },
                legend: {
                    show: false
                }
            });
        }

        function relatorio_movimentacao_diaria() {
            let categorias = [];
            let contas = {};
            let datas = {};
            let colunas = [];
            let names = {};

            sistema.each(RELATORIO_MOVIMENTACAO, function (contador, fechamento) {
                let codigo = 'conta_' + fechamento.codigo_conta;
                let data = fechamento.data_movimentacao;

                datas[data] = true;

                if (!contas[codigo]) {
                    contas[codigo] = {
                        nome: fechamento.nome_conta,
                        valores: {}
                    };
                }

                contas[codigo].valores[data] = Number(fechamento.resultado_dia) || 0;

            });

            let listaDatas = Object.keys(datas).sort();

            listaDatas.forEach(function (data) {
                let partes = data.substring(0, 10).split('-');
                categorias.push(partes[2] + '/' + partes[1]);
            });

            Object.keys(contas).forEach(function (codigo) {
                let valores = [codigo];

                listaDatas.forEach(function (data) {
                    valores.push(contas[codigo].valores[data] || 0);

                });

                colunas.push(valores);
                names[codigo] = contas[codigo].nome;

            });

            c3.generate({
                bindto: '#movimentacao_diaria',
                data: {
                    columns: colunas,
                    type: 'spline',
                    names: names,
                    labels: true
                },
                axis: {
                    x: {
                        type: 'category',
                        categories: categorias
                    }
                },
                legend: {
                    show: true
                }
            });
        }

        /** 
         * Função responsável por montar o relatório de histório de contas
        */
        function historico_contas() {

            let series = {};
            let categories = [];
            let mesesUnicos = [];

            sistema.each(CONTAS_FUTURAS, function (contador, contas) {
                let chaveMes = contas.ano + '-' + String(contas.mes).padStart(2, '0');

                let chaveSerie = contas.tipo_conta + ' - ' + contas.status_conta;

                if (!mesesUnicos.includes(chaveMes)) {
                    mesesUnicos.push(chaveMes);
                }

                if (!series[chaveSerie]) {
                    series[chaveSerie] = [chaveSerie];
                }

                if (!series[chaveSerie + '_' + chaveMes]) {
                    series[chaveSerie + '_' + chaveMes] = contas.valor_total;
                }
            });

            mesesUnicos.sort();

            let columns = [];

            Object.keys(series).forEach(function (key) {

                if (key.indexOf('_') === -1) {

                    let arr = [key];

                    mesesUnicos.forEach(function (mes) {

                        let valor = series[key + '_' + mes] || 0;
                        arr.push(valor);

                    });

                    columns.push(arr);
                }
            });

            var chart = c3.generate({
                bindto: '#historico_contas',
                data: {
                    columns: columns,
                    type: 'spline'
                },
                axis: {
                    x: {
                        type: 'category',
                        categories: mesesUnicos
                    }
                },
                legend: {
                    show: true
                },
                padding: {
                    bottom: 0,
                    top: 0
                }
            });
        }

        /**
         * Função responsável por fechar o modal de alerta caso o mesmo apareceça para o usuário
         */
        async function fechar_modal_alerta() {
            let codigo_modal_alerta = document.querySelector('#codigo_modal_alerta').value;

            if (codigo_modal_alerta != '') {
                let dados = { 'rota': 'fechar_alerta', 'codigo_alerta': codigo_modal_alerta };

                sistema.request.post('/modal_alerta.php', dados, function (retorno) {
                    bootstrap.Modal.getInstance(document.querySelector('#modal_historico_acoes')).hide();
                }, false);
            }
        }
    </script>
    <div class="page-wrapper">
        <div class="content">
            <div class="page-header">

                <div class="row">
                    <div class="col-sm-12">
                        <h3 class="page-title">Dashboard</h3>
                    </div>
                </div>
            </div>
            <?php

            $retorno_inativacao_usuario['quantidade'] = 0;

            $texto = (string) retornar_texto_data($login_usuario, HORA);

            if ($retorno_inativacao_usuario['quantidade'] > 0) {
                $texto = '<br/>' . $retorno_inativacao_usuario['mensagem'];
                ?>
                <div class="bg-primary rounded welcome-wrap position-relative mb-3">
                    <div class="row">
                        <div class="col-lg-8 col-md-9 col-sm-7">
                            <div>
                                <h5 class="text-white mb-1"><?php echo $texto; ?></h5>
                            </div>
                        </div>
                    </div>
                </div>
                <?php
            }

            if ($retorno_contas_vencidas[0]['quantidade_contas'] > 0) {
                $valor_conta_pagar = (float) 0;
                $valor_conta_receber = (float) 0;
                $quantidade_conta_pagar = (int) 0;
                $quantidade_conta_receber = (int) 0;

                foreach ($retorno_contas_vencidas as $conta) {
                    if ($conta['tipo_conta'] == 'PAGAR') {
                        $valor_conta_pagar = (float) $conta['valor_total_contas'];
                        $quantidade_conta_pagar = (int) $conta['quantidade_contas'];
                    } else {
                        $valor_conta_receber = (float) $conta['valor_total_contas'];
                        $quantidade_conta_receber = (int) $conta['quantidade_contas'];
                    }
                }

                if ($quantidade_contas_pagar >= 1 || $quantidade_conta_receber >= 1) {
                    $texto = $texto . '<br/> ATENÇÃO, VOCÊ POSSUI CONTAS VENCIDAS!';
                }

                ?>
                <div class="bg-primary rounded welcome-wrap position-relative mb-3">
                    <div class="row">
                        <div class="col-lg-8 col-md-9 col-sm-7">
                            <div>
                                <h5 class="text-white mb-1"><?php echo $texto; ?></h5>
                                <?php
                                if ($quantidade_conta_pagar >= 1) {
                                    echo "<p class='text-white mb-3'>Você possui o total de (<strong>" . $quantidade_conta_pagar . "</strong>) à <strong>PAGAR</strong> vencidas no valor total de R$: <strong>" . formatar_numero($valor_conta_pagar, 2, ',', '.') . "</strong></p>";
                                }

                                if ($quantidade_conta_receber >= 1) {
                                    echo "<p class='text-white mb-3'>Você possui o total de (<strong>" . $quantidade_conta_receber . "</strong>) à <strong>RECEBER</strong> vencidas no valor total de R$: <strong>" . formatar_numero($valor_conta_receber, 2, ',', '.') . "</strong></p>";
                                }
                                ?>
                                <!-- <div class="d-flex align-items-center flex-wrap gap-3">
                                    <p class="d-flex align-items-center fs-13 text-white mb-0"><i
                                            class="isax isax-calendar5 me-1"></i>Friday, 24 Mar 2025</p>
                                    <p class="d-flex align-items-center fs-13 text-white mb-0"><i
                                            class="isax isax-clock5 me-1"></i>11:24 AM</p>
                                </div> -->
                            </div>
                        </div>
                    </div>
                    <div class="position-absolute end-0 top-50 translate-middle-y p-2 d-none d-sm-block">
                        <img src="imagens/icones/dashboard.svg" alt="img">
                    </div>
                </div>
                <?php
            }
            ?>
            <div class="row">

                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <div class="card-title">Contas A Pagar | Receber <?php echo MES_NOME_ANTERIOR; ?></div>
                        </div>
                        <div class="card-body">
                            <div id="contas_mes_anterior"></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <div class="card-title">Contas A Pagar | Receber <?php echo MES_NOME; ?></div>
                        </div>
                        <div class="card-body">
                            <div id="contas_mes_atual"></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <div class="card-title">Contas A Pagar | Receber <?php echo MES_NOME_PROXIMO_MES; ?></div>
                        </div>
                        <div class="card-body">
                            <div id="contas_mes_proximo"></div>
                        </div>
                    </div>
                </div>
            </div>
            <br />
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <div class="card-title">Saldo nas Contas</div>
                        </div>
                        <div class="card-body">
                            <div id="saldo_nas_contas"></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <div class="card-title">Contas A Pagar | Contas A Receber</div>
                        </div>
                        <div class="card-body">
                            <div id="contas_a_pagar"></div>
                        </div>
                    </div>
                </div>
            </div>
            <br />
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <div class="card-title">Histórico de Movimentações das Contas</div>
                        </div>
                        <div class="card-body">
                            <div id="movimentacao_diaria"></div>
                        </div>
                    </div>
                </div>
            </div>
            <br />
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <div class="card-title">Histórico de Contas</div>
                        </div>
                        <div class="card-body">
                            <div id="historico_contas"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <div class="card-title">Fechamento Contábil</div>
                        </div>
                        <div class="card-body">
                            <div id="fechamento_contabil"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
        if ($quantidade_notificacoes > 0) {
            if (empty($dados_alerta) == false) {
                $imagem = $dados_alerta['imagem'];
                $codigo_modal_alerta = (int) intval($dados_alerta['codigo_modal_alerta'], 10);

                echo '<div class="modal fade" id="modal_historico_acoes" role="dialog" data-bs-backdrop="static" data-bs-keyboard="false" aria-labelledby="myLargeModalLabel" aria-hidden="true">';
                echo '<div class="modal-dialog modal-xl modal-dialog-centered">';
                echo '<div class="modal-content">';
                echo '<div class="modal-body">';
                echo '<div class="row">';
                echo '<div class="col-12">';
                echo "<input type='hidden' id='codigo_modal_alerta' value='" . $codigo_modal_alerta . "'>";
                echo '<img src="' . $imagem . '" style="width: 100%; height: 500px;">';
                echo '</div>';
                echo '</div>';
                echo '</div>';
                echo '<div class="modal-footer">';
                echo '<button class="btn btn-danger" onclick="fechar_modal_alerta();"><i class="fa-solid fa-times"></i> FECHAR</button>';
                echo '</div>';
                echo '</div>';
                echo '</div>';
                echo '</div>';

            }
        }
        ?>
        <script>
            window.onload = function () {
                montar_relatorio_contas();
                montar_relatorio_contas_pagar();
                relatorio_fechamento_contabil();
                historico_contas();
                montar_relatorio_contas_pagar_mes();
                montar_relatorio_contas_pagar_mes_anterior();
                montar_relatorio_contas_pagar_mes_proximo();
                relatorio_movimentacao_diaria();

                if (QUANTIDADE_NOTIFICACAO != 0) {
                    const modal = new bootstrap.Modal(
                        document.querySelector('#modal_historico_acoes')
                    );

                    modal.show();
                }
            }
        </script>
        <?php
        require_once 'includes/footer.php';
});
?>
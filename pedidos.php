<?php
require_once 'classes/bancoDeDados.php';
require_once 'classes/CodigoBarras/EAN13.php';

require_once 'modelos/Pedidos.php';
require_once 'modelos/Empresa.php';
require_once 'modelos/Usuario.php';
require_once 'modelos/ItensPedidos.php';
require_once 'modelos/Produtos.php';

/**
 * !Rota responsável por cadastrar os pedidos no banco de dados
 */
router_add('salvar_pedidos', function () {
    $objeto_pedido = new Pedidos();

    echo json_encode(['dados' => (array) $objeto_pedido->salvar_dados($_REQUEST)], JSON_UNESCAPED_UNICODE);
    // echo json_encode(['dados' => true], JSON_UNESCAPED_UNICODE);
});

/**
 * Rota responsável por pesqusiar os pedidos no sistema
 */
router_add('pesquisar_pedidos', function () {
    $objeto_pedidos = new Pedidos();
    $objeto_fornecedor = new Usuario();

    $retorno = (array) [];

    $retorno_pesquisa = (array) $objeto_pedidos->pesquisa($_REQUEST);

    if (empty($retorno_pesquisa) == false) {
        foreach ($retorno_pesquisa as $pedido) {
            $filtro = (array) [];
            $filtro['filtro'] = (array) ['where' => (array) [(array) ['codigo_usuario', '==', $pedido['fornecedor']]]];

            $retorno_fornecedor = (array) $objeto_fornecedor->pesquisar($filtro);

            $pedido['cliente_fornecedor'] = $retorno_fornecedor;

            array_push($retorno, $pedido);
        }
    }

    echo json_encode(['dados' => $retorno], JSON_UNESCAPED_UNICODE);
});

/**
 * Rota responsável por mostrar os pedidos de entrada.
 */
router_add('entrada', function () {
    $menu = (string) 'PEDIDOS';
    $submenu = (string) 'LISTA_PEDIDOS_ENTRADA';
    include_once 'includes/head.php';
    ?>
    <script>
        const EMPRESA = "<?php echo EMPRESA; ?>";
        function pesquisar_fornecedores() {
            sistema.request.post('/clientes.php', {
                'rota': 'pesquisar_clientes',
                'empresa': EMPRESA,
                'tipo_usuario': 'FORNECEDOR'
            }, function (retorno) {
                let select_fornecedores = document.querySelector('#fornecedor');
                let fornecedores = retorno.dados;

                sistema.each(fornecedores, function (fornecedor) {
                    select_fornecedores.appendChild(sistema.gerar_option(fornecedor.codigo_usuario, fornecedor.nome_usuario));
                });

            });
        }

        /** 
         * Função para pesquisar os pedidos de entrada com base nos filtros selecionados. Ela coleta os valores dos filtros de fornecedor, tipo, data de cadastro, data de movimentação e status do pedido, e faz uma requisição POST para a rota 'pesquisar_pedidos' no arquivo 'pedidos.php', passando esses valores como parâmetros. Ao receber a resposta, a função itera sobre a lista de pedidos retornada e constrói as linhas da tabela de pedidos, preenchendo as informações correspondentes em cada coluna. Essa função é chamada quando o usuário clica no botão "Pesquisar" para atualizar a tabela de pedidos com os resultados filtrados.
         */
        function pesquisar_pedidos() {
            let fornecedor = document.querySelector('#fornecedor').value;
            let status_pedido = document.querySelector('#status_pedido').value;
            let data_cadastro = document.querySelector('#data_cadastro').value;
            let data_movimentacao = document.querySelector('#data_movimentacao').value;
            let transacao = document.querySelector('#transacao').value;
            let tipo = 1;

            let dados = {
                'rota': 'pesquisar_pedidos',
                'fornecedor': fornecedor,
                'status_pedido': status_pedido,
                'data_cadastro': data_cadastro,
                'data_movimentacao': data_movimentacao,
                'tipo_pedido': tipo,
                'empresa': EMPRESA,
                'transacao': transacao
            };

            barra_progresso('Carregando pedidos de entrada...');

            sistema.request.post('/pedidos.php', dados, function (retorno) {
                let pedidos = retorno.dados;
                let tamanho_retorno = pedidos.length;
                let tabela = document.querySelector('#tabela_pedidos tbody');
                let index = 0;

                tabela = sistema.remover_linha_tabela(tabela);

                if (tamanho_retorno == 0) {
                    let linha = document.createElement('tr');
                    linha.appendChild(sistema.gerar_td(['text-center'], 'UTILIZE OS FILTROS PARA FACILITAR SUA PESQUISA!', 'inner', true, 10));
                    tabela.appendChild(linha);

                    Swal.fire({ icon: 'warning', title: 'Nenhum pedido encontrado!' });
                    return;
                }

                function processar_item() {
                    if (index >= tamanho_retorno) {
                        Swal.close();
                        return;
                    }

                    let pedido = pedidos[index];
                    let linha = document.createElement('tr');

                    linha.appendChild(sistema.gerar_td(['text-start', 'fw-bold'], pedido.cliente_fornecedor.nome_usuario, 'inner'));

                    if (pedido.status == 'PEDIDO') {
                        linha.appendChild(sistema.gerar_td(['text-center'], sistema.gerar_botao('botao_tipo_' + pedido.codigo_pedido, 'PEDIDO', ['btn', 'btn-outline-primary'], function alterar_status_pedido_botao() { alterar_status_pedido(pedido.codigo_pedido, pedido.status); }), 'append'));
                    } else if (pedido.status == 'PEDIDO_ESTOQUE') {
                        linha.appendChild(sistema.gerar_td(['text-center'], sistema.gerar_botao('botao_tipo_' + pedido.codigo_pedido, 'PEDIDO ESTOQUE', ['btn', 'btn-outline-secondary'], function alterar_status_pedido_botao() { alterar_status_pedido(pedido.codigo_pedido, pedido.status); }), 'append'));
                    } else if (pedido.status == 'PEDIDO_CONTA') {
                        linha.appendChild(sistema.gerar_td(['text-center'], sistema.gerar_botao('botao_tipo_' + pedido.codigo_pedido, 'PEDIDO CONTA', ['btn', 'btn-outline-info'], function alterar_status_pedido_botao() { alterar_status_pedido(pedido.codigo_pedido, pedido.status); }), 'append'));
                    } else if (pedido.status == 'PEDIDO_COMPLETO') {
                        linha.appendChild(sistema.gerar_td(['text-center'], sistema.gerar_botao('botao_tipo_' + pedido.codigo_pedido, 'PEDIDO COMPLETO', ['btn', 'btn-outline-success'], function alterar_status_pedido_botao() { alterar_status_pedido(pedido.codigo_pedido, pedido.status); }), 'append'));
                    }

                    linha.appendChild(sistema.gerar_td(['text-center', 'fw-bold'], pedido.transacao, 'inner'));
                    linha.appendChild(sistema.gerar_td(['text-center', 'fw-bold'], sistema.retornar_data(pedido.data_cadastro, true), 'inner'));
                    linha.appendChild(sistema.gerar_td(['text-center', 'fw-bold'], sistema.retornar_data(pedido.data_movimentacao, true), 'inner'));
                    linha.appendChild(sistema.gerar_td(['text-end', 'fw-bold'], sistema.number_format(pedido.valor_bruto, 2, ',', '.'), 'inner'));
                    linha.appendChild(sistema.gerar_td(['text-end', 'fw-bold', 'text-danger'], sistema.number_format(pedido.valor_desconto, 2, ',', '.'), 'inner'));
                    linha.appendChild(sistema.gerar_td(['text-end', 'fw-bold', 'text-warning'], sistema.number_format(pedido.valor_frete, 2, ',', '.'), 'inner'));
                    linha.appendChild(sistema.gerar_td(['text-end', 'fw-bold', 'text-success'], sistema.number_format(pedido.valor_liquido, 2, ',', '.'), 'inner'));

                    let div_acao = document.createElement('div');
                    let botao_div_acao = document.createElement('button');
                    let ul_acao = document.createElement('ul');

                    div_acao.classList.add('dropdown');

                    botao_div_acao.classList.add('btn');
                    botao_div_acao.setAttribute('data-bs-toggle', 'dropdown');
                    botao_div_acao.setAttribute('aria-expanded', false);
                    botao_div_acao.style.width = '40px';
                    botao_div_acao.style.height = '40px';
                    botao_div_acao.style.fontSize = '24px';
                    botao_div_acao.innerHTML = '⋮';

                    ul_acao.classList.add('dropdown-menu');
                    ul_acao.setAttribute('aria-labelledby', 'Menu Conta');

                    div_acao.appendChild(botao_div_acao);

                    let linha_imprimir_pedido_completo = document.createElement('li');
                    linha_imprimir_pedido_completo.appendChild(sistema.gerar_a('Imprimir Pedido Completo', ['dropdown-item'], function modal_impressao() { abrir_modal_impressao_pedido(pedido.codigo_pedido, 'COMPLETO'); }, {}, ['fa-solid', 'fa-print']));
                    ul_acao.appendChild(linha_imprimir_pedido_completo);

                    div_acao.appendChild(ul_acao);

                    linha.appendChild(sistema.gerar_td(['text-center'], div_acao, 'append'));

                    tabela.appendChild(linha);

                    atualizar_barra_progresso(index, tamanho_retorno, document.querySelector('#barra_progresso'), document.querySelector('#texto_progresso'));

                    index++;
                    setTimeout(processar_item, 1);
                }

                processar_item();
            });
        }

        /**
         * Função responsável por realizar a troca do status do pedido
         * @param {string} codigo_pedido 
         * @param {string} status
         * */
        async function alterar_status_pedido(codigo_pedido, status) {
            let dados = {
                PEDIDO: "PEDIDO",
                PEDIDO_ESTOQUE: "PEDIDO + ESTOQUE",
                PEDIDO_CONTA: "PEDIDO + CONTA",
                PEDIDO_COMPLETO: "PEDIDO COMPLETO (CONTA + ESTOQUE)",
            };

            const { value: fruit } = await Swal.fire({
                title: "Selecione um status do pedido",
                input: "select",
                inputOptions: dados,
                inputPlaceholder: "Selecione um status",
                showCancelButton: true,
                cancelButtonText: 'Cancelar',
                inputValidator: (value) => {
                    return new Promise((resolve) => {
                        if (value != "") resolve();
                        else resolve("Selecione uma status");
                    });
                }
            });
            if (fruit) {
                sistema.request.post('/pedidos.php', { 'rota': 'editar_tipo_pedido_entrada', 'codigo_pedido': codigo_pedido, 'status_pedido': fruit }, function (retorno) {
                    validar_retorno(retorno, '/pedidos.php');
                });
            }
        }

        /**
         * Função para redirecionar o usuário para a página de cadastro de pedidos de entrada. Ela recebe um parâmetro 'codigo_pedido', que é o código do pedido a ser editado. Se o código do pedido for vazio, a função redireciona para a página de cadastro de um novo pedido. Caso contrário, ela redireciona para a página de edição do pedido existente, passando o código do pedido como parâmetro na URL. Essa função é chamada quando o usuário clica no botão "Cadastrar Pedidos" ou em um pedido específico na tabela de pedidos.
         * @param {string} codigo_pedido - O código do pedido a ser editado ou vazio para cadastrar um novo pedido.
         */
        function cadastro_pedidos_entrada(codigo_pedido) {
            window.location.href = sistema.url('/pedidos.php', {
                'rota': 'cadastro_pedidos_entrada',
                'codigo_pedido': codigo_pedido
            });
        }

        /**
         * Função responsável por abrir o modal de impressão do pedido
         * @param {*} codigo_pedido 
         * @param {*} tipo_pedido
         * */
        function abrir_modal_impressao_pedido(codigo_pedido, tipo_pedido) {
            let largura = 1200;
            let altura = 500;
            let left = (screen.width - largura) / 2;
            let top = (screen.height - altura) / 2;
            let url = sistema.url('/pedidos.php', {
                'rota': 'imprimir_pedido_entrada',
                'codigo_pedido': codigo_pedido,
                'tipo_pedido': tipo_pedido
            });

            let nome = 'Impressão de Pedidos';
            let janela = window.open(url, nome, `width=${largura}, height=${altura}, left=${left}, top=${top}`);

            if (window.focus) {
                janela.focus();
            }
        }
    </script>
    <div class="page-wrapper">
        <div class="content">
            <div class="d-flex d-block align-items-center justify-content-between flex-warp gap-3 mb-3">
                <div>
                    <h6>Pedidos de Entrada</h6>
                </div>
                <div class="d-flex my-xl-auto right-content align-items-center flex-wrap gap-2">
                    <div class="dropdown">
                        <button class="btn btn-primary d-flex align-items-center justify-content-center"
                            onclick="cadastro_pedidos_entrada('');"><i class="fa-solid fa-file-circle-plus"></i> Cadastrar
                            Pedidos</button>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-xl-12">
                    <div class="card">
                        <div class="card-header justify-content-between">
                            <div class="card-title">Lista de Pedidos de Entrada</div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-3 text-center">
                                    <label class="text">Fornecedor</label>
                                    <select class="form-control select2" id="fornecedor">
                                        <option value="">Selecione um fornecedor</option>
                                    </select>
                                </div>
                                <div class="col-2 text-center">
                                    <label class="text">TIPO</label>
                                    <select class="form-control select2" id="status_pedido">
                                        <option value="">TODOS</option>
                                        <option value="PEDIDO">APENAS PEDIDO</option>
                                        <option value="PEDIDO_ESTOQUE">PEDIDO + ESTOQUE</option>
                                        <option value="PEDIDO_CONTA">PEDIDO + CONTA</option>
                                        <option value="PEDIDO_COMPLETO">PEDIDO COMPLETO</option>
                                    </select>
                                </div>
                                <div class="col-2 text-center">
                                    <label class="text">Data Cadastro</label>
                                    <input type="date" class="form-control" id="data_cadastro">
                                </div>
                                <div class="col-2 text-center">
                                    <label class="text">Data Movimentação</label>
                                    <input type="date" class="form-control" id="data_movimentacao">
                                </div>
                                <div class="col-3 text-center">
                                    <label class="text">Transação</label>
                                    <input type="text" class="form-control" id="transacao">
                                </div>
                            </div>
                            <br />
                            <div class="row">
                                <div class="col-3 push-9">
                                    <label class="text"></label>
                                    <button class="btn btn-secondary w-100" onclick="pesquisar_pedidos();"><i
                                            class="fa-solid fa-search"></i> Pesquisar</button>
                                </div>
                            </div>
                            <br />
                            <div class="row">
                                <div class="col-12">
                                    <div class="table-responsive">
                                        <table class="table table-nowrap text-nowrap table-hover" id="tabela_pedidos">
                                            <thead>
                                                <tr class="text-center">
                                                    <th scope="col">FORNECEDOR</th>
                                                    <th scope="col">TIPO</th>
                                                    <th scope="col">TRANSAÇÃO</th>
                                                    <th scope="col">DATA CADASTRO</th>
                                                    <th scope="col">DATA MOVIMENTAÇÃO</th>
                                                    <th scope="col">VALOR BRUTO</th>
                                                    <th scope="col">VALOR DESCONTO</th>
                                                    <th scope="col">VALOR FRETE</th>
                                                    <th scope="col">VALOR LÍQUIDO</th>
                                                    <th scope="col">AÇÃO</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td colspan="10" class="text-center" onclick="pesquisar_produtos();">
                                                        UTILIZE OS FILTROS PARA FACILITAR SUA PESQUISA!</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <script>
            window.onload = () => {
                pesquisar_fornecedores();
                pesquisar_pedidos();
            }
        </script>
        <?php
        include_once 'includes/footer.php';
});

/**
 * Rota responsável por realizar o cadastro dos pedidos de entrada
 */
router_add('cadastro_pedidos_entrada', function () {
    $menu = (string) 'PEDIDOS';
    $submenu = (string) 'LISTA_PEDIDOS_ENTRADA';
    include_once 'includes/head.php';

    $hoje = $data->format('Y-m-d');
    $objeto_codigo_barras = new EAN13();
    $transacao = (string) $objeto_codigo_barras->getFullCode('');
    ?>
        <script>
            const EMPRESA = "<?php echo EMPRESA; ?>";
            const CODIGO_USUARIO = <?php echo json_encode(CODIGO_USUARIO, JSON_UNESCAPED_UNICODE); ?>;

            let QUANTIDADE_ITEM_PEDIDO = 0;
            let ATUALIZAR_VALORES_PEDIDO = false;
            let VALOR_BRUTO_PEDIDO = 0;
            let VALOR_FRETE_PEDIDO = 0;
            let VALOR_DESCONTO_PEDIDO = 0;
            let VALOR_LIQUIDO_PEDIDO = 0;
            let QUANTIDADE_PRODUTOS_PEDIDOS = 0;
            let VALOR_UNITARIO_PEDIDO = 0;

            /** 
             * Função para pesquisar os fornecedores disponíveis. Ela faz uma requisição POST para a rota 'pesquisar_clientes' no arquivo 'clientes.php', passando o código da empresa e o tipo de usuário como 'FORNECEDOR'. Ao receber a resposta, a função itera sobre a lista de fornecedores retornada e adiciona cada um como uma opção em um elemento select com o id 'fornecedor'. Essa função é chamada quando a página é carregada para garantir que a lista de fornecedores esteja atualizada e disponível para seleção no formulário de cadastro de produtos.
             */
            function pesquisar_fornecedores() {
                sistema.request.post('/clientes.php', {
                    'rota': 'pesquisar_clientes',
                    'empresa': EMPRESA,
                    'tipo_usuario': 'FORNECEDOR'
                }, function (retorno) {
                    let select_fornecedores = document.querySelector('#fornecedor');
                    let fornecedores = retorno.dados;

                    sistema.each(fornecedores, function (fornecedor) {
                        select_fornecedores.appendChild(sistema.gerar_option(fornecedor.codigo_usuario, fornecedor.nome_usuario));
                    });
                });
            }
            /** 
             * Função responsável por pesquisar os produtos cadastrados no sistema
             */
            function pesquisar_produtos() {
                let fornecedor = document.querySelector('#fornecedor_tabela').value;
                let nome_produto = document.querySelector('#nome_produto').value;
                let codigo_barras = document.querySelector('#codigo_barras').value;
                let tipo_produto = document.querySelector('#tipo_produto').value;
                let status_produto = true;

                let dados = {
                    'rota': 'pesquisar_produtos',
                    'empresa': EMPRESA,
                    'fornecedor': fornecedor,
                    'nome_produto': nome_produto,
                    'codigo_barras': codigo_barras,
                    'tipo_produto': tipo_produto,
                    'status_produto': status_produto,
                    'pesquisar_estoque': true
                };

                sistema.request.post('/produtos.php', dados, function (retorno) {
                    let produtos = retorno.dados;
                    let tabela = document.querySelector('#tabela_produtos_pedido tbody');

                    tabela = sistema.remover_linha_tabela(tabela);

                    if (produtos.length == 0) {
                        let linha = document.createElement('tr');
                        linha.appendChild(sistema.gerar_td(['text-center'], 'NENHUM PRODUTO ENCONTRADO!', 'inner', true, 10));
                        tabela.appendChild(linha);
                    } else {
                        sistema.each(produtos, function (index, produto) {
                            let linha = document.createElement('tr');

                            let estoque = produto.estoque;
                            let saldo_atual = estoque.quantidade_atual;

                            linha.appendChild(sistema.gerar_td(['text-start', 'fw-bold'], produto.nome_produto));
                            linha.appendChild(sistema.gerar_td(['text-center', 'fw-bold'], saldo_atual));
                            linha.appendChild(sistema.gerar_td(['text-center', 'fw-bold'], sistema.number_format(produto.valor_custo)));
                            linha.appendChild(sistema.gerar_td(['text-center', 'fw-bold'], sistema.gerar_botao('botao_adicionar_item_pedido_' + produto.codigo_produto, 'ADICIONAR', ['btn', 'btn-success'], function () {
                                colocar_dados_produto_pedido(produto.codigo_produto, produto.nome_produto, produto.valor_custo);
                            }, true, ['fa-solid', 'fa-plus']), 'append'));

                            tabela.appendChild(linha);
                        });
                    }
                });
            }

            /** 
             * Função para adicionar um item de produto ao pedido. Ela recebe o código do produto, o nome do produto e o valor de venda como parâmetros. A função incrementa a quantidade de itens do pedido e cria uma nova linha na tabela de itens do pedido, preenchendo as informações correspondentes em cada coluna, como código do produto, nome do produto, quantidade, valor unitário, valor bruto, valor de frete e valor total. Além disso, a função adiciona um botão de exclusão para cada item adicionado, permitindo que o usuário remova o item da tabela se necessário. Essa função é chamada quando o usuário clica no botão "ADICIONAR" na tabela de produtos pesquisados.
             * @param {string} codigo_produto - O código do produto a ser adicionado ao pedido.
             * @param {string} nome_produto - O nome do produto a ser adicionado ao pedido.
             * @param {number} valor_venda - O valor de venda do produto a ser adicionado ao pedido.
             */
            function colocar_dados_produto_pedido(codigo_produto, nome_produto, valor_venda) {
                QUANTIDADE_ITEM_PEDIDO++;

                let tabela = document.querySelector('#tabela_itens_pedido tbody');
                let linha = document.createElement('tr');
                let id_linha = 'linha_' + QUANTIDADE_ITEM_PEDIDO;

                linha.id = id_linha;

                linha.appendChild(sistema.gerar_td(['text-center', 'disabled'], sistema.gerar_input('id_produto_item_' + QUANTIDADE_ITEM_PEDIDO, QUANTIDADE_ITEM_PEDIDO, ['form-control', 'text-center'], 'text', '', false), 'append'));
                linha.appendChild(sistema.gerar_td(['text-center', 'disabled'], sistema.gerar_input('codigo_produto_item_' + QUANTIDADE_ITEM_PEDIDO, codigo_produto, ['form-control', 'text-center'], 'text', '', false), 'append'));
                linha.appendChild(sistema.gerar_td(['text-center', 'disabled'], sistema.gerar_input('nome_produto_item_' + QUANTIDADE_ITEM_PEDIDO, nome_produto, ['form-control', 'text-center'], 'text', '', false), 'append'));
                linha.appendChild(sistema.gerar_td(['text-center'], sistema.gerar_input('quantidade_produto_item_' + QUANTIDADE_ITEM_PEDIDO, '1', ['form-control', 'text-center'], 'number', '', true), 'append'));
                linha.appendChild(sistema.gerar_td(['text-center'], sistema.gerar_input('valor_unitario_produto_item_' + QUANTIDADE_ITEM_PEDIDO, sistema.number_format(valor_venda), ['form-control', 'text-center'], 'text', '', true), 'append'));
                linha.appendChild(sistema.gerar_td(['text-center', 'disabled'], sistema.gerar_input('valor_bruto_produto_item_' + QUANTIDADE_ITEM_PEDIDO, sistema.number_format(valor_venda), ['form-control', 'text-center'], 'text', '', false), 'append'));
                linha.appendChild(sistema.gerar_td(['text-center', 'disabled'], sistema.gerar_input('valor_desconto_produto_item_' + QUANTIDADE_ITEM_PEDIDO, sistema.number_format(0), ['form-control', 'text-center'], 'text', '', true), 'append'));
                linha.appendChild(sistema.gerar_td(['text-center'], sistema.gerar_input('valor_frete_produto_item_' + QUANTIDADE_ITEM_PEDIDO, '0', ['form-control', 'text-center'], 'text', '', true), 'append'));
                linha.appendChild(sistema.gerar_td(['text-center', 'disabled'], sistema.gerar_input('valor_total_produto_item_' + QUANTIDADE_ITEM_PEDIDO, sistema.number_format(valor_venda), ['form-control', 'text-center'], 'text', '', false), 'append'));
                linha.appendChild(sistema.gerar_td(['text-center'], sistema.gerar_botao('botao_excluir_item_pedido_' + QUANTIDADE_ITEM_PEDIDO, 'EXCLUIR', ['btn', 'btn-danger'], function () {
                    document.querySelector('#' + id_linha).remove();
                }), 'append'));

                tabela.appendChild(linha);

                $('#modal_pedido_item').modal('hide');
            }

            /** 
             * Função responsável por atualizar os valores do pedido com base nos itens adicionados. Ela percorre as linhas da tabela de itens do pedido, coletando as informações de quantidade, valor unitário, valor de frete e valor de desconto para cada item. A função realiza os cálculos necessários para atualizar o valor bruto, valor de frete, valor de desconto e valor líquido do pedido, bem como a quantidade total de produtos e o valor unitário total. Os valores atualizados são exibidos nos campos correspondentes na interface do usuário. Essa função é chamada quando o usuário clica no botão "Atualizar Valores" para garantir que os valores do pedido estejam corretos antes de salvar os dados.
             */
            function atualizar_valores_pedido() {
                let linhas = document.querySelectorAll('#tabela_itens_pedido tr');
                let executando = true;

                VALOR_BRUTO_PEDIDO = 0;
                VALOR_FRETE_PEDIDO = 0;
                VALOR_DESCONTO_PEDIDO = 0;
                VALOR_LIQUIDO_PEDIDO = 0;
                QUANTIDADE_PRODUTOS_PEDIDOS = 0;
                VALOR_UNITARIO_PEDIDO = 0;

                linhas.forEach(function (linhas, index) {
                    let i = index + 1;

                    if (executando == true) {
                        let elemento = document.querySelector('#id_produto_item_' + i);

                        if (!elemento) { } else {

                            let quantidade = document.querySelector('#quantidade_produto_item_' + i).value;
                            let valor_unitario = document.querySelector('#valor_unitario_produto_item_' + i).value;
                            let valor_frete = document.querySelector('#valor_frete_produto_item_' + i).value;
                            let valor_desconto = document.querySelector('#valor_desconto_produto_item_' + i).value;

                            quantidade = quantidade.replace(',', '.');
                            valor_unitario = valor_unitario.replace(',', '.');
                            valor_frete = valor_frete.replace(',', '.');
                            valor_desconto = valor_desconto.replace(',', '.');

                            QUANTIDADE_PRODUTOS_PEDIDOS = sistema.arredondar(QUANTIDADE_PRODUTOS_PEDIDOS, '+', quantidade);

                            let valor_bruto = sistema.arredondar(quantidade, '*', valor_unitario);

                            VALOR_UNITARIO_PEDIDO = sistema.arredondar(VALOR_UNITARIO_PEDIDO, '+', valor_unitario);
                            VALOR_BRUTO_PEDIDO = sistema.arredondar(VALOR_BRUTO_PEDIDO, '+', valor_bruto);

                            document.querySelector('#valor_bruto_produto_item_' + i).value = sistema.number_format(valor_bruto);

                            if (valor_desconto > 0) {
                                valor_bruto = sistema.arredondar(valor_bruto, '-', valor_desconto);
                                VALOR_DESCONTO_PEDIDO = sistema.arredondar(VALOR_DESCONTO_PEDIDO, '+', valor_desconto);
                            }

                            if (valor_frete > 0) {
                                valor_bruto = sistema.arredondar(valor_bruto, '+', valor_frete);
                                VALOR_FRETE_PEDIDO = sistema.arredondar(VALOR_FRETE_PEDIDO, '+', valor_frete);
                            }

                            document.querySelector('#valor_total_produto_item_' + i).value = sistema.number_format(valor_bruto);

                            VALOR_LIQUIDO_PEDIDO = sistema.arredondar(VALOR_LIQUIDO_PEDIDO, '+', valor_bruto);

                            document.querySelector('#quantidade_total_itens').value = QUANTIDADE_PRODUTOS_PEDIDOS;
                            document.querySelector('#valor_unitario').value = sistema.number_format(VALOR_UNITARIO_PEDIDO);
                            document.querySelector('#valor_bruto').value = sistema.number_format(VALOR_BRUTO_PEDIDO);
                            document.querySelector('#valor_frete').value = sistema.number_format(VALOR_FRETE_PEDIDO);
                            document.querySelector('#valor_desconto').value = sistema.number_format(VALOR_DESCONTO_PEDIDO);
                            document.querySelector('#valor_liquido').value = sistema.number_format(VALOR_LIQUIDO_PEDIDO);

                            if (i == QUANTIDADE_ITEM_PEDIDO) {
                                executando = false;
                                document.querySelector('#btn_salvar_dados').disabled = false;
                            }
                        }
                    }
                });
            }

            function salvar_dados() {
                let fornecedor = document.querySelector('#fornecedor').value;
                let status_pedido = document.querySelector('#status_pedido').value;
                let tipo_pedido = document.querySelector('#tipo_pedido').value;
                let data_cadastro = document.querySelector('#data_cadastro').value;
                let data_movimentacao = document.querySelector('#data_movimentacao').value;
                let quantidade_total_itens = document.querySelector('#quantidade_total_itens').value;
                let valor_unitario = document.querySelector('#valor_unitario').value;
                let valor_bruto = document.querySelector('#valor_bruto').value;
                let valor_desconto = document.querySelector('#valor_desconto').value;
                let valor_frete = document.querySelector('#valor_frete').value;
                let valor_liquido = document.querySelector('#valor_liquido').value;
                let transacao = document.querySelector('#transacao').value;
                let observacao = document.querySelector('#observacao').value;

                let linhas = document.querySelectorAll('#tabela_itens_pedido tr');
                let itens_pedido = [];
                let executando = true;

                linhas.forEach(function (linha, index) {
                    let i = index + 1;
                    if (executando == true) {
                        let elemento = document.querySelector('#id_produto_item_' + i);

                        if (!elemento) { } else {
                            let id_produto = document.querySelector('#codigo_produto_item_' + i).value;
                            let quantidade = document.querySelector('#quantidade_produto_item_' + i).value;
                            let valor_unitario_produto = document.querySelector('#valor_unitario_produto_item_' + i).value;
                            let valor_bruto_produto = document.querySelector('#valor_bruto_produto_item_' + i).value;
                            let valor_desconto_produto = document.querySelector('#valor_desconto_produto_item_' + i).value;
                            let valor_frete_produto = document.querySelector('#valor_frete_produto_item_' + i).value;
                            let valor_total_produto = document.querySelector('#valor_total_produto_item_' + i).value;

                            itens_pedido.push({
                                'id_produto': id_produto,
                                'quantidade': quantidade,
                                'valor_unitario_produto': valor_unitario_produto,
                                'valor_bruto_produto': valor_bruto_produto,
                                'valor_desconto_produto': valor_desconto_produto,
                                'valor_frete_produto': valor_frete_produto,
                                'valor_total_produto': valor_total_produto
                            });

                            if (i == QUANTIDADE_ITEM_PEDIDO) {
                                executando = false;
                            }
                        }
                    }
                });

                let json = JSON.stringify(itens_pedido);

                if (fornecedor != '') {
                    let dados = {
                        'rota': 'salvar_pedidos',
                        'empresa': EMPRESA,
                        'fornecedor': fornecedor,
                        'status_pedido': status_pedido,
                        'tipo_pedido': tipo_pedido,
                        'data_cadastro': data_cadastro,
                        'data_movimentacao': data_movimentacao,
                        'quantidade_total_itens': quantidade_total_itens,
                        'valor_unitario': valor_unitario,
                        'valor_bruto': valor_bruto,
                        'valor_desconto': valor_desconto,
                        'valor_frete': valor_frete,
                        'valor_liquido': valor_liquido,
                        'transacao': transacao,
                        'observacao': observacao,
                        'objeto_itens': json,
                        'codigo_usuario': CODIGO_USUARIO
                    };

                    sistema.request.post('/pedidos.php', dados, function (retorno) {
                        cvalidar_retorno(retorno, '/pedidos.php', 0, 'entrada');
                    });
                } else {
                    alerta_campo_vazio('FORNECEDOR');
                }
            }

            function limpar_dados() {
                document.querySelector('#fornecedor').value = '';
                document.querySelector('#status_pedido').value = 'PEDIDO';
                document.querySelector('#data_cadastro').value = '<?php echo $hoje; ?>';
                document.querySelector('#data_movimentacao').value = '<?php echo $hoje; ?>';

                let tabela = document.querySelector('#tabela_itens_pedido tbody');
                tabela = sistema.remover_linha_tabela(tabela);

                document.querySelector('#quantidade_total_itens').value = '0';
                document.querySelector('#valor_unitario').value = '0';
                document.querySelector('#valor_bruto').value = '0';
                document.querySelector('#valor_frete').value = '0';
                document.querySelector('#valor_desconto').value = '0';
                document.querySelector('#valor_liquido').value = '0';

                QUANTIDADE_ITEM_PEDIDO = 0;
            }

            function voltar() {
                window.location.href = sistema.url('/pedidos.php', {
                    'rota': 'entrada'
                });
            }
        </script>
        <div class="page-wrapper">
            <div class="content">
                <div class="d-flex d-block align-items-center justify-content-between flex-warp gap-3 mb-3">
                    <div>
                        <h6>Cadastro de Pedidos de Entrada</h6>
                    </div>
                </div>
                <div class="row">
                    <div class="col-xl-12">
                        <div class="card">
                            <div class="card-header justify-content-between">
                                <div class="card-title">Cadastro de Pedidos de Entrada</div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-4 text-center">
                                        <label class="text">Fornecedor</label>
                                        <select class="form-control select2" id="fornecedor">
                                            <option value="">Selecione um fornecedor</option>
                                        </select>
                                    </div>
                                    <div class="col-4 text-center">
                                        <label class="text">Status</label>
                                        <select class="form-control select2" id="status_pedido">
                                            <option value="PEDIDO">APENAS PEDIDO</option>
                                            <option value="PEDIDO_ESTOQUE">PEDIDO + ESTOQUE</option>
                                            <option value="PEDIDO_CONTA">PEDIDO + CONTA</option>
                                            <option value="PEDIDO_COMPLETO">PEDIDO COMPLETO</option>
                                        </select>
                                    </div>
                                    <div class="col-4 text-center">
                                        <label class="text">Tipo Pedido</label>
                                        <select class="form-control select2" id="tipo_pedido">
                                            <option value="true">PEDIDO ENTRADA</option>
                                        </select>
                                    </div>
                                </div>
                                <br />
                                <div class="row">
                                    <div class="col-3 text-center">
                                        <label class="text">Data Cadastro</label>
                                        <input type="date" class="form-control" id="data_cadastro"
                                            value="<?php echo $hoje; ?>">
                                    </div>
                                    <div class="col-3 text-center">
                                        <label class="text">Data Movimentação</label>
                                        <input type="date" class="form-control" id="data_movimentacao"
                                            value="<?php echo $hoje; ?>">
                                    </div>
                                    <div class="col-3 text-center">
                                        <label class="text">Transação</label>
                                        <input type="text" class="form-control" id="transacao"
                                            value="<?php echo $transacao; ?>">
                                    </div>
                                </div>
                                <br />
                                <div class="row">
                                    <div class="col-12 text-center">
                                        <label class="text">Observação</label>
                                        <textarea class="form-control" id="observacao"></textarea>
                                    </div>
                                </div>
                                <br />
                                <div class="row">
                                    <div class="col-12">
                                        <div class="table-responsive">
                                            <table class="table table-nowrap text-nowrap table-hover"
                                                id="tabela_itens_pedido">
                                                <thead>
                                                    <tr class="text-center">
                                                        <th scope="col">#</th>
                                                        <th scope="col">CÓDIGO</th>
                                                        <th scope="col">PRODUTO</th>
                                                        <th scope="col">QUANTIDADE</th>
                                                        <th scope="col">VALOR UNITÁRIO</th>
                                                        <th scope="col">VALOR BRUTO</th>
                                                        <th scope="col">VALOR DESCONTO</th>
                                                        <th scope="col">VALOR FRETE</th>
                                                        <th scope="col">VALOR TOTAL</th>
                                                        <th scope="col">EXCLUIR</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                                <br />
                                <div class="row">
                                    <div class="col-2 text-center">
                                        <label class="text">Quantidade Itens</label>
                                        <input type="text" class="form-control text-center" id="quantidade_total_itens"
                                            sistema-mask="codigo" disabled value="0">
                                    </div>
                                    <div class="col-2 text-center">
                                        <label class="text">Valor Unitário</label>
                                        <input type="text" class="form-control text-center" id="valor_unitario"
                                            sistema-mask="moeda" value="0">
                                    </div>
                                    <div class="col-2 text-center">
                                        <label class="text">Valor Bruto</label>
                                        <input type="text" class="form-control text-center" id="valor_bruto"
                                            sistema-mask="moeda" value="0">
                                    </div>
                                    <div class="col-2 text-center">
                                        <label class="text">Valor Desconto</label>
                                        <input type="text" class="form-control text-center" id="valor_desconto"
                                            sistema-mask="moeda" value="0">
                                    </div>
                                    <div class="col-2 text-center">
                                        <label class="text">Valor Frete</label>
                                        <input type="text" class="form-control text-center" id="valor_frete"
                                            sistema-mask="moeda" value="0">
                                    </div>
                                    <div class="col-2 text-center">
                                        <label class="text">Valor Líquido</label>
                                        <input type="text" class="form-control text-center" id="valor_liquido"
                                            sistema-mask="moeda" value="0">
                                    </div>
                                </div>
                                <br />
                                <?php
                                include_once 'includes/botao_cadastro.php';
                                ?>
                                <br />
                                <div class="row">
                                    <div class="col-4 push-4">
                                        <button class="btn btn-secondary w-100 btn-lg"
                                            onclick="atualizar_valores_pedido();"><i class="fa-solid fa-arrows-rotate"></i>
                                            Atualizar Valores</button>
                                    </div>
                                    <div class="col-4">
                                        <button
                                            class="btn btn-primary d-flex align-items-center justify-content-center w-100 btn-lg"
                                            data-bs-toggle="modal" data-bs-target="#modal_pedido_item"><i
                                                class="fa-solid fa-search"></i> Pesquisar
                                            Produtos</button>
                                    </div>
                                </div>
                                <br />
                            </div>
                        </div>
                        <div class="modal fade" id="modal_pedido_item" tabindex="-1" role="dialog"
                            aria-labelledby="myLargeModalLabel" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-dialog-centered">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h4 class="modal-title" id="myLargeModalLabel">Adicionar Item Pedido</h4>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"
                                            aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row">
                                            <input type="hidden" id="fornecedor_tabela">
                                            <div class="col-6 text-center">
                                                <label class="text">Produto</label>
                                                <input type="text" class="form-control" id="nome_produto">
                                            </div>
                                            <div class="col-3 text-center">
                                                <label class="text">Código Barras</label>
                                                <input type="text" class="form-control" id="codigo_barras">
                                            </div>
                                            <div class="col-3 text-center">
                                                <label class="text">Tipo Produto</label>
                                                <select class="form-control" id="tipo_produto">
                                                    <option value="1">PRODUTO</option>
                                                    <option value="0">SERVIÇO</option>
                                                </select>
                                            </div>
                                        </div>
                                        <br />
                                        <div class="row">
                                            <div class="col-4 push-8">
                                                <button class="btn btn-secondary w-100" onclick="pesquisar_produtos();"><i
                                                        class="fa fa-search"></i> Pesquisar</button>
                                            </div>
                                        </div>
                                        <br />
                                        <div class="row">
                                            <div class="col-12">
                                                <div class="table-responsive">
                                                    <table class="table table-nowrap text-nowrap table-hover"
                                                        id="tabela_produtos_pedido">
                                                        <thead>
                                                            <tr class="text-center">
                                                                <th scope="col">PRODUTO</th>
                                                                <th scope="col">QUANTIDADE</th>
                                                                <th scope="col">VALOR UNITÁRIO</th>
                                                                <th scope="col">AÇÃO</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                        <br />
                                        <div class="row">
                                            <div class="col-4">
                                                <button type="button" class="btn btn-danger w-100 btn-lg"
                                                    data-bs-dismiss="modal" aria-label="Close"><i
                                                        class="fa-solid fa-circle-arrow-left"></i> Fechar</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <script>
                window.onload = async () => {
                    pesquisar_fornecedores();
                }
            </script>
            <?php
            include_once 'includes/footer.php';
});

/**
 * Rota responsável por listar todos os pedidos de saída do sistema.
 */
router_add('saida', function () {
    $menu = (string) 'PEDIDOS';
    $submenu = (string) 'LISTAR_PEDIDOS_SAIDA';
    require_once 'includes/head.php';
    ?>
            <script>
                const EMPRESA = <?php echo json_encode(EMPRESA, JSON_UNESCAPED_UNICODE); ?>;
                const CODIGO_USUARIO = <?php echo json_encode(CODIGO_USUARIO, JSON_UNESCAPED_UNICODE); ?>;

                /**
                 * Função responsável por cadastrar os pedidos de saída
                 */
                function cadastro_pedidos_saida(codigo_pedido) {
                    window.location.href = sistema.url('/pedidos.php', { 'rota': 'cadastro_pedidos_saida', 'codigo_pedido': codigo_pedido });
                }

                /**
                 * Função responsável por pesquisar os clientes para o cadastro de pedidos de saída
                 */
                function pesquisar_cliente() {
                    sistema.request.post('/clientes.php', { 'rota': 'pesquisar_clientes', 'empresa': EMPRESA, 'tipo_usuario': 'CLIENTE' }, (retorno) => {
                        let select_clientes = document.querySelector('#cliente');
                        let clientes = retorno.dados;

                        sistema.each(clientes, (cliente) => {
                            select_clientes.appendChild(sistema.gerar_option(cliente.codigo_usuario, cliente.nome_usuario));
                        });
                    });
                }

                /**
                 * Função responsável por pesquisar os pedidos
                 */
                function pesquisar_pedidos() {
                    let cliente = document.querySelector('#cliente').value;
                    let status_pedido = document.querySelector('#status_pedido').value;
                    let data_cadastro = document.querySelector('#data_cadastro').value;
                    let data_movimentacao = document.querySelector('#data_movimentacao').value;
                    let transacao = document.querySelector('#transacao').value;
                    let tipo = 0;

                    let dados = { 'rota': 'pesquisar_pedidos', 'fornecedor': cliente, 'status_pedido': status_pedido, 'data_cadastro': data_cadastro, 'data_movimentacao': data_movimentacao, 'tipo_pedido': tipo, 'empresa': EMPRESA, 'transacao': transacao };

                    barra_progresso('Carregando pedidos de saída...');

                    sistema.request.post('/pedidos.php', dados, (retorno) => {
                        let pedidos = retorno.dados;
                        let tamanho_retorno = pedidos.length;
                        let tabela = document.querySelector('#tabela_pedidos tbody');
                        let index = 0;

                        tabela = sistema.remover_linha_tabela(tabela);

                        if (tamanho_retorno == 0) {
                            let linha = document.createElement('tr');
                            linha.appendChild(sistema.gerar_td(['text-center'], 'UTILIZE OS FILTROS PARA FACILITAR SUA PESQUISA!', 'inner', true, 10));
                            tabela.appendChild(linha);

                            Swal.fire({ icon: 'warning', title: 'Nenhum pedido encontrado!' });
                            return;
                        }

                        function processar_item() {
                            if (index >= tamanho_retorno) {
                                Swal.close();
                                return;
                            }

                            let pedido = pedidos[index];
                            let linha = document.createElement('tr');

                            linha.appendChild(sistema.gerar_td(['text-start', 'fw-bold'], pedido.cliente_fornecedor.nome_usuario, 'inner'));

                            if (pedido.status == 'PEDIDO') {
                                linha.appendChild(sistema.gerar_td(['text-center'], sistema.gerar_botao('botao_tipo_' + pedido.codigo_pedido, 'PEDIDO', ['btn', 'btn-outline-primary'], function alterar_status_pedido_botao() { alterar_status_pedido(pedido.codigo_pedido, pedido.status); }), 'append'));
                            } else if (pedido.status == 'PEDIDO_ESTOQUE') {
                                linha.appendChild(sistema.gerar_td(['text-center'], sistema.gerar_botao('botao_tipo_' + pedido.codigo_pedido, 'PEDIDO ESTOQUE', ['btn', 'btn-outline-secondary'], function alterar_status_pedido_botao() { alterar_status_pedido(pedido.codigo_pedido, pedido.status); }), 'append'));
                            } else if (pedido.status == 'PEDIDO_CONTA') {
                                linha.appendChild(sistema.gerar_td(['text-center'], sistema.gerar_botao('botao_tipo_' + pedido.codigo_pedido, 'PEDIDO CONTA', ['btn', 'btn-outline-info'], function alterar_status_pedido_botao() { alterar_status_pedido(pedido.codigo_pedido, pedido.status); }), 'append'));
                            } else if (pedido.status == 'PEDIDO_COMPLETO') {
                                linha.appendChild(sistema.gerar_td(['text-center'], sistema.gerar_botao('botao_tipo_' + pedido.codigo_pedido, 'PEDIDO COMPLETO', ['btn', 'btn-outline-success'], function alterar_status_pedido_botao() { alterar_status_pedido(pedido.codigo_pedido, pedido.status); }), 'append'));
                            }

                            linha.appendChild(sistema.gerar_td(['text-center', 'fw-bold'], pedido.transacao, 'inner'));
                            linha.appendChild(sistema.gerar_td(['text-center', 'fw-bold'], sistema.retornar_data(pedido.data_cadastro, true), 'inner'));
                            linha.appendChild(sistema.gerar_td(['text-end', 'fw-bold', 'text-danger'], sistema.number_format(pedido.valor_desconto, 2, ',', '.'), 'inner'));
                            linha.appendChild(sistema.gerar_td(['text-end', 'fw-bold', 'text-warning'], sistema.number_format(pedido.valor_frete, 2, ',', '.'), 'inner'));
                            linha.appendChild(sistema.gerar_td(['text-end', 'fw-bold', 'text-success'], sistema.number_format(pedido.valor_liquido, 2, ',', '.'), 'inner'));

                            let div_acao = document.createElement('div');
                            let botao_div_acao = document.createElement('button');
                            let ul_acao = document.createElement('ul');

                            div_acao.classList.add('dropdown');

                            botao_div_acao.classList.add('btn');
                            botao_div_acao.setAttribute('data-bs-toggle', 'dropdown');
                            botao_div_acao.setAttribute('aria-expanded', false);
                            botao_div_acao.style.width = '40px';
                            botao_div_acao.style.height = '40px';
                            botao_div_acao.style.fontSize = '24px';
                            botao_div_acao.innerHTML = '⋮';

                            ul_acao.classList.add('dropdown-menu');
                            ul_acao.setAttribute('aria-labelledby', 'Menu Conta');

                            div_acao.appendChild(botao_div_acao);

                            let linha_imprimir_pedido_completo = document.createElement('li');
                            linha_imprimir_pedido_completo.appendChild(sistema.gerar_a('Imprimir Pedido Completo', ['dropdown-item'], function modal_impressao() { abrir_modal_impressao_pedido(pedido.codigo_pedido, 'COMPLETO'); }, {}, ['fa-solid', 'fa-print']));
                            ul_acao.appendChild(linha_imprimir_pedido_completo);

                            if (pedido.cobranca == false) {
                                let gerar_cobranca = document.createElement('li');
                                gerar_cobranca.appendChild(sistema.gerar_a('Gerar Cobrança', ['dropdown-item'], function gerar_cobranca_conta() { cobranca_gerar(pedido); }, {}, ['fa-solid', 'fa-receipt']));
                                ul_acao.appendChild(gerar_cobranca);
                            }

                            div_acao.appendChild(ul_acao);

                            linha.appendChild(sistema.gerar_td(['text-center'], div_acao, 'append'));

                            tabela.appendChild(linha);

                            atualizar_barra_progresso(index, tamanho_retorno, document.querySelector('#barra_progresso'), document.querySelector('#texto_progresso'));

                            index++;
                            setTimeout(processar_item, 1);
                        }

                        processar_item();
                    });
                }

                /**
                 * Função responsável por geraar a cobrança com os dados do cliente
                 */
                function cobranca_gerar(pedido) {
                    sistema.request.post('/contas_pagar_receber.php', { 'rota': 'gerar_cobranca', 'transacao': pedido.transacao, 'codigo_empresa': EMPRESA, 'codigo_usuario': CODIGO_USUARIO }, (retorno) => {
                        if (retorno.status == true) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Cobrança gerada!',
                                text: retorno.mensagem,
                                confirmButtonText: 'OK'
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Erro ao gerar cobrança',
                                text: retorno.mensagem,
                                confirmButtonText: 'Fechar'
                            });
                        }
                    });
                }

                /**
                 * Função responsável por abrir o mdoal de impressão de pedidos
                 */
                function abrir_modal_impressao_pedido(codigo_pedido, tipo_pedido) {
                    let largura = 1200;
                    let altura = 500;
                    let left = (screen.width - largura) / 2;
                    let top = (screen.height - altura) / 2;
                    let url = sistema.url('/pedidos.php', {
                        'rota': 'imprimir_pedido_entrada',
                        'codigo_pedido': codigo_pedido,
                        'tipo_pedido': tipo_pedido
                    });

                    let nome = 'Impressão de Pedidos';
                    let janela = window.open(url, nome, `width=${largura}, height=${altura}, left=${left}, top=${top}`);

                    if (window.focus) {
                        janela.focus();
                    }
                }
            </script>
            <div class="page-wrapper">
                <div class="content">
                    <div class="d-flex d-block align-items-center justify-content-between flex-warp gap-3 mb-3">
                        <div>
                            <h6>Pedidos de Saída</h6>
                        </div>
                        <div class="d-flex my-xl-auto right-content align-items-center flex-wrap gap-2">
                            <div class="dropdown">
                                <button class="btn btn-primary d-flex align-items-center justify-content-center"
                                    onclick="cadastro_pedidos_saida('');"><i class="fa-solid fa-file-circle-plus"></i>
                                    Cadastrar
                                    Pedidos</button>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-xl-12">
                            <div class="card">
                                <div class="card-header justify-content-between">
                                    <div class="card-title">Lista Pedidos de Saída</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-3 text-center">
                                            <label class="text">Cliente</label>
                                            <select class="form-control select2" id="cliente">
                                                <option value="">Selecione um cliente</option>
                                            </select>
                                        </div>
                                        <div class="col-2 text-center">
                                            <label class="text">TIPO</label>
                                            <select class="form-control select2" id="status_pedido">
                                                <option value="">TODOS</option>
                                                <option value="PEDIDO">APENAS PEDIDO</option>
                                                <option value="PEDIDO_ESTOQUE">PEDIDO + ESTOQUE</option>
                                                <option value="PEDIDO_CONTA">PEDIDO + CONTA</option>
                                                <option value="PEDIDO_COMPLETO">PEDIDO COMPLETO</option>
                                            </select>
                                        </div>
                                        <div class="col-2 text-center">
                                            <label class="text">Data Cadastro</label>
                                            <input type="date" class="form-control" id="data_cadastro">
                                        </div>
                                        <div class="col-2 text-center">
                                            <label class="text">Data Movimentação</label>
                                            <input type="date" class="form-control" id="data_movimentacao">
                                        </div>
                                        <div class="col-3 text-center">
                                            <label class="text">Transação</label>
                                            <input type="text" class="form-control" id="transacao">
                                        </div>
                                    </div>
                                    <br />
                                    <div class="row">
                                        <div class="col-3 push-9">
                                            <label class="text"></label>
                                            <button class="btn btn-secondary w-100" onclick="pesquisar_pedidos();"><i
                                                    class="fa-solid fa-search"></i> Pesquisar</button>
                                        </div>
                                    </div>
                                    <br />
                                    <div class="row">
                                        <div class="col-12">
                                            <div class="table-responsive">
                                                <table class="table table-nowrap text-nowrap table-hover"
                                                    id="tabela_pedidos">
                                                    <thead>
                                                        <tr class="text-center">
                                                            <th scope="col">CLIENTE</th>
                                                            <th scope="col">TIPO</th>
                                                            <th scope="col">TRANSAÇÃO</th>
                                                            <th scope="col">DATA CADASTRO</th>
                                                            <th scope="col">VALOR DESCONTO</th>
                                                            <th scope="col">VALOR FRETE</th>
                                                            <th scope="col">VALOR LÍQUIDO</th>
                                                            <th scope="col">AÇÃO</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <tr>
                                                            <td colspan="10" class="text-center"
                                                                onclick="pesquisar_produtos();">
                                                                UTILIZE OS FILTROS PARA FACILITAR SUA PESQUISA!</td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <script>
                    window.onload = () => {
                        pesquisar_cliente();
                        pesquisar_pedidos();
                    }
                </script>
                <?php
                require_once 'includes/footer.php';
});

/**
 * Rota responsável por cadastrar os pedidos de saída
 */
router_add('cadastro_pedidos_saida', function () {
    $menu = (string) 'PEDIDOS';
    $submenu = (string) 'LISTAR_PEDIDOS_SAIDA';
    require_once 'includes/head.php';

    $hoje = $data->format('Y-m-d');
    $objeto_codigo_barras = new EAN13();
    $transacao = (string) $objeto_codigo_barras->getFullCode('');
    ?>
                <script>
                    const EMPRESA = "<?php echo EMPRESA; ?>";
                    const CODIGO_USUARIO = <?php echo json_encode(CODIGO_USUARIO, JSON_UNESCAPED_UNICODE); ?>;

                    let QUANTIDADE_ITEM_PEDIDO_SAIDA = 0;
                    let ATUALIZAR_VALORES_PEDIDO_SAIDA = false;
                    let VALOR_BRUTO_PEDIDO_SAIDA = 0;
                    let VALOR_FRETE_PEDIDO_SAIDA = 0;
                    let VALOR_DESCONTO_PEDIDO_SAIDA = 0;
                    let VALOR_LIQUIDO_PEDIDO_SAIDA = 0;
                    let QUANTIDADE_PRODUTOS_PEDIDOS_SAIDA = 0;
                    let VALOR_UNITARIO_PEDIDO_SAIDA = 0;

                    /**
                     * Função responsável por pesquisar os clientes no banco de dados
                     */
                    function pesquisar_fornecedores() {
                        sistema.request.post('/clientes.php', { 'rota': 'pesquisar_clientes', 'empresa': EMPRESA, 'tipo_usuario': 'CLIENTE' }, function (retorno) {
                            let select_fornecedores = document.querySelector('#fornecedor');
                            let fornecedores = retorno.dados;

                            sistema.each(fornecedores, function (fornecedor) {
                                select_fornecedores.appendChild(sistema.gerar_option(fornecedor.codigo_usuario, fornecedor.nome_usuario));
                            });
                        });
                    }

                    /** 
                     * Função responsável por pesquisar os produtos cadastrados no sistema
                     */
                    function pesquisar_produtos() {
                        let fornecedor = document.querySelector('#fornecedor_tabela').value;
                        let nome_produto = document.querySelector('#nome_produto').value;
                        let codigo_barras = document.querySelector('#codigo_barras').value;
                        let tipo_produto = document.querySelector('#tipo_produto').value;
                        let status_produto = true;
                        let dados = { 'rota': 'pesquisar_produtos', 'empresa': EMPRESA, 'fornecedor': fornecedor, 'nome_produto': nome_produto, 'codigo_barras': codigo_barras, 'tipo_produto': tipo_produto, 'status_produto': status_produto, 'pesquisar_estoque': 1 };

                        sistema.request.post('/produtos.php', dados, function (retorno) {
                            let produtos = retorno.dados;
                            let tabela = document.querySelector('#tabela_produtos_pedido tbody');

                            tabela = sistema.remover_linha_tabela(tabela);

                            if (produtos.length == 0) {
                                let linha = document.createElement('tr');
                                linha.appendChild(sistema.gerar_td(['text-center'], 'NENHUM PRODUTO ENCONTRADO!', 'inner', true, 10));
                                tabela.appendChild(linha);
                            } else {
                                sistema.each(produtos, function (index, produto) {
                                    let linha = document.createElement('tr');

                                    linha.appendChild(sistema.gerar_td(['text-start', 'fw-bold'], produto.nome_produto));
                                    linha.appendChild(sistema.gerar_td(['text-center', 'fw-bold'], produto.estoque.quantidade_atual));
                                    linha.appendChild(sistema.gerar_td(['text-center', 'fw-bold'], sistema.number_format(produto.valor_venda)));
                                    linha.appendChild(sistema.gerar_td(['text-center', 'fw-bold'], sistema.gerar_botao('botao_adicionar_item_pedido_' + produto.codigo_produto, 'ADICIONAR', ['btn', 'btn-success'], function () {
                                        colocar_dados_produto_pedido(produto);
                                    }, true, ['fa-solid', 'fa-plus']), 'append'));

                                    tabela.appendChild(linha);
                                });
                            }
                        });
                    }

                    /**
                     * Função responsável por colcoar os dados do produto no campo do pedido
                     */
                    async function colocar_dados_produto_pedido(produto) {
                        QUANTIDADE_ITEM_PEDIDO_SAIDA++;

                        let tabela = document.querySelector('#tabela_itens_pedido tbody');
                        let linha = document.createElement('tr');
                        let id_linha = 'linha_' + QUANTIDADE_ITEM_PEDIDO_SAIDA;

                        linha.id = id_linha;

                        linha.appendChild(sistema.gerar_td(['text-center', 'disabled'], sistema.gerar_input('id_produto_item_' + QUANTIDADE_ITEM_PEDIDO_SAIDA, QUANTIDADE_ITEM_PEDIDO_SAIDA, ['form-control', 'text-center'], 'text', '', false), 'append'));
                        linha.appendChild(sistema.gerar_td(['text-center', 'disabled'], sistema.gerar_input('codigo_produto_item_' + QUANTIDADE_ITEM_PEDIDO_SAIDA, produto.codigo_produto, ['form-control', 'text-center'], 'text', '', false), 'append'));
                        linha.appendChild(sistema.gerar_td(['text-center', 'disabled'], sistema.gerar_input('nome_produto_item_' + QUANTIDADE_ITEM_PEDIDO_SAIDA, produto.nome_produto, ['form-control', 'text-center'], 'text', '', false), 'append'));
                        linha.appendChild(sistema.gerar_td(['text-center'], sistema.gerar_input('quantidade_produto_item_' + QUANTIDADE_ITEM_PEDIDO_SAIDA, '1', ['form-control', 'text-center'], 'number', '', true), 'append'));
                        linha.appendChild(sistema.gerar_td(['text-center'], sistema.gerar_input('valor_unitario_produto_item_' + QUANTIDADE_ITEM_PEDIDO_SAIDA, sistema.number_format(produto.valor_venda), ['form-control', 'text-center'], 'text', '', true), 'append'));
                        linha.appendChild(sistema.gerar_td(['text-center', 'disabled'], sistema.gerar_input('valor_bruto_produto_item_' + QUANTIDADE_ITEM_PEDIDO_SAIDA, sistema.number_format(produto.valor_venda), ['form-control', 'text-center'], 'text', '', false), 'append'));
                        linha.appendChild(sistema.gerar_td(['text-center', 'disabled'], sistema.gerar_input('valor_desconto_produto_item_' + QUANTIDADE_ITEM_PEDIDO_SAIDA, sistema.number_format(0), ['form-control', 'text-center'], 'text', '', true), 'append'));
                        linha.appendChild(sistema.gerar_td(['text-center'], sistema.gerar_input('valor_frete_produto_item_' + QUANTIDADE_ITEM_PEDIDO_SAIDA, '0', ['form-control', 'text-center'], 'text', '', true), 'append'));
                        linha.appendChild(sistema.gerar_td(['text-center', 'disabled'], sistema.gerar_input('valor_total_produto_item_' + QUANTIDADE_ITEM_PEDIDO_SAIDA, sistema.number_format(produto.valor_venda), ['form-control', 'text-center'], 'text', '', false), 'append'));
                        linha.appendChild(sistema.gerar_td(['text-center'], sistema.gerar_botao('botao_excluir_item_pedido_' + QUANTIDADE_ITEM_PEDIDO_SAIDA, 'EXCLUIR', ['btn', 'btn-danger'], function () {
                            document.querySelector('#' + id_linha).remove();
                        }), 'append'));

                        tabela.appendChild(linha);

                        bootstrap.Modal.getInstance(document.querySelector('#modal_pedido_item')).hide();
                    }

                    /**
                     * Função responsável por atualizar os valores do pedido de saída, percorrendo linha a linha, fazendo o calculo individual por linha e depois somando ao valor final do pedido.
                     */
                    async function atualizar_valores_pedido() {
                        let linhas = document.querySelectorAll('#tabela_itens_pedido tr');
                        let executando = true;

                        VALOR_BRUTO_PEDIDO_SAIDA = 0;
                        VALOR_FRETE_PEDIDO_SAIDA = 0;
                        VALOR_DESCONTO_PEDIDO_SAIDA = 0;
                        VALOR_LIQUIDO_PEDIDO_SAIDA = 0;
                        QUANTIDADE_ITEM_PEDIDO_SAIDA = 0;
                        VALOR_UNITARIO_PEDIDO_SAIDA = 0;

                        linhas.forEach((linha, index) => {
                            let i = index + 1;
                            if (executando == true) {
                                let elemento = document.querySelector('#id_produto_item_' + i);

                                if (!elemento) {

                                } else {
                                    let quantidade = document.querySelector('#quantidade_produto_item_' + i).value;
                                    let valor_unitario = document.querySelector('#valor_unitario_produto_item_' + i).value;
                                    let valor_frete = document.querySelector('#valor_frete_produto_item_' + i).value;
                                    let valor_desconto = document.querySelector('#valor_desconto_produto_item_' + i).value;

                                    quantidade = quantidade.replace(',', '.');
                                    valor_unitario = valor_unitario.replace(',', '.');
                                    valor_frete = valor_frete.replace(',', '.');
                                    valor_desconto = valor_desconto.replace(',', '.');

                                    QUANTIDADE_PRODUTOS_PEDIDOS_SAIDA = sistema.arredondar(QUANTIDADE_PRODUTOS_PEDIDOS_SAIDA, '+', quantidade);

                                    let valor_bruto = sistema.arredondar(quantidade, '*', valor_unitario);

                                    VALOR_UNITARIO_PEDIDO_SAIDA = sistema.arredondar(VALOR_UNITARIO_PEDIDO_SAIDA, '+', valor_unitario);
                                    VALOR_BRUTO_PEDIDO_SAIDA = sistema.arredondar(VALOR_BRUTO_PEDIDO_SAIDA, '+', valor_unitario);

                                    document.querySelector('#valor_bruto_produto_item_' + i).value = sistema.number_format(valor_bruto);

                                    if (valor_desconto > 0) {
                                        valor_bruto = sistema.arredondar(valor_bruto, '-', valor_desconto);
                                        VALOR_DESCONTO_PEDIDO_SAIDA = sistema.arredondar(VALOR_DESCONTO_PEDIDO_SAIDA, '+', valor_desconto);
                                    }

                                    if (valor_frete > 0) {
                                        valor_bruto = sistema.arredondar(valor_bruto, '+', valor_frete);
                                        VALOR_FRETE_PEDIDO_SAIDA = sistema.arredondar(VALOR_FRETE_PEDIDO_SAIDA, '+', valor_frete);
                                    }

                                    document.querySelector('#valor_total_produto_item_' + i).value = sistema.number_format(valor_bruto);

                                    VALOR_LIQUIDO_PEDIDO_SAIDA = sistema.arredondar(VALOR_LIQUIDO_PEDIDO_SAIDA, '+', valor_bruto);

                                    document.querySelector('#quantidade_total_itens').value = QUANTIDADE_PRODUTOS_PEDIDOS_SAIDA;
                                    document.querySelector('#valor_unitario').value = sistema.number_format(VALOR_UNITARIO_PEDIDO_SAIDA);
                                    document.querySelector('#valor_bruto').value = sistema.number_format(VALOR_BRUTO_PEDIDO_SAIDA);
                                    document.querySelector('#valor_frete').value = sistema.number_format(VALOR_FRETE_PEDIDO_SAIDA);
                                    document.querySelector('#valor_desconto').value = sistema.number_format(VALOR_DESCONTO_PEDIDO_SAIDA);
                                    document.querySelector('#valor_liquido').value = sistema.number_format(VALOR_LIQUIDO_PEDIDO_SAIDA);

                                    if (i == QUANTIDADE_ITEM_PEDIDO_SAIDA) {
                                        executando = false;
                                        document.querySelector('#btn_salvar_dados').disabled = true;
                                    }
                                }
                            }
                        });
                    }

                    /**
                     * Função responsável por limpar todos os dados do pedido de saída, deixando pronto para receber um novo pedido.
                     */
                    async function limpar_dados() {
                        document.querySelector('#fornecedor').value = '';
                        document.querySelector('#status_pedido').value = '';
                        document.querySelector('#data_cadastro').value = <?php echo $hoje; ?>;
                        document.querySelector("#data_movimentacao").value = <?php echo $hoje; ?>;

                        let tabela = document.querySelector('#tabela_itens_pedido tbody');
                        tabela = sistema.remover_linha_tabela(tabela);

                        document.querySelector('#quantidade_total_itens').value = '0';
                        document.querySelector('#valor_unitario').value = '0';
                        document.querySelector('#valor_bruto').value = '0';
                        document.querySelector('#valor_frete').value = '0';
                        document.querySelector('#valor_desconto').value = '0';
                        document.querySelector('#valor_liquido').value = '0';

                        QUANTIDADE_ITEM_PEDIDO_SAIDA = 0;
                    }

                    /**
                     * Função responsável por retornar a tela de pesquisa de pedidos
                     */
                    async function voltar() {
                        window.location.href = sistema.url('/pedidos.php', { 'rota': 'saida' });
                    }

                    /**
                     * Função responsável por enviar os dados para o backend realizando o salvamentos dos dados no banco de dados
                     */
                    async function salvar_dados() {
                        let itens_pedido = [];
                        let executando = true
                        let fornecedor = document.querySelector('#fornecedor').value;
                        let status_pedido = document.querySelector('#status_pedido').value;
                        let tipo_pedido = document.querySelector('#tipo_pedido').value;
                        let data_cadastro = document.querySelector('#data_cadastro').value;
                        let data_movimentacao = document.querySelector('#data_movimentacao').value;
                        let quantidade_total_itens = document.querySelector('#quantidade_total_itens').value;
                        let valor_unitario = document.querySelector('#valor_unitario').value;
                        let valor_bruto = document.querySelector('#valor_bruto').value;
                        let valor_desconto = document.querySelector('#valor_desconto').value;
                        let valor_frete = document.querySelector('#valor_frete').value;
                        let valor_liquido = document.querySelector('#valor_liquido').value;
                        let transacao = document.querySelector('#transacao').value;
                        let observacao = document.querySelector('#observacao').value;

                        let linhas = document.querySelectorAll('#tabela_itens_pedido tr');

                        linhas.forEach((linhas, index) => {
                            let i = index + 1;

                            if (executando == true) {
                                let elemento = document.querySelector('#id_produto_item_' + i);

                                if (!elemento) { } else {
                                    let id_produto = document.querySelector('#codigo_produto_item_' + i).value;
                                    let quantidade = document.querySelector('#quantidade_produto_item_' + i).value;
                                    let valor_unitario_produto = document.querySelector('#valor_unitario_produto_item_' + i).value;
                                    let valor_desconto_produto = document.querySelector('#valor_desconto_produto_item_' + i).value;
                                    let valor_frete_produto = document.querySelector('#valor_frete_produto_item_' + i).value;
                                    let valor_total_produto = document.querySelector('#valor_total_produto_item_' + i).value;

                                    itens_pedido.push({ 'id_produto': id_produto, 'quantidade': quantidade, 'valor_unitario_produto': valor_unitario_produto, 'valor_desconto_produto': valor_desconto_produto, 'valor_frete_produto': valor_frete_produto, 'valor_total_produto': valor_total_produto });
                                }

                                if (i == QUANTIDADE_ITEM_PEDIDO_SAIDA) {
                                    executando = false;
                                }
                            }
                        });

                        let json = JSON.stringify(itens_pedido);

                        if (fornecedor != '') {
                            let dados = { 'rota': 'salvar_pedidos', 'empresa': EMPRESA, 'fornecedor': fornecedor, 'status_pedido': status_pedido, 'tipo_pedido': tipo_pedido, 'data_cadastro': data_cadastro, 'data_movimentacao': data_movimentacao, 'quantidade_total_itens': quantidade_total_itens, 'valor_unitario': valor_unitario, 'valor_bruto': valor_bruto, 'valor_desconto': valor_desconto, 'valor_frete': valor_frete, 'valor_liquido': valor_liquido, 'transacao': transacao, 'observacao': observacao, 'objeto_itens': json, 'codigo_usuario': CODIGO_USUARIO };

                            sistema.request.post('/pedidos.php', dados, (retorno) => {
                                validar_retorno(retorno.dados, '/pedidos.php', 0, 'saida');
                            });
                        } else {
                            alerta_campo_vazio('CLIENTE');
                        }
                    }
                </script>
                <div class="page-wrapper">
                    <div class="content">
                        <div class="d-flex d-block align-items-center justify-content-between flex-warp gap-3 mb-3">
                            <div>
                                <h6>Cadastro de Pedidos de Saída</h6>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-xl-12">
                                <div class="card">
                                    <div class="card-header justify-content-between">
                                        <div class="card-title">Cadastro de Pedidos de Saída</div>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-4 text-center">
                                                <label class="text">Cliente</label>
                                                <select class="form-control select2" id="fornecedor">
                                                    <option value="">Selecione um cliente</option>
                                                </select>
                                            </div>
                                            <div class="col-4 text-center">
                                                <label class="text">Status</label>
                                                <select class="form-control select2" id="status_pedido">
                                                    <option value="PEDIDO">APENAS PEDIDO</option>
                                                    <option value="PEDIDO_ESTOQUE">PEDIDO + ESTOQUE</option>
                                                    <option value="PEDIDO_CONTA">PEDIDO + CONTA</option>
                                                    <option value="PEDIDO_COMPLETO">PEDIDO COMPLETO</option>
                                                </select>
                                            </div>
                                            <div class="col-4 text-center">
                                                <label class="text">Tipo Pedido</label>
                                                <select class="form-control select2" id="tipo_pedido">
                                                    <option value="false">PEDIDO SAÍDA</option>
                                                </select>
                                            </div>
                                        </div>
                                        <br />
                                        <div class="row">
                                            <div class="col-3 text-center">
                                                <label class="text">Data Cadastro</label>
                                                <input type="date" class="form-control" id="data_cadastro"
                                                    value="<?php echo $hoje; ?>">
                                            </div>
                                            <div class="col-3 text-center">
                                                <label class="text">Data Movimentação</label>
                                                <input type="date" class="form-control" id="data_movimentacao"
                                                    value="<?php echo $hoje; ?>">
                                            </div>
                                            <div class="col-3 text-center">
                                                <label class="text">Transação</label>
                                                <input type="text" class="form-control" id="transacao"
                                                    value="<?php echo $transacao; ?>">
                                            </div>
                                        </div>
                                        <br />
                                        <div class="row">
                                            <div class="col-12 text-center">
                                                <label class="text">Observação</label>
                                                <textarea class="form-control" id="observacao"></textarea>
                                            </div>
                                        </div>
                                        <br />
                                        <div class="row">
                                            <div class="col-12">
                                                <div class="table-responsive">
                                                    <table class="table table-nowrap text-nowrap table-hover"
                                                        id="tabela_itens_pedido">
                                                        <thead>
                                                            <tr class="text-center">
                                                                <th scope="col">#</th>
                                                                <th scope="col">CÓDIGO</th>
                                                                <th scope="col">PRODUTO</th>
                                                                <th scope="col">QUANTIDADE</th>
                                                                <th scope="col">VALOR UNITÁRIO</th>
                                                                <th scope="col">VALOR BRUTO</th>
                                                                <th scope="col">VALOR DESCONTO</th>
                                                                <th scope="col">VALOR FRETE</th>
                                                                <th scope="col">VALOR TOTAL</th>
                                                                <th scope="col">EXCLUIR</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                        <br />
                                        <div class="row">
                                            <div class="col-2 text-center">
                                                <label class="text">Quantidade Itens</label>
                                                <input type="text" class="form-control text-center"
                                                    id="quantidade_total_itens" sistema-mask="codigo" disabled value="0">
                                            </div>
                                            <div class="col-2 text-center">
                                                <label class="text">Valor Unitário</label>
                                                <input type="text" class="form-control text-center" id="valor_unitario"
                                                    sistema-mask="moeda" value="0">
                                            </div>
                                            <div class="col-2 text-center">
                                                <label class="text">Valor Bruto</label>
                                                <input type="text" class="form-control text-center" id="valor_bruto"
                                                    sistema-mask="moeda" value="0">
                                            </div>
                                            <div class="col-2 text-center">
                                                <label class="text">Valor Desconto</label>
                                                <input type="text" class="form-control text-center" id="valor_desconto"
                                                    sistema-mask="moeda" value="0">
                                            </div>
                                            <div class="col-2 text-center">
                                                <label class="text">Valor Frete</label>
                                                <input type="text" class="form-control text-center" id="valor_frete"
                                                    sistema-mask="moeda" value="0">
                                            </div>
                                            <div class="col-2 text-center">
                                                <label class="text">Valor Líquido</label>
                                                <input type="text" class="form-control text-center" id="valor_liquido"
                                                    sistema-mask="moeda" value="0">
                                            </div>
                                        </div>
                                        <br />
                                        <?php
                                        include_once 'includes/botao_cadastro.php';
                                        ?>
                                        <br />
                                        <div class="row">
                                            <div class="col-4 push-4">
                                                <button class="btn btn-secondary w-100 btn-lg"
                                                    onclick="atualizar_valores_pedido();"><i
                                                        class="fa-solid fa-arrows-rotate"></i>
                                                    Atualizar Valores</button>
                                            </div>
                                            <div class="col-4">
                                                <button
                                                    class="btn btn-primary d-flex align-items-center justify-content-center w-100 btn-lg"
                                                    data-bs-toggle="modal" data-bs-target="#modal_pedido_item"><i
                                                        class="fa-solid fa-search"></i> Pesquisar
                                                    Produtos</button>
                                            </div>
                                        </div>
                                        <br />
                                    </div>
                                </div>
                                <div class="modal fade" id="modal_pedido_item" tabindex="-1" role="dialog"
                                    aria-labelledby="myLargeModalLabel" aria-hidden="true">
                                    <div class="modal-dialog modal-lg modal-dialog-centered">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h4 class="modal-title" id="myLargeModalLabel">Adicionar Item Pedido</h4>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                                    aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="row">
                                                    <input type="hidden" id="fornecedor_tabela">
                                                    <div class="col-6 text-center">
                                                        <label class="text">Produto</label>
                                                        <input type="text" class="form-control" id="nome_produto">
                                                    </div>
                                                    <div class="col-3 text-center">
                                                        <label class="text">Código Barras</label>
                                                        <input type="text" class="form-control" id="codigo_barras">
                                                    </div>
                                                    <div class="col-3 text-center">
                                                        <label class="text">Tipo Produto</label>
                                                        <select class="form-control" id="tipo_produto">
                                                            <option value="1">PRODUTO</option>
                                                            <option value="0">SERVIÇO</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <br />
                                                <div class="row">
                                                    <div class="col-4 push-8">
                                                        <button class="btn btn-secondary w-100"
                                                            onclick="pesquisar_produtos();"><i class="fa fa-search"></i>
                                                            Pesquisar</button>
                                                    </div>
                                                </div>
                                                <br />
                                                <div class="row">
                                                    <div class="col-12">
                                                        <div class="table-responsive">
                                                            <table class="table table-nowrap text-nowrap table-hover"
                                                                id="tabela_produtos_pedido">
                                                                <thead>
                                                                    <tr class="text-center">
                                                                        <th scope="col">PRODUTO</th>
                                                                        <th scope="col">QUANTIDADE</th>
                                                                        <th scope="col">VALOR UNITÁRIO</th>
                                                                        <th scope="col">AÇÃO</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                    </div>
                                                </div>
                                                <br />
                                                <div class="row">
                                                    <div class="col-4">
                                                        <button type="button" class="btn btn-danger w-100 btn-lg"
                                                            data-bs-dismiss="modal" aria-label="Close"><i
                                                                class="fa-solid fa-circle-arrow-left"></i> Fechar</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <script>
                        window.onload = async () => {
                            pesquisar_fornecedores();
                        }
                    </script>
                    <?php
                    require_once 'includes/footer.php';
});

/**
 * Rota responsável pela impressão do pedido de entrada
 */
router_add('imprimir_pedido_entrada', function () {
    $objeto_empresa = new Empresa();
    $objeto_pedido = new Pedidos();
    $objeto_usuario = new Usuario();
    $objeto_itens_pedido = new ItensPedidos();
    $objeto_produto = new Produtos();

    require_once 'includes/head_sem_menu.php';

    $codigo_empresa = (int) intval($_SESSION['codigo_empresa'], 10);
    $codigo_pedido = (int) (isset($_GET['codigo_pedido']) ? (int) intval($_GET['codigo_pedido'], 10) : 0);

    $retorno_empresa = (array) $objeto_empresa->pesquisar((array) ['filtro' => (array) ['where' => (array) [(array) ['codigo_empresa', '==', (int) $codigo_empresa]]]]);
    $retorno_pedido = (array) $objeto_pedido->pesquisar((array) ['filtro' => (array) ['where' => (array) [(array) ['codigo_pedido', '==', $codigo_pedido]]]]);
    $retorno_usuario = (array) $objeto_usuario->pesquisar((array) ['filtro' => (array) ['where' => (array) [(array) ['codigo_usuario', '==', $retorno_pedido['fornecedor']]]]]);
    $retorno_itens_pedido = (array) $objeto_itens_pedido->pesquisar_todos((array) ['filtro' => (array) ['where' => (array) [(array) ['codigo_pedido', '==', $codigo_pedido]]], 'ordenacao' => (array) [], 'limite' => (int) 100]);

    $data = new DateTime($retorno_pedido['data_cadastro']);
    $status_pedido = (string) 'PEDIDO COMPLETO';

    if ($retorno_pedido['status'] == 'PEDIDO_COMPLETO') {
        $status_pedido = (string) 'PEDIDO COMPLETO';
    }

    $empresa = (array) [
        'nome' => (string) ($retorno_empresa['nome_empresa'] != null ? $retorno_empresa['nome_empresa'] : ''),
        'cnpj' => (string) ($retorno_empresa['cpf_cnpj'] != null ? $retorno_empresa['cpf_cnpj'] : ''),
        'endereco' => (string) ($retorno_empresa['endereco'] != null ? $retorno_empresa['endereco'] : ''),
        'cidade' => (string) ($retorno_empresa['cidade'] != null ? $retorno_empresa['cidade'] : ''),
        'telefone' => (string) ($retorno_empresa['telefone'] != null ? $retorno_empresa['telefone'] : ''),
        'email' => (string) ($retorno_empresa['email'] != null ? $retorno_empresa['email'] : ''),
    ];

    $pedido = (array) [
        'codigo' => (int) $codigo_pedido,
        'data' => (string) $data->format('d/m/Y'),
        'status' => (string) $status_pedido,
        'fornecedor' => (string) $retorno_usuario['nome_usuario'],
        'documento' => (string) $retorno_usuario['cpf_cnpj'],
        'endereco' => (string) $retorno_usuario['logradouro'] . ', ' . $retorno_usuario['numero'] . ', ' . $retorno_usuario['bairro'],
        'cidade' => (string) $retorno_usuario['uf'] . '-' . $retorno_usuario['estado'],
        'observacao' => $retorno_pedido['observacao'],
        'desconto' => (float) ($retorno_pedido['valor_desconto'] != null ? (float) $retorno_pedido['valor_desconto'] : 0.00),
    ];

    $itens = (array) [];

    foreach ($retorno_itens_pedido as $item_pedido) {
        $retorno_produto = (array) $objeto_produto->pesquisar((array) ['filtro' => (array) ['where' => (array) [(array) ['codigo_produto', '==', $item_pedido['codigo_produto']]]]]);

        $item = (array) ['codigo' => (int) $retorno_produto['codigo_produto'], 'descricao' => (string) $retorno_produto['nome_produto'], 'quantidade' => (int) $item_pedido['quantidade'], 'valor' => (float) $item_pedido['valor_liquido']];

        array_push($itens, $item);
    }

    $e = static function ($valor): string {
        return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    };

    $moeda = static function ($valor): string {
        return 'R$ ' . number_format((float) $valor, 2, ',', '.');
    };

    $subtotal = 0.00;

    foreach ($itens as $item) {
        $subtotal += (float) $item['quantidade'] * (float) $item['valor'];
    }

    $desconto = (float) $pedido['desconto'];
    $total = $subtotal - $desconto;

    $dataPedido = DateTime::createFromFormat('!Y-m-d', $pedido['data']);
    $dataFormatada = $dataPedido ? $dataPedido->format('d/m/Y') : $pedido['data'];
    ?>

                    <style>
                        .pedido-impressao {
                            max-width: 210mm;
                            min-height: 250mm;
                            margin: 20pxauto;
                            padding: 15mm;
                            background: #fff;
                            color: #212529;
                            font-family: Arial, Helvetica, sans-serif;
                            font-size: 13px;
                        }

                        .pedido-impressao.cabecalho {
                            border-bottom: 2pxsolid#163a5c;
                            padding-bottom: 15px;
                            margin-bottom: 20px;
                        }

                        .pedido-impressao.nome-empresa {
                            color: #163a5c;
                            font-size: 22px;
                            font-weight: bold;
                        }

                        .pedido-impressao.titulo-documento {
                            color: #163a5c;
                            font-size: 23px;
                            font-weight: bold;
                        }

                        .pedido-impressao.numero-pedido {
                            background: #e8f0f7;
                            color: #163a5c;
                            padding: 10px;
                            border-radius: 5px;
                            text-align: center;
                        }

                        .pedido-impressao.secao-titulo {
                            color: #163a5c;
                            font-size: 14px;
                            font-weight: bold;
                            border-bottom: 1pxsolid#dee2e6;
                            padding-bottom: 6px;
                            margin: 22px012px;
                        }

                        .pedido-impressao.dados-label {
                            color: #6c757d;
                            font-size: 10px;
                            text-transform: uppercase;
                            margin-bottom: 4px;
                        }

                        .pedido-impressao.dados-valor {
                            font-weight: 600;
                        }

                        .pedido-impressao.tabletheadth {
                            background: #163a5c;
                            color: #fff;
                            border-color: #163a5c;
                        }

                        .pedido-impressao.resumo {
                            width: 320px;
                            max-width: 100%;
                            margin-left: auto;
                        }

                        .pedido-impressao.total-final {
                            border-top: 2pxsolid#163a5c;
                            color: #163a5c;
                            font-size: 18px;
                            font-weight: bold;
                            padding-top: 10px;
                        }

                        .pedido-impressao.observacao {
                            background: #f8f9fa;
                            border: 1pxsolid#dee2e6;
                            padding: 12px;
                            border-radius: 4px;
                        }

                        .pedido-impressao.assinaturas {
                            margin-top: 65px;
                        }

                        .pedido-impressao.linha-assinatura {
                            border-top: 1pxsolid#6c757d;
                            padding-top: 8px;
                            text-align: center;
                            font-size: 11px;
                        }

                        @page {
                            size: A4portrait;
                            margin: 10mm;
                        }

                        @mediaprint {
                            body {
                                background: #fff !important;
                            }

                            .nao-imprimir {
                                display: none !important;
                            }

                            .pedido-impressao {
                                width: 100%;
                                max-width: none;
                                min-height: 0;
                                margin: 0;
                                padding: 0;
                                box-shadow: none;
                            }

                            .pedido-impressao.tablethead {
                                display: table-header-group;
                            }

                            .pedido-impressaotr,
                            .pedido-impressao.assinaturas {
                                break-inside: avoid;
                                page-break-inside: avoid;
                            }

                            .pedido-impressao.secao-titulo {
                                break-after: avoid;
                                page-break-after: avoid;
                            }

                            * {
                                -webkit-print-color-adjust: exact;
                                print-color-adjust: exact;
                            }
                        }
                    </style>

                    <div class="container-fluid py-3 nao-imprimir text-center">
                        <button type="button" class="btn btn-primary" onclick="window.print()"><i
                                class="fa-solid fa-print"></i>
                            Imprimir pedido </button>
                    </div>

                    <main class="pedido-impressao">

                        <header class="cabecalho">
                            <div class="row align-items-center">
                                <div class="col-8">
                                    <?php
                                    echo ($empresa['nome'] != '' ? "<div class='nome-empresa'>" . $e($empresa['nome']) . "</div>" : '');
                                    echo ($empresa['cnpj'] != '' ? "<div>CNPJ: " . $e($empresa['cnpj']) . "</div>" : '');
                                    echo ($empresa['endereco'] != '' ? "<div>" . $e($empresa['endereco']) . "</div>" : '');
                                    echo ($empresa['telefone'] != '' ? "<div>Telefone: " . $e($empresa['telefone']) . "</div>" : '');
                                    echo ($empresa['email'] != '' ? "<div>" . $e($empresa['email']) . "</div>" : '');
                                    ?>
                                </div>
                            </div>
                        </header>

                        <section class="row align-items-center mb-4">
                            <div class="col-8">
                                <h1 class="titulo-documento">
                                    PEDIDO DE ENTRADA
                                </h1>
                            </div>

                            <div class="col-4">
                                <div class="numero-pedido">
                                    <small class="d-block">NÚMERO DO PEDIDO</small>

                                    <strong class="fs-4">
                                        <?php echo $e($pedido['codigo']); ?>
                                    </strong>
                                </div>
                            </div>
                        </section>

                        <section>
                            <h2 class="secao-titulo">Dados do pedido</h2>

                            <div class="row g-3">
                                <div class="col-4">
                                    <div class="dados-label">Data do pedido</div>
                                    <div class="dados-valor">
                                        <?php echo $pedido['data'] ?>
                                    </div>
                                </div>

                                <div class="col-4">
                                    <div class="dados-label">Status</div>
                                    <div class="dados-valor">
                                        <?php echo $e($pedido['status']); ?>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section>
                            <h2 class="secao-titulo">Dados do fornecedor</h2>

                            <div class="row g-3">
                                <div class="col-8">
                                    <div class="dados-label">Nome / Razão social</div>
                                    <div class="dados-valor">
                                        <?= $e($pedido['fornecedor']) ?>
                                    </div>
                                </div>

                                <div class="col-4">
                                    <div class="dados-label">CNPJ / CPF</div>
                                    <div class="dados-valor">
                                        <?= $e($pedido['documento']) ?>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <div class="dados-label">Endereço</div>
                                    <div class="dados-valor">
                                        <?= $e($pedido['endereco']) ?> -
                                        <?= $e($pedido['cidade']) ?>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section>
                            <h2 class="secao-titulo">Itens do pedido</h2>

                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Código</th>
                                            <th>Descrição</th>
                                            <th class="text-end">Quantidade</th>
                                            <th class="text-end">Valor unitário</th>
                                            <th class="text-end">Valor total</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <?php if (count($itens) > 0): ?>

                                            <?php foreach ($itens as $item): ?>
                                                <?php
                                                $quantidade = (float) $item['quantidade'];
                                                $valorUnitario = (float) $item['valor'];
                                                $valorTotal = $quantidade * $valorUnitario;
                                                ?>

                                                <tr>
                                                    <td><?= $e($item['codigo']) ?></td>
                                                    <td><?= $e($item['descricao']) ?></td>

                                                    <td class="text-end">
                                                        <?= number_format(
                                                            $quantidade,
                                                            2,
                                                            ',',
                                                            '.'
                                                        ) ?>
                                                    </td>

                                                    <td class="text-end">
                                                        <?= $moeda($valorUnitario) ?>
                                                    </td>

                                                    <td class="text-end">
                                                        <?= $moeda($valorTotal) ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>

                                        <?php else: ?>

                                            <tr>
                                                <td colspan="5" class="text-center">
                                                    <strong>Nenhum item encontrado.</strong>
                                                </td>
                                            </tr>

                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </section>

                        <section class="resumo mt-4">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Subtotal:</span>
                                <strong><?= $moeda($subtotal) ?></strong>
                            </div>

                            <div class="d-flex justify-content-between mb-2">
                                <span>Desconto:</span>
                                <strong><?= $moeda($desconto) ?></strong>
                            </div>

                            <div class="d-flex justify-content-between total-final">
                                <span>TOTAL:</span>
                                <span><?= $moeda($total) ?></span>
                            </div>
                        </section>

                        <h2 class="secao-titulo">Observações</h2>

                        <div class="observacao">
                            <?= nl2br($e($pedido['observacao'])) ?>
                        </div>
                        </section>

                        <section class="assinaturas">
                            <div class="row g-5">
                                <div class="col-6">
                                    <div class="linha-assinatura">
                                        Responsável pela entrada
                                    </div>
                                </div>

                                <div class="col-6">
                                    <div class="linha-assinatura">
                                        Fornecedor / Conferente
                                    </div>
                                </div>
                            </div>
                        </section>

                        <footer class="text-center text-muted mt-5 pt-3 border-top">
                            <small>
                                Documento gerado pelo sistema financeiro.
                                Pedido nº <?= $e($pedido['codigo']) ?>.
                            </small>
                        </footer>

                    </main>

                    <?php
                    require_once 'includes/footer_sem.php';
});

/**
 * Rota responsável por imprimir o pedido de saída
 */
router_add('imprimir_pedido_saida', function () {
    $objeto_empresa = new Empresa();
    $objeto_pedido = new Pedidos();
    $objeto_usuario = new Usuario();
    $objeto_itens_pedido = new ItensPedidos();
    $objeto_produto = new Produtos();

    require_once 'includes/head_sem_menu.php';

    $codigo_empresa = (int) intval($_SESSION['codigo_empresa'], 10);
    $codigo_pedido = (int) (isset($_GET['codigo_pedido']) ? (int) intval($_GET['codigo_pedido'], 10) : 0);

    $retorno_empresa = (array) $objeto_empresa->pesquisar((array) ['filtro' => (array) ['where' => (array) [(array) ['codigo_empresa', '==', (int) $codigo_empresa]]]]);
    $retorno_pedido = (array) $objeto_pedido->pesquisar((array) ['filtro' => (array) ['where' => (array) [(array) ['codigo_pedido', '==', $codigo_pedido]]]]);
    $retorno_usuario = (array) $objeto_usuario->pesquisar((array) ['filtro' => (array) ['where' => (array) [(array) ['codigo_usuario', '==', $retorno_pedido['fornecedor']]]]]);
    $retorno_itens_pedido = (array) $objeto_itens_pedido->pesquisar_todos((array) ['filtro' => (array) ['where' => (array) [(array) ['codigo_pedido', '==', $codigo_pedido]]], 'ordenacao' => (array) [], 'limite' => (int) 100]);

    $data = new DateTime($retorno_pedido['data_cadastro']);
    $status_pedido = (string) 'PEDIDO COMPLETO';

    if ($retorno_pedido['status'] == 'PEDIDO_COMPLETO') {
        $status_pedido = (string) 'PEDIDO COMPLETO';
    }

    $empresa = (array) [
        'nome' => (string) ($retorno_empresa['nome_empresa'] != null ? $retorno_empresa['nome_empresa'] : ''),
        'cnpj' => (string) ($retorno_empresa['cpf_cnpj'] != null ? $retorno_empresa['cpf_cnpj'] : ''),
        'endereco' => (string) ($retorno_empresa['endereco'] != null ? $retorno_empresa['endereco'] : ''),
        'cidade' => (string) ($retorno_empresa['cidade'] != null ? $retorno_empresa['cidade'] : ''),
        'telefone' => (string) ($retorno_empresa['telefone'] != null ? $retorno_empresa['telefone'] : ''),
        'email' => (string) ($retorno_empresa['email'] != null ? $retorno_empresa['email'] : ''),
    ];

    $pedido = (array) [
        'codigo' => (int) $codigo_pedido,
        'data' => (string) $data->format('d/m/Y'),
        'status' => (string) $status_pedido,
        'fornecedor' => (string) $retorno_usuario['nome_usuario'],
        'documento' => (string) $retorno_usuario['cpf_cnpj'],
        'endereco' => (string) $retorno_usuario['logradouro'] . ', ' . $retorno_usuario['numero'] . ', ' . $retorno_usuario['bairro'],
        'cidade' => (string) $retorno_usuario['uf'] . '-' . $retorno_usuario['estado'],
        'observacao' => $retorno_pedido['observacao'],
        'desconto' => (float) ($retorno_pedido['valor_desconto'] != null ? (float) $retorno_pedido['valor_desconto'] : 0.00),
    ];

    $itens = (array) [];

    foreach ($retorno_itens_pedido as $item_pedido) {
        $retorno_produto = (array) $objeto_produto->pesquisar((array) ['filtro' => (array) ['where' => (array) [(array) ['codigo_produto', '==', $item_pedido['codigo_produto']]]]]);

        $item = (array) ['codigo' => (int) $retorno_produto['codigo_produto'], 'descricao' => (string) $retorno_produto['nome_produto'], 'quantidade' => (int) $item_pedido['quantidade'], 'valor' => (float) $item_pedido['valor_liquido']];

        array_push($itens, $item);
    }

    $e = static function ($valor): string {
        return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    };

    $moeda = static function ($valor): string {
        return 'R$ ' . number_format((float) $valor, 2, ',', '.');
    };

    $subtotal = 0.00;

    foreach ($itens as $item) {
        $subtotal += (float) $item['quantidade'] * (float) $item['valor'];
    }

    $desconto = (float) $pedido['desconto'];
    $total = $subtotal - $desconto;

    $dataPedido = DateTime::createFromFormat('!Y-m-d', $pedido['data']);
    $dataFormatada = $dataPedido ? $dataPedido->format('d/m/Y') : $pedido['data'];
    ?>

                    <style>
                        .pedido-impressao {
                            max-width: 210mm;
                            min-height: 250mm;
                            margin: 20pxauto;
                            padding: 15mm;
                            background: #fff;
                            color: #212529;
                            font-family: Arial, Helvetica, sans-serif;
                            font-size: 13px;
                        }

                        .pedido-impressao.cabecalho {
                            border-bottom: 2pxsolid#163a5c;
                            padding-bottom: 15px;
                            margin-bottom: 20px;
                        }

                        .pedido-impressao.nome-empresa {
                            color: #163a5c;
                            font-size: 22px;
                            font-weight: bold;
                        }

                        .pedido-impressao.titulo-documento {
                            color: #163a5c;
                            font-size: 23px;
                            font-weight: bold;
                        }

                        .pedido-impressao.numero-pedido {
                            background: #e8f0f7;
                            color: #163a5c;
                            padding: 10px;
                            border-radius: 5px;
                            text-align: center;
                        }

                        .pedido-impressao.secao-titulo {
                            color: #163a5c;
                            font-size: 14px;
                            font-weight: bold;
                            border-bottom: 1pxsolid#dee2e6;
                            padding-bottom: 6px;
                            margin: 22px012px;
                        }

                        .pedido-impressao.dados-label {
                            color: #6c757d;
                            font-size: 10px;
                            text-transform: uppercase;
                            margin-bottom: 4px;
                        }

                        .pedido-impressao.dados-valor {
                            font-weight: 600;
                        }

                        .pedido-impressao.tabletheadth {
                            background: #163a5c;
                            color: #fff;
                            border-color: #163a5c;
                        }

                        .pedido-impressao.resumo {
                            width: 320px;
                            max-width: 100%;
                            margin-left: auto;
                        }

                        .pedido-impressao.total-final {
                            border-top: 2pxsolid#163a5c;
                            color: #163a5c;
                            font-size: 18px;
                            font-weight: bold;
                            padding-top: 10px;
                        }

                        .pedido-impressao.observacao {
                            background: #f8f9fa;
                            border: 1pxsolid#dee2e6;
                            padding: 12px;
                            border-radius: 4px;
                        }

                        .pedido-impressao.assinaturas {
                            margin-top: 65px;
                        }

                        .pedido-impressao.linha-assinatura {
                            border-top: 1pxsolid#6c757d;
                            padding-top: 8px;
                            text-align: center;
                            font-size: 11px;
                        }

                        @page {
                            size: A4portrait;
                            margin: 10mm;
                        }

                        @mediaprint {
                            body {
                                background: #fff !important;
                            }

                            .nao-imprimir {
                                display: none !important;
                            }

                            .pedido-impressao {
                                width: 100%;
                                max-width: none;
                                min-height: 0;
                                margin: 0;
                                padding: 0;
                                box-shadow: none;
                            }

                            .pedido-impressao.tablethead {
                                display: table-header-group;
                            }

                            .pedido-impressaotr,
                            .pedido-impressao.assinaturas {
                                break-inside: avoid;
                                page-break-inside: avoid;
                            }

                            .pedido-impressao.secao-titulo {
                                break-after: avoid;
                                page-break-after: avoid;
                            }

                            * {
                                -webkit-print-color-adjust: exact;
                                print-color-adjust: exact;
                            }
                        }
                    </style>

                    <div class="container-fluid py-3 nao-imprimir text-center">
                        <button type="button" class="btn btn-primary" onclick="window.print()"><i
                                class="fa-solid fa-print"></i>
                            Imprimir pedido </button>
                    </div>

                    <main class="pedido-impressao">

                        <header class="cabecalho">
                            <div class="row align-items-center">
                                <div class="col-8">
                                    <?php
                                    echo ($empresa['nome'] != '' ? "<div class='nome-empresa'>" . $e($empresa['nome']) . "</div>" : '');
                                    echo ($empresa['cnpj'] != '' ? "<div>CNPJ: " . $e($empresa['cnpj']) . "</div>" : '');
                                    echo ($empresa['endereco'] != '' ? "<div>" . $e($empresa['endereco']) . "</div>" : '');
                                    echo ($empresa['telefone'] != '' ? "<div>Telefone: " . $e($empresa['telefone']) . "</div>" : '');
                                    echo ($empresa['email'] != '' ? "<div>" . $e($empresa['email']) . "</div>" : '');
                                    ?>
                                </div>
                            </div>
                        </header>

                        <section class="row align-items-center mb-4">
                            <div class="col-8">
                                <h1 class="titulo-documento">
                                    PEDIDO DE SAÍDA
                                </h1>
                            </div>

                            <div class="col-4">
                                <div class="numero-pedido">
                                    <small class="d-block">NÚMERO DO PEDIDO</small>

                                    <strong class="fs-4">
                                        <?php echo $e($pedido['codigo']); ?>
                                    </strong>
                                </div>
                            </div>
                        </section>

                        <section>
                            <h2 class="secao-titulo">Dados do pedido</h2>

                            <div class="row g-3">
                                <div class="col-4">
                                    <div class="dados-label">Data do pedido</div>
                                    <div class="dados-valor">
                                        <?php echo $pedido['data'] ?>
                                    </div>
                                </div>

                                <div class="col-4">
                                    <div class="dados-label">Status</div>
                                    <div class="dados-valor">
                                        <?php echo $e($pedido['status']); ?>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section>
                            <h2 class="secao-titulo">Dados do cliente</h2>

                            <div class="row g-3">
                                <div class="col-8">
                                    <div class="dados-label">Nome / Razão social</div>
                                    <div class="dados-valor">
                                        <?= $e($pedido['fornecedor']) ?>
                                    </div>
                                </div>

                                <div class="col-4">
                                    <div class="dados-label">CNPJ / CPF</div>
                                    <div class="dados-valor">
                                        <?= $e($pedido['documento']) ?>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <div class="dados-label">Endereço</div>
                                    <div class="dados-valor">
                                        <?= $e($pedido['endereco']) ?> -
                                        <?= $e($pedido['cidade']) ?>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section>
                            <h2 class="secao-titulo">Itens do pedido</h2>

                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Código</th>
                                            <th>Descrição</th>
                                            <th class="text-end">Quantidade</th>
                                            <th class="text-end">Valor unitário</th>
                                            <th class="text-end">Valor total</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <?php if (count($itens) > 0): ?>

                                            <?php foreach ($itens as $item): ?>
                                                <?php
                                                $quantidade = (float) $item['quantidade'];
                                                $valorUnitario = (float) $item['valor'];
                                                $valorTotal = $quantidade * $valorUnitario;
                                                ?>

                                                <tr>
                                                    <td><?= $e($item['codigo']) ?></td>
                                                    <td><?= $e($item['descricao']) ?></td>

                                                    <td class="text-end">
                                                        <?= number_format(
                                                            $quantidade,
                                                            2,
                                                            ',',
                                                            '.'
                                                        ) ?>
                                                    </td>

                                                    <td class="text-end">
                                                        <?= $moeda($valorUnitario) ?>
                                                    </td>

                                                    <td class="text-end">
                                                        <?= $moeda($valorTotal) ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>

                                        <?php else: ?>

                                            <tr>
                                                <td colspan="5" class="text-center">
                                                    <strong>Nenhum item encontrado.</strong>
                                                </td>
                                            </tr>

                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </section>

                        <section class="resumo mt-4">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Subtotal:</span>
                                <strong><?= $moeda($subtotal) ?></strong>
                            </div>

                            <div class="d-flex justify-content-between mb-2">
                                <span>Desconto:</span>
                                <strong><?= $moeda($desconto) ?></strong>
                            </div>

                            <div class="d-flex justify-content-between total-final">
                                <span>TOTAL:</span>
                                <span><?= $moeda($total) ?></span>
                            </div>
                        </section>

                        <h2 class="secao-titulo">Observações</h2>

                        <div class="observacao">
                            <?= nl2br($e($pedido['observacao'])) ?>
                        </div>
                        </section>

                        <section class="assinaturas">
                            <div class="row g-5">
                                <div class="col-6">
                                    <div class="linha-assinatura">
                                        Responsável pela saída
                                    </div>
                                </div>

                                <div class="col-6">
                                    <div class="linha-assinatura">
                                        Cliente / Conferente
                                    </div>
                                </div>
                            </div>
                        </section>

                        <footer class="text-center text-muted mt-5 pt-3 border-top">
                            <small>
                                Documento gerado pelo sistema financeiro.
                                Pedido nº <?= $e($pedido['codigo']) ?>.
                            </small>
                        </footer>

                    </main>

                    <?php
                    require_once 'includes/footer_sem.php';
});
?>
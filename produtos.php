<?php
require_once 'classes/bancoDeDados.php';
require_once 'modelos/Produtos.php';
require_once 'modelos/Usuario.php';
require_once 'modelos/MovimentacaoEstoque.php';
require_once 'classes/CodigoBarras/EAN13.php';

/** 
 * Rota responsável por salvar os dados do produto. Ela cria uma instância da classe Produtos e chama o método salvar_dados, passando os dados recebidos na requisição. O resultado da operação é retornado como um JSON, indicando se a ação foi bem-sucedida ou não.
 */
router_add('salvar_dados_produto', function () {
    $objeto_produto = new Produtos();

    echo json_encode((array) ['status' => (bool) $objeto_produto->salvar_dados($_REQUEST)], JSON_UNESCAPED_UNICODE);
});

/** 
 * Rota responsável por pesquisar vários produtos. Ela cria uma instância da classe Produtos e chama o método pesquisar, passando os filtros recebidos na requisição. O resultado da pesquisa é retornado como um JSON, contendo os dados dos produtos encontrados.
 */
router_add('pesquisar_produtos', function () {
    $objeto_produto = new Produtos();
    $objeto_usuario = new Usuario();
    $objeto_movimentacao_estoque = new MovimentacaoEstoque();

    $empresa = (int) (isset($_REQUEST['empresa']) ? (int) $_REQUEST['empresa'] : 0);
    $nome_produto = (string) (isset($_REQUEST['nome_produto']) ? (string) strtoupper($_REQUEST['nome_produto']) : '');
    $fornecedor = (int) (isset($_REQUEST['fornecedor']) ? (int) $_REQUEST['fornecedor'] : 0);
    $status_produto = (bool) (isset($_REQUEST['status_produto']) ? (bool) filter_var($_REQUEST['status_produto'], FILTER_VALIDATE_BOOLEAN) : false);
    $tipo_produto = (bool) (isset($_REQUEST['tipo_produto']) ? (bool) filter_var($_REQUEST['tipo_produto'], FILTER_VALIDATE_BOOLEAN) : false);
    $unidade_medida = (string) (isset($_REQUEST['unidade_medida']) ? (string) $_REQUEST['unidade_medida'] : '');
    $data_cadastro = (string) (isset($_REQUEST['data_cadastro']) ? (string) $_REQUEST['data_cadastro'] : '');
    $codigo_barras = (string) (isset($_REQUEST['codigo_barras']) ? (string) $_REQUEST['codigo_barras'] : '');
    $limite = (int) (isset($_REQUEST['limite']) ? (int) $_REQUEST['limite']:50);

    $pesquisar_estoque = (bool) (isset($_REQUEST['pesquisar_estoque']) ? (bool) filter_var($_REQUEST['pesquisar_estoque'], FILTER_VALIDATE_BOOLEAN):false);
    $pesquisar_fornecedor = (bool) (isset($_REQUEST['pesquisar_fornecedor']) ? (bool) filter_var($_REQUEST['pesquisar_fornecedor'], FILTER_VALIDATE_BOOLEAN):false);

    $filtro = (array) ['filtro' => (array) [], 'ordenacao' => (array) [['data_cadastro', 'ASC']], 'limite' => (int) $limite];
    $array_push = (array) [];

    $produtos = (array) [];
    $produtos_final = (array) [];

    if ($empresa != 0) {
        array_push($array_push, (array) ['codigo_empresa', '=', (int) intval($empresa, 10)]);
    }

    if ($fornecedor != 0) {
        array_push($array_push, (array) ['codigo_usuario', '=', (int) intval($fornecedor, 10)]);
    }

    if ($nome_produto != '') {
        array_push($array_push, (array) ['nome_produto', '=', $nome_produto]);
    }

    if ($data_cadastro != '') {
        array_push($array_push, (array) ['data_cadastro', '>=', model_date($data_cadastro, '00:00:00')]);
        array_push($array_push, (array) ['data_cadastro', '<=', model_date($data_cadastro, '23:59:59')]);
    }

    if ($unidade_medida != '') {
        array_push($array_push, (array) ['unidade_medida', '===', (string) $unidade_medida]);
    }

    if ($codigo_barras != '') {
        array_push($array_push, (array) ['codigo_barras', '===', (string) $codigo_barras]);
    }

    array_push($array_push, (array) ['status', '===', (bool) $status_produto]);
    array_push($array_push, (array) ['tipo_produto', '===', (bool) $tipo_produto]);

    $filtro['filtro'] = (array) ['where' => $array_push];

    $produtos = (array) $objeto_produto->pesquisar_todos($filtro);

    if (empty($produtos) == false) {
        if($pesquisar_estoque != false || $pesquisar_fornecedor != false){
            foreach ($produtos as $produto) {
                $fornecedor = (array) [];
                $estoque = (array) [];

                if($pesquisar_fornecedor == true){
                    $fornecedor = (array) $objeto_usuario->pesquisar((array) ['filtro' => (array) ['where' => [['codigo_usuario', '=', $produto['codigo_usuario']]]]]);
                }

                if($pesquisar_estoque == true){
                    $estoque = (array) $objeto_movimentacao_estoque->retornar_estoque((array) ['codigo_produto' => (int) $produto['codigo_produto']]);
                }
    
                $produto['fornecedor'] = $fornecedor;
                $produto['estoque'] = $estoque;
                array_push($produtos_final, $produto);
            }
        }else{
            $produtos_final = (array) $produtos;
        }
    }

    ob_clean();

    echo json_encode(['dados' => (array) $produtos_final], JSON_UNESCAPED_UNICODE);
    exit;
});

/** 
 * Rota responsável por pesquisar o produto e retorna o estoque do produto, além do fornecedor do mesmo.
 */
router_add('pesquisar_produto_estoque', function () {
    $objeto_produto = new Produtos();

    echo json_encode($objeto_produto->pesquisar_produtos_estoque($_REQUEST), JSON_UNESCAPED_UNICODE);
});

/** 
 * Rota responsável por pesquisar um produto específico. Ela cria uma instância da classe Produtos e chama o método pesquisar, passando o código do produto recebido na requisição. O resultado da pesquisa é retornado como um JSON, contendo os dados do produto encontrado.
 */
router_add('pesquisar_produto', function () {
    $objeto_produto = new Produtos();

    $codigo_produto = (int) (isset($_REQUEST['codigo_produto']) ? $_REQUEST['codigo_produto'] : 0);

    $produto = (array) $objeto_produto->pesquisar((array) ['filtro' => (array) ['where' => [['codigo_produto', '=', $codigo_produto]]]]);

    ob_clean();

    echo json_encode(['dados' => (array) $produto], JSON_UNESCAPED_UNICODE);
    exit;
});

/** 
 * Rota responsável por fazer a falidação do código de barras do produto
 */
router_add('validar_codigo_barras', function () {
    $objeto_ean = new EAN13();

    $codigo_barras_a_validar = (string) (isset($_REQUEST['codigo_barras']) ? (string) $_REQUEST['codigo_barras'] : '');
    $codigo_barras = (string) '';

    if ($codigo_barras_a_validar != '') {
        $codigo_barras = $objeto_ean->getFullCode($codigo_barras_a_validar);
    }

    echo json_encode(['codigo_barras' => (string) $codigo_barras], JSON_UNESCAPED_UNICODE);
    exit;
});

/** 
 * Rota responsável por exibir a página de listagem de produtos. Ela inclui o arquivo de cabeçalho, define a data atual e renderiza o conteúdo HTML da página, que inclui filtros de pesquisa e uma tabela para exibir os produtos. A página também contém scripts JavaScript para lidar com as interações do usuário, como pesquisar produtos e redirecionar para a página de cadastro de produtos.
 */
router_add('index', function () {
    $menu = (string) 'PRODUTOS';
    $submenu = (string) 'LISTAR_PRODUTOS';
    include_once 'includes/head.php';
    $data_hoje = $data->format('Y-m-d');
    ?>
    <script>
        const DATA_HOJE = "<?php echo $data_hoje; ?>";
        const CODIGO_EMPRESA = "<?php echo $codigo_empresa; ?>";
        const CNPJ_EMPRESA = "<?php echo $_SESSION['cnpj_empresa']; ?>";

        /**
         * Função para redirecionar para a página de cadastro de produtos. Se um código de produto for fornecido, ele será incluído na URL para edição do produto existente. Caso contrário, a URL será para o cadastro de um novo produto.
         * @param string codigo_produto O código do produto a ser editado. Se vazio, a função redirecionará para a página de cadastro de um novo produto.
         */
        function cadastro_produtos(codigo_produto) {
            window.location.href = sistema.url('/produtos.php', {
                'rota': 'cadastro_produtos',
                'codigo_produto': codigo_produto
            });
        }

        /** 
         * Função para pesquisar os fornecedores disponíveis. Ela faz uma requisição POST para a rota 'pesquisar_clientes' no arquivo 'clientes.php', passando o código da empresa e o tipo de usuário como 'FORNECEDOR'. Ao receber a resposta, a função itera sobre a lista de fornecedores retornada e adiciona cada um como uma opção em um elemento select com o id 'fornecedor'. Essa função é chamada quando a página é carregada para garantir que a lista de fornecedores esteja atualizada e disponível para seleção no formulário de cadastro de produtos.
         */
        function pesquisar_fornecedores() {
            sistema.request.post('/clientes.php', {
                'rota': 'pesquisar_clientes',
                'empresa': CODIGO_EMPRESA,
                'tipo_usuario': 'FORNECEDOR'
            }, function (retorno) {
                let fornecedores = retorno.dados;
                let select_fornecedores = document.querySelector('#fornecedor');

                sistema.each(fornecedores, function (index, fornecedor) {
                    select_fornecedores.appendChild(sistema.gerar_option(fornecedor.codigo_usuario, fornecedor.nome_usuario));
                });
            });
        }

        /** 
         * Função responsável por pesquisar os produtos com base nos filtros fornecidos pelo usuário. Ela coleta os valores dos filtros, como nome do produto, fornecedor, status, tipo, unidade de medida e data de cadastro, e faz uma requisição POST para a rota 'pesquisar_produtos' no arquivo 'produtos.php', passando os filtros como parâmetros. Ao receber a resposta, a função processa os dados dos produtos retornados e atualiza a tabela na página para exibir os resultados da pesquisa. Se nenhum produto for encontrado, uma mensagem é exibida na tabela para informar o usuário.
         */
        function pesquisar_produtos() {
            let nome_produto = document.querySelector('#nome_produto').value;
            let fornecedor = document.querySelector('#fornecedor').value;
            let status_produto = document.querySelector('#status_produto').value;
            let tipo_produto = document.querySelector('#tipo_produto').value;
            let unidade_medida = document.querySelector('#unidade_medida').value;
            let data_cadastro = document.querySelector('#data_cadastro').value;

            let dados = {
                'rota': 'pesquisar_produtos',
                'empresa': CODIGO_EMPRESA
            };

            dados = adicionar(dados, 'nome_produto', nome_produto);
            dados = adicionar(dados, 'status_produto', status_produto);
            dados = adicionar(dados, 'tipo_produto', tipo_produto);
            dados = adicionar(dados, 'unidade_medida', unidade_medida);
            dados = adicionar(dados, 'data_cadastro', data_cadastro);

            barra_progresso('Carregando produtos...');

            sistema.request.post('/produtos.php', dados, function (retorno) {
                let produtos = retorno.dados;
                let filtro = retorno.filtro;
                let tamanho_retorno = produtos.length;
                let tabela = document.querySelector('#tabela_produtos tbody');
                let index = 0;

                tabela = sistema.remover_linha_tabela(tabela);
                if (tamanho_retorno == 0) {
                    let linha = document.createElement('tr');
                    linha.appendChild(sistema.gerar_td(['text-center'], 'UTILIZE OS FILTROS PARA FACILITAR SUA PESQUISA!', 'inner', true, 10));
                    tabela.appendChild(linha);

                    Swal.fire({ icon: 'warning', title: 'Nenhum produto encontrado!' });
                    return;
                } else {
                    function processar_item() {
                        if (index >= tamanho_retorno) {
                            Swal.close();
                            return;
                        }

                        let produto = produtos[index];
                        let linha = document.createElement('tr');

                        let estoque = produto.estoque;
                        let saldo_atual = estoque?.[0]?.saldo ?? 0;

                        let div = sistema.gerar_div(['d-flex']);
                        let a = document.createElement('a');
                        a.classList.add('avatar', 'avatar-sm', 'rounded-circle', 'me-2', 'flex-shrink-0');
                        let img = document.createElement('img');
                        img.classList.add('rounded-circle');
                        img.setAttribute('alt', 'img');

                        if (produto.imagem != null) {
                            img.setAttribute('src', produto.imagem);
                        } else {
                            img.setAttribute('src', 'imagens/imagens_sistema/logo_sem_nome_250.png');
                        }

                        a.appendChild(img);
                        div.appendChild(a);
                        let div_text = document.createElement('div');
                        let h6 = document.createElement('h6');
                        h6.classList.add('fs-14', 'fw-medium', 'mb-0');
                        let a_text = document.createElement('a');

                        a_text.textContent = produto.sku_produto;
                        h6.appendChild(a_text);
                        div_text.appendChild(h6);
                        div.appendChild(div_text);
                        linha.appendChild(sistema.gerar_td(['text-center'], div, 'append'));

                        linha.appendChild(sistema.gerar_td(['text-start', 'fw-bold'], sistema.cortar_string(produto.nome_produto, 20), 'inner', false, '', produto.nome_produto));
                        linha.appendChild(sistema.gerar_td(['text-start', 'fw-bold'], sistema.cortar_string(produto.fornecedor.nome_usuario, 30), 'inner', false, '', produto.fornecedor.nome_usuario));

                        if (saldo_atual == 0) {
                            linha.appendChild(sistema.gerar_td(['text-end', 'fw-bold', 'text-danger'], saldo_atual));
                        } else {
                            linha.appendChild(sistema.gerar_td(['text-end', 'fw-bold'], saldo_atual));
                        }

                        if (produto.valor_venda < produto.valor_custo) {
                            linha.appendChild(sistema.gerar_td(['text-end', 'fw-bold', 'text-danger'], sistema.number_format(produto.valor_venda, 2, ',', '.')));
                        } else if (produto.valor_venda == produto.valor_custo) {
                            linha.appendChild(sistema.gerar_td(['text-end', 'fw-bold', 'text-warning'], sistema.number_format(produto.valor_venda, 2, ',', '.')));
                        } else {
                            linha.appendChild(sistema.gerar_td(['text-end', 'fw-bold', 'text-success'], sistema.number_format(produto.valor_venda, 2, ',', '.')));
                        }

                        linha.appendChild(sistema.gerar_td(['text-end', 'fw-bold'], sistema.number_format(produto.valor_custo, 2, ',', '.')));

                        if (produto.status == true) {
                            linha.appendChild(sistema.gerar_td(['text-center'], sistema.gerar_botao('botao_status_' + produto.codigo_produto, 'ATIVO', ['btn', 'btn-outline-success'], () => { }), 'append'));
                        } else {
                            linha.appendChild(sistema.gerar_td(['text-center'], sistema.gerar_botao('botao_status_' + produto.codigo_produto, 'INATIVO', ['btn', 'btn-outline-danger'], () => { }), 'append'));
                        }

                        // linha.appendChild(sistema.gerar_td(['text-center'], sistema.gerar_botao('botao_cadastrar_imagem_' + produto.codigo_produto, 'CADASTRAR IMAGEM', ['btn', 'btn-secondary'], function () {
                        //     cadastrar_imagem(produto.codigo_produto);
                        // }, true, ['fa-solid', 'fa-image']), 'append'));

                        linha.appendChild(sistema.gerar_td(['text-center'], sistema.gerar_botao('botao_editar_produto_' + produto.codigo_produto, 'EDITAR', ['btn', 'btn-primary'], function () {
                            cadastro_produtos(produto.codigo_produto);
                        }, true, ['fa-solid', 'fa-pen-to-square']), 'append'));

                        tabela.appendChild(linha);

                        atualizar_barra_progresso(index, tamanho_retorno, document.querySelector('#barra_progresso'), document.querySelector('#texto_progresso'));

                        index++;
                        setTimeout(processar_item, 1);
                    }
                    processar_item();
                }
            });
        }

        /**
         * Função para redirecionar para a página de cadastro de imagens do produto. Ela recebe o código do produto como parâmetro e utiliza a função window.location.href para alterar a URL do navegador, direcionando o usuário para a página de cadastro de imagens, passando o código do produto como um parâmetro na URL. Essa função é útil para permitir que o usuário adicione ou gerencie as imagens associadas a um produto específico.
         * @param string codigo_produto O código do produto para o qual as imagens serão cadastradas ou gerenciadas.
         */
        function cadastrar_imagem(codigo_produto) {
            window.location.href = sistema.url('/produtos.php', {
                'rota': 'cadastrar_imagem_produto',
                'codigo_produto': codigo_produto
            });
        }
    </script>
    <div class="page-wrapper">
        <div class="content">
            <div class="d-flex d-block align-items-center justify-content-between flex-warp gap-3 mb-3">
                <div>
                    <h6>Produtos</h6>
                </div>
                <div class="d-flex my-xl-auto right-content align-items-center flex-wrap gap-2">
                    <div class="dropdown">
                        <button class="btn btn-primary d-flex align-items-center justify-content-center"
                            onclick="cadastro_produtos(0);"><i class="fa-solid fa-file-circle-plus"></i> Cadastro
                            Produtos</button>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-xl-12">
                    <div class="card">
                        <div class="card-header justify-content-between">
                            <div class="card-title">Lista de Produtos</div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-3 text-center">
                                    <label class="text">Nome do produto</label>
                                    <input type="text" class="form-control text-uppercase" placeholder="Nome do Produto"
                                        id="nome_produto">
                                </div>
                                <div class="col-3 text-center">
                                    <label class="text">Fornecedor</label>
                                    <select class="form-control select2" id="fornecedor">
                                        <option value="">Selecione uma opção</option>
                                    </select>
                                </div>
                                <div class="col-1 text-center">
                                    <label class="text">Status</label>
                                    <select class="form-control select2" id="status_produto">
                                        <option value="1">ATIVO</option>
                                        <option value="0">INATIVO</option>
                                    </select>
                                </div>
                                <div class="col-1 text-center">
                                    <label class="text">Tipo</label>
                                    <select class="form-control select2" id="tipo_produto">
                                        <option value="1">PRODUTO</option>
                                        <option value="0">SERVIÇO</option>
                                    </select>
                                </div>
                                <div class="col-2 text-center">
                                    <label class="text">Unidade de Medida</label>
                                    <select class="form-control select2" id="unidade_medida">
                                        <option value="">Selecione uma opção</option>
                                        <option value="UN">UNIDADE</option>
                                        <option value="KG">QUILOGRAMA</option>
                                        <option value="L">LITRO</option>
                                    </select>
                                </div>
                                <div class="col-2 text-center">
                                    <label class="text">Data Cadastro</label>
                                    <input type="date" class="form-control" id="data_cadastro">
                                </div>
                            </div>
                            <br />
                            <div class="row">
                                <div class="col-3 push-9">
                                    <button class="btn btn-secondary w-100"><i class="fa-solid fa-search"></i>
                                        Pesquisar</button>
                                </div>
                            </div>
                            <br />
                            <div class="row">
                                <div class="col-12">
                                    <div class="table-responsive">
                                        <table class="table table-nowrap text-nowrap table-hover" id="tabela_produtos">
                                            <thead>
                                                <tr class="text-center">
                                                    <th scope="col">SKU</th>
                                                    <th scope="col">NOME PRODUTO</th>
                                                    <th scope="col">FORNECEDOR</th>
                                                    <th scope="col">QUANTIDADE</th>
                                                    <th scope="col">VALOR VENDA</th>
                                                    <th scope="col">CUSTO</th>
                                                    <th scope="col">STATUS</th>
                                                    <!-- <th scope="col">FOTO</th> -->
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
                pesquisar_produtos();
            }
        </script>
        <?php
        include_once 'includes/footer.php';
});

/** 
 * Rota responsável por exibir a página de cadastro de produtos. Ela inclui o arquivo de cabeçalho, define a data atual e renderiza o conteúdo HTML da página, que inclui um formulário para cadastro ou edição de produtos. A página também contém scripts JavaScript para lidar com as interações do usuário, como salvar os dados do produto, limpar o formulário e redirecionar para a página de listagem de produtos.
 */
router_add('cadastro_produtos', function () {
    $menu = (string) 'PRODUTOS';
    $submenu = (string) 'LISTAR_PRODUTOS';
    include_once 'includes/head.php';
    $data_hoje = $data->format('Y-m-d');
    $objeto_produto = new Produtos();

    $codigo_produto = (int) (isset($_REQUEST['codigo_produto']) ? (int) intval($_REQUEST['codigo_produto'], 10) : 0);
    $quantidade_produtos = (int) $objeto_produto->contar_quantidade_produtos((array) ['empresa' => (string) EMPRESA]);
    ?>
        <script src="https://cdn.tiny.cloud/1/wm2bxlxo7rid5i5pomqs0nkkr6jkmjhiyjwmtmg2521ktufn/tinymce/8/tinymce.min.js"
            referrerpolicy="origin" crossorigin="anonymous"></script>
        <script>
            const CODIGO_EMPRESA = "<?php echo $codigo_empresa; ?>";
            const DATA_HOJE = "<?php echo $data_hoje; ?>";
            const CNPJ_EMPRESA = "<?php echo $_SESSION['cnpj_empresa']; ?>";
            let CODIGO_PRODUTO = "<?php echo $codigo_produto; ?>";
            let QUANTIDADE_PRODUTOS = <?php echo $quantidade_produtos; ?>;

            /** 
             * Função para salvar os dados do produto. Ela coleta os valores dos campos do formulário, incluindo o nome do produto, fornecedor, valor de venda, valor de custo, quantidade de alerta, status do produto, tipo de produto, unidade de medida, data de cadastro, descrição e código de barras. Em seguida, faz uma requisição POST para a rota 'salvar_dados_produto' com os dados coletados. Após receber a resposta, a função 'validar_retorno' é chamada para processar o resultado da operação.
             */
            function salvar_dados() {
                let sku_produto = '';
                let nome_produto = '';
                let fornecedor = '';
                let valor_venda = 0;
                let valor_custo = 0;
                let quantidade_alerta = 0;
                let status_produto = 0;
                let tipo_produto = 0;
                let unidade_medida = '';
                let data_cadastro = '';
                let descricao = '';
                let codigo_barras = '';
                let validacao = true;

                let objeto_sku_produto = document.querySelector('#sku_produto');
                let objeto_nome_produto = document.querySelector('#nome_produto');
                let objeto_fornecedor = document.querySelector('#fornecedor');
                let objeto_codigo_barras = document.querySelector('#codigo_barras');
                let objeto_unidade_medida = document.querySelector('#unidade_medida');
                let objeto_status_produto = document.querySelector('#status_produto');
                let objeto_tipo_produto = document.querySelector('#tipo_produto');
                let objeto_data_cadastro = document.querySelector('#data_cadastro');
                let objeto_valor_venda = document.querySelector('#valor_venda');
                let objeto_quantidade_alerta = document.querySelector('#quantidade_alerta');
                let objeto_valor_custo = document.querySelector('#valor_custo');

                if (objeto_sku_produto.value == '') {
                    validacao = false;
                    validar_campo(objeto_sku_produto, '', false, 'SKU do produto obrigatório!', false);
                    return;
                } else {
                    validar_campo(objeto_sku_produto, '', true, '', false);
                    sku_produto = objeto_sku_produto.value;
                }

                if (objeto_nome_produto.value == '') {
                    validacao = false;
                    validar_campo(objeto_nome_produto, '', false, 'NOME do produto obrigatório!', false);
                    return;
                } else {
                    validar_campo(objeto_nome_produto, '', true, '', false);
                    nome_produto = objeto_nome_produto.value;
                }

                if (objeto_fornecedor.value == '') {
                    validacao = false;
                    validar_campo(objeto_fornecedor, '', false, 'FORNECEDOR do produto é obrigatório!', false);
                    return;
                } else {
                    validar_campo(objeto_fornecedor, '', true, '', false);
                    fornecedor = objeto_fornecedor.value;
                }

                if (objeto_valor_venda.value == '' || objeto_valor_venda.value == 0) {
                    validacao = false;
                    validar_campo(objeto_valor_venda, '', false, 'VALOR DE VENDA do produto é obrigatório!', false);
                    return;
                } else {
                    validar_campo(objeto_valor_venda, '', true, '', false);
                    valor_venda = objeto_valor_venda.value;
                }

                if (objeto_valor_custo.value == '' || objeto_valor_custo.value == 0) {
                    validacao = false;
                    validar_campo(objeto_valor_custo, '', false, 'VALOR DE CUSTO do produto é obrigatório!', false);
                    return;
                } else {
                    validar_campo(objeto_valor_custo, '', true, '', false);
                    valor_custo = objeto_valor_custo.value;
                }

                if (objeto_status_produto.value == '') {
                    validacao = false;
                    validar_campo(objeto_status_produto, '', false, 'STATUS do produto é obrigatório!', false);
                    return;
                } else {
                    validar_campo(objeto_status_produto, '', true, '', false);
                    status_produto = objeto_status_produto.value;
                }

                if (objeto_tipo_produto.value == '') {
                    validacao = false;
                    validar_campo(objeto_tipo_produto, '', false, 'TIPO de produto é obrigatório!', false);
                } else {
                    validar_campo(objeto_tipo_produto, '', true, '', false);
                    tipo_produto = objeto_tipo_produto.value;
                }

                if (objeto_codigo_barras.value == '') {
                    validacao = false;
                    validar_campo(objeto_codigo_barras, '', false, 'CÓDIGO de barras é obrigatório!', false);
                } else {
                    validar_campo(objeto_codigo_barras, '', true, '', false);
                    codigo_barras = objeto_codigo_barras.value;
                }

                descricao = tinymce.get('editor').getContent();
                data_cadastro = objeto_data_cadastro.value;
                unidade_medida = objeto_unidade_medida.value;
                quantidade_alerta = objeto_quantidade_alerta.value;

                let dados = { 'rota': 'salvar_dados_produto', 'codigo_produto': CODIGO_PRODUTO, 'empresa': CODIGO_EMPRESA, 'fornecedor': fornecedor, 'sku_produto': sku_produto, 'nome_produto': nome_produto, 'descricao': descricao, 'codigo_barras': codigo_barras, 'quantidade_alerta': quantidade_alerta, 'data_cadastro': data_cadastro, 'valor_venda': valor_venda, 'valor_custo': valor_custo, 'unidade_medida': unidade_medida, 'status_produto': status_produto, 'tipo_produto': tipo_produto };

                sistema.request.post('/produtos.php', dados, function (retorno) {
                    validar_retorno(retorno, '/produtos.php');
                })
            }

            /** 
             * Função para limpar os dados do formulário de cadastro de produtos. Ela seleciona cada campo do formulário usando querySelector e define seu valor como uma string vazia ou, no caso do editor de texto, limpa seu conteúdo usando a função setContent. Essa função é útil para resetar o formulário após o cadastro de um produto ou quando o usuário deseja limpar os campos manualmente.
             */
            function limpar_dados() {
                document.querySelector('#nome_produto').value = '';
                document.querySelector('#fornecedor').value = '';
                document.querySelector('#valor_venda').value = '';
                document.querySelector('#valor_custo').value = '';
                document.querySelector('#quantidade_alerta').value = '';
                document.querySelector('#status_produto').value = '';
                document.querySelector('#tipo_produto').value = '';
                document.querySelector('#unidade_medida').value = '';
                document.querySelector('#data_cadastro').value = '';
                tinymce.get('editor').setContent('');
            }

            /** 
             * Função para redirecionar o usuário de volta para a página de listagem de produtos. Ela utiliza a função window.location.href para alterar a URL do navegador, direcionando o usuário para '/produtos.php' com a rota 'index'. Essa função é útil para permitir que o usuário retorne facilmente à lista de produtos após concluir uma ação no formulário de cadastro ou edição.
             */
            function voltar() {
                window.location.href = sistema.url('/produtos.php', {
                    'rota': 'index'
                });
            }

            /** 
             * Função para pesquisar os fornecedores disponíveis. Ela faz uma requisição POST para a rota 'pesquisar_clientes' no arquivo 'clientes.php', passando o código da empresa e o tipo de usuário como 'FORNECEDOR'. Ao receber a resposta, a função itera sobre a lista de fornecedores retornada e adiciona cada um como uma opção em um elemento select com o id 'fornecedor'. Essa função é chamada quando a página é carregada para garantir que a lista de fornecedores esteja atualizada e disponível para seleção no formulário de cadastro de produtos.
             */
            async function pesquisar_fornecedores() {
                return new Promise((resolve, reject) => {
                    sistema.request.post('/clientes.php', {
                        'rota': 'pesquisar_clientes',
                        'empresa': CODIGO_EMPRESA,
                        'tipo_usuario': 'FORNECEDOR'
                    }, function (retorno) {
                        let fornecedores = retorno.dados;
                        let select_fornecedores = document.querySelector('#fornecedor');

                        sistema.each(fornecedores, function (index, fornecedor) {
                            select_fornecedores.appendChild(sistema.gerar_option(fornecedor.codigo_usuario, fornecedor.nome_usuario));
                        });

                        resolve();
                    });
                });
            }

            function pesquisar_produto() {
                sistema.request.post('/produtos.php', {
                    'rota': 'pesquisar_produto',
                    'codigo_produto': CODIGO_PRODUTO
                }, function (retorno) {
                    let produto = retorno.dados;
                    let tipo = 1;
                    let status = 1;

                    if (produto.tipo_produto == false) {
                        tipo = 0;
                    }

                    if (produto.hasOwnProperty('sku_produto') == true) {
                        document.querySelector('#sku_produto').value = produto.sku_produto;
                    }

                    if (produto.status == false) {
                        status = 0;
                    }

                    document.querySelector('#nome_produto').value = produto.nome_produto;
                    document.querySelector('#valor_venda').value = produto.valor_venda;
                    document.querySelector('#valor_custo').value = produto.valor_custo;
                    document.querySelector('#quantidade_alerta').value = produto.quantidade_alerta;
                    document.querySelector('#data_cadastro').value = sistema.retornar_data(produto.data_cadastro, false, 'us');
                    tinymce.get('editor').setContent(produto.descricao);
                    document.querySelector('#codigo_barras').value = produto.codigo_barras;

                    let tipo_produto = $('#tipo_produto');
                    tipo_produto.val(String(tipo)).trigger('change');

                    let unidade_medida = $('#unidade_medida');
                    unidade_medida.val(String(produto.unidade_medida)).trigger('change');

                    let status_produto = $('#status_produto');
                    status_produto.val(String(status)).trigger('change');

                    let fornecedor = $('#fornecedor');
                    fornecedor.val(String(produto.codigo_usuario)).trigger('change');
                });
            }

            /** 
             * Função responsável por gerar um código de barras com o próximo número de produto disponívels
            */
            function gerar_codigo_barras() {
                let cnpj = CNPJ_EMPRESA.replace(/\D/g, '');
                let numero = QUANTIDADE_PRODUTOS + 1;
                let digitosCnpj;
                let digitosSequencia;

                if (numero <= 9999) {
                    digitosCnpj = 8;
                    digitosSequencia = 4;

                } else if (numero <= 99999) {
                    digitosCnpj = 7;
                    digitosSequencia = 5;

                } else if (numero <= 999999) {
                    digitosCnpj = 6;
                    digitosSequencia = 6;

                }

                let comeco_cnpj = cnpj.substring(0, digitosCnpj);
                let sequencia = String(numero).padStart(digitosSequencia, '0');
                let codigo_barras = comeco_cnpj + sequencia;

                sistema.request.post('/produtos.php', { 'rota': 'validar_codigo_barras', 'codigo_barras': codigo_barras }, function (retorno) {
                    document.querySelector('#codigo_barras').value = retorno.codigo_barras;
                }, false);
            }
        </script>
        <div class="page-wrapper">
            <div class="content">
                <div class="row">
                    <div class="col-xl-12">
                        <div class="card">
                            <div class="card-header justify-content-between">
                                <div class="card-title">Cadastro de Produtos</div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-3 text-center">
                                        <label class="text">SKU</label>
                                        <input type="text" class="form-control" id="sku_produto" placeholder="SKU PRODUTO">
                                    </div>
                                    <div class="col-4 text-center">
                                        <label class="text">Nome do produto</label>
                                        <input type="text" class="form-control text-uppercase" placeholder="Nome do Produto"
                                            id="nome_produto">
                                    </div>
                                    <div class="col-3 text-center">
                                        <label class="text">Fornecedor</label>
                                        <select class="form-control select2" id="fornecedor">
                                            <option value="">Selecione uma opção</option>
                                        </select>
                                    </div>
                                    <div class="col-2 text-center">
                                        <div class="mb-3">
                                            <label class="text">Código de Barras</label>
                                            <div class="position-relative">
                                                <input type="text" class="form-control" id="codigo_barras">
                                                <button type="button"
                                                    class="btn btn-sm btn-dark position-absolute end-0 top-0 bottom-0 mx-2 my-1 d-inline-flex align-items-center"
                                                    onclick="gerar_codigo_barras();">Gerar</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <br />
                                <div class="row">
                                    <div class="col-3 text-center">
                                        <label class="text">Unidade de Medida</label>
                                        <select class="form-control select2" id="unidade_medida">
                                            <option value="">Selecione uma opção</option>
                                            <option value="UN">UNIDADE</option>
                                            <option value="KG">QUILOGRAMA</option>
                                            <option value="L">LITRO</option>
                                        </select>
                                    </div>
                                    <div class="col-3 text-center">
                                        <label class="text">Status</label>
                                        <select class="form-control select2" id="status_produto">
                                            <option value="">Selecione uma opção</option>
                                            <option value="1">ATIVO</option>
                                            <option value="0">INATIVO</option>
                                        </select>
                                    </div>
                                    <div class="col-3 text-center">
                                        <label class="text">Tipo</label>
                                        <select class="form-control select2" id="tipo_produto">
                                            <option value="">Selecione uma opção</option>
                                            <option value="1">PRODUTO</option>
                                            <option value="0">SERVIÇO</option>
                                        </select>
                                    </div>
                                    <div class="col-3 text-center">
                                        <label class="text">Data Cadastro</label>
                                        <input type="date" class="form-control" id="data_cadastro"
                                            value="<?php echo $data_hoje; ?>">
                                    </div>
                                </div>
                                <br />
                                <div class="row">
                                    <div class="col-2 text-center">
                                        <label class="text">Valor de Venda</label>
                                        <input type="text" class="form-control" placeholder="Valor de Venda"
                                            id="valor_venda" sistema-mask="moeda">
                                    </div>
                                    <div class="col-2 text-center">
                                        <label class="text">Valor de Custo</label>
                                        <input type="text" class="form-control" placeholder="Valor de Custo"
                                            id="valor_custo" sistema-mask="moeda">
                                    </div>
                                    <div class="col-2 text-center">
                                        <label class="text">Quantidade Alerta</label>
                                        <input type="text" class="form-control" placeholder="Quantidade Alerta"
                                            id="quantidade_alerta" sistema-mask="codigo">
                                    </div>
                                </div>
                                <br />
                                <div class="row">
                                    <div class="col-12 text-center">
                                        <div class="mb-3">
                                            <label class="text">Descrição do Produto</label>
                                            <textarea id="editor"></textarea>
                                        </div>
                                    </div>
                                </div>
                                <?php
                                include_once 'includes/botao_cadastro.php';
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <script>
                tinymce.init({
                    selector: '#editor',
                    plugins: [
                        'advlist', 'autolink', 'link', 'image', 'lists', 'charmap', 'preview', 'anchor', 'pagebreak',
                        'searchreplace', 'wordcount', 'visualblocks', 'visualchars', 'code', 'fullscreen', 'insertdatetime',
                        'media', 'table', 'emoticons', 'help'
                    ],
                    toolbar: 'undo redo | styles | bold italic | alignleft aligncenter alignright alignjustify | ' +
                        'bullist numlist outdent indent | link image | print preview media fullscreen | ' +
                        'forecolor backcolor emoticons | help',
                    menu: {
                        favs: { title: 'My Favorites', items: 'code visualaid | searchreplace | emoticons' }
                    },
                    menubar: 'favs file edit view insert format tools table help',
                    content_css: 'css/content.css'
                });

                window.onload = async () => {
                    await pesquisar_fornecedores();

                    if (CODIGO_PRODUTO != 0) {
                        pesquisar_produto();
                    }
                }
            </script>
            <?php
            include_once 'includes/footer.php';
});

/** 
 * Rota responsável por exibir a página de cadastro de imagens do produto. Ela inclui o arquivo de cabeçalho, define a data atual e renderiza o conteúdo HTML da página, que inclui um formulário para cadastro ou edição de imagens do produto. A página também contém scripts JavaScript para lidar com as interações do usuário, como salvar os dados da imagem, limpar o formulário e redirecionar para a página de listagem de produtos.
 */
router_add('cadastrar_imagem_produto', function () {
    $menu = (string) 'PRODUTOS';
    $submenu = (string) 'LISTAR_PRODUTOS';
    include_once 'includes/head.php';

    $codigo_produto = (int) (isset($_GET['codigo_produto']) ? (int) intval($_GET['codigo_produto'], 10):0);
    $objeto_produto = new Produtos();

    $produto = (array) $objeto_produto->pesquisar((array) ['filtro' => (array) ['where' => (array) [(array) ['codigo_produto', '==', $codigo_produto]]]]);

    var_dump($produto);

    include_once 'includes/footer.php';
});
?>
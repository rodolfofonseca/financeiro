<?php
session_start();

if (!isset($_SESSION['codigo_usuario'])) {
	header("Location: index.php");
	exit;
}

require_once 'modelos/Notificacao.php';

date_default_timezone_set('America/Sao_Paulo');
$data = new DateTime();

$meses = [
	1 => 'Janeiro',
	2 => 'Fevereiro',
	3 => 'Março',
	4 => 'Abril',
	5 => 'Maio',
	6 => 'Junho',
	7 => 'Julho',
	8 => 'Agosto',
	9 => 'Setembro',
	10 => 'Outubro',
	11 => 'Novembro',
	12 => 'Dezembro'
];

define('DATA_HOJE', $data->format('Y-m-d'));
define('DATA_INICIO', $data->format('Y-m-01'));
define('DATA_FINAL', $data->format('Y-m-t'));
define('HORA', intval($data->format('H'), 10));
define('MES_NOME', $meses[date('n')]);
define('EMPRESA', $_SESSION['codigo_empresa']);
define('AVATAR', $_SESSION['avatar']);
define('CODIGO_USUARIO', $_SESSION['codigo_usuario']);

$meses_calculo = (int) intval(date('n'), 10);
$mes_mais_1 = (int) intval(($meses_calculo + 1), 10);
$mes_menos_1 = (int) intval(($meses_calculo - 1), 10);

$mes_verdade_proximo = (int) 1;
$mes_verdade_anterior = (int) 1;

if($mes_menos_1 == 0){
	$mes_verdade_anterior = 1;
}else{
	$mes_verdade_anterior = $mes_menos_1;
}

if($mes_mais_1 == 13){
	$mes_verdade_proximo = 1;
}else{
	$mes_verdade_proximo = $mes_mais_1;
}

define('MES_NOME_ANTERIOR', $meses[$mes_verdade_anterior]);
define('MES_NOME_PROXIMO_MES',$meses[$mes_verdade_proximo]);

if (array_key_exists('codigo_usuario', $_SESSION) == true) {
	if ($_SESSION['codigo_usuario'] == '') {
		header("Location: index.php");
		exit;
	}
}

$login_usuario = (string) $_SESSION['login_usuario'];
$codigo_usuario = (string) $_SESSION['codigo_usuario'];
$codigo_empresa = (string) $_SESSION['codigo_empresa'];
$tipo_usuario = (string) $_SESSION['tipo_usuario'];
$versao_sistema = (string) $_SESSION['versao_sistema'];
$anexa_documentos = (bool) $_SESSION['anexa_documentos'];

$objeto_notificacao = new Notificacao();
$quantidade_notificacao = (array) $objeto_notificacao->quantidade_notificacao(intval(CODIGO_USUARIO, 10))[0];
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<title>Controle Financeiro</title>
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<meta name="description" content="Sistema de Gerenciamento de micro e pequena empresa.">
	<meta name="keywords" content="admin, dashboard">
	<meta name="author" content="Rdolfo Fonseca">
	<link rel="shortcut icon" type="image/x-icon" href="imagens/imagens_sistema/icone_sistema.ico">
	<link rel="stylesheet" href="css/bootstrap.min.css">
	<link rel="stylesheet" href="css/daterangepicker.css">
	<link rel="stylesheet" href="css/all.min.css">
	<link rel="stylesheet" href="css/simplebar.min.css">
	<link rel="stylesheet" href="css/select2.min.css">
	<link rel="stylesheet" href="css/style.css">
	<link rel="stylesheet" href="css/c3.min.css">
	<link rel="stylesheet" href="css/alerta_css.css?v=<?php echo filemtime('css/alerta_css.css'); ?>">
	<script src="js/sistema.js?v=<?php echo filemtime('js/sistema.js'); ?>"></script>
	<script src="js/userJs.js?v=<?php echo filemtime('js/userJs.js'); ?>"></script>
	<link rel="stylesheet" href="css/estilo.css?v=<?php echo filemtime('css/estilo.css'); ?>">
	<link rel="stylesheet" href="css/all.min.css">
</head>

<body class="d-flex flex-column min-vh-100">
	<div id="drag-fixed" class="hidden">
		<div id="basic-slider" class="hidden"></div>
		<div id="range-slider" class="hidden"></div>
		<div class="loader-modal" id="loader">
			<div class="spinner-grow text-light m-2" role="status">
				<span class="visually-hidden">Carregando...</span>
			</div>
		</div>
		<div class="main-wrapper">
			<div class="header">
				<div class="main-header">
					<!-- <div class="header-left">
						<a href="dashboard.php" class="logo">
							<img src="imagens/imagens_sistema/logo_sem_nome_250.png" alt="Logo">
						</a>
					</div> -->
					<a id="mobile_btn" class="mobile_btn" href="#sidebar">
						<span class="bar-icon">
							<span></span>
							<span></span>
							<span></span>
						</span>
					</a>
					<div class="header-user">
						<div class="nav user-menu nav-list">
							<div class="me-auto d-flex align-items-center" id="header-search">
							</div>
							<div class="d-flex align-items-center">
								<!-- <div class="input-icon-end position-relative me-2">
									<input type="text" class="form-control" placeholder="Pesquisar">
									<span class="input-icon-addon">
										<i class="isax isax-search-normal"></i>
									</span>
								</div> -->
								<?php
								if (empty($quantidade_notificacao) == false) {
									if ($quantidade_notificacao['quantidade'] >= 1) {
										?>
										<div class="notification_item me-2">
											<a href="#" class="btn btn-menubar position-relative" id="notification_popup"
												data-bs-toggle="dropdown" data-bs-auto-close="true">

												<img src="imagens/icones/sino.png">
												<br />

												<span
													class="notification-count"><?php echo $quantidade_notificacao['quantidade']; ?></span>
											</a>
											<div class="dropdown-menu p-0 dropdown-menu-end dropdown-menu-lg"
												style="min-height: 300px;">
												<div class="p-2 border-bottom">
													<div class="row align-items-center">
														<div class="col">
															<h6 class="m-0 fs-16 fw-semibold"> Notificações</h6>
														</div>
														<div class="col-auto">
															<div class="dropdown">
																<a href="#" class="dropdown-toggle drop-arrow-none link-dark"
																	data-bs-toggle="dropdown" data-bs-offset="0,15"
																	aria-expanded="false">
																	<img src="imagens/icones/engrenagem.png">
																</a>
																<div class="dropdown-menu dropdown-menu-end">
																	<a href="javascript:void(0);" class="dropdown-item"><i
																			class="ti ti-bell-check me-1"></i>Marcar todas
																		como
																		lidas</a>
																	<a href="javascript:void(0);" class="dropdown-item"><i
																			class="ti ti-trash me-1"></i>Deletar todas</a>
																</div>
															</div>
														</div>
													</div>
												</div>
												<div class="notification-body position-relative z-2 rounded-0" data-simplebar>
													<?php
													$filtro_notificacao = (array) ['filtro' => (array) ['where' => (array) [(array) ['codigo_usuario', '==', (int) intval(CODIGO_USUARIO, 10)], (array) ['status_notificacao', '==', (bool) false]]], 'ordenacao' => (array) [(array) ['data_notificacao', 'ASC']], 'limite' => (int) 5];
													$notificacoes = (array) $objeto_notificacao->pesquisar_todos($filtro_notificacao);

													if (empty($notificacoes) == false) {
														$contador = (int) 1;
														foreach ($notificacoes as $notificacao) {
															?>
															<div class="dropdown-item notification-item py-2 text-wrap border-bottom"
																id="notification_<?php echo $contador; ?>" onclick="abrirNotificacao('<?php echo $contador; ?>', '<?php echo htmlspecialchars(addslashes($login_usuario)); ?>', '<?php echo htmlspecialchars(addslashes($notificacao['descricao_longa'])); ?>', '<?php echo convert_date($notificacao['data_notificacao']); ?>');">

																<div class="d-flex">
																	<div class="me-2 position-relative flex-shrink-0">
																		<img src="<?php echo AVATAR; ?>"
																			class="avatar-md rounded-circle" alt="User Img">
																	</div>

																	<div class="flex-grow-1">
																		<p class="mb-0 fw-semibold text-dark">
																			<?php echo $login_usuario; ?>
																		</p>

																		<p class="mb-1 text-wrap fs-14">
																			<?php echo $notificacao['descricao_curta']; ?>
																		</p>

																		<div class="d-flex justify-content-between align-items-center">
																			<span class="fs-12">
																				<i class="isax isax-clock me-1"></i>
																				<?php echo convert_date($notificacao['data_notificacao']); ?>
																			</span>
																		</div>
																	</div>
																</div>
															</div>
															<?php
															$contador++;
														}
													}
													?>
												</div>
												<div class="p-2 rounded-bottom border-top text-center">
													<a href="error-404.php" class="text-center fw-medium fs-14 mb-0">
														Visualizar todas
													</a>
												</div>
											</div>
										</div>

										<?php
									}
								}
								?>
								<div class="dropdown profile-dropdown">
									<a href="javascript:void(0);" class="dropdown-toggle d-flex align-items-center"
										data-bs-toggle="dropdown" data-bs-auto-close="true">
										<span class="avatar online">
											<img src="<?php echo AVATAR; ?>" alt="Img" class="img-fluid rounded-circle">
										</span>
									</a>
									<div class="dropdown-menu dropdown-menu-end p-2">
										<div class="d-flex align-items-center bg-light rounded-1 p-2 mb-2">
											<span class="avatar avatar-lg me-2">
												<img src="<?php echo AVATAR; ?>" alt="img" class="rounded-circle">
											</span>
											<div>
												<h6 class="fs-14 fw-medium mb-1"><?php echo $login_usuario; ?></h6>
												<p class="fs-13"><?php echo $tipo_usuario; ?></p>
											</div>
										</div>
										<a class="dropdown-item d-flex align-items-center" href="usuarios.php">
											<i class="isax isax-profile-circle me-2"></i>Configurações Usuário
										</a>
										<?php
										if (trim($tipo_usuario) == 'Administrador') {
											echo "<a class='dropdown-item d-flex align-items-center' href='sistema.php'>";
											echo "<i class='isax isax-document-text me-2'></i>Configurações Sistema";
											echo "</a>";
											echo "<a class='dropdown-item d-flex align-items-center' href='error-404.php'>";
											echo "Relatórios";
											echo "</a>";
										}
										?>
										<div
											class="form-check form-switch form-check-reverse d-flex align-items-center justify-content-between dropdown-item mb-0">
											<label class="form-check-label" for="notify"><i
													class="isax isax-notification me-2"></i>Notificações</label>
											<input class="form-check-input" type="checkbox" role="switch" id="notify">
										</div>
										<hr class="dropdown-divider my-2">
										<a class="dropdown-item logout d-flex align-items-center" href="index.php">
											<i class="isax isax-logout me-2"></i>Sair
										</a>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
			<div class="two-col-sidebar" id="two-col-sidebar">
				<div class="sidebar" id="sidebar-two">
					<div class="sidebar-inner" data-simplebar>
						<div id="sidebar-menu" class="sidebar-menu">
							<ul>
								<li class="menu-title"><a href="dashboard.php"><span>Dashboard</span></a></li>
								<li>
									<ul>
										<li class="submenu">
											<a href="javascript:void(0);" <?php echo ($menu == 'MOVIMENTACAO' ? "class='active subdrop'" : ""); ?>>
												<span>Movimentações</span>
												<span class="menu-arrow"></span>
											</a>
											<ul>
												<li><a href="movimentacao.php" <?php echo ($menu == 'MOVIMENTACAO' ? "class='active subdrop'" : ""); ?>>Movimentações</a></li>
											</ul>
										</li>
										<li class="submenu">
											<a href="javascript:void(0);" <?php echo ($menu == 'CADASTROS' ? "class='active subdrop'" : ""); ?>>
												<span>Cadastros</span>
												<span class="menu-arrow"></span>
											</a>
											<ul>
												<li><a href="contas.php">Contas Bancárias</a></li>
												<li><a href="clientes.php" <?php echo ($submenu == 'LISTAR_CLIENTES' ? "class='active subdrop'" : ''); ?>>Clientes/Fornecedores</a>
												</li>
												<li><a href="nota_fiscal.php">Notas Fiscais</a></li>
												<?php
												if (trim($_SESSION['tipo_usuario']) == 'Administrador') {
													echo "<li><a href='contas_pagar_receber.php?rota=contas_fornecedores_pesquisa'>Vincular Fornecedores/Contas Pagar</a></li>";
												}
												?>
											</ul>
										</li>
										<li class="submenu">
											<a href="javascript:void(0);" <?php echo ($menu == 'CONTAS_PAGAR_RECEBER' ? "class='active subdrop'" : ""); ?>>
												<span>Contas</span>
												<span class="menu-arrow"></span>
											</a>
											<ul>
												<li><a href="contas_pagar_receber.php?rota=cadastro_contas" <?php echo ($submenu == 'CADASTRAR_CONTAS_PAGAR_RECEBER' ? "class='active subdrop'" : ""); ?>>Cadastrar Conta</a></li>
												<li><a href="contas_pagar_receber.php" <?php echo ($submenu == 'LISTAR_CONTAS_PAGAR_RECEBER' ? "class='active subdrop'" : ""); ?>>Listar Contas</a></li>
											</ul>
										</li>
										<li class="submenu">
											<a href="javascript:void(0);" <?php echo ($menu == 'CARTAO_CREDITO' ? "class='active subdrop'" : "") ?>>
												<span>Cartão de Crédito</span>
												<span class="menu-arrow"></span>
											</a>
											<ul>
												<li><a href="cartao_credito.php" <?php echo ($submenu == 'LISTAR_CARTAO_CREDITO' ? "class='active subdrop'" : ""); ?>>Listar Cartão Crédito</a></li>
											</ul>
										</li>
										<?php
										if (trim($_SESSION['tipo_usuario']) == 'Administrador' && $_SESSION['pedidos'] == true) {
											?>
											<li class="submenu">
												<a href="javascript:void(0);" <?php echo ($menu == 'PRODUTOS' ? "class='active subdrop'" : ""); ?>>
													<span>Produtos</span>
													<span class="menu-arrow"></span>
												</a>
												<ul>
													<li><a href="produtos.php" <?php echo ($submenu == 'LISTAR_PRODUTOS' ? "class='active subdrop'" : ""); ?>>Produtos</a></li>
												</ul>
											</li>
											<li class="submenu">
												<a href="javascript:void(0);" <?php echo ($menu == 'PEDIDOS' ? "class='active subdrop'" : ''); ?>>
													<span>Pedidos</span>
													<span class="menu-arrow"></span>
												</a>
												<ul>
													<li><a href="pedidos.php?rota=entrada" <?php echo ($submenu == 'LISTA_PEDIDOS_ENTRADA' ? "class='active subdrop'" : ''); ?>>Pedidos Entrada</a></li>
													<li><a href="pedidos.php?rota=saida" <?php echo ($submenu == 'LISTAR_PEDIDOS_SAIDA' ? "class='active subdrop'" : ''); ?>>Pedidos Saída</a></li>
												</ul>
											</li>
											<?php
										}
										if (trim($_SESSION['tipo_usuario']) == 'Administrador') {
											?>
											<li class="submenu">
												<a href="javascript:void(0);" <?php echo ($menu == 'EXTRATOS' ? "class='active subdrop'" : ""); ?>>
													<span>Extratos</span>
													<span class="menu-arrow"></span>
												</a>
												<ul>
													<li><a href="extrato.php">Extrato</a></li>
													<li><a href="item_extrato.php">Itens Extratos</a></li>
												</ul>
											</li>
											<li class="submenu">
												<a href="javascript:void(0);" <?php echo ($menu == 'FECHAMENTO_CONTABIL' ? "class='active subdrop'" : ""); ?>>
													<span>Contabilidade</span>
													<span class="menu-arrow"></span>
												</a>
												<ul>
													<li><a href="fechamento_contabil_geral.php">Fechamento Contábil
															Geral</a></li>
												</ul>
											</li>
											<?php
										}
										?>
									</ul>
								</li>
							</ul>
						</div>
					</div>
				</div>
			</div>
		</div>
<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

require_once '../classes/bancoDeDados.php';
require_once 'Usuario.php';
require_once 'ContasPagarReceber.php';
require_once 'Sistema.php';
require_once 'ContasFornecedores.php';

$objeto_usuario = new Usuario();
$objeto_conta_pagar_receber = new ContasPagarReceber();
$objeto_sistema = new Sistema();
$objeto_conta_fornecedor = new ContasFornecedores();

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

date_default_timezone_set('America/Sao_Paulo');
$data = new DateTime();
$hoje = (string) $data->format('Y-m-d');
$hoje_mostra_usuario = (string) $data->format('d/m/Y');

$usuarios = (array) $objeto_usuario->pesquisar_todos(['filtro' => (array) ['where' => (array) [(array) ['tipo_usuario', '==', (string) 'Administrador']]], 'ordenacao' => [(array) ['codigo_usuario', 'ASC']]]);

if (empty($usuarios) == false) {
    foreach ($usuarios as $usuario) {

        $sistema = (array) $objeto_sistema->pesquisar((array) ['filtro' => (array) ['where' => (array) [(array) ['codigo_empresa', '==', (int) intval($usuario['codigo_empresa'])]]]]);

        $tabela_conta_vencendo_hoje = (string) "";
        $tabela_conta_vencendo_outro_dia = (string) "";
        $cabecalho_email = (string) "";
        $rodape_email = (string) "</td></tr><tr><td style='padding:25px 30px 35px;'><p style='color:#64748b;font-size:13px;line-height:1.7;margin:0;'>Este é um aviso automático do seu Gerenciador Financeiro. Acesse o sistema para consultar os detalhes e realizar as operações necessárias.</p></td></tr><tr><td align='center' style='background:#102d49;padding:25px 20px;'><div style='color:#ffffff;font-size:14px;font-weight:bold;'>GERENCIADOR FINANCEIRO</div><div style='color:#d9b36c;font-size:11px;margin-top:8px;'>Organização e controle para sua empresa.</div><div style='border-top:1px solid #456078;margin:15px auto 0;padding-top:12px;color:#cbd5e1;font-size:11px;'>Versão " . $sistema['versao_sistema'] . "</div></td></tr></table></td></tr></table></body></html>";

        $total_conta_vencendo_hoje = (int) 0;
        $total_conta_vencendo_outro_dia = (int) 0;

        $contas_vencendo_hoje = (array) $objeto_conta_pagar_receber->pesquisar_todos(['filtro' => (array) ['where' => (array) [(array) ['data_vencimento', '>=', (string) $hoje . ' 00:00:00'], (array) ['data_vencimento', '<=', $hoje . ' 23:59:59'], (array) ['status_conta', '==', (string) 'VENCIDA'], (array) ['codigo_empresa', '==', (int) intval($usuario['codigo_empresa'], 10)]]], 'ordenacao' => (array) [(array) ['codigo_conta_pagar_receber', 'ASC']]]);
        
        $contas_vencidas_outros_dias = (array) $objeto_conta_pagar_receber->pesquisar_todos(['filtro' => (array) ['where' => (array) [(array) ['data_vencimento', '<=', (string) $hoje . ' 00:00:00'], (array) ['status_conta', '==', (string) 'VENCIDA'], (array) ['codigo_empresa', '==', (int) intval($usuario['codigo_empresa'], 10)]]], 'ordenacao' => (array) [(array) ['data_vencimento', 'ASC']]]);

        if (empty($contas_vencendo_hoje) == false) {
            $tabela_conta_vencendo_hoje = (string) "<table width='100%' cellpadding='0' cellspacing='0' border='0' style='border-collapse:collapse;font-size:12px;'><thead><tr style='background:#183653;color:#ffffff;'><th align='left' style='padding:13px 8px;'>Cliente/Fornecedor</th><th align='left' style='padding:13px 8px;'>Conta</th><th align='right' style='padding:13px 8px;'>Valor</th><th align='center' style='padding:13px 8px;'>Tipo</th></tr></thead><tbody>";

            $contador = (int) 0;
            $total_conta_pagar = (float) 0;
            $total_conta_receber = (float) 0;

            foreach ($contas_vencendo_hoje as $contas_vencendo) {
                $fornecedor = (array) $objeto_usuario->pesquisar((array) ['filtro' => (array) ['where' => (array) [(array) ['codigo_usuario', '==', (int) intval($contas_vencendo['codigo_usuario'], 10)]]]]);

                $conta_fornecedor = (array) $objeto_conta_fornecedor->pesquisar((array) ['filtro' => (array) ['where' => (array) [(array) ['codigo_conta_fornecedor', '==', (int) intval($contas_vencendo['codigo_conta_fornecedor'], 10)]]]]);

                $fundo_tr = (string) "style='background:#f8fafc;'";
                $tipo_conta = (string) "";
                $nome_cliente_fornecedor = (string) "<td style='padding:13px 8px;border-bottom:1px solid #e2e8f0;color:#334155;'>" . $fornecedor['nome_usuario'] . "</td>";
                $nome_conta = (string) "<td style='padding:13px 8px;border-bottom:1px solid #e2e8f0;color:#334155;'>" . $conta_fornecedor['nome_conta'] . "</td>";
                $valor_conta = (string) "<td align='right' style='padding:13px 8px;border-bottom:1px solid #e2e8f0;font-weight:bold;color:#183653;white-space:nowrap;'>R$ " . number_format($contas_vencendo['valor_conta'], 2, ',', '') . "</td>";

                if ($contador % 2 == 0) {
                    $fundo_tr = (string) "style='background:#ffffff;'";
                }

                if ($contas_vencendo['tipo_conta'] == false) {
                    $tipo_conta = (string) "<td align='center' style='padding:13px 8px;border-bottom:1px solid #e2e8f0;'><span style='background:#fee2e2;color:#b91c1c;padding:5px 7px;border-radius:4px;font-size:10px;font-weight:bold;'>A PAGAR</span></td>";
                    $total_conta_pagar = (float) arredondar($total_conta_pagar, '+', $contas_vencendo['valor_conta']);
                } else {
                    $tipo_conta = (string) "<td align='center' style='padding:13px 8px;border-bottom:1px solid #e2e8f0;'><span style='background:#dcfce7;color:#15803d;padding:5px 7px;border-radius:4px;font-size:10px;font-weight:bold;'>A RECEBER</span></td>";
                    $total_conta_receber = (float) arredondar($total_conta_receber, '+', $contas_vencendo['valor_conta']);
                }

                $tr = "<tr " . $fundo_tr . ">" . $nome_cliente_fornecedor . $nome_conta . $valor_conta . $tipo_conta . "</tr>";

                $tabela_conta_vencendo_hoje .= $tr;

                $contador++;
                $total_conta_vencendo_hoje++;
            }

            $tabela_conta_vencendo_hoje .= "</tbody></table></td></tr><tr><td style='padding:20px 30px 10px;'><table width='100%' cellpadding='0' cellspacing='0' border='0' style='background:#f8fafc;border-radius:6px;'><tr><td width='50%' align='center' style='padding:17px 8px;border-right:1px solid #e2e8f0;'><div style='color:#64748b;font-size:11px;'>TOTAL A PAGAR</div><div style='color:#b91c1c;font-size:19px;font-weight:bold;margin-top:6px;'>R$ " . number_format($total_conta_pagar, 2, ',', '') . "</div></td><td width='50%' align='center' style='padding:17px 8px;'><div style='color:#64748b;font-size:11px;'>TOTAL A RECEBER</div><div style='color:#15803d;font-size:19px;font-weight:bold;margin-top:6px;'>R$ " . number_format($total_conta_receber, 2, ',', '') . "</div></td></tr></table></td></tr><tr><td style='padding:25px 30px 10px;'>";
        }

        if (empty($contas_vencidas_outros_dias) == false) {
            $tabela_conta_vencendo_outro_dia = (string) "<table width='100%' cellpadding='0' cellspacing='0' border='0' style='background:#fef2f2;border-radius:6px;'><tr><td style='padding:18px 15px 10px;'>    
            <div style='color:#b91c1c;font-size:17px;font-weight:bold;'>⚠ CONTAS VENCIDAS</div><div style='color:#991b1b;font-size:12px;margin-top:7px;'>Atenção! Existem contas pendentes de períodos anteriores.</div></td></tr></table><table width='100%' cellpadding='0' cellspacing='0' border='0' style='border-collapse:collapse;font-size:12px;'><thead><tr style='background:#183653;color:#ffffff;'><th align='left' style='padding:13px 8px;'>Fornecedor</th><th align='left' style='padding:13px 8px;'>Nome da conta</th><th align='right' style='padding:13px 8px;'>Valor</th><th align='center' style='padding:13px 8px;'>Vencimento</th><th align='center' style='padding:13px 8px;'>Tipo</th></tr></thead><tbody>";

            $contador = (int) 0;
            $total_conta_vencida_outro_dia_pagar = (float) 0;
            $total_conta_vencida_outro_dia_receber = (float) 0;

            foreach ($contas_vencidas_outros_dias as $contas_vencendo) {
                $fornecedor = (array) $objeto_usuario->pesquisar((array) ['filtro' => (array) ['where' => (array) [(array) ['codigo_usuario', '==', (int) intval($contas_vencendo['codigo_usuario'], 10)]]]]);
                $conta_fornecedor = (array) $objeto_conta_fornecedor->pesquisar((array) ['filtro' => (array) ['where' => (array) [(array) ['codigo_conta_fornecedor', '==', (int) intval($contas_vencendo['codigo_conta_fornecedor'], 10)]]]]);

                $fundo_tr = (string) "style='background:#f8fafc;'";
                $tipo_conta = (string) "";
                $nome_cliente_fornecedor = (string) "<td style='padding:13px 8px;border-bottom:1px solid #e2e8f0;color:#334155;'>" . $fornecedor['nome_usuario'] . "</td>";
                $nome_conta = (string) "<td style='padding:13px 8px;border-bottom:1px solid #e2e8f0;color:#334155;'>" . $conta_fornecedor['nome_conta'] . "</td>";
                $valor_conta = (string) "<td align='right' style='padding:13px 8px;border-bottom:1px solid #e2e8f0;font-weight:bold;color:#183653;white-space:nowrap;'>R$ " . number_format($contas_vencendo['valor_conta'], 2, ',', '') . "</td>";
                $vencimento = (string) "<td align='center' style='padding:13px 8px;border-bottom:1px solid #e2e8f0;color:#b91c1c;white-space:nowrap;'><strong>" . convert_date($contas_vencendo['data_vencimento']) . "</strong></td>";

                if ($contador % 2 == 0) {
                    $fundo_tr = (string) "style='background:#ffffff;'";
                }

                if ($contas_vencendo['tipo_conta'] == false) {
                    $tipo_conta = (string) "<td align='center' style='padding:13px 8px;border-bottom:1px solid #e2e8f0;'><span style='background:#fee2e2;color:#b91c1c;padding:5px 7px;border-radius:4px;font-size:10px;font-weight:bold;'>A PAGAR</span></td>";
                    $total_conta_vencida_outro_dia_pagar = (float) arredondar($total_conta_vencida_outro_dia_pagar, '+', $contas_vencendo['valor_conta']);
                } else {
                    $tipo_conta = (string) "<td align='center' style='padding:13px 8px;border-bottom:1px solid #e2e8f0;'><span style='background:#dcfce7;color:#15803d;padding:5px 7px;border-radius:4px;font-size:10px;font-weight:bold;'>A RECEBER</span></td>";
                    $total_conta_vencida_outro_dia_receber = (float) arredondar($total_conta_vencida_outro_dia_receber, '+', $contas_vencendo['valor_conta']);
                }

                $tr = "<tr " . $fundo_tr . ">" . $nome_cliente_fornecedor . $nome_conta . $valor_conta . $vencimento . $tipo_conta . "</tr>";

                $tabela_conta_vencendo_outro_dia .= $tr;

                $contador++;
                $total_conta_vencendo_outro_dia++;
            }

            $tabela_conta_vencendo_outro_dia .= "</tbody></table></td></tr><tr><td style='padding:20px 30px 10px;'><table width='100%' cellpadding='0' cellspacing='0' border='0' style='background:#f8fafc;border-radius:6px;'><tr><td width='50%' align='center' style='padding:17px 8px;border-right:1px solid #e2e8f0;'><div style='color:#64748b;font-size:11px;'>TOTAL A PAGAR</div><div style='color:#b91c1c;font-size:19px;font-weight:bold;margin-top:6px;'>R$ " . number_format($total_conta_vencida_outro_dia_pagar, 2, ',', '') . "</div></td><td width='50%' align='center' style='padding:17px 8px;'><div style='color:#64748b;font-size:11px;'>TOTAL A RECEBER</div><div style='color:#15803d;font-size:19px;font-weight:bold;margin-top:6px;'>R$ " . number_format($total_conta_vencida_outro_dia_receber, 2, ',', '') . "</div></td></tr></table></td></tr><tr><td style='padding:25px 30px 10px;'>";
        }

        $conta_vencimento_outro_periodo_texto = (string) "";

        if ($total_conta_vencendo_outro_dia != 0) {
            $conta_vencimento_outro_periodo_texto .= " E " . $total_conta_vencendo_outro_dia . " com vencimento em outros períodos.";
        }

        $cabecalho_email = (string) "<!DOCTYPE html><html lang='pt-BR'><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1.0'><title>Contas vencendo hoje</title></head><body style='margin:0;padding:0;background-color:#f1f5f9;font-family:Arial,Helvetica,sans-serif;'><table width='100%' cellpadding='0' cellspacing='0' border='0' style='background-color:#f1f5f9;padding:25px 10px;'><tr><td align='center'><table width='650' cellpadding='0' cellspacing='0' border='0' style='max-width:650px;width:100%;background:#ffffff;border-radius:10px;overflow:hidden;'><tr><td align='center' style='background:#102d49;padding:25px 20px;'><div style='color:#ffffff;font-size:21px;font-weight:bold;letter-spacing:1px;'>GERENCIADOR FINANCEIRO</div><div style='color:#d9b36c;font-size:11px;margin-top:7px;letter-spacing:2px;'>CONTROLE FINANCEIRO INTELIGENTE</div></td></tr><tr><td style='padding:35px 30px 15px;'><h1 style='color:#183653;font-size:23px;margin:0 0 18px;'>Olá, " . $usuario['login_usuario'] . "!</h1><p style='color:#64748b;font-size:14px;line-height:1.7;margin:0;'>Identificamos que você possui contas com vencimento para hoje em seu sistema financeiro. Confira abaixo os detalhes e não deixe nenhum compromisso passar despercebido.</p></td></tr><tr><td style='padding:15px 30px;'><table width='100%' cellpadding='0' cellspacing='0' style='background:#fff8e9;border-left:4px solid #c89543;border-radius:5px;'><tr><td style='padding:18px 20px;'><div style='color:#96651e;font-size:12px;font-weight:bold;'>ATENÇÃO: VENCIMENTOS DE HOJE</div><div style='color:#183653;font-size:25px;font-weight:bold;margin-top:8px;'>" . $hoje_mostra_usuario . "</div><div style='color:#96651e;font-size:12px;margin-top:5px;'>Você possui " . $total_conta_vencendo_hoje . " contas com vencimento nesta data." . $conta_vencimento_outro_periodo_texto . "</div></td></tr></table></td></tr><tr><td style='padding:20px 30px 10px;'><h2 style='color:#183653;font-size:18px;margin:0 0 15px;'>Contas com vencimento hoje</h2>";

        if ($tabela_conta_vencendo_hoje != "" || $tabela_conta_vencendo_outro_dia != "") {
            $texto = (string) 'Você possui contas vencidas!';
            $corpo_email = (string) $cabecalho_email . $tabela_conta_vencendo_hoje . $tabela_conta_vencendo_outro_dia . $rodape_email;

            $dados = (array) ['from' => (array) ['email' => (string) $sistema['email_send'], 'name' => (string) 'GERENCIADOR FINANCEIRO'], 'to' => (array) [(array) ['email' => (string) $usuario['email_usuario'], 'name' => (string) $usuario['login_usuario']]], 'subject' => (string) $texto, 'text' => (string) $texto, 'html' => (string) $corpo_email];

            $curl = curl_init();

            curl_setopt_array($curl, array(
                CURLOPT_URL => $sistema['email_url'] . 'email',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => json_encode($dados),
                CURLOPT_HTTPHEADER => array(
                    'Authorization: Bearer ' . $sistema['email_api_key'],
                    'Content-Type: application/json'
                ),
            ));

            $response = curl_exec($curl);
        }
    }
}

$resultado_delete = model_query("DELETE FROM cron WHERE data_hora <= NOW() - INTERVAL '1 year';", []);

$resultado_insert = model_query((string) "INSERT INTO cron (nome_cron) values('ENVIA_EMAIL_CONTA_VENCIDA');", []);
?>
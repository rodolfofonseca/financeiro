<?php
require_once '../classes/bancoDeDados.php';

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

date_default_timezone_set('America/Sao_Paulo');
$data = new DateTime();
$hoje = $data->format('Y-m-d');

$query = (string) "update conta_pagar_receber set status_conta = 'VENCIDA' where status_conta = 'AGUARDANDO' and data_vencimento <= '".$hoje." 23:59:59';";

$resultado = model_query($query, []);

$resultado_delete = model_query("DELETE FROM cron WHERE data_hora <= NOW() - INTERVAL '1 year';", []);

$resultado_insert = model_query((string) "INSERT INTO cron (nome_cron) values('ALTERAR_STATUS_CONTA_PAGAR_RECEBER');", []);
?>
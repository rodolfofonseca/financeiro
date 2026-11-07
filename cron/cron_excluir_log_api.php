<?php
require_once '../classes/bancoDeDados.php';

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$resultado_delete = model_query("DELETE FROM log_api WHERE data_hora <= NOW() - INTERVAL '1 year';", []);
$resultado_insert = model_query((string) "INSERT INTO cron (nome_cron) values('EXCLUIR_LOG_API');", []);
$resultado_delete_cron = model_query("DELETE FROM cron WHERE data_hora <= NOW() - INTERVAL '1 year';", []);
?>
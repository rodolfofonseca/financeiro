<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../modelos/LogAssas.php';

header('Content-Type: application/json; charset=UTF-8');

ignore_user_abort(true);
set_time_limit(0);

$payload = file_get_contents("php://input");

if (!$payload) {
    http_response_code(400);
    exit;
}

try {
    $log = new LogAssas();

    $log->salvar_dados(['payload' => $payload]);
    $log->validar_evento();
    http_response_code(200);

    // echo json_encode(['status' => true]);

} catch (\Throwable $e) {

    error_log($e->getMessage());

    http_response_code(500);

    // echo json_encode(['status' => false]);

}
?>
<?php
/*require_once '../classes/bancoDeDados.php';

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$query = (string) "update usuario set status_usuario = false where ultimo_login <= current_date - interval '120 days';";

$resultado = model_query($query, []);

$resultado_delete = model_query("DELETE FROM cron WHERE data_hora <= NOW() - INTERVAL '1 year';", []);

$resultado_insert = model_query((string) "INSERT INTO cron (nome_cron) values('INATIVAR_USUARIO');", []);

echo json_encode(['resultado' => $resultado, 'resultado_delete' => $resultado_delete, 'resultado_insert' => $resultado_insert]);*/


require_once '../classes/bancoDeDados.php';

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

try {

    // Inativar usuários sem login há mais de 120 dias
    $query = "
        UPDATE usuario
        SET status_usuario = false
        WHERE ultimo_login <= CURRENT_DATE - INTERVAL '120 days';
    ";

    $resultado = model_query($query, []);

    // Excluir registros antigos da tabela cron
    $query_delete = "
        DELETE FROM cron
        WHERE data_hora <= NOW() - INTERVAL '1 year';
    ";

    $resultado_delete = model_query($query_delete, []);

    // Registrar execução do processo
    $query_insert = "
        INSERT INTO cron (nome_cron)
        VALUES ('INATIVAR_USUARIO');
    ";

    $resultado_insert = model_query($query_insert, []);

    echo json_encode([
        'sucesso' => true,
        'resultado' => $resultado,
        'resultado_delete' => $resultado_delete,
        'resultado_insert' => $resultado_insert
    ]);

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'sucesso' => false,
        'erro' => $e->getMessage()
    ]);

}

?>
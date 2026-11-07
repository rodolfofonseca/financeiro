<?php
require_once '../classes/bancoDeDados.php';

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

/**
 * Função responsável por responder as requisições
 * @param int $status
 * @param array $dados
 * @return never
 */
function responder(int $status, array $dados): void
{
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

try{
    $metodo = $_SERVER['REQUEST_METHOD'];
    $caminho = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $rota = basename($caminho);

    if($rota === 'usuarios'){
        // echo $metodo;
        require_once 'modulos/usuarios.php';
    }else{
        responder(404, [
        "sucesso" => false,
        "erro" => "Rota ou método não encontrado"
    ]);
    }

//     if ($caminho === '/api/usuarios' && $metodo === 'GET') {
//     responder(200, [
//         "sucesso" => true,
//         "operacao" => "listar"
//     ]);

// } elseif ($caminho === '/api/usuarios' && $metodo === 'POST') {
//     responder(200, [
//         "sucesso" => true,
//         "operacao" => "cadastrar"
//     ]);

// } else {
//     responder(404, [
//         "sucesso" => false,
//         "erro" => "Rota ou método não encontrado"
//     ]);
// }

}catch (PDOException $e) {
    error_log($e->getMessage());

    responder(500, [
        "erro" => "Erro ao acessar o banco de dados"
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());

    responder(500, [
        "erro" => "Erro interno do servidor"
    ]);
}
?>
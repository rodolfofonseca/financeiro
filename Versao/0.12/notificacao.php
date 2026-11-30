<?php
require_once 'classes/bancoDeDados.php';
require_once 'modelos/Notificacao.php';

/**
 * Rota responsável por marcar as notificações como lidas.
 */
router_add('marcar_como_lida', function(){
    $objeto_notificacao = new Notificacao();

    $codigo_notificacao = (int) (isset($_REQUEST['codigo_notificacao']) ? (int) intval($_REQUEST['codigo_notificacao'], 10):0);

    echo json_encode(['status' => (bool) $objeto_notificacao->marcar_notificacao_como_lida($codigo_notificacao),], JSON_UNESCAPED_UNICODE);
    exit;
});
?>
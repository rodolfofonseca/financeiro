<?php
if ($metodo === 'GET') {
    responder((int) 200, (array) ['sucesso' => (bool) true, 'mensagem' => (string) 'Requisição GET recebida']);
} else if ($metodo === 'POST') {
    $conteudo = file_get_contents("php://input");

    $retorno_log = (array) model_query("INSERT INTO log_api (log) VALUES(:log);", ['log' => $conteudo]);

    $dados = json_decode($conteudo, true);

    if (!is_array($dados)) {
        responder((int) 400, (array) ['sucesso' => (bool) false, 'mensagem' => (string) 'JSON inválido ou não enviado']);
    }

    if (array_key_exists('router', $dados)) {
        if ($dados['router'] === 'login') {
            $email = (string) '';
            $senha = (string) '';

            if(array_key_exists('email', $dados) == true){
                $email = (string) $dados['email'];
            }

            if(array_key_exists('senha', $dados) == true){
                $senha = (string) $dados['senha'];
            }

            $dados_retorno = (array) model_query((string) "SELECT * FROM usuario WHERE email_usuario = :email_usuario LIMIT 1;", (array) ['email_usuario' => $email])[0];

            if(empty($dados_retorno) == false){
                $retorno_senha = (bool) password_verify($senha, $dados_retorno['senha_usuario']);

                if($retorno_senha == true){
                    $empresa = (array) model_query((string) "SELECT * FROM empresa WHERE codigo_empresa = :codigo_empresa LIMIT 1;", (array) ['codigo_empresa' => (int) $dados_retorno['codigo_empresa']])[0];
                    $sistema = (array) model_query((string) "SELECT * FROM sistema WHERE codigo_empresa = :codigo_empresa LIMIT 1;", (array) ['codigo_empresa' => (int) $dados_retorno['codigo_empresa']])[0];
                    $retorno_update = (array) model_query((string) "UPDATE usuario SET ultimo_login = now() WHERE codigo_usuario = :codigo_usuario;", (array) ['codigo_usuario' => $dados_retorno['codigo_usuario']]);

                    $primeiro_nome = explode(' ', trim($dados_retorno['nome_usuario']))[0];

                    $usuario = (array) ['codigo_usuario' => (int) $dados_retorno['codigo_usuario'], 'nome' => (string) $primeiro_nome, 'nome_usuario' => (string) $dados_retorno['nome_usuario'], 'email_usuario' => (string) $dados_retorno['email_usuario'], 'data_cadastro' => (string) $dados_retorno['data_cadastro'], 'tipo_usuario'=> (string) $dados_retorno['tipo_usuario'], 'celular' => (string) $dados_retorno['celular']];

                    $retorno_login = (array) ['usuario' => (array) $usuario, 'empresa' => (array) $empresa, 'sistema' => (array) $sistema];
                    responder((int) 200, (array) ['sucesso' => (bool) true, 'mensagem' => (string) 'Login Efetuado com sucesso!', 'dados' => $retorno_login]);
                }else{
                    responder((int) 400, (array) ['sucesso' => (bool) false, 'mensagem' => (string) 'Senha incorreta, por favor informe a senha correta, ou consulte um administrados do sistema!']);
                }
            }else{
                responder((int) 400, (array) ['sucesso' => (bool) false, 'mensagem' => (string) 'Email informado inválido, informe um endereço de email válido!']);
            }
        }else{
            responder((int) 400, (array) ['sucesso' => (bool) false, 'mensagem' => (string) 'Rota de operação informada inválida']);
        }
    }else{
        responder((int) 400, (array) ['sucesso' => (bool) false, 'mensagem' => (string) 'Rota de operação não informada']);
    }
} else {
    responder((int) 405, (array) ['sucesso' => (bool) false, 'mensagem' => (string) 'Método HTTP não permitido']);
}
?>
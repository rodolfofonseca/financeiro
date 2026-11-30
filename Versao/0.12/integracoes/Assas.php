<?php
require_once 'classes/bancoDeDados.php';

class Assas
{
    /**
     * Função responsável por cadastrar o cliente no banco
     * @param int $codigo_cliente
     * @param array $dados
     * @param int $empresa
     * @return bool
     */
    public function cadastrar_cliente($codigo_cliente, $dados, $empresa)
    {
        $retorno_sistema = model_one(
            'sistema',
            ['where' => [['codigo_empresa', '==', $empresa]]]
        );

        if (!$retorno_sistema) {
            return false;
        }

        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_URL => rtrim($retorno_sistema['assas_url'], '/') . '/customers',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode(
                $dados,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            ),
            CURLOPT_HTTPHEADER => [
                'access_token: ' . $retorno_sistema['assas_token'],
                'Content-Type: application/json',
                'Accept: application/json',
                'User-Agent: Financeiro ' . $retorno_sistema['versao_sistema']
            ],
        ]);

        $response_curl = curl_exec($curl);

        $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);

        $curl_error = curl_error($curl);

        $response = json_decode($response_curl, true);

        if ($response_curl === false || $curl_error !== '') {
            return false;
        }

        if ($http_code < 200 || $http_code >= 300) {
            return false;
        }

        if (empty($response['id'])) {
            return false;
        }

        $retorno = model_update(
            'usuario',
            ['where' => [['codigo_usuario', '==', $codigo_cliente]]],
            ['assas_id' => $response['id']]
        );

        return (bool) $retorno;
    }

    /**
     * Função responsável por criar a cobrança
     * @param mixed $dados
     * @param mixed $empresa
     * @return array
     */
    public function criar_cobranca($dados, $empresa)
    {
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => $empresa['assas_url'] . '/payments',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($dados),
            CURLOPT_HTTPHEADER => array(
                'access_token: ' . $empresa['assas_token'],
                'Content-Type: application/json',
                'User-Agent: Financeiro ' . $empresa['versao_sistema']
            ),
        ));

        return (array) json_decode(curl_exec($curl), true);
    }
}
?>
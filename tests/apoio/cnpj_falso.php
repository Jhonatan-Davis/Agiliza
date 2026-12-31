<?php

// Faz o papel da BrasilAPI nos testes, para eles nao dependerem da internet.
$situacao = ['11222333000181' => 'ATIVA', '19131243000197' => 'BAIXADA'][basename($_SERVER['REQUEST_URI'])] ?? null;
header('Content-Type: application/json');
if ($situacao === null) {
    http_response_code(404);
    exit('{"type":"not_found"}');
}
echo json_encode([
    'descricao_situacao_cadastral' => $situacao, 'razao_social' => 'EMPRESA <b>TESTE</b> LTDA', 'nome_fantasia' => null,
    'qsa' => [['nome_socio' => 'DIEGO SOUZA']], 'ddd_telefone_1' => '1133334444', 'municipio' => 'SAO PAULO', 'uf' => 'SP',
]);

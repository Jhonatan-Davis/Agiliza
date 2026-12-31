<?php
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/../config/bootstrap.php';

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['sucesso' => false, 'erro' => 'Você precisa estar logado.']);
    exit();
}

$id_cliente = $_SESSION['usuario_id'];
$id_negocio = (int)($_POST['id_negocio'] ?? 0);
$id_funcionario = (int)($_POST['id_funcionario'] ?? 0); // 0 = qualquer profissional
$data = ler_data($_POST['data'] ?? null);

if (!$id_negocio || !$data || $data < new DateTime('today')) {
    echo json_encode(['sucesso' => false, 'erro' => 'Escolha uma data a partir de hoje.']);
    exit();
}

try {
    // A chave única impede repetição; quem já foi avisado pode entrar de novo
    $stmt = $pdo->prepare(
        "INSERT INTO lista_espera (id_negocio, id_cliente, id_funcionario, data_desejada)
         VALUES (:neg, :cli, :func, :data)
         ON DUPLICATE KEY UPDATE status = 'ativo'"
    );
    $stmt->execute(['neg' => $id_negocio, 'cli' => $id_cliente, 'func' => $id_funcionario, 'data' => $data->format('Y-m-d')]);

    echo json_encode(['sucesso' => true, 'mensagem' => 'Pronto! Você está na lista.']);

} catch (Exception $e) {
    echo json_encode(['sucesso' => false, 'erro' => mensagem_erro($e)]);
}
?>
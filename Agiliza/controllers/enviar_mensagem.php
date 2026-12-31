<?php
session_start();
require_once __DIR__ . '/../config/bootstrap.php';
require_once APP_ROOT . '/config/chat.php';
date_default_timezone_set('America/Sao_Paulo');
header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id']) || $_SERVER["REQUEST_METHOD"] != "POST") {
    die("Acesso negado.");
}

$id_agendamento = (int)($_POST['id_agendamento'] ?? 0);
$id_remetente = $_SESSION['usuario_id'];
$mensagem = trim($_POST['mensagem'] ?? '');

if (empty($id_agendamento) || empty($mensagem)) {
    die("Dados inválidos.");
}

try {
    $agendamento = buscar_agendamento_do_chat($pdo, $id_agendamento, $id_remetente);
    if (!$agendamento || chat_expirado($agendamento['data_hora_inicio'])) {
        http_response_code(403);
        echo json_encode(['sucesso' => false, 'erro' => $agendamento
            ? 'Este chat expirou (3 dias após o agendamento).'
            : 'Você não tem permissão para usar este chat.']);
        exit();
    }

    $stmt = $pdo->prepare(
        "INSERT INTO chat_mensagens (id_agendamento, id_remetente, mensagem)
         VALUES (:id_agendamento, :id_remetente, :mensagem)"
    );
    $stmt->execute([
        'id_agendamento' => $id_agendamento,
        'id_remetente' => $id_remetente,
        'mensagem' => $mensagem
    ]);
    
    echo json_encode(['sucesso' => true]);
    
    // TODO: Enviar notificação por e-mail para o "outro" usuário
    
} catch (PDOException $e) {
    echo json_encode(['sucesso' => false, 'erro' => mensagem_erro($e)]);
}
?>
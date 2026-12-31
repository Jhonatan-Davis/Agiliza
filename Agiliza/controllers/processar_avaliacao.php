<?php
session_start();
require_once __DIR__ . '/../config/bootstrap.php';

if (!isset($_SESSION['usuario_id']) || $_SERVER["REQUEST_METHOD"] != "POST") {
    die("Acesso negado.");
}

$id_cliente = $_SESSION['usuario_id'];
$id_agendamento = (int)($_POST['id_agendamento'] ?? 0);
$nota = (int)$_POST['nota'];
$comentario = $_POST['comentario'];

if ($nota < 1 || $nota > 5) { die("Nota inválida."); }

try {
    // Só o cliente avalia, e só um agendamento concluído. O negócio vem do agendamento.
    $stmt_ag = $pdo->prepare(
        "SELECT id_negocio FROM agendamentos
         WHERE id = :id_ag AND id_cliente = :id_cli AND status = 'concluido'"
    );
    $stmt_ag->execute(['id_ag' => $id_agendamento, 'id_cli' => $id_cliente]);
    $id_negocio = $stmt_ag->fetchColumn();
    if (!$id_negocio) {
        http_response_code(403);
        die("Agendamento não encontrado ou ainda não concluído.");
    }

    $stmt = $pdo->prepare(
        "INSERT INTO avaliacoes (id_agendamento, id_negocio, id_cliente, nota, comentario)
         VALUES (:id_ag, :id_neg, :id_cli, :nota, :comentario)"
    );
    
    $stmt->execute([
        'id_ag' => $id_agendamento,
        'id_neg' => $id_negocio,
        'id_cli' => $id_cliente,
        'nota' => $nota,
        'comentario' => $comentario
    ]);

    header("Location: " . BASE_URL . "/views/cliente/meus_agendamentos.php?sucesso=avaliado");
    exit();

} catch (PDOException $e) {
    if ($e->getCode() == 23000) {
        die("Você já avaliou este serviço.");
    }
    die("Erro ao salvar avaliação: " . mensagem_erro($e));
}
?>
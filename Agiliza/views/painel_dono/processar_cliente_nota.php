<?php
session_start();
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

if (!isset($_SESSION['usuario_id']) || $_SESSION['funcao'] != 'dono') { die("Acesso negado."); }

$id_negocio = $_SESSION['id_negocio'];
$id_cliente = (int)($_POST['id_cliente'] ?? 0);
$anotacao = $_POST['anotacao'] ?? '';

try {
    // Só é cliente deste negócio quem já agendou aqui
    $stmt = $pdo->prepare("SELECT 1 FROM agendamentos WHERE id_cliente = :cli AND id_negocio = :neg LIMIT 1");
    $stmt->execute(['cli' => $id_cliente, 'neg' => $id_negocio]);
    if (!$stmt->fetchColumn()) {
        http_response_code(404);
        die("Cliente não encontrado.");
    }

    // Salva ou Atualiza (ON DUPLICATE KEY UPDATE)
    $stmt = $pdo->prepare(
        "INSERT INTO anotacoes_clientes (id_negocio, id_cliente, anotacao) 
         VALUES (:neg, :cli, :nota)
         ON DUPLICATE KEY UPDATE anotacao = :nota"
    );
    
    $stmt->execute([
        'neg' => $id_negocio,
        'cli' => $id_cliente,
        'nota' => $anotacao
    ]);

    header("Location: detalhe_cliente.php?id=$id_cliente&sucesso=1");

} catch (PDOException $e) {
    die("Erro ao salvar: " . mensagem_erro($e));
}
?>
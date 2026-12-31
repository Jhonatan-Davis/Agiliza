<?php
require_once __DIR__ . '/../config/bootstrap.php';

if (!isset($_SESSION['usuario_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(403);
    exit('Acesso negado.');
}

$dados = ['id_usuario' => $_SESSION['usuario_id'], 'id_negocio' => (int)($_POST['id_negocio'] ?? 0)];
$aceitou = ($_POST['resposta'] ?? '') === 'aceitar';

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('DELETE FROM convites_equipe WHERE id_usuario = :id_usuario AND id_negocio = :id_negocio');
    $stmt->execute($dados);
    $aceitou = $aceitou && $stmt->rowCount() === 1; // Sem convite, ninguém entra na equipe
    if ($aceitou) {
        $stmt = $pdo->prepare(
            "INSERT IGNORE INTO negocio_membros (id_usuario, id_negocio, funcao)
             VALUES (:id_usuario, :id_negocio, 'funcionario')"
        );
        $stmt->execute($dados);
    }
    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    exit(mensagem_erro($e));
}

// O NegocioController leva quem aceitou para o painel
header('Location: ' . ($aceitou ? BASE_URL . '/controllers/NegocioController.php' : PUBLIC_URL . '/index.php'));

<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once APP_ROOT . '/config/confirmacao.php';

if (!isset($_SESSION['usuario_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(403);
    exit('Acesso negado.');
}

$link = null;
try {
    $id = (int)$_SESSION['usuario_id'];
    $stmt = $pdo->prepare('SELECT nome, email FROM usuarios WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    $link = criar_link_de_confirmacao($pdo, $id);
    $_SESSION['aviso_email'] = $link
        ? 'Enviamos um link novo. O anterior não vale mais.'
        : 'Acabamos de enviar um link. Espere ' . CONFIRMACAO_ESPERA_MINUTOS . ' minutos para pedir outro.';
} catch (PDOException $e) {
    $_SESSION['aviso_email'] = mensagem_erro($e);
}

// O NegocioController leva cada pessoa para a sua tela inicial
redirecionar_e_continuar(BASE_URL . '/controllers/NegocioController.php');
if ($link) {
    enviar_link_de_confirmacao($usuario['nome'], $usuario['email'], $link);
}

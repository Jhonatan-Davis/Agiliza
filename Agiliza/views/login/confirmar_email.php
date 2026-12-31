<?php
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
require_once APP_ROOT . '/config/confirmacao.php';

// O link desta pagina e secreto: nao pode vazar para outros sites nem ficar guardado
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');

$token = $_POST['token'] ?? $_GET['token'] ?? '';
$erro = null;
$usuario = null;
try {
    $usuario = usuario_da_confirmacao($pdo, $token);
    // Abrir o link nao basta: antivirus de e-mail abrem links sozinhos. Quem confirma e o botao
    if ($usuario && $_SERVER['REQUEST_METHOD'] === 'POST' && confirmar_email($pdo, $token)) {
        if (isset($_SESSION['usuario_id'])) {
            $_SESSION['aviso_email'] = 'E-mail confirmado. Obrigado!';
            header('Location: ' . BASE_URL . '/controllers/NegocioController.php');
        } else {
            $_SESSION['sucesso_login'] = 'E-mail confirmado. Entre para continuar.';
            header('Location: ' . BASE_URL . '/views/login/login.php');
        }
        exit();
    }
} catch (PDOException $e) {
    $erro = mensagem_erro($e);
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <link rel="icon" type="image/svg+xml" sizes="any" href="<?= PUBLIC_URL ?>/img/agiliza-icon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmar e-mail - Agiliza</title>
    <link rel="stylesheet" href="<?= arquivo_url('views/login/style_login.css') ?>">
</head>
<body>
    <div class="login-container">
        <h1 class="titulo-senha">Confirmar e-mail</h1>

        <?php if ($erro): ?>
            <div class="error-message" role="alert"><?= htmlspecialchars($erro) ?></div>
        <?php elseif ($usuario): ?>
            <p class="login-texto">O e-mail <strong><?= htmlspecialchars($usuario['email']) ?></strong> é seu?</p>
            <form action="confirmar_email.php" method="POST"><?= csrf_campo() ?>
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                <button type="submit" class="login-button">Confirmar meu e-mail</button>
            </form>
        <?php else: ?>
            <p class="login-texto">Este link venceu ou já foi usado. Se o e-mail ainda não foi confirmado, entre na conta e peça outro.</p>
            <a class="login-button" href="<?= BASE_URL ?>/controllers/NegocioController.php">Ir para a minha conta</a>
        <?php endif; ?>
    </div>
</body>
</html>

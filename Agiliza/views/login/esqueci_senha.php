<?php
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

$aviso = $_SESSION['aviso_recuperacao'] ?? null;
unset($_SESSION['aviso_recuperacao']);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <link rel="icon" type="image/svg+xml" sizes="any" href="<?= PUBLIC_URL ?>/img/agiliza-icon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar senha - Agiliza</title>
    <link rel="stylesheet" href="<?= arquivo_url('views/login/style_login.css') ?>">
</head>
<body>
    <div class="login-container">
        <h1 class="titulo-senha">Recuperar senha</h1>

        <?php if ($aviso): ?>
            <div class="<?= $aviso['erro'] ? 'error-message' : 'success-message' ?>" role="status"><?= htmlspecialchars($aviso['texto']) ?></div>
        <?php endif; ?>

        <?php if (!$aviso || $aviso['erro']): ?>
            <p class="login-texto">Digite o e-mail da sua conta. Vamos enviar um link para você criar uma senha nova.</p>
            <form action="processar_esqueci_senha.php" method="POST"><?= csrf_campo() ?>
                <div class="form-group">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" maxlength="190" required autocomplete="email">
                </div>
                <button type="submit" class="login-button">Enviar link</button>
            </form>
        <?php endif; ?>

        <div class="login-links">
            <a href="<?= BASE_URL ?>/views/login/login.php">Voltar ao login</a>
        </div>
    </div>
</body>
</html>

<?php
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
require_once APP_ROOT . '/config/mail.php';
require_once APP_ROOT . '/config/senha.php';

// O link desta pagina e secreto: nao pode vazar para outros sites nem ficar guardado
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');

$enviado = $_SERVER['REQUEST_METHOD'] === 'POST';
$token = $enviado ? ($_POST['token'] ?? '') : ($_GET['token'] ?? '');
$erro = null;

try {
    $usuario = usuario_do_link($pdo, $token);

    if ($enviado && $usuario) {
        $erro = erro_da_senha($_POST['nova_senha'] ?? '', $_POST['confirmar_nova_senha'] ?? '');
        if ($erro === null) {
            // Com a trava, dois envios do mesmo link ao mesmo tempo trocam a senha uma vez so
            $pdo->beginTransaction();
            $usuario = usuario_do_link($pdo, $token, true);
            if ($usuario) {
                trocar_senha($pdo, (int)$usuario['id'], $_POST['nova_senha']);
                // Quem errou a senha varias vezes antes de recuperar ja pode entrar
                // O link so chega a quem abre este e-mail, entao ele tambem fica confirmado
                $pdo->prepare('UPDATE usuarios SET email_confirmado_em = COALESCE(email_confirmado_em, NOW()), email_token_hash = NULL WHERE id = :id')
                    ->execute(['id' => $usuario['id']]);
                $pdo->prepare('DELETE FROM tentativas_login WHERE email = :email')->execute(['email' => $usuario['email']]);
            }
            $pdo->commit();

            if ($usuario) {
                unset($_SESSION['usuario_id'], $_SESSION['usuario_nome'], $_SESSION['usuario_foto'], $_SESSION['funcao'], $_SESSION['id_negocio']);
                $_SESSION['sucesso_login'] = 'Senha alterada. Entre com a senha nova.';
                enviar_email(
                    $usuario['email'],
                    'Sua senha do Agiliza foi alterada',
                    '<p>A senha da sua conta foi alterada em ' . date('d/m/Y \\à\\s H:i') . '.</p>' .
                        '<p>Se não foi você, abra a tela de login e use "Esqueci minha senha" para criar outra.</p>'
                );
                header('Location: ' . BASE_URL . '/views/login/login.php');
                exit();
            }
        }
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $erro = mensagem_erro($e);
    $usuario ??= null;
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <link rel="icon" type="image/svg+xml" sizes="any" href="<?= PUBLIC_URL ?>/img/agiliza-icon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criar nova senha - Agiliza</title>
    <link rel="stylesheet" href="<?= arquivo_url('views/login/style_login.css') ?>">
</head>
<body>
    <div class="login-container">
        <h1 class="titulo-senha">Criar nova senha</h1>

        <?php if ($erro): ?>
            <div class="error-message" role="alert"><?= htmlspecialchars($erro) ?></div>
        <?php endif; ?>

        <?php if (!$usuario): ?>
            <p class="login-texto">Este link venceu ou já foi usado. Peça um novo para continuar.</p>
            <a class="login-button" href="<?= BASE_URL ?>/views/login/esqueci_senha.php">Pedir novo link</a>
        <?php else: ?>
            <p class="login-texto">Conta: <?= htmlspecialchars($usuario['email']) ?></p>
            <form action="redefinir_senha.php" method="POST"><?= csrf_campo() ?>
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                <div class="form-group">
                    <label for="nova_senha">Nova senha</label>
                    <input type="password" id="nova_senha" name="nova_senha" minlength="6" required autocomplete="new-password" aria-describedby="regras-senha">
                    <small class="field-hint" id="regras-senha">Pelo menos 6 caracteres, com 1 letra maiúscula e 1 número.</small>
                </div>
                <div class="form-group">
                    <label for="confirmar_nova_senha">Repita a nova senha</label>
                    <input type="password" id="confirmar_nova_senha" name="confirmar_nova_senha" required autocomplete="new-password">
                </div>
                <label class="mostrar-senha">
                    <input type="checkbox" onchange="document.querySelectorAll('#nova_senha, #confirmar_nova_senha').forEach(campo => campo.type = this.checked ? 'text' : 'password')">
                    Mostrar senha
                </label>
                <button type="submit" class="login-button">Salvar nova senha</button>
            </form>
        <?php endif; ?>

        <div class="login-links">
            <a href="<?= BASE_URL ?>/views/login/login.php">Voltar ao login</a>
        </div>
    </div>
</body>
</html>

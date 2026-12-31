<?php
// Comeco das paginas de texto (privacidade, termos e contato). Espera $titulo.
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

$email_contato = filter_var(env('CONTATO_EMAIL'), FILTER_VALIDATE_EMAIL) ?: '';
$usuario = null;
if (isset($_SESSION['usuario_id'])) {
    try {
        $stmt = $pdo->prepare('SELECT nome, foto_perfil_url FROM usuarios WHERE id = :id');
        $stmt->execute(['id' => $_SESSION['usuario_id']]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        mensagem_erro($e); // Registra no log; a pagina abre sem o menu do usuario
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <link rel="icon" type="image/svg+xml" sizes="any" href="<?= PUBLIC_URL ?>/img/agiliza-icon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titulo) ?> - Agiliza</title>
    <link rel="stylesheet" href="<?= css_url('style_site.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <header class="site-header">
        <a href="<?= PUBLIC_URL ?>/index.php" class="logo"><img src="<?= PUBLIC_URL ?>/img/agiliza.png" alt="Agiliza" width="128" height="34"></a>
        <nav>
            <?php if ($usuario): ?>
                <div class="user-dropdown">
                    <button class="dropdown-btn">
                        <?php require APP_ROOT . '/views/cliente/usuario_topo.php'; ?>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <div class="dropdown-content">
                        <a href="<?= BASE_URL ?>/views/cliente/meu_perfil.php">Meu Perfil</a>
                        <a href="<?= BASE_URL ?>/views/cliente/meus_agendamentos.php">Meus Agendamentos</a>
                        <?php if (usuario_e_admin($pdo)): ?><a href="<?= BASE_URL ?>/views/admin/index.php">Administração</a><?php endif; ?>
                        <div class="dropdown-divider"></div>
                        <a href="<?= BASE_URL ?>/controllers/logout.php" class="logout-link">Sair</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/views/cliente/sobre.php">Sobre</a>
                <a href="<?= BASE_URL ?>/views/login/login.php">Fazer Login</a>
                <a href="<?= BASE_URL ?>/cadastro/selecao.php">Cadastre-se</a>
            <?php endif; ?>
        </nav>
    </header>

    <main class="site-container pagina-texto">
        <h1><?= htmlspecialchars($titulo) ?></h1>

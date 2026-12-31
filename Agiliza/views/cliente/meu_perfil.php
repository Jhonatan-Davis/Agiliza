<?php
session_start();
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

// --- Porteiro ---
if (!isset($_SESSION['usuario_id'])) {
    header("Location: " . BASE_URL . "/views/login/login.php");
    exit();
}

$id_usuario = $_SESSION['usuario_id'];

// --- Busca os dados ATUAIS do usuário ---
try {
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = :id");
    $stmt->execute(['id' => $id_usuario]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Atualiza a sessão para garantir
    $_SESSION['usuario_nome'] = $usuario['nome'];
    $_SESSION['usuario_foto'] = $usuario['foto_perfil_url'];

    $stmt = $pdo->prepare(
        "SELECT a.data_hora_inicio, n.nome_negocio, s.nome_servico
        FROM agendamentos a
        JOIN negocios n ON a.id_negocio = n.id
        JOIN servicos s ON a.id_servico = s.id
        WHERE a.id_cliente = :id AND a.status = 'confirmado' AND a.data_hora_inicio >= NOW()
        ORDER BY a.data_hora_inicio LIMIT 1"
    );
    $stmt->execute(['id' => $id_usuario]);
    $proximo = $stmt->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Erro ao buscar dados do usuário: " . mensagem_erro($e));
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <link rel="icon" type="image/svg+xml" sizes="any" href="<?= PUBLIC_URL ?>/img/agiliza-icon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Perfil - Agiliza</title>
    <link rel="stylesheet" href="<?= css_url('style_site.css') ?>">
    <link rel="stylesheet" href="<?= css_url('perfil.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

    <header class="site-header">
        <a href="<?= PUBLIC_URL ?>/index.php" class="logo"><img src="<?= PUBLIC_URL ?>/img/agiliza.png" alt="Agiliza" width="128" height="34"></a>
        
        <nav>
            <div class="user-dropdown">
                <button class="dropdown-btn">
                    <?php require APP_ROOT . '/views/cliente/usuario_topo.php'; ?>
                    <i class="fas fa-chevron-down"></i>
                </button>
                <div class="dropdown-content">
                    <a href="meu_perfil.php">Meu Perfil</a>
                    <a href="meus_agendamentos.php">Meus Agendamentos</a>
                    <div class="dropdown-divider"></div>
                    <a href="<?= BASE_URL ?>/controllers/logout.php" class="logout-link">Sair</a>
                </div>
            </div>
        </nav>
    </header>

    <main class="site-container">
        <h1>Meu Perfil</h1>
        <p class="perfil-intro">Mude sua foto, seus dados e sua senha.</p>
        <?php ob_start(); ?>
            <?php if ($proximo): ?>
                <a href="meus_agendamentos.php" class="cracha-horario">
                    <span>Seu próximo horário</span>
                    <strong><?= date('d/m/Y, H:i', strtotime($proximo['data_hora_inicio'])) ?></strong>
                    <span><?= htmlspecialchars($proximo['nome_servico'] . ' em ' . $proximo['nome_negocio']) ?></span>
                </a>
            <?php else: ?>
                <p>Você não tem horário marcado. <a href="<?= PUBLIC_URL ?>/index.php">Encontrar um lugar</a></p>
            <?php endif; ?>
            <p>Sua foto e seu nome aparecem para quem vai atender você.</p>
        <?php
            $cartao = ob_get_clean();
            $pessoa = $usuario;
            $acao_perfil = BASE_URL . '/controllers/processar_perfil.php';
            require APP_ROOT . '/views/perfil_formulario.php';
        ?>
    </main>

    <?php require 'footer.php'; ?>

<script>
    // Script do Dropdown do Header
    const dropdownBtn = document.querySelector('.dropdown-btn');
    const dropdownContent = document.querySelector('.dropdown-content');
    if (dropdownBtn) {
        dropdownBtn.addEventListener('click', (e) => {
            e.stopPropagation(); 
            dropdownContent.classList.toggle('show');
        });
        window.addEventListener('click', (e) => {
            if (dropdownContent.classList.contains('show') && !e.target.closest('.user-dropdown')) {
                dropdownContent.classList.remove('show');
            }
        });
    }
</script>
</body>
</html>

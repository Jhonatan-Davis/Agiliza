<?php
session_start();
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

// Tenta buscar os dados do usuário se ele estiver logado
$usuario = null;
if (isset($_SESSION['usuario_id'])) {
    try {
        $stmt_user = $pdo->prepare("SELECT nome, foto_perfil_url FROM usuarios WHERE id = :id");
        $stmt_user->execute(['id' => $_SESSION['usuario_id']]);
        $usuario = $stmt_user->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Erro silencioso, apenas não mostra o menu do usuário
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <link rel="icon" type="image/svg+xml" sizes="any" href="<?= PUBLIC_URL ?>/img/agiliza-icon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sobre o Agiliza - A sua plataforma de agendamentos</title>
    <link rel="stylesheet" href="<?= css_url('style_site.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

    <header class="site-header">
        <a href="<?= PUBLIC_URL ?>/index.php" class="logo"><img src="<?= PUBLIC_URL ?>/img/agiliza.png" alt="Agiliza" width="128" height="34"></a>
        <nav>
            <a href="sobre.php">Sobre</a>
            
            <?php if ($usuario): ?>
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
            <?php else: ?>
                <a href="<?= BASE_URL ?>/views/login/login.php">Fazer Login</a>
                <a href="<?= BASE_URL ?>/cadastro/selecao.php">Cadastre-se</a>
            <?php endif; ?>
        </nav>
    </header>

    <div class="hero-section">
        <h1>Encontre o profissional perfeito, na hora que você precisa.</h1>
        <p>Chega de telefonemas e espera. No Agiliza, você encontra barbearias, clínicas, estúdios e muito mais, vê a agenda em tempo real e marca seu horário com 3 cliques.</p>
            <a href="<?= PUBLIC_URL ?>/index.php" class="form-button">Encontrar um profissional</a>
    </div>
    
    <main class="site-container">
        <div class="how-it-works-section">
            <h2>Como Funciona?</h2>
            <div class="how-it-works-grid">
                <div class="how-it-works-step">
                    <i class="fas fa-search"></i>
                    <h3>1. Busque e Filtre</h3>
                    <p>Filtre por nome, nicho (Barbearia, Dentista) ou tipo de serviço na sua cidade.</p>
                </div>
                <div class="how-it-works-step">
                    <i class="fas fa-calendar-check"></i>
                    <h3>2. Agende</h3>
                    <p>Veja o portfólio do profissional e escolha o horário que realmente está vago na agenda dele.</p>
                </div>
                <div class="how-it-works-step">
                    <i class="fas fa-store"></i>
                    <h3>3. Compareça</h3>
                    <p>Vá até o local e receba seu atendimento sem filas. Simples, rápido e grátis.</p>
                </div>
            </div>
        </div>
    </main>
    

    <?php require 'footer.php'; ?>

    <script>
        const dropdownBtn = document.querySelector('.dropdown-btn');
        const dropdownContent = document.querySelector('.dropdown-content');
        if (dropdownBtn) {
            dropdownBtn.addEventListener('click', (e) => {
                e.stopPropagation(); 
                dropdownContent.classList.toggle('show');
            });
            window.addEventListener('click', (e) => {
                if (dropdownContent && dropdownContent.classList.contains('show') && !e.target.closest('.user-dropdown')) {
                    dropdownContent.classList.remove('show');
                }
            });
        }
    </script>
</body>
</html>
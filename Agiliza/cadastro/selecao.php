<?php require_once __DIR__ . '/../config/bootstrap.php'; ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Escolha seu perfil - Agiliza</title>
    <link rel="icon" type="image/svg+xml" href="<?= PUBLIC_URL ?>/img/agiliza-icon.svg">
    <link rel="stylesheet" href="<?= BASE_URL ?>/views/login/style_selecao.css?v=<?= filemtime(__DIR__ . '/../views/login/style_selecao.css') ?>">
</head>
<body>
    <header>
        <nav aria-label="Navegação principal">
            <a href="<?= PUBLIC_URL ?>/index.php"><img src="<?= PUBLIC_URL ?>/img/agiliza.png" width="128" height="34" alt="Agiliza – página inicial"></a>
            <div><span>Já tem uma conta?</span> <a class="login" href="<?= BASE_URL ?>/views/login/login.php">Entrar</a></div>
        </nav>
    </header>
    <main>
        <h1>Como você quer usar o Agiliza?</h1>
        <p>Escolha seu perfil para começar.</p>
        <div class="profiles">
            <a class="profile" href="cadastro.php?tipo=cliente">
                <div class="art"><img src="<?= PUBLIC_URL ?>/img/perfil-cliente.webp" alt="" width="768" height="512"></div>
                <div class="details">
                    <h2>Sou cliente</h2>
                    <p>Encontre profissionais perto de você e agende serviços no horário que preferir.</p>
                    <span class="action">Continuar como cliente</span>
                </div>
            </a>
            <a class="profile business" href="cadastro.php?tipo=dono">
                <div class="art"><img src="<?= PUBLIC_URL ?>/img/perfil-negocio.webp" alt="" width="768" height="512"></div>
                <div class="details">
                    <h2>Tenho um negócio</h2>
                    <p>Ofereça seus serviços, organize a agenda da equipe e acompanhe seus atendimentos.</p>
                    <span class="action">Cadastrar meu negócio</span>
                </div>
            </a>
        </div>
    </main>
</body>
</html>

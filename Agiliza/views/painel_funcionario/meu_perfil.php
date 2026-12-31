<?php
// Se a sessão não foi iniciada, inicia
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

// --- Porteiro (Flexível) ---
if (!isset($_SESSION['usuario_id'], $_SESSION['funcao'])) {
    header("Location: " . BASE_URL . "/views/login/login.php");
    exit();
}

// [NOVO] Verifica se o Dono está "emprestando" esta página
$e_dono = ($_SESSION['funcao'] == 'dono');

$id_funcionario = $_SESSION['usuario_id']; // Pega o ID de quem está logado

// --- Busca os dados ATUAIS ---
try {
    $stmt = $pdo->prepare("SELECT nome, email, foto_perfil_url FROM usuarios WHERE id = :id");
    $stmt->execute(['id' => $id_funcionario]);
    $funcionario = $stmt->fetch(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("SELECT nome_negocio FROM negocios WHERE id = :id");
    $stmt->execute(['id' => $_SESSION['id_negocio'] ?? 0]);
    $nome_negocio = $stmt->fetchColumn();

    // As mesmas fotos que o cliente ve ao escolher o profissional
    $stmt = $pdo->prepare("SELECT url_imagem FROM portfolio_fotos WHERE id_funcionario = :id AND destaque_popup = 1 LIMIT 4");
    $stmt->execute(['id' => $id_funcionario]);
    $destaques = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    die("Erro ao buscar dados: " . mensagem_erro($e));
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <link rel="icon" type="image/svg+xml" sizes="any" href="<?= PUBLIC_URL ?>/img/agiliza-icon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Perfil - Agiliza</title>
    <link rel="stylesheet" href="<?= arquivo_url('views/painel_dono/style_painel.css') ?>">
    <link rel="stylesheet" href="<?= css_url('perfil.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <div class="painel-container">
        <?php require APP_ROOT . '/views/painel_menu.php'; ?>

        <main class="main-content">
            <div class="pagina">
                <h2>Meu Perfil</h2>
                <p>Mude sua foto, seus dados e sua senha.</p>
                <?php ob_start(); ?>
                    <?php if ($nome_negocio): ?><span><?= htmlspecialchars($nome_negocio) ?></span><?php endif; ?>
                    <?php if ($destaques): ?>
                        <div class="cracha-fotos">
                            <?php foreach ($destaques as $url): ?><img src="<?= htmlspecialchars(public_asset_url($url)) ?>" alt=""><?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <p>É assim que o cliente vê você ao agendar. <a href="meu_portfolio.php"><?= $destaques ? 'Mudar fotos em destaque' : 'Mostrar fotos do seu trabalho' ?></a></p>
                <?php
                    $cartao = ob_get_clean();
                    $pessoa = $funcionario;
                    $acao_perfil = 'processar_perfil_funcionario.php';
                    require APP_ROOT . '/views/perfil_formulario.php';
                ?>
            </div>
        </main>
    </div>
</body>
</html>

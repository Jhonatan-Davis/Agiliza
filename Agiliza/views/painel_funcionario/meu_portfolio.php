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

// Verifica se o Dono está "emprestando" esta página
$e_dono = ($_SESSION['funcao'] == 'dono');

$id_funcionario = $_SESSION['usuario_id']; // Pega o ID (seja do dono ou do func)
$id_negocio = $_SESSION['id_negocio'];

// --- Busca as fotos JÁ ENVIADAS ---
try {
    $stmt = $pdo->prepare(
        "SELECT * FROM portfolio_fotos 
         WHERE id_funcionario = :id_funcionario 
         ORDER BY id DESC"
    );
    $stmt->execute(['id_funcionario' => $id_funcionario]);
    $fotos_portfolio = $stmt->fetchAll(PDO::FETCH_ASSOC);
    

} catch (PDOException $e) {
    die("Erro ao buscar portfólio: " . mensagem_erro($e));
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <link rel="icon" type="image/svg+xml" sizes="any" href="<?= PUBLIC_URL ?>/img/agiliza-icon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Portfólio - Agiliza</title>
    <link rel="stylesheet" href="<?= arquivo_url('views/painel_dono/style_painel.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <div class="painel-container">
        <?php require APP_ROOT . '/views/painel_menu.php'; ?>

        <main class="main-content">
            <?php $acao_portfolio = $e_dono ? '../painel_dono/processar_portfolio_dono.php' : 'processar_portfolio.php'; ?>
            <div class="pagina">
                <h2>Meu Portfólio</h2>
                <p>Até 4 fotos em destaque aparecem para o cliente quando ele agenda.</p>
                <?php aviso_painel(isset($_GET['sucesso']) ? 'Portfólio atualizado.' : null); ?>
                <?php aviso_painel($_GET['erro'] ?? null, true); ?>

                <details class="novo" <?= $fotos_portfolio ? '' : 'open' ?>>
                    <summary><i class="fas fa-plus" aria-hidden="true"></i> Nova foto</summary>
                    <form action="<?= $acao_portfolio ?>" method="POST" enctype="multipart/form-data"><?= csrf_campo() ?>
                        <input type="hidden" name="action" value="add">
                        <div class="form-group campo-foto">
                            <img id="ver-trabalho" alt="" hidden>
                            <input type="file" id="foto_portfolio" name="foto_portfolio" accept="image/jpeg, image/png" data-mostrar="ver-trabalho" required>
                            <label for="foto_portfolio"><i class="fas fa-camera" aria-hidden="true"></i> Escolher foto</label>
                        </div>
                        <div class="form-group">
                            <label for="legenda">Legenda</label>
                            <input type="text" id="legenda" name="legenda" placeholder="Ex: corte degradê" required>
                        </div>
                        <label class="opcao"><input type="checkbox" name="destaque_popup" value="1"> Mostrar em destaque para o cliente</label>
                        <button type="submit" class="form-button">Enviar foto</button>
                    </form>
                </details>

                <ul class="fotos">
                    <?php foreach ($fotos_portfolio as $foto): ?>
                        <li>
                            <img src="<?= htmlspecialchars(public_asset_url($foto['url_imagem'])) ?>" alt="">
                            <div class="item-texto">
                                <strong><?= htmlspecialchars($foto['legenda']) ?></strong>
                                <?php if ($foto['destaque_popup']): ?><span>Em destaque</span><?php endif; ?>
                            </div>
                            <?= botao_post($acao_portfolio, ['action' => 'delete', 'id' => $foto['id']], 'acao acao-excluir', '<i class="fas fa-trash-alt" aria-hidden="true"></i>', 'Excluir esta foto?', 'Excluir foto') ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </main>
    </div>
</body>
</html>

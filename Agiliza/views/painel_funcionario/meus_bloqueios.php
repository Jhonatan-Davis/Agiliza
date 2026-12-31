<?php
session_start();
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

// --- Porteiro ---
if (!isset($_SESSION['usuario_id'], $_SESSION['funcao'])) {
    header("Location: " . BASE_URL . "/views/login/login.php");
    exit();
}

$id_funcionario = $_SESSION['usuario_id'];

// --- Busca os bloqueios futuros deste funcionário ---
try {
    $stmt = $pdo->prepare(
        "SELECT * FROM horarios_bloqueados 
         WHERE id_funcionario = :id_funcionario 
         AND data_hora_fim >= NOW() -- Só mostra bloqueios que ainda não acabaram
         ORDER BY data_hora_inicio ASC"
    );
    $stmt->execute(['id_funcionario' => $id_funcionario]);
    $bloqueios = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Erro ao buscar bloqueios: " . mensagem_erro($e));
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <link rel="icon" type="image/svg+xml" sizes="any" href="<?= PUBLIC_URL ?>/img/agiliza-icon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meus Bloqueios - Agiliza</title>
    <link rel="stylesheet" href="<?= arquivo_url('views/painel_dono/style_painel.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <div class="painel-container">
        <?php require APP_ROOT . '/views/painel_menu.php'; ?>

        <main class="main-content">
            <?php $acao_bloqueio = BASE_URL . '/views/painel_funcionario/processar_bloqueio.php'; ?>
            <div class="pagina">
                <h2>Meus Bloqueios</h2>
                <p>Nestes períodos os clientes não conseguem agendar com você.</p>
                <?php aviso_painel(isset($_GET['sucesso']) ? 'Bloqueios atualizados.' : null); ?>
                <?php aviso_painel($_GET['erro'] ?? null, true); ?>

                <details class="novo" <?= $bloqueios ? '' : 'open' ?>>
                    <summary><i class="fas fa-plus" aria-hidden="true"></i> Novo bloqueio</summary>
                    <form action="<?= $acao_bloqueio ?>" method="POST"><?= csrf_campo() ?>
                        <input type="hidden" name="action" value="add">
                        <div class="form-group">
                            <label for="motivo">Motivo</label>
                            <input type="text" id="motivo" name="motivo" placeholder="Ex: almoço, dentista, folga" required>
                        </div>
                        <div class="campos">
                            <div class="form-group">
                                <label for="data_bloqueio">Data</label>
                                <input type="date" id="data_bloqueio" name="data_bloqueio" min="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="hora_inicio">Das</label>
                                <input type="time" id="hora_inicio" name="hora_inicio" required>
                            </div>
                            <div class="form-group">
                                <label for="hora_fim">Até</label>
                                <input type="time" id="hora_fim" name="hora_fim" required>
                            </div>
                        </div>
                        <button type="submit" class="form-button">Salvar bloqueio</button>
                    </form>
                </details>

                <?php if ($bloqueios): ?>
                    <ul class="lista-itens">
                        <?php foreach ($bloqueios as $bloqueio): ?>
                            <li>
                                <div class="item-texto">
                                    <strong><?= htmlspecialchars($bloqueio['motivo']) ?></strong>
                                    <span><?= date('d/m/Y, H:i', strtotime($bloqueio['data_hora_inicio'])) ?> às <?= date('H:i', strtotime($bloqueio['data_hora_fim'])) ?></span>
                                </div>
                                <div class="item-acoes">
                                    <?= botao_post($acao_bloqueio, ['action' => 'delete', 'id' => $bloqueio['id']], 'acao acao-excluir', '<i class="fas fa-trash-alt" aria-hidden="true"></i>', 'Excluir este bloqueio?', 'Excluir bloqueio') ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>

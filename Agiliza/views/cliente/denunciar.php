<?php
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
require_once APP_ROOT . '/config/negocio.php';

$id_negocio = (int)($_GET['id'] ?? 0);
if (!isset($_SESSION['usuario_id'])) {
    $_SESSION['voltar_para'] = BASE_URL . '/views/cliente/denunciar.php?id=' . $id_negocio;
    header('Location: ' . BASE_URL . '/views/login/login.php');
    exit();
}
try {
    $stmt = $pdo->prepare('SELECT nome_negocio FROM negocios WHERE id = :id AND encerrado_em IS NULL AND suspenso_em IS NULL');
    $stmt->execute(['id' => $id_negocio]);
    $nome_negocio = $stmt->fetchColumn();
} catch (PDOException $e) {
    exit(mensagem_erro($e));
}
$aviso = $_SESSION['aviso_denuncia'] ?? null;
unset($_SESSION['aviso_denuncia']);

$titulo = 'Denunciar negócio';
require APP_ROOT . '/views/institucional/topo.php';
?>
        <?php if ($aviso): ?>
            <p class="<?= $aviso['erro'] ? 'aviso-exclusao' : 'aviso-email' ?>" role="status"><?= htmlspecialchars($aviso['texto']) ?></p>
        <?php endif; ?>

        <?php if ($nome_negocio === false): ?>
            <p>Este negócio não está mais no Agiliza.</p>
        <?php elseif ($aviso && !$aviso['erro']): ?>
            <p><a href="perfil_negocio.php?id=<?= $id_negocio ?>">Voltar para <?= htmlspecialchars($nome_negocio) ?></a></p>
        <?php else: ?>
            <p>Conte o que há de errado com <strong><?= htmlspecialchars($nome_negocio) ?></strong>. O negócio não fica sabendo quem denunciou.</p>
            <form class="form-exclusao" action="<?= BASE_URL ?>/controllers/processar_denuncia.php" method="POST"><?= csrf_campo() ?>
                <input type="hidden" name="id_negocio" value="<?= $id_negocio ?>">
                <fieldset class="motivos">
                    <legend>Qual é o problema?</legend>
                    <?php foreach (MOTIVOS_DENUNCIA as $chave => $motivo): ?>
                        <label class="confirmo"><input type="radio" name="motivo" value="<?= $chave ?>" required> <?= $motivo ?></label>
                    <?php endforeach; ?>
                </fieldset>
                <label for="detalhes">Detalhes (opcional)</label>
                <textarea id="detalhes" name="detalhes" class="search-input" rows="4" maxlength="500"></textarea>
                <div class="acoes-exclusao">
                    <button type="submit" class="botao-excluir">Enviar denúncia</button>
                    <a href="perfil_negocio.php?id=<?= $id_negocio ?>">Voltar</a>
                </div>
            </form>
        <?php endif; ?>
<?php require APP_ROOT . '/views/institucional/fim.php'; ?>

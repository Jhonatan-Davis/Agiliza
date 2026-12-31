<?php
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
require_once APP_ROOT . '/config/exclusao_conta.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: ' . BASE_URL . '/views/login/login.php');
    exit();
}
try {
    $resumo = resumo_da_exclusao($pdo, (int)$_SESSION['usuario_id']);
} catch (PDOException $e) {
    exit(mensagem_erro($e));
}
$erro = $_SESSION['erro_exclusao'] ?? null;
unset($_SESSION['erro_exclusao']);
$perfil = ['dono' => 'painel_dono', 'funcionario' => 'painel_funcionario'][$_SESSION['funcao'] ?? ''] ?? 'cliente';

$titulo = 'Excluir conta';
require __DIR__ . '/topo.php';
?>
        <?php if ($erro): ?>
            <p class="aviso-exclusao" role="alert"><?= htmlspecialchars($erro) ?></p>
        <?php endif; ?>
        <p>A exclusão é imediata e não pode ser desfeita.</p>

        <h2>O que acontece</h2>
        <ul>
            <li>Seu nome, e-mail, telefone, fotos, mensagens, avaliações e favoritos são apagados.</li>
            <?php if ($resumo['como_cliente']): ?>
                <li>Os horários que você marcou como cliente são cancelados (<?= $resumo['como_cliente'] ?>).</li>
            <?php endif; ?>
            <?php foreach ($resumo['negocios'] as $negocio): ?>
                <li><strong><?= htmlspecialchars($negocio) ?></strong> sai do ar. A equipe perde o acesso ao painel, e as despesas, os horários e as anotações são apagados.</li>
            <?php endforeach; ?>
            <?php if ($resumo['nos_negocios']): ?>
                <li>Os horários futuros dos seus clientes são cancelados (<?= $resumo['nos_negocios'] ?>), e eles recebem um aviso.</li>
            <?php endif; ?>
            <?php if ($resumo['como_profissional']): ?>
                <li>Os horários futuros que você ia atender (<?= $resumo['como_profissional'] ?>) ficam com o dono do negócio, para remarcar ou cancelar.</li>
            <?php endif; ?>
            <li>Atendimentos antigos continuam no histórico <?= $resumo['negocios'] ? 'dos clientes, com o nome do negócio' : 'dos negócios' ?>, mas aparecem como "Conta excluída" no lugar do seu nome.</li>
        </ul>

        <form class="form-exclusao" action="<?= BASE_URL ?>/controllers/excluir_conta.php" method="POST"><?= csrf_campo() ?>
            <label for="senha">Digite sua senha para confirmar</label>
            <input type="password" id="senha" name="senha" class="search-input" required autocomplete="current-password">
            <label class="confirmo">
                <input type="checkbox" name="confirmo" value="1" required>
                Entendo que não dá para desfazer
            </label>
            <div class="acoes-exclusao">
                <button type="submit" class="botao-excluir">Excluir minha conta</button>
                <a href="<?= BASE_URL ?>/views/<?= $perfil ?>/meu_perfil.php">Manter a conta</a>
            </div>
        </form>
<?php require __DIR__ . '/fim.php'; ?>

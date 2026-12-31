<?php
session_start();
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

// --- Porteiro ---
if (!isset($_SESSION['usuario_id']) || $_SESSION['funcao'] != 'dono') {
    header("Location: " . BASE_URL . "/views/login/login.php");
    exit();
}

$id_negocio = $_SESSION['id_negocio'];
$id_dono = $_SESSION['usuario_id'];


// --- LISTAR DESPESAS (do mês atual) ---
try {
    $inicio_mes = date('Y-m-01');
    $fim_mes = date('Y-m-t');
    
    $stmt = $pdo->prepare(
        "SELECT * FROM despesas 
         WHERE id_negocio = :id 
         AND data_despesa BETWEEN :inicio AND :fim 
         ORDER BY data_despesa DESC"
    );
    $stmt->execute(['id' => $id_negocio, 'inicio' => $inicio_mes, 'fim' => $fim_mes]);
    $despesas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calcula o total
    $total_despesas = 0;
    foreach($despesas as $d) { $total_despesas += $d['valor']; }

} catch (PDOException $e) {
    die("Erro: " . mensagem_erro($e));
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <link rel="icon" type="image/svg+xml" sizes="any" href="<?= PUBLIC_URL ?>/img/agiliza-icon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Financeiro - Agiliza</title>
    <link rel="stylesheet" href="<?= arquivo_url('views/painel_dono/style_painel.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <div class="painel-container">
        <?php require APP_ROOT . '/views/painel_menu.php'; ?>

        <main class="main-content">
            <div class="pagina">
                <h2>Financeiro</h2>
                <p>Despesas deste mês. O lucro aparece em <a href="historico.php">Histórico e Vendas</a>.</p>
                <?php aviso_painel(isset($_GET['sucesso']) ? 'Despesas atualizadas.' : null); ?>

                <details class="novo" <?= $despesas ? '' : 'open' ?>>
                    <summary><i class="fas fa-plus" aria-hidden="true"></i> Nova despesa</summary>
                    <form action="processar_financeiro.php" method="POST"><?= csrf_campo() ?>
                        <input type="hidden" name="action" value="add">
                        <div class="form-group">
                            <label for="descricao">Descrição</label>
                            <input type="text" id="descricao" name="descricao" maxlength="255" placeholder="Ex: Conta de luz" required>
                        </div>
                        <div class="campos">
                            <div class="form-group">
                                <label for="valor">Valor (R$)</label>
                                <input type="number" step="0.01" min="0.01" id="valor" name="valor" placeholder="120,00" required>
                            </div>
                            <div class="form-group">
                                <label for="data_despesa">Data</label>
                                <input type="date" id="data_despesa" name="data_despesa" value="<?= date('Y-m-d') ?>" required>
                            </div>
                        </div>
                        <button type="submit" class="form-button">Lançar despesa</button>
                    </form>
                </details>

                <ul class="lista-itens">
                    <li class="item-destaque">
                        <div class="item-texto"><strong>Total do mês</strong></div>
                        <strong class="item-valor item-total">R$ <?= number_format($total_despesas, 2, ',', '.') ?></strong>
                    </li>
                    <?php foreach ($despesas as $d): ?>
                        <li>
                            <div class="item-texto">
                                <strong><?= htmlspecialchars($d['descricao']) ?></strong>
                                <span><?= date('d/m/Y', strtotime($d['data_despesa'])) ?></span>
                            </div>
                            <strong class="item-valor">R$ <?= number_format($d['valor'], 2, ',', '.') ?></strong>
                            <div class="item-acoes">
                                <?= botao_post('processar_financeiro.php', ['action' => 'delete', 'id' => $d['id']], 'acao acao-excluir', '<i class="fas fa-trash-alt" aria-hidden="true"></i>', 'Excluir esta despesa?', 'Excluir despesa') ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </main>
    </div>
</body>
</html>

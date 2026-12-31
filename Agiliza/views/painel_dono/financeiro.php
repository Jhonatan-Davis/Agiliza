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
            <h2>Controle Financeiro (Mês Atual)</h2>
            
            <div class="dashboard-grid" style="grid-template-columns: 1fr; margin-bottom: 2rem;">
                <div class="dashboard-card" style="background-color: #ffebee; border-left: 5px solid #ff5555;">
                    <h3 style="color: #c62828; margin-bottom: 0.5rem;">Total de Despesas</h3>
                    <span style="font-size: 2rem; font-weight: bold; color: #c62828;">
                        R$ -<?php echo number_format($total_despesas, 2, ',', '.'); ?>
                    </span>
                </div>
            </div>

            <div class="form-card" style="margin-bottom: 2rem;">
                <h3>Lançar Nova Despesa</h3>
                <form action="processar_financeiro.php" method="POST" class="horario-inputs" style="grid-template-columns: 2fr 1fr 1fr auto; align-items: end;"><?= csrf_campo() ?>
                    <input type="hidden" name="action" value="add">
                    
                    <div class="form-group" style="margin-bottom:0;">
                        <label>Descrição</label>
                        <input type="text" name="descricao" placeholder="Ex: Conta de Luz" required>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label>Valor (R$)</label>
                        <input type="number" step="0.01" name="valor" placeholder="0,00" required>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label>Data</label>
                        <input type="date" name="data_despesa" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <button type="submit" class="form-button" style="background-color: #ff5555; border-color: #ff5555;">Lançar Saída</button>
                </form>
            </div>

            <h3>Histórico de Despesas</h3>
            <table class="tabela-agenda">
                <thead>
                    <tr>
                        <th>Data</th>
                        <th>Descrição</th>
                        <th>Valor</th>
                        <th>Ação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($despesas) > 0): ?>
                        <?php foreach ($despesas as $d): ?>
                            <tr>
                                <td><?php echo date('d/m/Y', strtotime($d['data_despesa'])); ?></td>
                                <td><?php echo htmlspecialchars($d['descricao']); ?></td>
                                <td style="color: #dc3545; font-weight: bold;">- R$ <?php echo number_format($d['valor'], 2, ',', '.'); ?></td>
                                <td class="actions-cell">
                                    <?= botao_post('processar_financeiro.php', ['action' => 'delete', 'id' => $d['id']], 'icon-delete', '<i class="fas fa-trash-alt"></i>', 'Apagar esta despesa?', 'Excluir Despesa') ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center;">Nenhuma despesa lançada neste mês.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </main>
    </div>
</body>
</html>
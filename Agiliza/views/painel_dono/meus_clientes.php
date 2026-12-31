<?php
session_start();
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

// --- Porteiro ---
if (!isset($_SESSION['usuario_id']) || $_SESSION['funcao'] != 'dono') {
    header("Location: " . BASE_URL . "/views/login/login.php");
    exit();
}

$id_dono = $_SESSION['usuario_id'];
$id_negocio = $_SESSION['id_negocio'];


try {
    // Quem ja agendou aqui. Visita e so o que aconteceu: cancelado e futuro ficam de fora
    $sql = "
        SELECT
            u.id, u.nome, u.email, u.telefone, u.foto_perfil_url,
            COUNT(CASE WHEN a.status <> 'cancelado' AND a.data_hora_inicio <= NOW() THEN 1 END) AS visitas,
            MAX(CASE WHEN a.status <> 'cancelado' AND a.data_hora_inicio <= NOW() THEN a.data_hora_inicio END) AS ultima_visita,
            MIN(CASE WHEN a.status = 'confirmado' AND a.data_hora_inicio > NOW() THEN a.data_hora_inicio END) AS proximo
        FROM agendamentos a
        JOIN usuarios u ON a.id_cliente = u.id
        WHERE a.id_negocio = :id_negocio
        GROUP BY u.id
        ORDER BY MAX(a.data_hora_inicio) DESC
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id_negocio' => $id_negocio]);
    $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
    <title>Meus Clientes - Agiliza</title>
    <link rel="stylesheet" href="<?= arquivo_url('views/painel_dono/style_painel.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <div class="painel-container">
        <?php require APP_ROOT . '/views/painel_menu.php'; ?>

        <main class="main-content">
            <div class="pagina">
            <h2>Meus Clientes</h2>
            <p>Toque em um cliente para ver o histórico e as suas anotações.</p>

            <?php if ($clientes): ?>
                <ul class="lista-clientes">
                    <?php foreach ($clientes as $cli): ?>
                        <li>
                            <a href="detalhe_cliente.php?id=<?= (int)$cli['id'] ?>">
                                <img src="<?= htmlspecialchars(public_asset_url($cli['foto_perfil_url'] ?: 'uploads/default_perfil.png')) ?>" alt="">
                                <span class="cliente-contato">
                                    <strong><?= htmlspecialchars($cli['nome']) ?></strong>
                                    <span><?= htmlspecialchars($cli['telefone'] ?? '') ?></span>
                                    <span><?= htmlspecialchars($cli['email']) ?></span>
                                </span>
                                <span class="cliente-visitas">
                                    <strong><?= match ((int)$cli['visitas']) { 0 => 'Nenhuma visita', 1 => '1 visita', default => (int)$cli['visitas'] . ' visitas' } ?></strong>
                                    <?php if ($cli['ultima_visita']): ?>
                                        <span>Última em <?= date('d/m/Y', strtotime($cli['ultima_visita'])) ?></span>
                                    <?php endif; ?>
                                    <?php if ($cli['proximo']): ?>
                                        <span class="cliente-proximo">Próximo em <?= date('d/m/Y', strtotime($cli['proximo'])) ?></span>
                                    <?php endif; ?>
                                </span>
                                <i class="fas fa-chevron-right" aria-hidden="true"></i>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="form-card">Quem agendar com você aparece aqui.</div>
            <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html> 
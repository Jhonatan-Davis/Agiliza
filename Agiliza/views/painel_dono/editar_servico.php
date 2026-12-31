<?php
session_start();
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

// --- Porteiro ---
if (!isset($_SESSION['usuario_id']) || $_SESSION['funcao'] != 'dono') {
    header("Location: " . BASE_URL . "/views/login/login.php");
    exit();
}

// 1. Pegar o ID do serviço da URL
if (!isset($_GET['id'])) {
    die("ID do serviço não fornecido.");
}

$id_servico = $_GET['id'];
$id_negocio = $_SESSION['id_negocio'];
$id_dono = $_SESSION['usuario_id'];


// 2. Buscar os dados deste serviço no banco
try {
    $stmt = $pdo->prepare(
        "SELECT * FROM servicos WHERE id = :id_servico AND id_negocio = :id_negocio"
    );
    $stmt->execute(['id_servico' => $id_servico, 'id_negocio' => $id_negocio]);
    $servico = $stmt->fetch(PDO::FETCH_ASSOC);

    // Se o serviço não for encontrado ou não pertencer a este dono
    if (!$servico) {
        die("Serviço não encontrado ou acesso negado.");
    }
} catch (PDOException $e) {
    die("Erro ao buscar serviço: " . mensagem_erro($e));
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <link rel="icon" type="image/svg+xml" sizes="any" href="<?= PUBLIC_URL ?>/img/agiliza-icon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Serviço - Agiliza</title>
    <link rel="stylesheet" href="<?= arquivo_url('views/painel_dono/style_painel.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <div class="painel-container">
        <?php require APP_ROOT . '/views/painel_menu.php'; ?>

        <main class="main-content">
            <div class="pagina">
                <p><a href="meus_servicos.php" class="link-voltar"><i class="fas fa-chevron-left" aria-hidden="true"></i> Meus Serviços</a></p>
                <h2>Editar serviço</h2>
                <div class="form-card">
                    <form action="processar_servico.php" method="POST"><?= csrf_campo() ?>
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id_servico" value="<?= (int)$servico['id'] ?>">
                        <div class="form-group">
                            <label for="nome_servico">Nome</label>
                            <input type="text" id="nome_servico" name="nome_servico" maxlength="180" placeholder="Ex: Corte masculino" value="<?= htmlspecialchars($servico['nome_servico'] ?? '') ?>" required>
                        </div>
                        <div class="campos">
                            <div class="form-group">
                                <label for="preco">Preço (R$)</label>
                                <input type="number" step="0.01" min="0" id="preco" name="preco" placeholder="35,50" value="<?= htmlspecialchars($servico['preco'] ?? '') ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="duracao_minutos">Duração (minutos)</label>
                                <input type="number" min="5" id="duracao_minutos" name="duracao_minutos" placeholder="30" value="<?= htmlspecialchars($servico['duracao_minutos'] ?? '') ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="frequencia_retorno">Lembrar de voltar em (dias) <span>opcional</span></label>
                                <input type="number" min="1" id="frequencia_retorno" name="frequencia_retorno" placeholder="30" value="<?= htmlspecialchars($servico['frequencia_retorno_dias'] ?? '') ?>">
                            </div>
                        </div>
                        <button type="submit" class="form-button">Salvar alterações</button>
                    </form>
                </div>
            </div>
        </main>
    </div>
</body>
</html>

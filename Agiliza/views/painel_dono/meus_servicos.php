<?php
session_start();
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
require_once APP_ROOT . '/config/negocio.php';

// --- O "Porteiro" do Dono ---
if (!isset($_SESSION['usuario_id']) || $_SESSION['funcao'] != 'dono') {
    header("Location: " . BASE_URL . "/views/login/login.php");
    exit();
}

$id_negocio = $_SESSION['id_negocio'];
$id_dono = $_SESSION['usuario_id'];


// --- 2. Busca os serviços ATUAIS ---
try {
    $stmt = $pdo->prepare(
        "SELECT * FROM servicos WHERE id_negocio = :id_negocio ORDER BY nome_servico ASC"
    );
    $stmt->execute(['id_negocio' => $id_negocio]);
    $servicos = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Erro ao buscar serviços: " . mensagem_erro($e));
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <link rel="icon" type="image/svg+xml" sizes="any" href="<?= PUBLIC_URL ?>/img/agiliza-icon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meus Serviços - Agiliza</title>
    <link rel="stylesheet" href="<?= arquivo_url('views/painel_dono/style_painel.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <div class="painel-container">
        <?php require APP_ROOT . '/views/painel_menu.php'; ?>

        <main class="main-content">
            <div class="pagina">
                <h2>Meus Serviços</h2>
                <p>É o que os clientes podem agendar com você.</p>
                <?php mostrar_pendencias($pdo, (int)$id_negocio); ?>
                <?php aviso_painel(isset($_GET['sucesso']) ? 'Serviços atualizados.' : null); ?>
                <?php aviso_painel($_GET['erro'] ?? null, true); ?>

                <details class="novo" <?= $servicos ? '' : 'open' ?>>
                    <summary><i class="fas fa-plus" aria-hidden="true"></i> Novo serviço</summary>
                    <form action="processar_servico.php" method="POST"><?= csrf_campo() ?>
                        <input type="hidden" name="action" value="add">
                        <div class="form-group">
                            <label for="nome_servico">Nome</label>
                            <input type="text" id="nome_servico" name="nome_servico" maxlength="180" placeholder="Ex: Corte masculino" required>
                        </div>
                        <div class="campos">
                            <div class="form-group">
                                <label for="preco">Preço (R$)</label>
                                <input type="number" step="0.01" min="0" id="preco" name="preco" placeholder="35,50" required>
                            </div>
                            <div class="form-group">
                                <label for="duracao_minutos">Duração (minutos)</label>
                                <input type="number" min="5" id="duracao_minutos" name="duracao_minutos" placeholder="30" required>
                            </div>
                            <div class="form-group">
                                <label for="frequencia_retorno">Lembrar de voltar em (dias) <span>opcional</span></label>
                                <input type="number" min="1" id="frequencia_retorno" name="frequencia_retorno" placeholder="30">
                            </div>
                        </div>
                        <button type="submit" class="form-button">Cadastrar serviço</button>
                    </form>
                </details>

                <?php if ($servicos): ?>
                    <ul class="lista-itens">
                        <?php foreach ($servicos as $servico): ?>
                            <li>
                                <div class="item-texto">
                                    <strong><?= htmlspecialchars($servico['nome_servico']) ?></strong>
                                    <span><?= (int)$servico['duracao_minutos'] ?> minutos</span>
                                    <?php if ($servico['frequencia_retorno_dias']): ?>
                                        <span>Lembra o cliente de voltar em <?= (int)$servico['frequencia_retorno_dias'] ?> dias</span>
                                    <?php endif; ?>
                                </div>
                                <strong class="item-valor">R$ <?= number_format($servico['preco'], 2, ',', '.') ?></strong>
                                <div class="item-acoes">
                                    <a href="editar_servico.php?id=<?= (int)$servico['id'] ?>" class="acao" title="Editar serviço" aria-label="Editar serviço"><i class="fas fa-pen" aria-hidden="true"></i></a>
                                    <?= botao_post('processar_servico.php', ['action' => 'delete', 'id' => $servico['id']], 'acao acao-excluir', '<i class="fas fa-trash-alt" aria-hidden="true"></i>', 'Excluir este serviço?', 'Excluir serviço') ?>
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

<?php
session_start();
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
require_once APP_ROOT . '/config/negocio.php';

// --- Porteiro ---
if (!isset($_SESSION['usuario_id']) || $_SESSION['funcao'] != 'dono') {
    header("Location: " . BASE_URL . "/views/login/login.php");
    exit();
}

$id_negocio = $_SESSION['id_negocio'];
$id_dono = $_SESSION['usuario_id'];

try {
    // 1. Busca a equipe ATUAL
    $stmt_equipe = $pdo->prepare(
        "SELECT u.id, u.nome, u.email, u.foto_perfil_url
         FROM usuarios u
         JOIN negocio_membros m ON u.id = m.id_usuario
         WHERE m.id_negocio = :id_negocio AND m.funcao = 'funcionario'"
    );
    $stmt_equipe->execute(['id_negocio' => $id_negocio]);
    $equipe = $stmt_equipe->fetchAll(PDO::FETCH_ASSOC);

    // Convites que ainda não foram aceitos. Mostra só o e-mail que o próprio dono digitou.
    $stmt_convites = $pdo->prepare(
        "SELECT u.id, u.email FROM convites_equipe c JOIN usuarios u ON u.id = c.id_usuario
         WHERE c.id_negocio = :id_negocio ORDER BY c.criado_em"
    );
    $stmt_convites->execute(['id_negocio' => $id_negocio]);
    $convites = $stmt_convites->fetchAll(PDO::FETCH_ASSOC);

    // 2. Verifica se o Dono JÁ ESTÁ na lista de funcionários
    $dono_ja_e_funcionario = false;
    foreach ($equipe as $membro) {
        if ($membro['id'] == $id_dono) {
            $dono_ja_e_funcionario = true;
            break;
        }
    }

} catch (PDOException $e) {
    die("Erro ao buscar equipe: " . mensagem_erro($e));
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <link rel="icon" type="image/svg+xml" sizes="any" href="<?= PUBLIC_URL ?>/img/agiliza-icon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Minha Equipe - Agiliza</title>
    <link rel="stylesheet" href="<?= arquivo_url('views/painel_dono/style_painel.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <div class="painel-container">
        <?php require APP_ROOT . '/views/painel_menu.php'; ?>

        <main class="main-content">
            <div class="pagina">
                <h2>Minha Equipe</h2>
                <p>Quem está aqui recebe agendamentos dos clientes.</p>
                <?php mostrar_pendencias($pdo, (int)$id_negocio); ?>
                <?php
                    aviso_painel([
                        '1' => 'Funcionário adicionado à equipe.',
                        'convite' => 'Esta pessoa já tem conta no Agiliza. Enviamos um convite, que aparece na tela inicial do site quando ela entrar.',
                        'dono_adicionado' => 'Você entrou na equipe e já pode receber agendamentos.',
                        'dono_removido' => 'Você saiu da equipe e não recebe mais agendamentos.'
                    ][is_string($_GET['sucesso'] ?? null) ? $_GET['sucesso'] : ''] ?? null);
                    aviso_painel($_GET['erro'] ?? null, true);
                    $pendentes = (int)($_GET['pendentes'] ?? 0);
                ?>
                <?php if (isset($_GET['removido']) && $pendentes > 0): ?>
                    <div class="aviso-painel aviso-erro">Removido da equipe. Horários futuros ainda marcados com essa pessoa: <?= $pendentes ?>. Abra a <a href="agenda_completa.php">Agenda Completa</a> para remarcar com outro profissional ou cancelar.</div>
                <?php else: aviso_painel(isset($_GET['removido']) ? 'Removido da equipe.' : null); ?>
                <?php endif; ?>

                <details class="novo">
                    <summary><i class="fas fa-plus" aria-hidden="true"></i> Novo funcionário</summary>
                    <form action="processar_add_funcionario.php" method="POST"><?= csrf_campo() ?>
                        <div class="form-group">
                            <label for="nome">Nome</label>
                            <input type="text" id="nome" name="nome" autocomplete="off" required>
                        </div>
                        <div class="campos">
                            <div class="form-group">
                                <label for="email">E-mail para entrar</label>
                                <input type="email" id="email" name="email" autocomplete="off" required>
                            </div>
                            <div class="form-group">
                                <label for="senha">Senha provisória</label>
                                <input type="password" id="senha" name="senha" autocomplete="new-password" required>
                            </div>
                        </div>
                        <button type="submit" class="form-button">Adicionar à equipe</button>
                    </form>
                </details>

                <ul class="lista-itens">
                    <?php if (!$dono_ja_e_funcionario): ?>
                        <li class="item-destaque">
                            <div class="item-texto">
                                <strong>Você também atende clientes?</strong>
                                <span>Entre na equipe para eles poderem agendar com você.</span>
                            </div>
                            <form action="processar_dono_como_func.php" method="POST"><?= csrf_campo() ?>
                                <button type="submit" class="form-button">Entrar na equipe</button>
                            </form>
                        </li>
                    <?php endif; ?>
                    <?php foreach ($equipe as $membro): ?>
                        <li>
                            <img src="<?= htmlspecialchars(public_asset_url($membro['foto_perfil_url'] ?: 'uploads/default_perfil.png')) ?>" alt="">
                            <div class="item-texto">
                                <strong><?= htmlspecialchars($membro['nome']) ?><?= $membro['id'] == $id_dono ? ' (você)' : '' ?></strong>
                                <span><?= htmlspecialchars($membro['email']) ?></span>
                            </div>
                            <div class="item-acoes">
                                <?php if ($membro['id'] == $id_dono): ?>
                                    <?= botao_post('processar_remover_dono_como_func.php', [], 'link-remover', 'Sair da equipe', 'Sair da equipe? Os clientes não vão mais poder agendar com você.', 'Sair da equipe') ?>
                                <?php else: ?>
                                    <?= botao_post('processar_remover_funcionario.php', ['id' => $membro['id']], 'acao acao-excluir', '<i class="fas fa-trash-alt" aria-hidden="true"></i>', 'Remover esta pessoa da equipe?', 'Remover da equipe') ?>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                    <?php foreach ($convites as $convite): ?>
                        <li>
                            <div class="item-texto">
                                <strong>Convite aguardando resposta</strong>
                                <span><?= htmlspecialchars($convite['email']) ?></span>
                            </div>
                            <div class="item-acoes">
                                <?= botao_post('processar_remover_funcionario.php', ['id' => $convite['id']], 'acao acao-excluir', '<i class="fas fa-trash-alt" aria-hidden="true"></i>', 'Cancelar este convite?', 'Cancelar convite') ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </main>
    </div>
</body>
</html>

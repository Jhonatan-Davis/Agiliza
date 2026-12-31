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

// [NOVO] Verifica se o Dono está "emprestando" esta página
$e_dono = ($_SESSION['funcao'] == 'dono');

$id_funcionario = $_SESSION['usuario_id']; // Pega o ID de quem está logado

// --- Busca os dados ATUAIS ---
try {
    $stmt = $pdo->prepare("SELECT nome, email, foto_perfil_url FROM usuarios WHERE id = :id");
    $stmt->execute(['id' => $id_funcionario]);
    $funcionario = $stmt->fetch(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("SELECT nome_negocio FROM negocios WHERE id = :id");
    $stmt->execute(['id' => $_SESSION['id_negocio'] ?? 0]);
    $nome_negocio = $stmt->fetchColumn();

    // As mesmas fotos que o cliente ve ao escolher o profissional
    $stmt = $pdo->prepare("SELECT url_imagem FROM portfolio_fotos WHERE id_funcionario = :id AND destaque_popup = 1 LIMIT 4");
    $stmt->execute(['id' => $id_funcionario]);
    $destaques = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    die("Erro ao buscar dados: " . mensagem_erro($e));
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <link rel="icon" type="image/svg+xml" sizes="any" href="<?= PUBLIC_URL ?>/img/agiliza-icon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Perfil - Agiliza</title>
    <link rel="stylesheet" href="<?= arquivo_url('views/painel_dono/style_painel.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <div class="painel-container">
        <?php require APP_ROOT . '/views/painel_menu.php'; ?>

        <main class="main-content">
            <?php
                $avisos = array_intersect_key($_SESSION, array_flip(['erro_perfil', 'erro_senha', 'sucesso_senha']));
                unset($_SESSION['erro_perfil'], $_SESSION['erro_senha'], $_SESSION['sucesso_senha']);
            ?>
            <div class="pagina">
                <h2>Meu Perfil</h2>
                <p>Mude sua foto, seus dados e sua senha.</p>
                <?php
                    aviso_painel($avisos['erro_perfil'] ?? $avisos['erro_senha'] ?? null, true);
                    aviso_painel($avisos['sucesso_senha'] ?? (isset($_GET['sucesso']) ? 'Perfil atualizado.' : null));
                    $tem_foto = !empty($funcionario['foto_perfil_url']);
                ?>

                <div class="perfil">
                    <section class="cracha" aria-label="Como o cliente vê você">
                        <div class="cracha-foto">
                            <i class="fas fa-user" aria-hidden="true"></i>
                            <img id="ver-foto" src="<?= $tem_foto ? htmlspecialchars(public_asset_url($funcionario['foto_perfil_url'])) : '' ?>" alt="Sua foto" <?= $tem_foto ? '' : 'hidden' ?>>
                            <input type="file" id="foto_perfil" name="foto_perfil" form="form-perfil" accept="image/*" data-mostrar="ver-foto">
                            <label for="foto_perfil"><i class="fas fa-camera" aria-hidden="true"></i> <?= $tem_foto ? 'Trocar foto' : 'Adicionar foto' ?></label>
                        </div>
                        <div class="cracha-texto">
                            <p class="cracha-salvar" id="foto-pendente" role="status" hidden>Foto nova escolhida. Falta salvar.</p>
                            <strong><?= htmlspecialchars(nome_curto($funcionario['nome'])) ?></strong>
                            <?php if ($nome_negocio): ?><span><?= htmlspecialchars($nome_negocio) ?></span><?php endif; ?>
                            <?php if ($destaques): ?>
                                <div class="cracha-fotos">
                                    <?php foreach ($destaques as $url): ?><img src="<?= htmlspecialchars(public_asset_url($url)) ?>" alt=""><?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            <p>É assim que o cliente vê você ao agendar. <a href="meu_portfolio.php"><?= $destaques ? 'Mudar fotos em destaque' : 'Mostrar fotos do seu trabalho' ?></a></p>
                        </div>
                    </section>

                    <div class="conta">
                        <form id="form-perfil" action="processar_perfil_funcionario.php" method="POST" enctype="multipart/form-data"><?= csrf_campo() ?>
                            <input type="hidden" name="action" value="salvar_perfil">
                            <h3>Seus dados</h3>
                            <div class="form-group">
                                <label for="nome">Nome completo</label>
                                <input type="text" id="nome" name="nome" value="<?= htmlspecialchars($funcionario['nome']) ?>" autocomplete="name" required>
                            </div>
                            <div class="form-group">
                                <label for="email">E-mail <span>usado para entrar</span></label>
                                <input type="email" id="email" name="email" value="<?= htmlspecialchars($funcionario['email']) ?>" autocomplete="email" required>
                            </div>
                            <button type="submit" class="form-button">Salvar alterações</button>
                        </form>

                        <details <?= isset($avisos['erro_senha']) ? 'open' : '' ?>>
                            <summary>
                                <span><strong>Senha</strong> Troque quando precisar</span>
                                <i class="fas fa-chevron-down" aria-hidden="true"></i>
                            </summary>
                            <form action="processar_perfil_funcionario.php" method="POST"><?= csrf_campo() ?>
                                <input type="hidden" name="action" value="mudar_senha">
                                <div class="form-group">
                                    <label for="senha_atual">Senha atual</label>
                                    <input type="password" id="senha_atual" name="senha_atual" autocomplete="current-password" required>
                                </div>
                                <div class="form-group">
                                    <label for="nova_senha">Nova senha</label>
                                    <input type="password" id="nova_senha" name="nova_senha" autocomplete="new-password" pattern="(?=.*[A-Z])(?=.*[0-9]).{6,}" title="Pelo menos 6 caracteres, com 1 letra maiúscula e 1 número" aria-describedby="regras-senha" required>
                                    <small id="regras-senha">Pelo menos 6 caracteres, com 1 letra maiúscula e 1 número.</small>
                                </div>
                                <div class="form-group">
                                    <label for="confirmar_nova_senha">Repita a nova senha</label>
                                    <input type="password" id="confirmar_nova_senha" name="confirmar_nova_senha" autocomplete="new-password" required>
                                </div>
                                <button type="submit" class="form-button">Alterar senha</button>
                            </form>
                        </details>

                        <a class="conta-excluir" href="<?= BASE_URL ?>/views/institucional/excluir_conta.php">
                            <span>Excluir minha conta</span>
                            <i class="fas fa-chevron-right" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <script>
        document.getElementById('foto_perfil').addEventListener('change', (evento) => {
            document.getElementById('foto-pendente').hidden = !evento.target.files[0];
        });
    </script>
</body>
</html>

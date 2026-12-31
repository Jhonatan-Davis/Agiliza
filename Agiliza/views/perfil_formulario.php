<?php
// Foto, dados e senha: a mesma tela para o cliente, o funcionario e o dono.
// Espera $pessoa (nome, email, foto_perfil_url), $acao_perfil (para onde envia) e $cartao (HTML abaixo do nome).
if (!isset($pessoa, $acao_perfil, $cartao)) {
    die("Acesso negado.");
}
$avisos = array_intersect_key($_SESSION, array_flip(['erro_perfil', 'erro_senha', 'sucesso_senha']));
unset($_SESSION['erro_perfil'], $_SESSION['erro_senha'], $_SESSION['sucesso_senha']);
$erro_perfil = $avisos['erro_perfil'] ?? $avisos['erro_senha'] ?? null;
$certo_perfil = $avisos['sucesso_senha'] ?? (isset($_GET['sucesso']) ? 'Perfil atualizado.' : null);
$tem_foto = !empty($pessoa['foto_perfil_url']);
?>
<?php if ($erro_perfil): ?>
    <div class="aviso-painel aviso-erro" role="alert"><?= htmlspecialchars($erro_perfil) ?></div>
<?php elseif ($certo_perfil): ?>
    <div class="aviso-painel" role="status"><?= htmlspecialchars($certo_perfil) ?></div>
<?php endif; ?>

<div class="perfil">
    <section class="cracha" aria-label="Seu cartão">
        <div class="cracha-foto">
            <i class="fas fa-user" aria-hidden="true"></i>
            <img id="ver-foto" src="<?= $tem_foto ? htmlspecialchars(public_asset_url($pessoa['foto_perfil_url'])) : '' ?>" alt="Sua foto" <?= $tem_foto ? '' : 'hidden' ?>>
            <input type="file" id="foto_perfil" name="foto_perfil" form="form-perfil" accept="image/*">
            <label for="foto_perfil"><i class="fas fa-camera" aria-hidden="true"></i> <?= $tem_foto ? 'Trocar foto' : 'Adicionar foto' ?></label>
        </div>
        <div class="cracha-texto">
            <p class="cracha-salvar" id="foto-pendente" role="status" hidden>Foto nova escolhida. Falta salvar.</p>
            <strong><?= htmlspecialchars(nome_curto($pessoa['nome'])) ?></strong>
            <?= $cartao ?>
        </div>
    </section>

    <div class="conta">
        <form id="form-perfil" action="<?= $acao_perfil ?>" method="POST" enctype="multipart/form-data"><?= csrf_campo() ?>
            <input type="hidden" name="action" value="salvar_perfil">
            <h3>Seus dados</h3>
            <div class="form-group">
                <label for="nome">Nome completo</label>
                <input type="text" class="search-input" id="nome" name="nome" value="<?= htmlspecialchars($pessoa['nome']) ?>" autocomplete="name" required>
            </div>
            <div class="form-group">
                <label for="email">E-mail <span>usado para entrar</span></label>
                <input type="email" class="search-input" id="email" name="email" value="<?= htmlspecialchars($pessoa['email']) ?>" autocomplete="email" required>
            </div>
            <button type="submit" class="form-button">Salvar alterações</button>
        </form>

        <details <?= isset($avisos['erro_senha']) ? 'open' : '' ?>>
            <summary>
                <span><strong>Senha</strong> Troque quando precisar</span>
                <i class="fas fa-chevron-down" aria-hidden="true"></i>
            </summary>
            <form action="<?= $acao_perfil ?>" method="POST"><?= csrf_campo() ?>
                <input type="hidden" name="action" value="mudar_senha">
                <div class="form-group">
                    <label for="senha_atual">Senha atual</label>
                    <input type="password" class="search-input" id="senha_atual" name="senha_atual" autocomplete="current-password" required>
                </div>
                <div class="form-group">
                    <label for="nova_senha">Nova senha</label>
                    <input type="password" class="search-input" id="nova_senha" name="nova_senha" autocomplete="new-password" pattern="(?=.*[A-Z])(?=.*[0-9]).{6,}" title="Pelo menos 6 caracteres, com 1 letra maiúscula e 1 número" aria-describedby="regras-senha" required>
                    <small id="regras-senha">Pelo menos 6 caracteres, com 1 letra maiúscula e 1 número.</small>
                </div>
                <div class="form-group">
                    <label for="confirmar_nova_senha">Repita a nova senha</label>
                    <input type="password" class="search-input" id="confirmar_nova_senha" name="confirmar_nova_senha" autocomplete="new-password" required>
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
<script>
    // A foto escolhida aparece na hora, mas so vale depois de salvar
    document.getElementById('foto_perfil').addEventListener('change', (evento) => {
        const arquivo = evento.target.files[0];
        document.getElementById('foto-pendente').hidden = !arquivo;
        if (arquivo) {
            const imagem = document.getElementById('ver-foto');
            imagem.src = URL.createObjectURL(arquivo);
            imagem.hidden = false;
        }
    });
</script>

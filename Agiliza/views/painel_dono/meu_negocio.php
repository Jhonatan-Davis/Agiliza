<?php
session_start();
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
require_once APP_ROOT . '/config/negocio.php';
require_once APP_ROOT . '/config/documento.php';

// --- Porteiro ---
if (!isset($_SESSION['usuario_id']) || $_SESSION['funcao'] != 'dono') {
    header("Location: " . BASE_URL . "/views/login/login.php");
    exit();
}

$id_negocio = $_SESSION['id_negocio'];
$id_dono = $_SESSION['usuario_id'];

// --- Busca os dados ATUAIS do negócio ---
try {
    $stmt = $pdo->prepare("SELECT n.*, u.cpf_mascara FROM negocios n JOIN usuarios u ON u.id = n.id_dono WHERE n.id = :id_negocio");
    $stmt->execute(['id_negocio' => $id_negocio]);
    $negocio = $stmt->fetch(PDO::FETCH_ASSOC);
    $faltam = pendencias_obrigatorias($pdo, (int)$id_negocio);
} catch (PDOException $e) {
    die("Erro ao buscar negócio: " . mensagem_erro($e));
}
$aviso_documento = $_SESSION['aviso_documento'] ?? null;
unset($_SESSION['aviso_documento']);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <link rel="icon" type="image/svg+xml" sizes="any" href="<?= PUBLIC_URL ?>/img/agiliza-icon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Negócio - Agiliza</title>
    <link rel="stylesheet" href="<?= arquivo_url('views/painel_dono/style_painel.css') ?>">
    <link rel="stylesheet" href="<?= arquivo_url('views/painel_dono/meu_negocio.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <div class="painel-container">
        <?php require APP_ROOT . '/views/painel_menu.php'; ?>

        <main class="main-content">
            <div class="negocio">
            <h2>Meu Negócio</h2>
            <p>É assim que os clientes encontram você. Troque as imagens e os dados aqui mesmo.</p>
            <?php mostrar_pendencias($pdo, (int)$id_negocio); ?>
            <?php foreach (['erro_negocio' => ' aviso-erro', 'sucesso_negocio' => ''] as $chave => $classe): ?>
                <?php if (isset($_SESSION[$chave])): ?>
                    <div class="aviso-painel<?= $classe ?>" role="status"><?= htmlspecialchars($_SESSION[$chave]) ?></div>
                    <?php unset($_SESSION[$chave]); ?>
                <?php endif; ?>
            <?php endforeach; ?>

            <form action="processar_meu_negocio.php" method="POST" enctype="multipart/form-data" id="form-negocio"><?= csrf_campo() ?>
                <fieldset class="edicao-negocio" <?= $faltam ? 'disabled' : '' ?>>

                <section class="vitrine" aria-label="Como o cliente vê">
                    <div class="vitrine-capa">
                        <img id="ver-capa" alt="" <?= $negocio['capa_url'] ? 'src="' . htmlspecialchars(public_asset_url($negocio['capa_url'])) . '"' : 'hidden' ?>>
                        <input type="file" id="capa" name="capa" accept="image/*" data-ver="ver-capa">
                        <label for="capa"><i class="fas fa-camera" aria-hidden="true"></i> <?= $negocio['capa_url'] ? 'Trocar capa' : 'Adicionar capa' ?></label>
                    </div>
                    <div class="vitrine-dados">
                        <div class="vitrine-foto">
                            <i class="fas fa-store" aria-hidden="true"></i>
                            <img id="ver-foto" alt="" <?= $negocio['foto_perfil_url'] ? 'src="' . htmlspecialchars(public_asset_url($negocio['foto_perfil_url'])) . '"' : 'hidden' ?>>
                            <input type="file" id="foto_perfil" name="foto_perfil" accept="image/*" data-ver="ver-foto">
                            <label for="foto_perfil" title="<?= $negocio['foto_perfil_url'] ? 'Trocar foto' : 'Adicionar foto' ?>"><i class="fas fa-camera" aria-hidden="true"></i><span><?= $negocio['foto_perfil_url'] ? 'Trocar foto' : 'Adicionar foto' ?></span></label>
                        </div>
                        <div class="vitrine-texto">
                            <strong data-copia="nome_negocio"><?= htmlspecialchars($negocio['nome_negocio']) ?></strong>
                            <?= selo_verificado($negocio) ?>
                            <span data-copia="endereco_texto"><?= htmlspecialchars($negocio['endereco_texto'] ?? '') ?></span>
                        </div>
                        <div class="vitrine-contatos" aria-hidden="true">
                            <?php foreach (['whatsapp' => 'whatsapp', 'instagram' => 'instagram', 'facebook' => 'facebook-f'] as $campo => $icone): ?>
                                <i class="fab fa-<?= $icone ?>" data-aparece="<?= $campo ?>" <?= empty($negocio[$campo]) ? 'hidden' : '' ?>></i>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>
                <p class="erro-imagem" id="erro-imagem" role="alert" hidden></p>

                <div class="blocos">
                    <section class="bloco">
                        <div class="bloco-titulo">
                            <h3>Nome</h3>
                            <p>Aparece na busca e no topo do seu perfil.</p>
                        </div>
                        <div class="form-group">
                            <label for="nome_negocio">Nome do negócio</label>
                            <input type="text" id="nome_negocio" name="nome_negocio" maxlength="180" value="<?= htmlspecialchars($negocio['nome_negocio']) ?>" required>
                        </div>
                    </section>

                    <section class="bloco">
                        <div class="bloco-titulo">
                            <h3>Localização</h3>
                            <p>Ajuda o cliente a chegar até você.</p>
                        </div>
                        <div>
                            <div class="form-group">
                                <label for="endereco_texto">Endereço</label>
                                <input type="text" id="endereco_texto" name="endereco_texto" maxlength="255" placeholder="Rua, número, bairro e cidade" value="<?= htmlspecialchars($negocio['endereco_texto'] ?? '') ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="ponto_referencia">Ponto de referência <span>opcional</span></label>
                                <input type="text" id="ponto_referencia" name="ponto_referencia" maxlength="255" placeholder="Ex: ao lado da padaria" value="<?= htmlspecialchars($negocio['ponto_referencia'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label for="link_maps">Link do Google Maps <span>opcional</span></label>
                                <input type="text" id="link_maps" name="link_maps" inputmode="url" aria-describedby="ajuda-maps" value="<?= htmlspecialchars($negocio['link_maps'] ?? '') ?>">
                                <small id="ajuda-maps">No Google Maps, abra a sua loja, toque em Compartilhar e cole o link aqui.</small>
                            </div>
                        </div>
                    </section>

                    <section class="bloco">
                        <div class="bloco-titulo">
                            <h3>Contato e redes</h3>
                            <p>Os ícones aparecem no seu perfil só quando o campo está preenchido.</p>
                        </div>
                        <div>
                            <?php foreach ([
                                'whatsapp' => ['WhatsApp', 'whatsapp', 'DDD e número, ex: 64999998888', 'tel'],
                                'instagram' => ['Instagram', 'instagram', 'https://instagram.com/seu_negocio', 'url'],
                                'facebook' => ['Facebook', 'facebook-f', 'https://facebook.com/sua_pagina', 'url'],
                            ] as $campo => [$rotulo, $icone, $exemplo, $teclado]): ?>
                                <div class="form-group campo-icone">
                                    <label for="<?= $campo ?>"><?= $rotulo ?> <span>opcional</span></label>
                                    <i class="fab fa-<?= $icone ?>" aria-hidden="true"></i>
                                    <input type="text" id="<?= $campo ?>" name="<?= $campo ?>" inputmode="<?= $teclado ?>" placeholder="<?= $exemplo ?>" value="<?= htmlspecialchars($negocio[$campo] ?? '') ?>">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                </div>

                <div class="barra-salvar">
                    <span id="estado-edicao" role="status"></span>
                    <a href="<?= BASE_URL ?>/views/cliente/perfil_negocio.php?id=<?= (int)$id_negocio ?>" target="_blank">Ver como cliente</a>
                    <button type="submit" class="form-button">Salvar alterações</button>
                </div>

                </fieldset>
            </form>

            <section class="blocos bloco documento" id="documento">
                <div class="bloco-titulo">
                    <h3>CPF ou CNPJ</h3>
                    <p>Um dos dois é necessário para aparecer na busca. Os clientes não veem o número.</p>
                </div>
                <div>
                    <?php if ($aviso_documento): ?>
                        <div class="aviso-painel<?= $aviso_documento['erro'] ? ' aviso-erro' : '' ?>" role="status"><?= htmlspecialchars($aviso_documento['texto']) ?></div>
                    <?php endif; ?>
                    <?php if ($negocio['cpf_mascara']): ?>
                        <p><strong>CPF</strong> <?= htmlspecialchars($negocio['cpf_mascara']) ?></p>
                    <?php endif; ?>
                    <?php if ($negocio['cnpj']): ?>
                        <p><strong>CNPJ</strong> <?= htmlspecialchars(formatar_cnpj($negocio['cnpj'])) ?></p>
                        <p><?= [
                            'pendente' => 'Estamos conferindo. Se tudo estiver certo, o selo de negócio verificado aparece no seu perfil.',
                            'verificado' => 'Conferido: o selo aparece no seu perfil e na busca. Se você mudar o nome do negócio, conferimos de novo.',
                            'recusado' => 'Não conseguimos confirmar este CNPJ. Confira o número ou informe seu CPF.'
                        ][$negocio['verificacao']] ?? '' ?></p>
                    <?php else: ?>
                        <p>Com CNPJ, seu negócio pode ganhar o selo de negócio verificado. Quem é MEI já tem um.</p>
                    <?php endif; ?>
                    <details <?= !empty($aviso_documento['erro']) ? 'open' : '' ?>>
                        <summary><?= match (true) {
                            (bool)$negocio['cnpj'] => 'Trocar o CNPJ ou o CPF',
                            (bool)$negocio['cpf_mascara'] => 'Adicionar CNPJ ou corrigir o CPF',
                            default => 'Informar o CPF ou CNPJ'
                        } ?></summary>
                        <form action="processar_verificacao.php" method="POST"><?= csrf_campo() ?>
                            <div class="form-group">
                                <label for="campo_documento">Digite o CNPJ ou o CPF</label>
                                <input type="text" id="campo_documento" name="documento" maxlength="18" autocomplete="off" required>
                            </div>
                            <button type="submit" class="form-button">Salvar documento</button>
                        </form>
                    </details>
                    <?php if ($negocio['cnpj']): ?>
                        <?= botao_post('processar_verificacao.php', ['action' => 'remover'], 'link-remover', 'Apagar o CNPJ', 'Apagar o CNPJ? O negócio perde o selo.', 'Apagar o CNPJ') ?>
                    <?php endif; ?>
                </div>
            </section>
            </div>
        </main>
    </div>

    <?php if ($faltam) { require __DIR__ . '/popup_completar.php'; } ?>

    <script>
        // A vitrine do topo acompanha o que e digitado e escolhido no formulario
        (() => {
            const form = document.getElementById('form-negocio');
            const estado = document.getElementById('estado-edicao');
            const erro = document.getElementById('erro-imagem');

            form.addEventListener('input', (e) => {
                estado.textContent = 'Alterações ainda não salvas';
                const campo = e.target;
                const copia = form.querySelector(`[data-copia="${campo.name}"]`);
                if (copia) copia.textContent = campo.value;
                const icone = form.querySelector(`[data-aparece="${campo.name}"]`);
                if (icone) icone.hidden = campo.value.trim() === '';
            });

            form.querySelectorAll('[data-ver]').forEach((campo) => {
                const imagem = document.getElementById(campo.dataset.ver);
                const atual = imagem.getAttribute('src');
                campo.addEventListener('change', () => {
                    const arquivo = campo.files[0];
                    const grande = arquivo && arquivo.size > 5 * 1024 * 1024;
                    erro.hidden = !grande;
                    erro.textContent = grande ? 'A imagem deve ter no máximo 5 MB. Escolha outra.' : '';
                    if (grande) campo.value = '';
                    const nova = arquivo && !grande ? URL.createObjectURL(arquivo) : atual;
                    imagem.hidden = !nova;
                    if (nova) imagem.src = nova;
                });
            });
        })();
    </script>
</body>
</html>

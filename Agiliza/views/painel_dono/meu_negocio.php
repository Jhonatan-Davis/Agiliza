<?php
session_start();
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
require_once APP_ROOT . '/config/documento.php';

// --- Porteiro ---
if (!isset($_SESSION['usuario_id']) || $_SESSION['funcao'] != 'dono') {
    header("Location: " . BASE_URL . "/views/login/login.php");
    exit();
}

$id_negocio = $_SESSION['id_negocio'];
$id_dono = $_SESSION['usuario_id'];

// ============================================================
// [A CORREÇÃO ESTÁ AQUI]
// Este bloco estava faltando. Ele verifica se o botão deve aparecer.
// ============================================================
// ============================================================

// --- Busca os dados ATUAIS do negócio ---
try {
    $stmt = $pdo->prepare("SELECT n.*, u.cpf_mascara FROM negocios n JOIN usuarios u ON u.id = n.id_dono WHERE n.id = :id_negocio");
    $stmt->execute(['id_negocio' => $id_negocio]);
    $negocio = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Erro ao buscar negócio: " . mensagem_erro($e));
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <link rel="icon" type="image/svg+xml" sizes="any" href="<?= PUBLIC_URL ?>/img/agiliza-icon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Negócio - Agiliza</title>
    <link rel="stylesheet" href="<?= arquivo_url('views/painel_dono/style_painel.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <div class="painel-container">
        <?php require APP_ROOT . '/views/painel_menu.php'; ?>

        <main class="main-content">
            <h2>Meu Negócio</h2>
            <p>Edite as informações públicas do seu estabelecimento.</p>
            
            <?php
                if (isset($_SESSION['erro_negocio'])) {
                    echo '<div class="error-message auto-dismiss-message" style="background-color: #ff3333; color: white; padding: 0.75rem; border-radius: 6px; margin-bottom: 1rem;">'.$_SESSION['erro_negocio'].'</div>';
                    unset($_SESSION['erro_negocio']);
                }
                if (isset($_SESSION['sucesso_negocio'])) {
                    echo '<div class="error-message auto-dismiss-message" style="background-color: #4CAF50; color: white; padding: 0.75rem; border-radius: 6px; margin-bottom: 1rem;">'.$_SESSION['sucesso_negocio'].'</div>';
                    unset($_SESSION['sucesso_negocio']);
                }
            ?>

            <div class="form-card">
                <form action="processar_meu_negocio.php" method="POST" enctype="multipart/form-data"><?= csrf_campo() ?>
                    
                    <div class="form-group">
                        <label for="nome_negocio">Nome do Negócio</label>
                        <input type="text" id="nome_negocio" name="nome_negocio" 
                               value="<?php echo htmlspecialchars($negocio['nome_negocio']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Foto de Perfil do Comércio (Quadrada)</label>
                        <div class="form-group-file">
                            <input type="file" id="foto_perfil" name="foto_perfil" class="file-input-hidden" accept="image/*" 
                                   onchange="updateFilename(this.id, 'filename-perfil')">
                            <label for="foto_perfil" class="file-input-label">Escolher arquivo</label>
                            <span class="file-input-filename" id="filename-perfil">Nenhum arquivo escolhido</span>
                        </div>
                        <?php if (!empty($negocio['foto_perfil_url'])): ?>
                            <div class="preview-container">
                                <img src="<?php echo public_asset_url($negocio['foto_perfil_url']); ?>" alt="Foto de Perfil Atual" class="preview-perfil">
                                <small>Deixe em branco para manter a atual.</small>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label>Imagem de Capa (Plano de Fundo)</label>
                        <div class="form-group-file">
                            <input type="file" id="capa" name="capa" class="file-input-hidden" accept="image/*" 
                                   onchange="updateFilename(this.id, 'filename-capa')">
                            <label for="capa" class="file-input-label">Escolher arquivo</label>
                            <span class="file-input-filename" id="filename-capa">Nenhum arquivo escolhido</span>
                        </div>
                        <?php if (!empty($negocio['capa_url'])): ?>
                            <div class="preview-container">
                                <img src="<?php echo public_asset_url($negocio['capa_url']); ?>" alt="Capa Atual">
                                <small>Deixe em branco para manter a atual.</small>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="endereco_texto">Endereço (para o mapa)</label>
                        <input type="text" id="endereco_texto" name="endereco_texto" 
                               value="<?php echo htmlspecialchars($negocio['endereco_texto']); ?>">
                    </div>

                    <div class="form-group">
                        <label for="ponto_referencia">Ponto de Referência (Opcional)</label>
                        <input type="text" id="ponto_referencia" name="ponto_referencia" 
                               value="<?php echo htmlspecialchars($negocio['ponto_referencia']); ?>">
                    </div>

                    <div class="form-group">
                        <label for="link_maps"><i class="fas fa-map-marker-alt" style="color: #EA4335;"></i> Link Exato do Google Maps</label>
                        <input type="text" id="link_maps" name="link_maps" placeholder="Cole aqui o link de 'Compartilhar' do Google Maps"
                               value="<?php echo htmlspecialchars($negocio['link_maps'] ?? ''); ?>">
                        <small style="color: #777; font-size: 0.8rem;">Vá no Google Maps, ache sua loja, clique em "Compartilhar" e cole o link aqui.</small>
                    </div>

                    <h3 style="margin-top: 2rem; margin-bottom: 1rem; font-size: 1.2rem; color: #7E57C2;">Redes Sociais e Contato</h3>

                    <div class="form-group">
                        <label for="whatsapp"><i class="fab fa-whatsapp" style="color: #25D366;"></i> WhatsApp (Somente números)</label>
                        <input type="text" id="whatsapp" name="whatsapp" placeholder="Ex: 64999998888"
                               value="<?php echo htmlspecialchars($negocio['whatsapp'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="instagram"><i class="fab fa-instagram" style="color: #E1306C;"></i> Link do Instagram</label>
                        <input type="text" id="instagram" name="instagram" placeholder="https://instagram.com/sua_barbearia"
                               value="<?php echo htmlspecialchars($negocio['instagram'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="facebook"><i class="fab fa-facebook" style="color: #1877F2;"></i> Link do Facebook</label>
                        <input type="text" id="facebook" name="facebook" placeholder="https://facebook.com/sua_pagina"
                               value="<?php echo htmlspecialchars($negocio['facebook'] ?? ''); ?>">
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="form-button">Salvar Alterações</button>
                        <a href="<?= BASE_URL ?>/views/cliente/perfil_negocio.php?id=<?php echo $_SESSION['id_negocio']; ?>" target="_blank" class="preview-button">
                           Ver Pré-visualização
                        </a>
                    </div>

                </form>
            </div>

            <div class="form-card" id="documento">
                <h3>CPF ou CNPJ</h3>
                <p>Um dos dois é necessário para o negócio aparecer na busca. Os clientes não veem o número.</p>
                <?php if ($negocio['cpf_mascara']): ?>
                    <p><strong>CPF:</strong> <?= htmlspecialchars($negocio['cpf_mascara']) ?></p>
                <?php endif; ?>
                <?php if ($negocio['cnpj']): ?>
                    <p><strong>CNPJ:</strong> <?= htmlspecialchars(formatar_cnpj($negocio['cnpj'])) ?>.
                        <?= [
                            'pendente' => 'Estamos conferindo. Se tudo estiver certo, o selo de negócio verificado aparece no seu perfil.',
                            'verificado' => 'Conferido: o selo aparece no seu perfil e na busca. Se você mudar o nome do negócio, conferimos de novo.',
                            'recusado' => 'Não conseguimos confirmar este CNPJ. Confira o número ou informe seu CPF.'
                        ][$negocio['verificacao']] ?? '' ?></p>
                <?php else: ?>
                    <p>Com CNPJ, seu negócio pode ganhar o selo de <strong>negócio verificado</strong>. Quem é MEI já tem um.</p>
                <?php endif; ?>
                <form action="processar_verificacao.php" method="POST"><?= csrf_campo() ?>
                    <div class="form-group">
                        <label for="campo_documento"><?= $negocio['cnpj'] || $negocio['cpf_mascara'] ? 'Informar outro número' : 'Número do CPF ou CNPJ' ?></label>
                        <input type="text" id="campo_documento" name="documento" maxlength="18" autocomplete="off" required>
                    </div>
                    <button type="submit" class="form-button">Salvar documento</button>
                </form>
                <?php if ($negocio['cnpj']): ?>
                    <p class="link-excluir-conta"><?= botao_post('processar_verificacao.php', ['action' => 'remover'], 'link-remover', 'Apagar o CNPJ', 'Apagar o CNPJ? O negócio perde o selo.', 'Apagar o CNPJ') ?></p>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        function updateFilename(inputId, spanId) {
            const input = document.getElementById(inputId);
            const span = document.getElementById(spanId);
            if (input.files && input.files.length > 0) {
                span.textContent = input.files[0].name;
            } else {
                span.textContent = 'Nenhum arquivo escolhido';
            }
        }
        document.addEventListener('DOMContentLoaded', (event) => {
            const alertMessage = document.querySelector('.auto-dismiss-message');
            if (alertMessage) {
                setTimeout(() => { alertMessage.classList.add('fade-out'); }, 3000);
            }
        });
    </script>
</body>
</html>
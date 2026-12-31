<?php
session_start();
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
require_once APP_ROOT . '/config/chat.php';

// --- 1. Porteiro ---
if (!isset($_SESSION['usuario_id'])) {
    header("Location: " . BASE_URL . "/views/login/login.php");
    exit();
}

// --- 2. Validar Agendamento ---
$id_agendamento = (int)($_GET['id'] ?? 0);
$id_usuario_logado = $_SESSION['usuario_id'];

try {
    // Busca os dados (já estava correto)
    $stmt = $pdo->prepare(
        "SELECT a.*, n.nome_negocio, 
                c.nome as cliente_nome, c.foto_perfil_url as cliente_foto, 
                f.nome as func_nome, f.foto_perfil_url as func_foto
         FROM agendamentos a
         JOIN negocios n ON a.id_negocio = n.id
         JOIN usuarios c ON a.id_cliente = c.id
         JOIN usuarios f ON a.id_funcionario = f.id
         WHERE a.id = :id_agendamento 
           AND (a.id_cliente = :id_usuario OR a.id_funcionario = :id_usuario)"
    );
    $stmt->execute([
        'id_agendamento' => $id_agendamento,
        'id_usuario' => $id_usuario_logado
    ]);
    $agendamento = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$agendamento) {
        die("Agendamento não encontrado ou você não tem permissão para ver este chat.");
    }
    
    // --- 3. A REGRA DOS 3 DIAS ---
    $chat_expirado = chat_expirado($agendamento['data_hora_inicio']);
    
    // Define quem é "Eu" e quem é "Outro"
    $eu_sou_cliente = ($id_usuario_logado == $agendamento['id_cliente']);
    $nome_outro = $eu_sou_cliente ? $agendamento['func_nome'] : $agendamento['cliente_nome'];
    $foto_outro = $eu_sou_cliente ? $agendamento['func_foto'] : $agendamento['cliente_foto'];

} catch (PDOException $e) {
    die("Erro ao carregar chat: " . mensagem_erro($e));
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <link rel="icon" type="image/svg+xml" sizes="any" href="<?= PUBLIC_URL ?>/img/agiliza-icon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat do Agendamento - Agiliza</title>
    <link rel="stylesheet" href="<?= css_url('style_site.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

    <header class="site-header">
        <a href="<?= PUBLIC_URL ?>/index.php" class="logo"><img src="<?= PUBLIC_URL ?>/img/agiliza.png" alt="Agiliza" width="128" height="34"></a>
        <nav>
            <div class="user-dropdown">
                <button class="dropdown-btn">
                    </button>
            </div>
        </nav>
    </header>

    <main class="chat-container">
        
        <div class="chat-header">
            <div class="chat-header-info">
                <h1>Conversando com: <strong><?php echo htmlspecialchars(nome_curto($nome_outro)); ?></strong></h1>
                <p>Chat: <?php echo htmlspecialchars($agendamento['nome_negocio']); ?></p>
            </div>
            <div class="chat-header-actions">
                
                <?php if ($eu_sou_cliente): ?>
                    <a href="meus_agendamentos.php" class="wizard-back-btn">&larr; Voltar</a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/views/painel_funcionario/index.php" class="wizard-back-btn">&larr; Voltar</a>
                <?php endif; ?>
                
                <img src="<?php echo htmlspecialchars(public_asset_url($foto_outro)); ?>" 
                     alt="<?php echo htmlspecialchars(nome_curto($nome_outro)); ?>" class="chat-header-foto">
            </div>
        </div>

        <div class="chat-window" id="chat-window">
            </div>

        <?php if ($chat_expirado): ?>
            <div class="chat-form disabled">
                Este chat expirou (3 dias após o agendamento).
            </div>
        <?php else: ?>
            <form class="chat-form" id="chat-form">
                <input type="hidden" name="id_agendamento" value="<?php echo $id_agendamento; ?>">
                <input type="text" id="mensagem-input" name="mensagem" placeholder="Digite sua mensagem..." autocomplete="off" required>
                <button type="submit"><i class="fas fa-paper-plane"></i></button>
            </form>
        <?php endif; ?>
        
    </main>

<script>
    // --- (Script do Dropdown do Header - Opcional, mas bom ter) ---
    const dropdownBtn = document.querySelector('.dropdown-btn');
    const dropdownContent = document.querySelector('.dropdown-content');
    if (dropdownBtn) {
        dropdownBtn.addEventListener('click', (e) => { e.stopPropagation(); dropdownContent.classList.toggle('show'); });
        window.addEventListener('click', (e) => { if (dropdownContent && dropdownContent.classList.contains('show') && !e.target.closest('.user-dropdown')) { dropdownContent.classList.remove('show'); }});
    }

    // --- Script do Chat ---
    const chatWindow = document.getElementById('chat-window');
    const chatForm = document.getElementById('chat-form');
    const mensagemInput = document.getElementById('mensagem-input');
    const idAgendamento = <?php echo $id_agendamento; ?>;
    const idUsuarioLogado = <?php echo $id_usuario_logado; ?>;
    let autoScroll = true; // Variável para controlar o scroll

    function rolarParaFim() {
        if(autoScroll) {
            chatWindow.scrollTop = chatWindow.scrollHeight;
        }
    }
    
    // Detecta se o usuário rolou para cima (para não forçar o scroll)
    chatWindow.addEventListener('scroll', () => {
        if (chatWindow.scrollTop + chatWindow.clientHeight < chatWindow.scrollHeight - 50) {
            autoScroll = false;
        } else {
            autoScroll = true;
        }
    });

    // --- 2. Função para BUSCAR Novas Mensagens (Atualizada) ---
    async function buscarMensagens() {
        try {
            const response = await fetch(`<?= BASE_URL ?>/controllers/buscar_mensagens.php?id_agendamento=${idAgendamento}`);
            const mensagens = await response.json();
            
            chatWindow.innerHTML = ''; 

            if (mensagens.erro) {
                chatWindow.textContent = mensagens.erro;
                return;
            }

            mensagens.forEach(msg => {
                const eMinha = (msg.id_remetente == idUsuarioLogado);
                const classeCSS = eMinha ? 'bubble-mine' : 'bubble-theirs';
                
                // [CORREÇÃO] Pega a data e formata
                const dataEnvio = new Date(msg.data_envio);
                const horaFormatada = dataEnvio.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });

                let statusHtml = '';
                // [CORREÇÃO] Adiciona os ícones de status (só nas minhas)
                if (eMinha) {
                    if (msg.status === 'read') {
                        // Visto (Azul)
                        statusHtml = '<span class="message-status read"><i class="fas fa-check-double"></i></span>';
                    } else {
                        // Enviado (Cinza)
                        statusHtml = '<span class="message-status"><i class="fas fa-check"></i></span>';
                    }
                }

                const bubble = document.createElement('div');
                bubble.className = `message-bubble ${classeCSS}`;
                bubble.innerHTML = `
                    <strong></strong>
                    <span class="message-text"></span>
                    <span class="message-timestamp">
                        ${horaFormatada}
                        ${statusHtml}
                    </span>
                `;
                // textContent: o texto do usuário nunca é interpretado como HTML
                bubble.querySelector('strong').textContent = msg.nome_remetente;
                bubble.querySelector('.message-text').textContent = msg.mensagem;
                chatWindow.appendChild(bubble);
            });
            
            rolarParaFim();
            
        } catch (error) {
            console.error('Erro ao buscar mensagens:', error);
        }
    }

    // --- 3. Função para ENVIAR Mensagem (Atualizada) ---
    if (chatForm) {
        chatForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const mensagem = mensagemInput.value;
            if (mensagem.trim() === '') return;
            
            // Força o scroll para o fim, pois o usuário enviou
            autoScroll = true; 
            mensagemInput.value = '';

            const formData = new FormData();
            formData.append('id_agendamento', idAgendamento);
            formData.append('mensagem', mensagem);

            try {
                // (O enviar_mensagem.php já salva como "sent" por padrão)
                const response = await fetch('<?= BASE_URL ?>/controllers/enviar_mensagem.php', {
                    method: 'POST',
                    headers: { 'X-CSRF-Token': '<?= csrf_token() ?>' },
                    body: formData
                });
                
                const resultado = await response.json();
                if (!resultado.sucesso) {
                    mensagemInput.value = mensagem;
                    alert(resultado.erro);
                    return;
                }

                // Busca as mensagens imediatamente após enviar
                buscarMensagens();
                
            } catch (error) {
                console.error('Erro ao enviar mensagem:', error);
            }
        });
    }

    // --- 4. Iniciar o Chat ---
    buscarMensagens();
    setInterval(buscarMensagens, 5000); // Atualiza a cada 5 segundos
</script>
<?php require 'footer.php'; ?>
</body>
</html>
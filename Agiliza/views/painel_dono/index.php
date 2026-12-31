<?php
session_start();
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
require_once APP_ROOT . '/config/negocio.php';
require_once APP_ROOT . '/config/confirmacao.php';

// --- Porteiro ---
if (!isset($_SESSION['usuario_id']) || $_SESSION['funcao'] != 'dono') {
    header("Location: " . BASE_URL . "/views/login/login.php");
    exit();
}

$id_dono = $_SESSION['usuario_id'];
$id_negocio = $_SESSION['id_negocio'];

try {
    // --- 1. Busca os dados do NEGÓCIO ---
    $stmt_negocio = $pdo->prepare("SELECT nome_negocio, foto_perfil_url, suspenso_em FROM negocios WHERE id = :id_negocio");
    $stmt_negocio->execute(['id_negocio' => $id_negocio]);
    $negocio = $stmt_negocio->fetch(PDO::FETCH_ASSOC);
    $pendencias = pendencias_do_negocio($pdo, (int)$id_negocio);

    
    // --- 3. Busca os "Próximos Clientes" de HOJE ---
    $agora = date('Y-m-d H:i:s');
    $hoje_fim = date('Y-m-d 23:59:59');
    
    // [CORREÇÃO NA SQL] Adicionei 'f.id as funcionario_id'
    $stmt_ag = $pdo->prepare(
        "SELECT a.id, a.data_hora_inicio, 
                c.nome as cliente_nome, 
                f.nome as funcionario_nome, f.id as funcionario_id, -- PRECISAMOS DESTE ID
                s.nome_servico
         FROM agendamentos a
         JOIN usuarios c ON a.id_cliente = c.id
         JOIN usuarios f ON a.id_funcionario = f.id
         JOIN servicos s ON a.id_servico = s.id
         WHERE a.id_negocio = :id_negocio
           AND a.data_hora_inicio BETWEEN :agora AND :hoje_fim
           AND a.status = 'confirmado'
         ORDER BY a.data_hora_inicio ASC
         LIMIT 10"
    );
    $stmt_ag->execute(['id_negocio' => $id_negocio, 'agora' => $agora, 'hoje_fim' => $hoje_fim]);
    $proximos_clientes = $stmt_ag->fetchAll(PDO::FETCH_ASSOC);

    // Horários futuros com quem saiu da equipe ou excluiu a conta
    $stmt_sem = $pdo->prepare(
        "SELECT COUNT(*) AS total, MIN(DATE(a.data_hora_inicio)) AS primeiro FROM agendamentos a
         WHERE a.id_negocio = :id_negocio AND a.status = 'confirmado' AND a.data_hora_inicio > NOW()
           AND NOT EXISTS (SELECT 1 FROM negocio_membros m WHERE m.id_negocio = a.id_negocio
                           AND m.id_usuario = a.id_funcionario AND m.funcao = 'funcionario')"
    );
    $stmt_sem->execute(['id_negocio' => $id_negocio]);
    $sem_profissional = $stmt_sem->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Erro ao carregar dashboard: " . mensagem_erro($e));
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <link rel="icon" type="image/svg+xml" sizes="any" href="<?= PUBLIC_URL ?>/img/agiliza-icon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Agiliza</title>
    <link rel="stylesheet" href="<?= arquivo_url('views/painel_dono/style_painel.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="painel-container">
        <?php require APP_ROOT . '/views/painel_menu.php'; ?>

        <main class="main-content">
            
            <div class="header-com-notificacao">
                <h2>Dashboard</h2>
                <div class="notification-icon-container" id="notification-bell-container">
                    <i class="fas fa-bell notification-bell" id="notification-bell"></i>
                    <span class="notification-badge" id="notification-badge" style="display: none;"></span>
                    <div class="notification-popup" id="notification-popup">
                        <div class="notification-header">Notificações</div>
                        <div class="notification-list" id="notification-list">
                            <div class="notification-empty">Carregando...</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <p>Olá, <strong><?php echo htmlspecialchars(nome_curto($_SESSION['usuario_nome'])); ?></strong>! Aqui está o resumo do seu negócio hoje.</p>

            <?php mostrar_aviso_do_email($pdo); ?>

            <?php if ($negocio['suspenso_em']): ?>
                <div class="aviso-painel aviso-erro">
                    Seu negócio está suspenso por causa de denúncias: saiu da busca e não recebe novos agendamentos.
                    <a href="<?= BASE_URL ?>/views/institucional/contato.php">Falar com o Agiliza</a>
                </div>
            <?php elseif ($pendencias): ?>
                <div class="aviso-painel pendencias">
                    <strong>Seu negócio ainda não aparece na busca. Falta:</strong>
                    <ul>
                        <?php foreach ([
                            'email' => ['Confirmar seu e-mail', null],
                            'documento' => ['Informar seu CPF ou o CNPJ', 'meu_negocio.php#documento'],
                            'endereco' => ['Informar o endereço', 'meu_negocio.php'],
                            'servico' => ['Cadastrar um serviço', 'meus_servicos.php'],
                            'horario' => ['Definir os horários de atendimento', 'meus_horarios.php'],
                            'equipe' => ['Adicionar um profissional, ou você mesmo', 'minha_equipe.php'],
                        ] as $chave => [$texto, $destino]): ?>
                            <?php if (in_array($chave, $pendencias, true)): ?>
                                <li><?= $destino ? '<a href="' . $destino . '">' . $texto . '</a>' : $texto ?></li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($sem_profissional['total'] > 0): ?>
                <div class="aviso-painel aviso-erro">
                    Horários futuros com quem não está mais na equipe: <?= (int)$sem_profissional['total'] ?>.
                    <a href="agenda_completa.php?semana=<?= $sem_profissional['primeiro'] ?>">Abrir a agenda para remarcar ou cancelar</a>
                </div>
            <?php endif; ?>

            <div class="dashboard-grid">
            
                <div class="dashboard-card card-proximos-clientes">
                    <h3>Próximos Clientes (Hoje)</h3>
                    <div class="lista-clientes-scroll">
                        <?php if (count($proximos_clientes) > 0): ?>
                            <?php foreach ($proximos_clientes as $ag): ?>
                                <div class="cliente-item">
                                    <div class="cliente-info">
                                        <strong><?php echo date('H:i', strtotime($ag['data_hora_inicio'])); ?></strong>
                                        <div>
                                            <span><?php echo htmlspecialchars(nome_curto($ag['cliente_nome'])); ?></span>
                                            <small><?php echo htmlspecialchars($ag['nome_servico']); ?> com <?php echo htmlspecialchars(nome_curto($ag['funcionario_nome'])); ?></small>
                                        </div>
                                    </div>
                                    
                                    <div class="cliente-acoes">
                                    <?php if ($ag['funcionario_id'] == $id_dono): ?>
                                        <a href="<?= BASE_URL ?>/views/cliente/chat.php?id=<?php echo $ag['id']; ?>" class="icon-btn chat-link" title="Abrir Chat">
                                            <i class="fas fa-comment"></i>
                                        </a>
                                    <?php else: ?>
                                        <span class="icon-btn chat-link" style="color: #ccc; cursor: not-allowed;" title="Chat privado do funcionário">
                                            <i class="fas fa-comment-slash"></i>
                                        </span>
                                    <?php endif; ?>
                                        <a href="<?= BASE_URL ?>/views/alterar_agendamento.php?id=<?= (int)$ag['id'] ?>" class="icon-btn chat-link" title="Remarcar ou cancelar" aria-label="Remarcar ou cancelar">
                                            <i class="fas fa-pen"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-message-card">
                                <i class="fas fa-coffee"></i>
                                <span>Sem agendamentos confirmados para hoje.</span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="dashboard-card card-meu-perfil">
                    <h3>Meu Negócio</h3>
                    <div class="perfil-info-card">
                        <img src="<?php echo public_asset_url($negocio['foto_perfil_url'] ?: 'uploads/default_perfil.png'); ?>" alt="Logo do Negócio">
                        <strong><?php echo htmlspecialchars($negocio['nome_negocio']); ?></strong>
                        <span>Proprietário(a)</span>
                        <a href="<?= BASE_URL ?>/views/cliente/perfil_negocio.php?id=<?php echo $id_negocio; ?>" target="_blank" class="perfil-negocio-link" style="margin-top: 1rem;">
                            <span><i class="fas fa-external-link-alt"></i> Ver perfil público</span>
                        </a>
                        <a href="meu_negocio.php" class="form-button" style="width: 100%; margin-top: 1rem;">Editar Meu Negócio</a>
                    </div>
                </div>
                
                <div class="dashboard-card card-rendimento-mensal">
                    <h3>Rendimento (Últimos 6 meses)</h3>
                    <div class="grafico-wrapper">
                        <canvas id="graficoRendimentoMensal"></canvas>
                    </div>
                </div>
            </div>
        </main>
    </div>

<script src="<?= arquivo_url('public/js/texto.js') ?>"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // --- Gráfico ---
        const corRoxa = '#7E57C2';
        const corRoxaClara = 'rgba(126, 87, 194, 0.2)';
        const ctxRendimento = document.getElementById('graficoRendimentoMensal').getContext('2d');
        
        fetch('buscar_dados_graficos.php?grafico=rendimento_mensal')
            .then(response => response.json())
            .then(data => {
                if (!data.labels || data.labels.length === 0) {
                    ctxRendimento.canvas.parentNode.innerHTML = '<div class="no-data-message" style="min-height: 200px;">Nenhum faturamento concluído encontrado nos últimos 6 meses.</div>';
                    return;
                }
                new Chart(ctxRendimento, {
                    type: 'bar',
                    data: {
                        labels: data.labels,
                        datasets: [{
                            label: 'R$ Faturado',
                            data: data.valores,
                            backgroundColor: corRoxaClara,
                            borderColor: corRoxa,
                            borderWidth: 2
                        }]
                    },
                    options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
                });
            });

        // --- Notificações ---
        const bellContainer = document.getElementById('notification-bell-container');
        const bellIcon = document.getElementById('notification-bell');
        const badge = document.getElementById('notification-badge');
        const popup = document.getElementById('notification-popup');
        const notificationList = document.getElementById('notification-list');

        async function verificarNovasNotificacoes() {
            try {
                const response = await fetch('buscar_notificacoes_dono.php');
                const data = await response.json();
                if (data.sucesso && data.count > 0) { badge.style.display = 'block'; } 
                else { badge.style.display = 'none'; }
            } catch (error) { console.error(error); }
        }

        async function carregarNotificacoes() {
            notificationList.innerHTML = '<div class="notification-empty">Carregando...</div>';
            try {
                const response = await fetch('buscar_notificacoes_dono.php');
                const data = await response.json();
                if (data.sucesso && data.count > 0) {
                    notificationList.innerHTML = ''; 
                    data.mensagens.forEach(msg => {
                        const item = document.createElement('a');
                        item.className = 'notification-item';
                        item.href = `<?= BASE_URL ?>/views/cliente/chat.php?id=${msg.id_agendamento}`;

                        const dataMsg = new Date(msg.data_envio);
                        let dataFormatada = dataMsg.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });

                        item.innerHTML = `<div><strong>${escaparHtml(msg.remetente_nome)}</strong><small style="float: right;">${dataFormatada}</small></div><p>Serviço: ${escaparHtml(msg.nome_servico)}</p><p>"${escaparHtml(msg.mensagem)}"</p>`;
                        notificationList.appendChild(item);
                    });
                } else if (data.sucesso && data.count === 0) {
                    notificationList.innerHTML = '<div class="notification-empty">Nenhuma nova notificação.</div>';
                }
                badge.style.display = 'none';
            } catch (error) { notificationList.innerHTML = `<div class="notification-empty" style="color: red;">Erro ao carregar.</div>`; }
        }

        bellIcon.addEventListener('click', (e) => {
            e.stopPropagation();
            const isShown = popup.classList.toggle('show');
            if (isShown) { carregarNotificacoes(); }
        });
        window.addEventListener('click', (e) => {
            if (popup.classList.contains('show') && !bellContainer.contains(e.target)) {
                popup.classList.remove('show');
            }
        });
        verificarNovasNotificacoes();
        setInterval(verificarNovasNotificacoes, 30000);
    });
</script>
</body>
</html>
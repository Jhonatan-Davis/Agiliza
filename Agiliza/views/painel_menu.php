<?php
// Menu dos paineis do dono e do funcionario. Unico lugar para incluir ou mudar um item.
$menu = ['index' => ['Dashboard', 'fa-home'], 'agenda_completa' => ['Agenda Completa', 'fa-calendar-alt']];
$menu_pessoal = [
    'meu_perfil' => ['Meu Perfil', 'fa-user-cog'],
    'meu_portfolio' => ['Meu Portfólio', 'fa-camera'],
    'meus_bloqueios' => ['Meus Bloqueios', 'fa-ban']
];

$menu_dono = $_SESSION['funcao'] === 'dono';
if ($menu_dono) {
    $menu += [
        'meu_negocio' => ['Meu Negócio', 'fa-store'],
        'minha_equipe' => ['Minha Equipe', 'fa-users'],
        'meus_servicos' => ['Meus Serviços', 'fa-list'],
        'meus_horarios' => ['Meus Horários', 'fa-clock'],
        'historico' => ['Histórico e Vendas', 'fa-chart-line'],
        'financeiro' => ['Financeiro', 'fa-wallet'],
        'meus_clientes' => ['Meus Clientes', 'fa-address-book']
    ];
    // Os itens pessoais so aparecem para o dono que tambem atende
    $stmt_menu = $pdo->prepare(
        "SELECT COUNT(*) FROM negocio_membros WHERE id_usuario = :usuario AND id_negocio = :negocio AND funcao = 'funcionario'"
    );
    $stmt_menu->execute(['usuario' => $_SESSION['usuario_id'], 'negocio' => $_SESSION['id_negocio']]);
    $menu_pessoal = $stmt_menu->fetchColumn() ? $menu_pessoal : [];
}

$menu_atual = basename($_SERVER['SCRIPT_NAME'], '.php');
$menu_atual = [
    'editar_servico' => 'meus_servicos', 'detalhe_cliente' => 'meus_clientes', 'alterar_agendamento' => 'agenda_completa'
][$menu_atual] ?? $menu_atual;

// Aviso no topo da tela. Aceita o que vier do endereco: o que nao for texto e ignorado
function aviso_painel(mixed $texto, bool $erro = false): void
{
    if (is_string($texto) && $texto !== '') {
        echo '<div class="aviso-painel' . ($erro ? ' aviso-erro' : '') . '" role="status">' . htmlspecialchars($texto) . '</div>';
    }
}

// Mensagem deixada pela acao anterior; aparece uma vez so
function mostrar_aviso_painel(): void
{
    $aviso = $_SESSION['aviso_painel'] ?? null;
    unset($_SESSION['aviso_painel']);
    aviso_painel($aviso['texto'] ?? null, !empty($aviso['erro']));
}

$menu_base = BASE_URL . ($menu_dono ? '/views/painel_dono/' : '/views/painel_funcionario/');
?>
<header class="mobile-header">
    <button type="button" class="menu-toggle" id="menu-toggle" aria-label="Menu" aria-expanded="false" aria-controls="sidebar">
        <i class="fas fa-bars"></i>
    </button>
    <h1><img src="<?= PUBLIC_URL ?>/img/agiliza.png" alt="Agiliza" width="128" height="34"></h1>
</header>
<?php $menu_recolhido = ($_COOKIE['menu_recolhido'] ?? '') === '1'; // Gravado por script_painel.js ?>
<nav class="sidebar<?= $menu_recolhido ? ' recolhida' : '' ?>" id="sidebar" aria-label="Painel">
    <div class="sidebar-topo">
        <img src="<?= PUBLIC_URL ?>/img/agiliza-painel.svg" alt="Agiliza" class="sidebar-logo">
        <button type="button" class="sidebar-recolher" id="sidebar-recolher" aria-label="Reduzir menu" aria-pressed="<?= $menu_recolhido ? 'true' : 'false' ?>" title="<?= $menu_recolhido ? 'Expandir menu' : 'Reduzir menu' ?>">
            <i class="fas fa-angle-double-left" aria-hidden="true"></i>
        </button>
    </div>
    <div class="sidebar-nav">
        <?php foreach ($menu + $menu_pessoal as $pagina => [$rotulo, $icone]): ?>
            <a href="<?= $menu_base . $pagina ?>.php" class="<?= $pagina === $menu_atual ? 'active' : '' ?>" title="<?= $rotulo ?>"><i class="fas <?= $icone ?>" aria-hidden="true"></i> <span class="rotulo"><?= $rotulo ?></span></a>
        <?php endforeach; ?>
        <?php if (usuario_e_admin($pdo)): ?>
            <a href="<?= BASE_URL ?>/views/admin/index.php" title="Administração"><i class="fas fa-shield-alt" aria-hidden="true"></i> <span class="rotulo">Administração</span></a>
        <?php endif; ?>
    </div>
    <div class="sidebar-logout">
        <a href="<?= BASE_URL ?>/controllers/logout.php" title="Sair"><i class="fas fa-sign-out-alt" aria-hidden="true"></i> <span class="rotulo">Sair</span></a>
    </div>
</nav>
<script src="<?= arquivo_url('views/painel_dono/script_painel.js') ?>" defer></script>

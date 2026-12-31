// Menu do celular: o botao abre a lista completa por cima da pagina
document.addEventListener('DOMContentLoaded', () => {
    const botao = document.getElementById('menu-toggle');
    const menu = document.getElementById('sidebar');

    function mostrarMenu(aberto) {
        menu.classList.toggle('active', aberto);
        botao.setAttribute('aria-expanded', aberto);
    }

    botao.addEventListener('click', () => mostrarMenu(!menu.classList.contains('active')));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') mostrarMenu(false);
    });

    // Computador: reduz o menu aos icones. O cookie faz a proxima pagina ja abrir do mesmo jeito
    const recolher = document.getElementById('sidebar-recolher');
    recolher.addEventListener('click', () => {
        const recolhido = menu.classList.toggle('recolhida');
        recolher.setAttribute('aria-pressed', recolhido);
        recolher.title = recolhido ? 'Expandir menu' : 'Reduzir menu';
        document.cookie = `menu_recolhido=${recolhido ? 1 : 0}; path=/; max-age=31536000; samesite=lax`;
    });
});

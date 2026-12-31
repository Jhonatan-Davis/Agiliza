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
});

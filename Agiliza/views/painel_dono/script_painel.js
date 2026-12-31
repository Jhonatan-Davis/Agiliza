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

    // Foto escolhida aparece antes de enviar
    document.querySelectorAll('input[data-mostrar]').forEach((campo) => campo.addEventListener('change', () => {
        const imagem = document.getElementById(campo.dataset.mostrar);
        if (campo.files[0]) {
            imagem.src = URL.createObjectURL(campo.files[0]);
            imagem.hidden = false;
        }
    }));

    // Computador: reduz o menu aos icones. O cookie faz a proxima pagina ja abrir do mesmo jeito
    const recolher = document.getElementById('sidebar-recolher');
    recolher.addEventListener('click', () => {
        const recolhido = menu.classList.toggle('recolhida');
        recolher.setAttribute('aria-pressed', recolhido);
        recolher.title = recolhido ? 'Expandir menu' : 'Reduzir menu';
        document.cookie = `menu_recolhido=${recolhido ? 1 : 0}; path=/; max-age=31536000; samesite=lax`;
    });
});

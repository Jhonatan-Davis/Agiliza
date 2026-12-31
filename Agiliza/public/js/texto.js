// Use em todo dado do banco colocado dentro de innerHTML: o texto nunca vira HTML.
function escaparHtml(texto) {
    return String(texto ?? '').replace(/[&<>"']/g, c => `&#${c.charCodeAt(0)};`);
}

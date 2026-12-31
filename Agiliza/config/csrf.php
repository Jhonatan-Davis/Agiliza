<?php

// Protecao CSRF: todo POST precisa trazer o token guardado na sessao do usuario.
// O bootstrap chama verificar_csrf(), entao nenhuma pagina fica de fora por esquecimento.

function csrf_token(): string
{
    return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}

// Use dentro de todo <form method="POST">.
function csrf_campo(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

// Botao que envia um POST. Substitui links em acoes que alteram dados.
// $conteudo e HTML e nao e escapado: nunca passe dados do usuario nele.
function botao_post(string $url, array $campos, string $classe, string $conteudo, string $confirmacao, string $titulo = ''): string
{
    $e = fn($texto) => htmlspecialchars((string)$texto, ENT_QUOTES);
    $html = '<form action="' . $e($url) . '" method="POST" style="display:contents" onsubmit="'
        . $e('return confirm(' . json_encode($confirmacao, JSON_UNESCAPED_UNICODE) . ');') . '">' . csrf_campo();
    foreach ($campos as $nome => $valor) {
        $html .= '<input type="hidden" name="' . $e($nome) . '" value="' . $e($valor) . '">';
    }
    return $html . '<button type="submit" class="botao-post ' . $e($classe) . '" title="' . $e($titulo)
        . '" aria-label="' . $e($titulo) . '">' . $conteudo . '</button></form>';
}

function verificar_csrf(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return;
    }

    $cabecalho = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    $recebido = $cabecalho ?? $_POST['csrf_token'] ?? '';
    if (is_string($recebido) && hash_equals(csrf_token(), $recebido)) {
        return;
    }

    // Acima do post_max_size o PHP descarta o formulario inteiro, inclusive o token.
    $mensagem = !$_POST && !$_FILES && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0 && $cabecalho === null
        ? 'O envio é grande demais. Volte e escolha um arquivo menor.'
        : 'Sua sessão expirou. Volte, atualize a página e tente de novo.';

    http_response_code(403);
    if ($cabecalho !== null) {
        header('Content-Type: application/json');
        exit(json_encode(['sucesso' => false, 'erro' => $mensagem]));
    }
    header('Content-Type: text/html; charset=UTF-8');
    exit('<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Agiliza</title></head>'
        . '<body style="font-family:sans-serif;text-align:center;padding:3rem 1rem"><p>' . $mensagem . '</p>'
        . '<p><a href="' . PUBLIC_URL . '/index.php">Ir para o início</a></p></body></html>');
}

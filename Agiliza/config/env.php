<?php

// Le o .env da raiz do repositorio. Linhas vazias e iniciadas por # sao ignoradas.
function env(string $chave, string $padrao = ''): string
{
    static $valores = null;

    if ($valores === null) {
        $valores = [];
        // Os testes apontam AGILIZA_ENV para outro arquivo, para nunca usar o banco de verdade
        $arquivo = getenv('AGILIZA_ENV') ?: dirname(__DIR__, 2) . '/.env';
        $linhas = is_file($arquivo) ? file($arquivo, FILE_IGNORE_NEW_LINES) : [];
        foreach ($linhas as $linha) {
            $linha = trim($linha);
            if ($linha === '' || $linha[0] === '#' || !str_contains($linha, '=')) {
                continue;
            }
            [$nome, $valor] = explode('=', $linha, 2);
            $valores[trim($nome)] = trim($valor);
        }
    }

    return $valores[$chave] ?? $padrao;
}

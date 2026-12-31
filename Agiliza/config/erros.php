<?php

// Detalhes de erros inesperados vao para o log do servidor, nunca para a tela.
// APP_DEBUG=1 no .env mostra os avisos do PHP; use so no seu computador.
ini_set('display_errors', env('APP_DEBUG', '0') === '1' ? '1' : '0');
ini_set('log_errors', '1');

// Texto seguro para mostrar ao usuario. Erros do banco viram uma mensagem generica;
// as excecoes lancadas pelo proprio sistema ja trazem um texto escrito para ele.
function mensagem_erro(Throwable $e): string
{
    if ($e instanceof PDOException) {
        error_log('Agiliza: ' . $e);
        return 'Não foi possível concluir. Tente novamente em instantes.';
    }

    return $e->getMessage();
}

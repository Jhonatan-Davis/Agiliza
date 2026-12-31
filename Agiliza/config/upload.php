<?php

const UPLOAD_MAX_BYTES = 5 * 1024 * 1024;
const UPLOAD_TIPOS = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
    'image/gif' => 'gif',
];

// Valida e salva em public/uploads a imagem enviada no campo do formulário.
// Retorna o nome do arquivo, ou null se nenhum foi enviado.
// Lança RuntimeException com mensagem para o usuário se a imagem for recusada.
function salvarImagem(string $campo, string $prefixo): ?string
{
    $arquivo = $_FILES[$campo] ?? null;
    if ($arquivo === null || $arquivo['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (in_array($arquivo['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $arquivo['size'] > UPLOAD_MAX_BYTES) {
        throw new RuntimeException('A imagem deve ter no máximo 5 MB.');
    }
    if ($arquivo['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Erro ao enviar a imagem. Tente novamente.');
    }

    // O tipo vem do conteúdo: o nome e o tipo enviados pelo navegador podem ser falsos.
    $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($arquivo['tmp_name']);
    if (!isset(UPLOAD_TIPOS[$tipo]) || @getimagesize($arquivo['tmp_name']) === false) {
        throw new RuntimeException('Envie uma imagem JPG, PNG, WebP ou GIF.');
    }

    $pasta = APP_ROOT . '/public/uploads/';
    if (!is_dir($pasta)) {
        mkdir($pasta, 0755, true);
    }
    $nome = $prefixo . bin2hex(random_bytes(12)) . '.' . UPLOAD_TIPOS[$tipo];
    if (!move_uploaded_file($arquivo['tmp_name'], $pasta . $nome)) {
        throw new RuntimeException('Erro ao salvar a imagem.');
    }
    return $nome;
}

<?php

define('APP_ROOT', dirname(__DIR__));
// Calcula a URL a partir da pasta publicada pelo Apache, evitando caminhos fixos.
$document_root = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
$app_root_real = realpath(APP_ROOT) ?: APP_ROOT;
$base_url = '';

if ($document_root !== '' && str_starts_with($app_root_real, $document_root)) {
	$base_url = str_replace('\\', '/', substr($app_root_real, strlen($document_root)));
}

define('BASE_URL', rtrim('/' . trim($base_url, '/'), '/'));
define('PUBLIC_URL', BASE_URL . '/public');

// Sem foto (null ou vazio), usa a imagem padrão.
function public_asset_url(?string $path): string
{
	if ($path === null || $path === '') {
		return PUBLIC_URL . '/uploads/default_perfil.png';
	}

	return str_starts_with($path, '/') ? $path : PUBLIC_URL . '/' . ltrim($path, '/');
}

// Endereço do CSS com a data da última alteração, para o navegador não usar uma cópia antiga.
function css_url(string $arquivo): string
{
	return PUBLIC_URL . '/css/' . $arquivo . '?v=' . filemtime(APP_ROOT . '/public/css/' . $arquivo);
}

// Link de site digitado pelo usuário. Só aceita http e https; retorna '' para o resto (ex.: javascript:).
function url_externa(?string $url): string
{
	$url = trim((string)$url);
	if (preg_match('~^https?://[^\s/]~i', $url)) {
		return $url;
	}

	return preg_match('~^[a-z0-9-]+(\.[a-z0-9-]+)+([/?].*)?$~i', $url) ? 'https://' . $url : '';
}

// Primeiro nome e último sobrenome, para exibir nas telas: "Ana Souza Lima" vira "Ana Lima".
function nome_curto(?string $nome): string
{
	$partes = preg_split('/\s+/u', trim((string)$nome));
	return count($partes) > 1 ? $partes[0] . ' ' . end($partes) : $partes[0];
}

require_once APP_ROOT . '/config/env.php';
require_once APP_ROOT . '/config/erros.php';
require_once APP_ROOT . '/config/csrf.php';

if (PHP_SAPI !== 'cli') {
	if (session_status() === PHP_SESSION_NONE) {
		session_start();
	}
	verificar_csrf();
}

require_once APP_ROOT . '/config/conexao.php';
require_once APP_ROOT . '/config/acesso.php';

if (PHP_SAPI !== 'cli') {
	atualizar_acesso($pdo);
}

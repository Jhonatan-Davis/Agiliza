<?php

// Regras dos dados digitados na criacao da conta e no perfil.
// A tela tambem confere, mas so para ajudar: quem decide e o servidor.

// Cada funcao retorna a mensagem de erro, ou null se estiver tudo certo.
function erro_do_nome(string $nome): ?string
{
    if (mb_strlen($nome) > 150) {
        return 'O nome pode ter no máximo 150 letras.';
    }
    // Letras de qualquer idioma, com acento, apostrofo, ponto e hifen
    return preg_match("/^\p{L}[\p{L}\p{M}'’.-]*(\s+[\p{L}\p{M}'’.-]+)+$/u", $nome)
        ? null
        : 'Digite seu nome e sobrenome, só com letras.';
}

function erro_do_email(string $email): ?string
{
    return mb_strlen($email) <= 190 && filter_var($email, FILTER_VALIDATE_EMAIL) ? null : 'Digite um e-mail válido.';
}

// Celular ou fixo com DDD, no formato (11) 99999-9999. Retorna null se o numero nao existir no Brasil.
function formatar_telefone(string $telefone): ?string
{
    $numeros = preg_replace('/\D/', '', $telefone);
    if (strlen($numeros) > 11 && str_starts_with($numeros, '55')) {
        $numeros = substr($numeros, 2);
    }
    $ddds = [11, 12, 13, 14, 15, 16, 17, 18, 19, 21, 22, 24, 27, 28, 31, 32, 33, 34, 35, 37, 38, 41, 42, 43, 44, 45, 46,
        47, 48, 49, 51, 53, 54, 55, 61, 62, 63, 64, 65, 66, 67, 68, 69, 71, 73, 74, 75, 77, 79, 81, 82, 83, 84, 85, 86,
        87, 88, 89, 91, 92, 93, 94, 95, 96, 97, 98, 99];
    if (!preg_match('/^(\d\d)(9\d{4}|[2-5]\d{3})(\d{4})$/', $numeros, $partes)
        || !in_array((int)$partes[1], $ddds, true) || preg_match('/^(\d)\1+$/', substr($numeros, 2))) {
        return null;
    }
    return "($partes[1]) $partes[2]-$partes[3]";
}

// Texto de um campo do formulario, sem espacos sobrando. Vazio se vier outra coisa no lugar do texto.
function texto_enviado(string $campo): string
{
    $valor = $_POST[$campo] ?? '';
    return is_string($valor) ? trim(preg_replace('/\s+/u', ' ', $valor) ?? '') : '';
}

// Nome e e-mail enviados pela tela de perfil. Retorna [nome, e-mail, erro].
function conferir_perfil(PDO $pdo, array $atual): array
{
    $nome = texto_enviado('nome');
    $email = isset($_POST['email']) ? mb_strtolower(texto_enviado('email')) : $atual['email'];
    $erro = null;
    if ($nome !== $atual['nome']) { // Quem tem um nome antigo fora da regra ainda consegue trocar a foto
        $erro = erro_do_nome($nome);
    }
    if (!$erro && $email !== mb_strtolower($atual['email'])) {
        $erro = erro_do_email($email);
        $stmt = $pdo->prepare('SELECT 1 FROM usuarios WHERE email = :email');
        $stmt->execute(['email' => $email]);
        if (!$erro && $stmt->fetchColumn()) {
            $erro = 'Este e-mail já está em uso por outra conta.';
        }
    }
    return [$nome, $email, $erro];
}

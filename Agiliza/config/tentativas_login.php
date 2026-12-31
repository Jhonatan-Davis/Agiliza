<?php

// Limite de senhas erradas em 15 minutos: 5 por e-mail e IP, 20 por IP.
// O bloqueio por e-mail considera o IP para ninguem conseguir trancar a conta de outra pessoa.
// Atras de um proxy (Cloudflare etc.), REMOTE_ADDR precisa ser configurado no servidor.
const LOGIN_MINUTOS = 15;
const LOGIN_MAX_EMAIL = 5;
const LOGIN_MAX_IP = 20;

// Registra a tentativa ANTES de conferir a senha, para que envios simultaneos tambem contem.
// Retorna false se o limite ja foi atingido.
function registrar_tentativa_login(PDO $pdo, string $email, string $ip): bool
{
    $pdo->exec('DELETE FROM tentativas_login WHERE criado_em < NOW() - INTERVAL ' . LOGIN_MINUTOS . ' MINUTE');

    $stmt = $pdo->prepare('INSERT INTO tentativas_login (email, ip) VALUES (:email, :ip)');
    $stmt->execute(['email' => $email, 'ip' => $ip]);
    $id = $pdo->lastInsertId();

    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS por_ip, COALESCE(SUM(email = :email), 0) AS por_email
         FROM tentativas_login WHERE ip = :ip'
    );
    $stmt->execute(['email' => $email, 'ip' => $ip]);
    $total = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($total['por_email'] <= LOGIN_MAX_EMAIL && $total['por_ip'] <= LOGIN_MAX_IP) {
        return true;
    }

    // Tentar durante o bloqueio nao aumenta o tempo de espera
    $pdo->prepare('DELETE FROM tentativas_login WHERE id = :id')->execute(['id' => $id]);
    return false;
}

function limpar_tentativas_login(PDO $pdo, string $email, string $ip): void
{
    $stmt = $pdo->prepare('DELETE FROM tentativas_login WHERE email = :email AND ip = :ip');
    $stmt->execute(['email' => $email, 'ip' => $ip]);
}

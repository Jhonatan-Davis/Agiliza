<?php

const RECUPERACAO_MINUTOS = 60;
const RECUPERACAO_MAX_EMAIL = 3; // Pedidos por e-mail dentro do prazo
const RECUPERACAO_MAX_IP = 10;   // Pedidos por IP dentro do prazo

// Confere as regras da senha nova. Retorna a mensagem de erro ou null se estiver tudo certo.
function erro_da_senha(mixed $senha, mixed $confirmacao): ?string
{
    if (!is_string($senha) || strlen($senha) < 6) {
        return 'A nova senha deve ter pelo menos 6 caracteres.';
    }
    if (!preg_match('/[A-Z]/', $senha)) {
        return 'A nova senha deve ter pelo menos 1 letra maiúscula.';
    }
    if (!preg_match('/[0-9]/', $senha)) {
        return 'A nova senha deve ter pelo menos 1 número.';
    }
    return $senha === $confirmacao ? null : 'A nova senha e a confirmação não coincidem.';
}

// Salva a senha nova e cancela os links de recuperacao que ainda valiam.
// As outras sessoes abertas desta conta caem sozinhas (ver acesso.php).
function trocar_senha(PDO $pdo, int $id_usuario, string $senha): void
{
    $stmt = $pdo->prepare('UPDATE usuarios SET senha = :senha WHERE id = :id');
    $stmt->execute(['senha' => password_hash($senha, PASSWORD_DEFAULT), 'id' => $id_usuario]);
    cancelar_links_de_senha($pdo, $id_usuario);
}

function cancelar_links_de_senha(PDO $pdo, int $id_usuario): void
{
    $pdo->prepare('UPDATE recuperacoes_senha SET token_hash = NULL WHERE id_usuario = :id')
        ->execute(['id' => $id_usuario]);
}

// Registra o pedido antes de contar, para que envios simultaneos tambem contem.
// Todo pedido e registrado, exista a conta ou nao. Retorna o id do pedido ou 0 se o limite foi atingido.
function registrar_pedido_de_senha(PDO $pdo, string $email, string $ip): int
{
    $pdo->exec('DELETE FROM recuperacoes_senha WHERE criado_em < NOW() - INTERVAL ' . RECUPERACAO_MINUTOS . ' MINUTE');
    $pdo->prepare('INSERT INTO recuperacoes_senha (email, ip) VALUES (:email, :ip)')
        ->execute(['email' => $email, 'ip' => $ip]);
    $id = (int)$pdo->lastInsertId();

    $stmt = $pdo->prepare(
        'SELECT COALESCE(SUM(email = :email), 0) AS por_email, COALESCE(SUM(ip = :ip), 0) AS por_ip
         FROM recuperacoes_senha WHERE id <= :id AND (email = :email2 OR ip = :ip2)'
    );
    $stmt->execute(['email' => $email, 'ip' => $ip, 'id' => $id, 'email2' => $email, 'ip2' => $ip]);
    $total = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($total['por_email'] <= RECUPERACAO_MAX_EMAIL && $total['por_ip'] <= RECUPERACAO_MAX_IP) {
        return $id;
    }

    // Insistir durante o bloqueio nao aumenta o tempo de espera
    $pdo->prepare('DELETE FROM recuperacoes_senha WHERE id = :id')->execute(['id' => $id]);
    return 0;
}

// Cria o link de uso unico. O banco guarda so o hash: quem ler a tabela nao consegue usar os links.
function criar_link_de_senha(PDO $pdo, int $id_pedido, int $id_usuario): string
{
    $token = bin2hex(random_bytes(32));
    $pdo->prepare('UPDATE recuperacoes_senha SET id_usuario = :usuario, token_hash = :hash WHERE id = :id')
        ->execute(['usuario' => $id_usuario, 'hash' => hash('sha256', $token), 'id' => $id_pedido]);

    // APP_URL, e nao o endereco da requisicao, que pode ser forjado por quem faz o pedido
    return env('APP_URL') . '/views/login/redefinir_senha.php?token=' . $token;
}

// Dono do link (id, nome e email) ou null se ele venceu, ja foi usado ou nao existe.
function usuario_do_link(PDO $pdo, mixed $token, bool $travar = false): ?array
{
    if (!is_string($token) || $token === '') {
        return null;
    }
    $stmt = $pdo->prepare(
        'SELECT u.id, u.nome, u.email FROM recuperacoes_senha r JOIN usuarios u ON u.id = r.id_usuario
         WHERE r.token_hash = :hash AND r.criado_em >= NOW() - INTERVAL ' . RECUPERACAO_MINUTOS . ' MINUTE'
        . ($travar ? ' FOR UPDATE' : '')
    );
    $stmt->execute(['hash' => hash('sha256', $token)]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

<?php

// Confirmacao de e-mail: prova que o endereco e mesmo da pessoa que criou a conta.
require_once APP_ROOT . '/config/mail.php';

const CONFIRMACAO_HORAS = 48;
const CONFIRMACAO_ESPERA_MINUTOS = 2; // Entre um envio e outro

// Sem conta de e-mail no .env ninguem receberia o link, entao o site nao cobra a confirmacao.
function confirmacao_disponivel(): bool
{
    return env('APP_URL') !== '' && (env('MAIL_PASSWORD') !== '' || email_em_teste());
}

// Cria um link novo, e o anterior deixa de valer. Retorna null se o e-mail ja foi confirmado
// ou se o ultimo envio acabou de acontecer. O banco guarda so o hash.
function criar_link_de_confirmacao(PDO $pdo, int $id_usuario): ?string
{
    if (!confirmacao_disponivel()) {
        return null;
    }
    $token = bin2hex(random_bytes(32));
    $stmt = $pdo->prepare(
        'UPDATE usuarios SET email_token_hash = :hash, email_token_em = NOW()
         WHERE id = :id AND email_confirmado_em IS NULL AND excluido_em IS NULL
           AND (email_token_em IS NULL OR email_token_em < NOW() - INTERVAL ' . CONFIRMACAO_ESPERA_MINUTOS . ' MINUTE)'
    );
    $stmt->execute(['hash' => hash('sha256', $token), 'id' => $id_usuario]);
    return $stmt->rowCount() ? env('APP_URL') . '/views/login/confirmar_email.php?token=' . $token : null;
}

function enviar_link_de_confirmacao(string $nome, string $email, string $link): void
{
    enviar_email(
        $email,
        'Confirme seu e-mail no Agiliza',
        '<p>Olá, ' . htmlspecialchars(nome_curto($nome)) . '.</p>' .
            '<p>Para confirmar que este e-mail é seu, abra o link abaixo:</p>' .
            '<p><a href="' . htmlspecialchars($link) . '">Confirmar meu e-mail</a></p>' .
            '<p>O link vale por ' . CONFIRMACAO_HORAS . ' horas. Se não foi você que criou a conta, ignore este e-mail.</p>'
    );
}

// Dono do link (id, nome e e-mail) ou null se ele venceu, ja foi usado ou nao existe.
function usuario_da_confirmacao(PDO $pdo, mixed $token): ?array
{
    if (!is_string($token) || $token === '') {
        return null;
    }
    $stmt = $pdo->prepare(
        'SELECT id, nome, email FROM usuarios
         WHERE email_token_hash = :hash AND email_token_em >= NOW() - INTERVAL ' . CONFIRMACAO_HORAS . ' HOUR'
    );
    $stmt->execute(['hash' => hash('sha256', $token)]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

// Confirma pelo link. Se o e-mail mudou enquanto a pagina estava aberta, o link ja nao vale.
function confirmar_email(PDO $pdo, string $token): bool
{
    $stmt = $pdo->prepare(
        'UPDATE usuarios SET email_confirmado_em = NOW(), email_token_hash = NULL
         WHERE email_token_hash = :hash AND email_token_em >= NOW() - INTERVAL ' . CONFIRMACAO_HORAS . ' HOUR'
    );
    $stmt->execute(['hash' => hash('sha256', $token)]);
    return $stmt->rowCount() === 1;
}

// Aviso com o botao de reenviar. Nao mostra nada para quem ja confirmou.
function mostrar_aviso_do_email(PDO $pdo): void
{
    $recado = $_SESSION['aviso_email'] ?? '';
    unset($_SESSION['aviso_email']);
    $stmt = $pdo->prepare('SELECT email, email_confirmado_em FROM usuarios WHERE id = :id');
    $stmt->execute(['id' => $_SESSION['usuario_id'] ?? 0]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    $falta = $usuario && !$usuario['email_confirmado_em'] && confirmacao_disponivel();
    if (!$falta && $recado === '') {
        return;
    }

    echo '<div class="aviso-email" role="status"><div>';
    if ($recado !== '') {
        echo '<p>' . htmlspecialchars($recado) . '</p>';
    }
    if ($falta) {
        echo '<p><strong>Confirme seu e-mail.</strong> Enviamos um link para ' . htmlspecialchars($usuario['email']) .
            '. Confira também a caixa de spam.</p>';
        if (email_em_teste()) {
            echo '<p><small>MODO DE TESTE: o e-mail não é enviado. Ele fica em ' . htmlspecialchars(arquivo_email_teste()) . '</small></p>';
        }
    }
    echo '</div>';
    if ($falta) {
        echo '<form action="' . BASE_URL . '/controllers/reenviar_confirmacao.php" method="POST">' . csrf_campo() .
            '<button type="submit">Enviar de novo</button></form>';
    }
    echo '</div>';
}

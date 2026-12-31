<?php

// Confere no banco, a cada requisicao, se a funcao guardada na sessao ainda vale.
// Quem saiu da equipe perde o painel na hora, sem precisar sair da conta.
function atualizar_acesso(PDO $pdo): void
{
    if (!isset($_SESSION['usuario_id'])) {
        return;
    }

    $stmt = $pdo->prepare(
        'SELECT u.senha, m.funcao, m.id_negocio
         FROM usuarios u
         LEFT JOIN negocio_membros m
           ON m.id_usuario = u.id AND m.id_negocio = :negocio AND m.funcao = :funcao
         WHERE u.id = :usuario'
    );
    $stmt->execute([
        'negocio' => $_SESSION['id_negocio'] ?? 0,
        'funcao' => $_SESSION['funcao'] ?? '',
        'usuario' => $_SESSION['usuario_id']
    ]);
    $acesso = $stmt->fetch(PDO::FETCH_ASSOC);

    // A sessao guarda uma marca da senha. Se a senha mudou, as sessoes antigas caem.
    $marca = $acesso ? marca_da_senha($acesso['senha']) : '';
    if (!$acesso || !hash_equals($_SESSION['senha_marca'] ??= $marca, $marca)) {
        $acesso = false;
        unset($_SESSION['senha_marca'], $_SESSION['usuario_id'], $_SESSION['usuario_nome'], $_SESSION['usuario_foto']);
    }
    $_SESSION['funcao'] = $acesso['funcao'] ?? null;
    $_SESSION['id_negocio'] = $acesso['id_negocio'] ?? null;
}

// Administrador do site: a conta com o ADMIN_EMAIL do .env. So vale depois de confirmar o e-mail,
// senao bastaria se cadastrar com o endereco de outra pessoa.
function usuario_e_admin(PDO $pdo): bool
{
    static $resposta = null;
    if (!isset($_SESSION['usuario_id']) || env('ADMIN_EMAIL') === '') {
        return false;
    }
    if ($resposta === null) {
        $stmt = $pdo->prepare('SELECT 1 FROM usuarios WHERE id = :id AND email = :email AND email_confirmado_em IS NOT NULL');
        $stmt->execute(['id' => $_SESSION['usuario_id'], 'email' => env('ADMIN_EMAIL')]);
        $resposta = (bool)$stmt->fetchColumn();
    }
    return $resposta;
}

function marca_da_senha(string $hash): string
{
    return hash('sha256', $hash);
}

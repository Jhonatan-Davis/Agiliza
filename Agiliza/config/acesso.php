<?php

// Confere no banco, a cada requisicao, se a funcao guardada na sessao ainda vale.
// Quem saiu da equipe perde o painel na hora, sem precisar sair da conta.
function atualizar_acesso(PDO $pdo): void
{
    if (!isset($_SESSION['usuario_id'])) {
        return;
    }

    $stmt = $pdo->prepare(
        'SELECT m.funcao, m.id_negocio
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

    if (!$acesso) { // A conta nao existe mais
        unset($_SESSION['usuario_id'], $_SESSION['usuario_nome'], $_SESSION['usuario_foto']);
    }
    $_SESSION['funcao'] = $acesso['funcao'] ?? null;
    $_SESSION['id_negocio'] = $acesso['id_negocio'] ?? null;
}

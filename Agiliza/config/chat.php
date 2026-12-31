<?php

// Retorna o agendamento se o usuário for o cliente ou o profissional dele, ou null.
function buscar_agendamento_do_chat(PDO $pdo, int $id_agendamento, int $id_usuario): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, data_hora_inicio FROM agendamentos
         WHERE id = :id AND (id_cliente = :cliente OR id_funcionario = :funcionario)'
    );
    $stmt->execute(['id' => $id_agendamento, 'cliente' => $id_usuario, 'funcionario' => $id_usuario]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

// O chat fecha 3 dias após o horário marcado.
function chat_expirado(string $data_hora_inicio): bool
{
    return new DateTime() > (new DateTime($data_hora_inicio))->modify('+3 days');
}

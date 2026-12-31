<?php

// Busca um agendamento que o usuario logado pode alterar pelo painel, ou null.
// O dono altera todos os do negocio; o funcionario, so os dele.
function buscar_agendamento_da_equipe(PDO $pdo, int $id): ?array
{
    $funcao = $_SESSION['funcao'] ?? null;
    if (!isset($_SESSION['usuario_id']) || !$funcao) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT a.*, TIMESTAMPDIFF(MINUTE, a.data_hora_inicio, a.data_hora_fim) AS duracao,
                c.nome AS cliente_nome, c.email AS cliente_email,
                f.nome AS funcionario_nome, f.email AS funcionario_email,
                s.nome_servico, n.nome_negocio
         FROM agendamentos a
         JOIN usuarios c ON c.id = a.id_cliente
         JOIN usuarios f ON f.id = a.id_funcionario
         JOIN servicos s ON s.id = a.id_servico
         JOIN negocios n ON n.id = a.id_negocio
         WHERE a.id = :id AND a.id_negocio = :negocio'
    );
    $stmt->execute(['id' => $id, 'negocio' => $_SESSION['id_negocio']]);
    $agendamento = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$agendamento || ($funcao !== 'dono' && $agendamento['id_funcionario'] != $_SESSION['usuario_id'])) {
        return null;
    }
    return $agendamento;
}

// Enquanto o atendimento nao termina, a equipe ainda pode remarcar ou cancelar.
function agendamento_em_aberto(array $agendamento): bool
{
    return $agendamento['status'] === 'confirmado' && new DateTime($agendamento['data_hora_fim']) > new DateTime();
}

// Avisa quem espera uma vaga no dia e com o profissional do horário que acabou de ser liberado.
function avisar_lista_espera(PDO $pdo, array $agendamento): void
{
    $stmt = $pdo->prepare(
        "SELECT le.id, u.email FROM lista_espera le
         JOIN usuarios u ON le.id_cliente = u.id
         WHERE le.id_negocio = :negocio
           AND (le.id_funcionario = :funcionario OR le.id_funcionario = 0)
           AND le.data_desejada = :data AND le.status = 'ativo'"
    );
    $stmt->execute([
        'negocio' => $agendamento['id_negocio'],
        'funcionario' => $agendamento['id_funcionario'],
        'data' => date('Y-m-d', strtotime($agendamento['data_hora_inicio']))
    ]);
    $avisado = $pdo->prepare("UPDATE lista_espera SET status = 'notificado' WHERE id = :id");
    $dia = date('d/m/Y', strtotime($agendamento['data_hora_inicio']));
    foreach ($stmt->fetchAll(PDO::FETCH_KEY_PAIR) as $id => $email) {
        if (enviar_email($email, 'Vaga aberta no Agiliza', "<p>Uma vaga foi liberada para $dia.</p>")) {
            $avisado->execute(['id' => $id]);
        }
    }
}

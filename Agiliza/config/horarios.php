<?php

// Marca como concluidos os agendamentos confirmados que ja terminaram. Retorna quantos foram.
function concluir_agendamentos(PDO $pdo): int
{
    return $pdo->exec("UPDATE agendamentos SET status = 'concluido' WHERE status = 'confirmado' AND data_hora_fim < NOW()");
}

// Transforma uma linha de horarios_funcionamento em turnos [inicio, fim] no formato HH:MM.
// Aceita so manha, so tarde, os dois, ou direto (abre de manha e fecha a tarde, sem intervalo).
function turnos_do_horario(array $h): array
{
    $hora = fn($campo) => substr((string)($h[$campo] ?? ''), 0, 5);
    [$abre_m, $fecha_m] = [$hora('hora_abertura_manha'), $hora('hora_fechamento_manha')];
    [$abre_t, $fecha_t] = [$hora('hora_abertura_tarde'), $hora('hora_fechamento_tarde')];

    $turnos = [];
    if ($abre_m !== '' && $fecha_m !== '') {
        $turnos[] = [$abre_m, $fecha_m];
    }
    if ($abre_t !== '' && $fecha_t !== '') {
        $turnos[] = [$abre_t, $fecha_t];
    }
    if (!$turnos && $abre_m !== '' && $fecha_t !== '') {
        $turnos[] = [$abre_m, $fecha_t];
    }
    return $turnos;
}

// Confere os horarios digitados para um dia aberto. Retorna a mensagem de erro, ou null se estiver tudo certo.
function erro_do_horario(array $h): ?string
{
    $horas = array_filter(array_intersect_key($h, array_flip([
        'hora_abertura_manha', 'hora_fechamento_manha', 'hora_abertura_tarde', 'hora_fechamento_tarde'
    ])), fn($valor) => $valor !== null && $valor !== '');
    foreach ($horas as $valor) {
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:\d\d)?$/', $valor)) {
            return 'use horas no formato HH:MM.';
        }
    }

    $turnos = turnos_do_horario($h);
    if (!$turnos) {
        return 'informe a hora em que abre e a hora em que fecha.';
    }
    $direto = isset($horas['hora_abertura_manha'], $horas['hora_fechamento_tarde']);
    if (count($horas) !== 2 * count($turnos)) {
        return $direto && count($horas) === 3
            ? 'informe o fim da manhã e o início da tarde, ou deixe os dois vazios.'
            : 'um dos períodos está incompleto.';
    }
    $anterior = '';
    foreach ($turnos as [$inicio, $fim]) {
        if ($inicio >= $fim || $inicio < $anterior) {
            return 'a hora de fechar precisa ser depois da hora de abrir.';
        }
        $anterior = $fim;
    }
    return null;
}

// Turnos em que o negocio atende neste dia, ja considerando feriados.
// Retorna ['turnos' => [[DateTime, DateTime], ...]] ou ['erro' => 'motivo'].
function turnos_do_dia(PDO $pdo, int $id_negocio, DateTime $dia): array
{
    $data = $dia->format('Y-m-d');

    $stmt = $pdo->prepare('SELECT bloquear_feriados_auto FROM negocios WHERE id = :id');
    $stmt->execute(['id' => $id_negocio]);
    $feriados_nacionais = ['01-01', '04-21', '05-01', '09-07', '10-12', '11-02', '11-15', '12-25'];
    if ($stmt->fetchColumn() && in_array($dia->format('m-d'), $feriados_nacionais, true)) {
        return ['erro' => 'Negócio fechado (Feriado Nacional).'];
    }

    $stmt = $pdo->prepare('SELECT 1 FROM feriados_personalizados WHERE id_negocio = :negocio AND data = :data');
    $stmt->execute(['negocio' => $id_negocio, 'data' => $data]);
    if ($stmt->fetchColumn()) {
        return ['erro' => 'Negócio fechado (Feriado Local).'];
    }

    $stmt = $pdo->prepare(
        'SELECT * FROM horarios_funcionamento WHERE id_negocio = :negocio AND dia_semana = :dia AND aberto = 1'
    );
    $stmt->execute(['negocio' => $id_negocio, 'dia' => $dia->format('w')]);
    $horario = $stmt->fetch(PDO::FETCH_ASSOC);
    $turnos = $horario ? turnos_do_horario($horario) : [];
    if (!$turnos) {
        return ['erro' => 'Negócio fechado neste dia.'];
    }

    return ['turnos' => array_map(
        fn($turno) => [new DateTime("$data {$turno[0]}"), new DateTime("$data {$turno[1]}")],
        $turnos
    )];
}

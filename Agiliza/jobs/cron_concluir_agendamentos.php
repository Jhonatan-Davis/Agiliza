<?php
if (PHP_SAPI !== 'cli') { // Só o agendador do servidor pode rodar
    http_response_code(404);
    exit;
}

// Este script é o nosso "robô"
// Ele deve ser chamado automaticamente pelo servidor (Cron Job)

require_once __DIR__ . '/../config/bootstrap.php';

echo "Iniciando robô de conclusão de agendamentos...\n";

try {
    $agendamentos_concluidos = concluir_agendamentos($pdo);

    if ($agendamentos_concluidos > 0) {
        echo "Sucesso! $agendamentos_concluidos agendamentos foram marcados como 'concluido'.\n";
    } else {
        echo "Nenhum agendamento para concluir no momento.\n";
    }

} catch (PDOException $e) {
    echo "ERRO FATAL: " . $e->getMessage();
}

echo "Robô finalizado.";
?>
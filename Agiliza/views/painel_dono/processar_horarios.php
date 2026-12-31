<?php
session_start();
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

// --- Porteiro ---
if (!isset($_SESSION['usuario_id']) || $_SESSION['funcao'] != 'dono' || $_SERVER["REQUEST_METHOD"] != "POST") {
    die("Acesso negado.");
}

$id_negocio = $_SESSION['id_negocio'];
$dias_da_semana = [1 => 'Segunda-feira', 2 => 'Terça-feira', 3 => 'Quarta-feira', 4 => 'Quinta-feira', 5 => 'Sexta-feira', 6 => 'Sábado', 0 => 'Domingo'];
$campos = [
    'hora_abertura_manha' => 'abertura_manha', 'hora_fechamento_manha' => 'fechamento_manha',
    'hora_abertura_tarde' => 'abertura_tarde', 'hora_fechamento_tarde' => 'fechamento_tarde'
];

$horarios = [];
$erros = [];
foreach ($dias_da_semana as $dia => $nome) {
    $horarios[$dia] = ['aberto' => isset($_POST['aberto'][$dia]) ? 1 : 0];
    foreach ($campos as $coluna => $campo) {
        $valor = $_POST[$campo][$dia] ?? '';
        $horarios[$dia][$coluna] = is_string($valor) ? trim($valor) : '';
    }
    if ($horarios[$dia]['aberto'] && ($erro = erro_do_horario($horarios[$dia]))) {
        $erros[] = "$nome: $erro";
    }
}
if ($erros) {
    // Devolve o que foi digitado para a pessoa corrigir sem preencher tudo de novo
    $_SESSION['horarios_form'] = ['horarios' => $horarios, 'erros' => $erros, 'feriados' => isset($_POST['bloquear_feriados'])];
    header("Location: meus_horarios.php?editar=1");
    exit();
}

try {
    // Prepara a query (INSERT ... ON DUPLICATE KEY UPDATE)
    // Isso é muito eficiente: se o dia já existe, atualiza. Se não, insere.
    $sql = "INSERT INTO horarios_funcionamento 
                (id_negocio, dia_semana, aberto, hora_abertura_manha, hora_fechamento_manha, hora_abertura_tarde, hora_fechamento_tarde)
            VALUES 
                (:id_negocio, :dia, :aberto, :ab_m, :fc_m, :ab_t, :fc_t)
            ON DUPLICATE KEY UPDATE
                aberto = :aberto,
                hora_abertura_manha = :ab_m,
                hora_fechamento_manha = :fc_m,
                hora_abertura_tarde = :ab_t,
                hora_fechamento_tarde = :fc_t";
                
    $stmt = $pdo->prepare($sql);
    
    // Faz um loop pelos 7 dias da semana
    foreach ($horarios as $dia => $h) {
        // Se estiver fechado, salva NULL nos horários
        $hora = fn($coluna) => $h['aberto'] && $h[$coluna] !== '' ? $h[$coluna] : null;
        $stmt->execute([
            'id_negocio' => $id_negocio,
            'dia' => $dia,
            'aberto' => $h['aberto'],
            'ab_m' => $hora('hora_abertura_manha'),
            'fc_m' => $hora('hora_fechamento_manha'),
            'ab_t' => $hora('hora_abertura_tarde'),
            'fc_t' => $hora('hora_fechamento_tarde')
        ]);
    }

    $stmt = $pdo->prepare("UPDATE negocios SET bloquear_feriados_auto = :bloquear WHERE id = :id");
    $stmt->execute(['bloquear' => isset($_POST['bloquear_feriados']) ? 1 : 0, 'id' => $id_negocio]);

    // Sucesso! Volta para a página
    header("Location: meus_horarios.php?sucesso=1");
    exit();

} catch (PDOException $e) {
    die("Erro ao salvar horários: " . mensagem_erro($e));
}
?>
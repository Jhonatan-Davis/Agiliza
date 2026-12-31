<?php
session_start();
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

// --- Porteiro ---
if (!isset($_SESSION['usuario_id'], $_SESSION['funcao'])) {
    die("Acesso negado.");
}

$id_funcionario = $_SESSION['usuario_id'];
$action = $_REQUEST['action'] ?? null;
$pagina_retorno = BASE_URL . ($_SESSION['funcao'] == 'dono' ? '/views/painel_dono' : '/views/painel_funcionario') . '/meus_bloqueios.php';

try {
    // --- AÇÃO 1: ADICIONAR BLOQUEIO ---
    if ($action == 'add' && $_SERVER["REQUEST_METHOD"] == "POST") {
        
        $motivo = $_POST['motivo'];
        $data = $_POST['data_bloqueio'];
        $hora_inicio = $_POST['hora_inicio'];
        $hora_fim = $_POST['hora_fim'];

        // Validação básica
        if (empty($motivo) || empty($data) || empty($hora_inicio) || empty($hora_fim)) {
            header("Location: $pagina_retorno?erro=" . urlencode("Preencha todos os campos."));
            exit();
        }
        
        $inicio = ler_data("$data $hora_inicio", 'Y-m-d H:i');
        $fim = ler_data("$data $hora_fim", 'Y-m-d H:i');

        // Validação de tempo
        if (!$inicio || !$fim || $fim <= $inicio) {
            header("Location: $pagina_retorno?erro=" . urlencode("Confira a data e as horas: o fim precisa ser depois do início."));
            exit();
        }

        // Salva no banco
        $stmt = $pdo->prepare(
            "INSERT INTO horarios_bloqueados (id_funcionario, id_negocio, motivo, data_hora_inicio, data_hora_fim)
             VALUES (:id_func, :id_neg, :motivo, :inicio, :fim)"
        );
        $stmt->execute([
            'id_func' => $id_funcionario,
            'id_neg' => $_SESSION['id_negocio'], // Pega o ID do negócio da sessão
            'motivo' => $motivo,
            'inicio' => $inicio->format('Y-m-d H:i:s'),
            'fim' => $fim->format('Y-m-d H:i:s')
        ]);
    }

    // --- AÇÃO 2: DELETAR BLOQUEIO ---
    else if ($action == 'delete' && $_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
        
        $id_bloqueio = $_POST['id'];
        
        // Segurança: Só pode deletar se o bloqueio for DELE
        $stmt = $pdo->prepare(
            "DELETE FROM horarios_bloqueados 
             WHERE id = :id_bloqueio AND id_funcionario = :id_funcionario"
        );
        $stmt->execute([
            'id_bloqueio' => $id_bloqueio,
            'id_funcionario' => $id_funcionario
        ]);
    }
    
    // Se chegou aqui, deu certo
    header("Location: $pagina_retorno?sucesso=1");
    exit();

} catch (Exception $e) {
    header("Location: $pagina_retorno?erro=" . urlencode(mensagem_erro($e)));
    exit();
}
?>
<?php
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/../config/bootstrap.php';

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['sucesso' => false]);
    exit();
}

$id_cliente = $_SESSION['usuario_id'];
$notificacoes = [];

try {
    // 1. BUSCAR MENSAGENS DE CHAT NÃO LIDAS
    $stmt_chat = $pdo->prepare(
        "SELECT 
            cm.id_agendamento,
            cm.mensagem, 
            cm.data_envio,
            n.nome_negocio as titulo,
            'chat' as tipo
         FROM chat_mensagens cm
         JOIN agendamentos a ON cm.id_agendamento = a.id
         JOIN negocios n ON a.id_negocio = n.id
         WHERE a.id_cliente = :id_cliente
           AND cm.id_remetente != :id_cliente -- Mensagem que não fui eu que mandei
           AND cm.status = 'unread' -- Não lida
         ORDER BY cm.data_envio DESC"
    );
    $stmt_chat->execute(['id_cliente' => $id_cliente]);
    $chats = $stmt_chat->fetchAll(PDO::FETCH_ASSOC);

    // Remarcações e cancelamentos feitos pelo estabelecimento que o cliente ainda não viu
    $stmt_avisos = $pdo->prepare(
        "SELECT a.id, a.status, a.aviso_cliente, a.aviso_em, n.nome_negocio
         FROM agendamentos a JOIN negocios n ON n.id = a.id_negocio
         WHERE a.id_cliente = :id_cliente AND a.aviso_cliente IS NOT NULL AND a.aviso_lido = 0
         ORDER BY a.aviso_em DESC"
    );
    $stmt_avisos->execute(['id_cliente' => $id_cliente]);
    $avisos = $stmt_avisos->fetchAll(PDO::FETCH_ASSOC);

    // 2. BUSCAR "NOTIFICAÇÕES DE SISTEMA" (Agendamentos recentes)
    // Mostra os últimos 5 agendamentos criados ou atualizados recentemente
    $stmt_agenda = $pdo->prepare(
        "SELECT 
            a.id as id_agendamento,
            n.nome_negocio,
            s.nome_servico,
            a.status,
            a.data_hora_inicio as data_evento
         FROM agendamentos a
         JOIN negocios n ON a.id_negocio = n.id
         JOIN servicos s ON a.id_servico = s.id
         WHERE a.id_cliente = :id_cliente
         ORDER BY a.data_hora_inicio DESC
         LIMIT 5"
    );
    $stmt_agenda->execute(['id_cliente' => $id_cliente]);
    $agendas = $stmt_agenda->fetchAll(PDO::FETCH_ASSOC);

    // --- MONTAR A LISTA ---
    
    foreach ($avisos as $aviso) {
        $notificacoes[] = [
            'titulo' => ($aviso['status'] === 'cancelado' ? 'Horário cancelado: ' : 'Horário remarcado: ') . $aviso['nome_negocio'],
            'texto' => $aviso['aviso_cliente'],
            'data' => $aviso['aviso_em'],
            'link' => BASE_URL . '/views/cliente/meus_agendamentos.php',
            'tipo' => 'sistema'
        ];
    }

    // Adiciona Chats
    foreach ($chats as $c) {
        $notificacoes[] = [
            'titulo' => 'Nova mensagem de ' . $c['titulo'],
            'texto' => $c['mensagem'],
            'data' => $c['data_envio'],
            'link' => BASE_URL . '/views/cliente/chat.php?id=' . $c['id_agendamento'],
            'tipo' => 'chat'
        ];
    }

    // Adiciona Agendas (Simulando o Email)
    $com_aviso = array_column($avisos, 'id');
    foreach ($agendas as $a) {
        if (in_array($a['id_agendamento'], $com_aviso)) {
            continue; // Já está na lista como aviso
        }
        $texto = "";
        $titulo = "";
        
        if ($a['status'] == 'confirmado') {
            $titulo = "Agendamento Confirmado";
            $texto = "Seu horário em " . $a['nome_negocio'] . " está marcado.";
        } else if ($a['status'] == 'cancelado') {
            $titulo = "Agendamento Cancelado";
            $texto = "O agendamento em " . $a['nome_negocio'] . " foi cancelado.";
        } else if ($a['status'] == 'concluido') {
            $titulo = "Serviço Concluído";
            $texto = "Avalie seu atendimento em " . $a['nome_negocio'] . ".";
        }

        $notificacoes[] = [
            'titulo' => $titulo,
            'texto' => $texto,
            'data' => $a['data_evento'], // Usamos a data do agendamento como referência
            'link' => BASE_URL . '/views/cliente/meus_agendamentos.php',
            'tipo' => 'sistema'
        ];
    }

    // O ponto do sino acende para mensagens e avisos ainda não vistos
    $nao_lidas = count($chats) + count($avisos);

    echo json_encode([
        'sucesso' => true,
        'count' => $nao_lidas,
        'lista' => $notificacoes
    ]);

} catch (PDOException $e) {
    echo json_encode(['sucesso' => false, 'erro' => mensagem_erro($e)]);
}
?>
<?php

require_once __DIR__ . '/../config/bootstrap.php';

use PHPMailer\PHPMailer\Exception;

require_once APP_ROOT . '/config/mail.php';


function responderJson(array $dados): never
{
    header('Content-Type: application/json');
    echo json_encode($dados);
    exit();
}

function buscarDadosAgendamento(): never
{
    global $pdo;
    $id_negocio = (int)($_GET['id_negocio'] ?? 0);
    $subaction = $_GET['subaction'] ?? '';

    if (!$id_negocio) {
        responderJson(['erro' => 'ID do negócio não fornecido']);
    }

    try {
        if ($subaction === 'servicos') {
            $stmt = $pdo->prepare(
                'SELECT id, nome_servico, preco, duracao_minutos FROM servicos
                 WHERE id_negocio = :id_negocio AND ativo = 1'
            );
            $stmt->execute(['id_negocio' => $id_negocio]);
            responderJson($stmt->fetchAll(PDO::FETCH_ASSOC));
        }

        if ($subaction === 'profissionais') {
            $stmt = $pdo->prepare(
                "SELECT u.id, u.nome, u.foto_perfil_url
                 FROM usuarios u JOIN negocio_membros m ON u.id = m.id_usuario
                 WHERE m.id_negocio = :id_negocio AND m.funcao = 'funcionario'"
            );
            $stmt->execute(['id_negocio' => $id_negocio]);
            $resultado = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $profissional) {
                $stmt_fotos = $pdo->prepare(
                    'SELECT url_imagem FROM portfolio_fotos
                     WHERE id_funcionario = :id_func AND destaque_popup = 1 LIMIT 4'
                );
                $stmt_fotos->execute(['id_func' => $profissional['id']]);
                $profissional['portfolio'] = array_map('public_asset_url', $stmt_fotos->fetchAll(PDO::FETCH_COLUMN));
                $profissional['foto_perfil_url'] = public_asset_url($profissional['foto_perfil_url']);
                $profissional['nome'] = nome_curto($profissional['nome']);
                $resultado[] = $profissional;
            }
            responderJson($resultado);
        }

        if ($subaction !== 'horarios') {
            responderJson(['erro' => 'Ação inválida']);
        }

        $id_funcionario = (int)($_GET['id_funcionario'] ?? 0);
        $id_servico = (int)($_GET['id_servico'] ?? 0);
        $dia = ler_data($_GET['data'] ?? date('Y-m-d'));
        if (!$dia || $dia < new DateTime('today')) {
            responderJson(['erro' => 'Escolha uma data a partir de hoje.']);
        }

        $stmt = $pdo->prepare('SELECT duracao_minutos FROM servicos WHERE id = :id AND id_negocio = :negocio');
        $stmt->execute(['id' => $id_servico, 'negocio' => $id_negocio]);
        $duracao = (int)$stmt->fetchColumn();
        if (!$duracao) {
            responderJson(['erro' => 'Serviço não encontrado']);
        }

        $funcionamento = turnos_do_dia($pdo, $id_negocio, $dia);
        if (isset($funcionamento['erro'])) {
            responderJson($funcionamento);
        }

        $disponiveis = [];
        $agora = new DateTime();
        foreach ($funcionamento['turnos'] as [$inicio, $fimTurno]) {
            for (; $inicio < $fimTurno; $inicio->modify('+30 minutes')) {
                $fim = (clone $inicio)->modify("+$duracao minutes");
                if ($inicio >= $agora && $fim <= $fimTurno
                    && buscarProfissionalLivre($id_negocio, $id_funcionario, $inicio, $fim)) {
                    $disponiveis[] = $inicio->format('H:i');
                }
            }
        }
        responderJson($disponiveis);
    } catch (PDOException $e) {
        responderJson(['erro' => 'Erro ao consultar horários.']);
    }
}

// Retorna o profissional pedido, ou qualquer funcionário se $id_funcionario for 0,
// desde que esteja livre no período. Retorna 0 se ninguém estiver.
function buscarProfissionalLivre(int $id_negocio, int $id_funcionario, DateTime $inicio, DateTime $fim): int
{
    global $pdo;
    $filtro = $id_funcionario ? 'AND m.id_usuario = ?' : '';
    $stmt = $pdo->prepare(
        "SELECT m.id_usuario FROM negocio_membros m
         WHERE m.id_negocio = ? AND m.funcao = 'funcionario' $filtro
           AND NOT EXISTS (
               SELECT 1 FROM agendamentos a
               WHERE a.id_funcionario = m.id_usuario AND a.status = 'confirmado'
                 AND a.data_hora_inicio < ? AND a.data_hora_fim > ?)
           AND NOT EXISTS (
               SELECT 1 FROM horarios_bloqueados b
               WHERE b.id_funcionario = m.id_usuario
                 AND b.data_hora_inicio < ? AND b.data_hora_fim > ?)
         ORDER BY m.id_usuario LIMIT 1"
    );
    $periodo = [$fim->format('Y-m-d H:i:s'), $inicio->format('Y-m-d H:i:s')];
    $stmt->execute([$id_negocio, ...($id_funcionario ? [$id_funcionario] : []), ...$periodo, ...$periodo]);
    return (int)$stmt->fetchColumn();
}

function processarAgendamento(): never
{
    global $pdo;
    if (!isset($_SESSION['usuario_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
        responderJson(['sucesso' => false, 'erro' => 'Acesso negado.']);
    }

    $id_negocio = (int)($_POST['id_negocio'] ?? 0);
    $id_servico = (int)($_POST['id_servico'] ?? 0);
    $id_funcionario = (int)($_POST['id_funcionario'] ?? 0);
    $inicio = $_POST['data_hora_inicio'] ?? '';
    if (!$id_negocio || !$id_servico || !$inicio) {
        responderJson(['sucesso' => false, 'erro' => 'Dados incompletos.']);
    }

    try {
        $stmt = $pdo->prepare('SELECT nome, email FROM usuarios WHERE id = :id');
        $stmt->execute(['id' => $_SESSION['usuario_id']]);
        $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt = $pdo->prepare(
            'SELECT nome_servico, duracao_minutos, preco FROM servicos
             WHERE id = :id AND id_negocio = :negocio AND ativo = 1'
        );
        $stmt->execute(['id' => $id_servico, 'negocio' => $id_negocio]);
        $servico = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$cliente || !$servico) {
            responderJson(['sucesso' => false, 'erro' => 'Cliente ou serviço não encontrado.']);
        }

        $inicioObj = ler_data($inicio, 'Y-m-d H:i');
        if (!$inicioObj || $inicioObj < new DateTime()) {
            responderJson(['sucesso' => false, 'erro' => 'Data ou horário inválido.']);
        }
        $fimObj = (clone $inicioObj)->modify('+' . (int)$servico['duracao_minutos'] . ' minutes');

        $funcionamento = turnos_do_dia($pdo, $id_negocio, $inicioObj);
        if (isset($funcionamento['erro'])) {
            responderJson(['sucesso' => false, 'erro' => $funcionamento['erro']]);
        }
        $dentro = array_filter($funcionamento['turnos'], fn($turno) => $inicioObj >= $turno[0] && $fimObj <= $turno[1]);
        if (!$dentro) {
            responderJson(['sucesso' => false, 'erro' => 'Este horário está fora do funcionamento do negócio.']);
        }

        // Trava o negócio para que duas reservas simultâneas sejam verificadas uma de cada vez.
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT id FROM negocios WHERE id = :id FOR UPDATE');
        $stmt->execute(['id' => $id_negocio]);

        $id_funcionario = buscarProfissionalLivre($id_negocio, $id_funcionario, $inicioObj, $fimObj);
        if (!$id_funcionario) {
            $pdo->rollBack();
            responderJson(['sucesso' => false, 'erro' => 'Este horário não está mais disponível. Escolha outro.']);
        }
        $stmt = $pdo->prepare('SELECT nome, email FROM usuarios WHERE id = :id');
        $stmt->execute(['id' => $id_funcionario]);
        $funcionario = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmt = $pdo->prepare(
            "INSERT INTO agendamentos
             (id_negocio, id_cliente, id_funcionario, id_servico, preco, data_hora_inicio, data_hora_fim, status)
             VALUES (:negocio, :cliente, :funcionario, :servico, :preco, :inicio, :fim, 'confirmado')"
        );
        $stmt->execute([
            'negocio' => $id_negocio,
            'cliente' => $_SESSION['usuario_id'],
            'funcionario' => $id_funcionario,
            'servico' => $id_servico,
            'preco' => $servico['preco'], // Preço do dia da reserva: mudar o serviço depois não altera o faturamento
            'inicio' => $inicioObj->format('Y-m-d H:i:s'),
            'fim' => $fimObj->format('Y-m-d H:i:s')
        ]);
        $pdo->commit();

        try {
            $mail = criarMailer('Agiliza - Notificações');
            $mail->addAddress($funcionario['email'], $funcionario['nome']);
            $mail->addReplyTo($cliente['email'], $cliente['nome']);
            $mail->isHTML(true);
            $mail->Subject = 'Novo Agendamento: ' . $servico['nome_servico'];
            $mail->Body = '<h3>Novo agendamento</h3><p>Cliente: ' . htmlspecialchars($cliente['nome']) .
                '<br>Serviço: ' . htmlspecialchars($servico['nome_servico']) .
                '<br>Data: ' . $inicioObj->format('d/m/Y H:i') . '</p>';
            $mail->send();
            $mail->clearAddresses();
            $mail->addAddress($cliente['email'], $cliente['nome']);
            $mail->Subject = 'Agendamento Confirmado: ' . $servico['nome_servico'];
            $mail->Body = '<h3>Agendamento confirmado</h3><p>Seu horário com ' .
                htmlspecialchars($funcionario['nome']) . ' foi reservado para ' .
                $inicioObj->format('d/m/Y H:i') . '.</p>';
            $mail->send();
        } catch (Exception $e) {
            error_log('Agiliza e-mail: ' . $e->getMessage());
        }
        responderJson(['sucesso' => true]);
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        responderJson(['sucesso' => false, 'erro' => 'Erro no banco.']);
    }
}

function cancelarAgendamento(): never
{
    global $pdo;
    if (!isset($_SESSION['usuario_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
        exit('Acesso negado.');
    }
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) {
        exit('ID do agendamento não fornecido.');
    }

    try {
        $stmt = $pdo->prepare(
                'SELECT a.id_negocio, a.id_funcionario, a.data_hora_inicio,
                    c.nome cliente_nome, c.email cliente_email,
                    f.nome funcionario_nome, f.email funcionario_email, s.nome_servico
             FROM agendamentos a
             JOIN usuarios c ON a.id_cliente = c.id
             JOIN usuarios f ON a.id_funcionario = f.id
             JOIN servicos s ON a.id_servico = s.id
             WHERE a.id = :id AND a.id_cliente = :cliente'
        );
        $stmt->execute(['id' => $id, 'cliente' => $_SESSION['usuario_id']]);
        $agendamento = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$agendamento) {
            exit('Agendamento não encontrado.');
        }

        $stmt = $pdo->prepare(
            "UPDATE agendamentos SET status = 'cancelado'
             WHERE id = :id AND status = 'confirmado' AND data_hora_inicio > NOW()"
        );
        $stmt->execute(['id' => $id]);
        if ($stmt->rowCount() === 0) {
            header('Location: ' . BASE_URL . '/views/cliente/meus_agendamentos.php?erro=cancelar');
            exit();
        }

        try {
            $mail = criarMailer('Agiliza - Notificações');
            $mail->addAddress($agendamento['funcionario_email']);
            $mail->isHTML(true);
            $mail->Subject = 'Cancelamento de agendamento';
            $mail->Body = '<p>O agendamento de ' . htmlspecialchars($agendamento['cliente_nome']) . ' foi cancelado.</p>';
            $mail->send();
            $mail->clearAddresses();
            $mail->addAddress($agendamento['cliente_email']);
            $mail->Subject = 'Cancelamento confirmado';
            $mail->Body = '<p>Seu agendamento de ' . htmlspecialchars($agendamento['nome_servico']) . ' foi cancelado.</p>';
            $mail->send();
        } catch (Exception $e) {
            error_log('Agiliza e-mail: ' . $e->getMessage());
        }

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
        $esperando = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        if ($esperando) {
            try {
                $mail = criarMailer('Agiliza - Notificações');
                $mail->isHTML(true);
                $mail->Subject = 'Vaga aberta no Agiliza';
                $mail->Body = '<p>Uma vaga foi liberada para ' .
                    date('d/m/Y', strtotime($agendamento['data_hora_inicio'])) . '.</p>';
                foreach ($esperando as $email) {
                    $mail->addBCC($email);
                }
                $mail->send();
                $ids = implode(',', array_map('intval', array_keys($esperando)));
                $pdo->exec("UPDATE lista_espera SET status = 'notificado' WHERE id IN ($ids)");
            } catch (Exception $e) {
                error_log('Agiliza e-mail: ' . $e->getMessage());
            }
        }

        header('Location: ' . BASE_URL . '/views/cliente/meus_agendamentos.php?sucesso=cancelado');
        exit();
    } catch (PDOException $e) {
        exit('Erro ao cancelar o agendamento.');
    }
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';
if ($action === 'dados') {
    buscarDadosAgendamento();
}
if ($action === 'processar') {
    processarAgendamento();
}
if ($action === 'cancelar') {
    cancelarAgendamento();
}

http_response_code(400);
responderJson(['sucesso' => false, 'erro' => 'Ação de agendamento inválida.']);
<?php

require_once __DIR__ . '/../config/bootstrap.php';

require_once APP_ROOT . '/config/mail.php';
require_once APP_ROOT . '/config/agenda_equipe.php';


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

        // Remarcação: mantém a duração reservada e ignora o horário que a própria reserva ocupa
        $remarcando = isset($_GET['id_agendamento'])
            ? buscar_agendamento_da_equipe($pdo, (int)$_GET['id_agendamento'])
            : null;
        if ($remarcando) {
            $duracao = (int)$remarcando['duracao'];
        }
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
                    && buscarProfissionalLivre($id_negocio, $id_funcionario, $inicio, $fim, (int)($remarcando['id'] ?? 0))) {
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
// $ignorar é o agendamento que está sendo remarcado.
function buscarProfissionalLivre(int $id_negocio, int $id_funcionario, DateTime $inicio, DateTime $fim, int $ignorar = 0): int
{
    global $pdo;
    $filtro = $id_funcionario ? 'AND m.id_usuario = ?' : '';
    $stmt = $pdo->prepare(
        "SELECT m.id_usuario FROM negocio_membros m
         WHERE m.id_negocio = ? AND m.funcao = 'funcionario' $filtro
           AND NOT EXISTS (
               SELECT 1 FROM agendamentos a
               WHERE a.id_funcionario = m.id_usuario AND a.status = 'confirmado'
                 AND a.data_hora_inicio < ? AND a.data_hora_fim > ? AND a.id <> ?)
           AND NOT EXISTS (
               SELECT 1 FROM horarios_bloqueados b
               WHERE b.id_funcionario = m.id_usuario
                 AND b.data_hora_inicio < ? AND b.data_hora_fim > ?)
         ORDER BY m.id_usuario LIMIT 1"
    );
    $periodo = [$fim->format('Y-m-d H:i:s'), $inicio->format('Y-m-d H:i:s')];
    $stmt->execute([$id_negocio, ...($id_funcionario ? [$id_funcionario] : []), ...$periodo, $ignorar, ...$periodo]);
    return (int)$stmt->fetchColumn();
}

// Confere se o período está no futuro e dentro do expediente. Retorna [início, fim, null] ou [null, null, erro].
function validarPeriodo(int $id_negocio, mixed $inicio, int $duracao): array
{
    global $pdo;
    $inicioObj = ler_data($inicio, 'Y-m-d H:i');
    if (!$inicioObj || $inicioObj < new DateTime()) {
        return [null, null, 'Data ou horário inválido.'];
    }
    $fimObj = (clone $inicioObj)->modify("+$duracao minutes");

    $funcionamento = turnos_do_dia($pdo, $id_negocio, $inicioObj);
    if (isset($funcionamento['erro'])) {
        return [null, null, $funcionamento['erro']];
    }
    foreach ($funcionamento['turnos'] as [$abre, $fecha]) {
        if ($inicioObj >= $abre && $fimObj <= $fecha) {
            return [$inicioObj, $fimObj, null];
        }
    }
    return [null, null, 'Este horário está fora do funcionamento do negócio.'];
}

// Trava o negócio até o fim da transação, para que duas reservas simultâneas sejam verificadas uma de cada vez.
function travarAgenda(int $id_negocio): void
{
    global $pdo;
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT id FROM negocios WHERE id = :id FOR UPDATE');
    $stmt->execute(['id' => $id_negocio]);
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

        [$inicioObj, $fimObj, $erro] = validarPeriodo($id_negocio, $inicio, (int)$servico['duracao_minutos']);
        if ($erro) {
            responderJson(['sucesso' => false, 'erro' => $erro]);
        }

        travarAgenda($id_negocio);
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

        enviar_email(
            $funcionario['email'],
            'Novo Agendamento: ' . $servico['nome_servico'],
            '<h3>Novo agendamento</h3><p>Cliente: ' . htmlspecialchars($cliente['nome']) .
                '<br>Serviço: ' . htmlspecialchars($servico['nome_servico']) .
                '<br>Data: ' . $inicioObj->format('d/m/Y H:i') . '</p>',
            $cliente['email']
        );
        enviar_email(
            $cliente['email'],
            'Agendamento Confirmado: ' . $servico['nome_servico'],
            '<h3>Agendamento confirmado</h3><p>Seu horário com ' . htmlspecialchars($funcionario['nome']) .
                ' foi reservado para ' . $inicioObj->format('d/m/Y H:i') . '.</p>'
        );
        responderJson(['sucesso' => true]);
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        responderJson(['sucesso' => false, 'erro' => 'Erro no banco.']);
    }
}

// Avisa quem espera uma vaga no dia e com o profissional do horário que acabou de ser liberado.
function avisarListaEspera(array $agendamento): void
{
    global $pdo;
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
            "UPDATE agendamentos SET status = 'cancelado', aviso_cliente = NULL
             WHERE id = :id AND status = 'confirmado' AND data_hora_inicio > NOW()"
        );
        $stmt->execute(['id' => $id]);
        if ($stmt->rowCount() === 0) {
            header('Location: ' . BASE_URL . '/views/cliente/meus_agendamentos.php?erro=cancelar');
            exit();
        }

        enviar_email(
            $agendamento['funcionario_email'],
            'Cancelamento de agendamento',
            '<p>O agendamento de ' . htmlspecialchars($agendamento['cliente_nome']) . ' foi cancelado.</p>'
        );
        enviar_email(
            $agendamento['cliente_email'],
            'Cancelamento confirmado',
            '<p>Seu agendamento de ' . htmlspecialchars($agendamento['nome_servico']) . ' foi cancelado.</p>'
        );
        avisarListaEspera($agendamento);

        header('Location: ' . BASE_URL . '/views/cliente/meus_agendamentos.php?sucesso=cancelado');
        exit();
    } catch (PDOException $e) {
        exit('Erro ao cancelar o agendamento.');
    }
}

// Volta para uma tela do painel mostrando uma mensagem.
function voltarAoPainel(string $caminho, string $mensagem, bool $erro = false): never
{
    $_SESSION['aviso_painel'] = ['texto' => $mensagem, 'erro' => $erro];
    header('Location: ' . BASE_URL . '/views/' . $caminho);
    exit();
}

// Cancelamento ou remarcação feitos pelo dono ou pelo profissional.
function alterarPelaEquipe(bool $cancelar): never
{
    global $pdo;
    $id = (int)($_POST['id'] ?? 0);
    $painel = ($_SESSION['funcao'] ?? null) === 'dono' ? 'painel_dono' : 'painel_funcionario';
    $agenda = fn(string $data) => "$painel/agenda_completa.php?semana=" . substr($data, 0, 10);
    $formulario = "alterar_agendamento.php?id=$id";

    try {
        $agendamento = $_SERVER['REQUEST_METHOD'] === 'POST' ? buscar_agendamento_da_equipe($pdo, $id) : null;
        if (!$agendamento) {
            http_response_code(403);
            exit('Agendamento não encontrado ou sem permissão.');
        }
        $antes = $agendamento['data_hora_inicio'];
        if (!agendamento_em_aberto($agendamento)) {
            voltarAoPainel($agenda($antes), 'Este agendamento já terminou ou foi cancelado.', true);
        }

        $motivo = is_string($_POST['motivo'] ?? null) ? mb_substr(trim($_POST['motivo']), 0, 200) : '';
        $complemento = $motivo === '' ? '' : " Motivo: $motivo";
        $novo_funcionario = null;

        if ($cancelar) {
            $aviso = 'Cancelado pelo estabelecimento.' . $complemento;
            $stmt = $pdo->prepare(
                "UPDATE agendamentos
                 SET status = 'cancelado', aviso_cliente = :aviso, aviso_em = NOW(), aviso_lido = 0
                 WHERE id = :id AND status = 'confirmado' AND data_hora_fim > NOW()"
            );
            $stmt->execute(['aviso' => $aviso, 'id' => $id]);
        } else {
            // O funcionário só remarca na própria agenda; o dono pode passar para outra pessoa da equipe
            $id_funcionario = $painel === 'painel_dono' ? (int)($_POST['id_funcionario'] ?? 0) : (int)$_SESSION['usuario_id'];
            [$inicio, $fim, $erro] = validarPeriodo(
                (int)$agendamento['id_negocio'], $_POST['data_hora_inicio'] ?? '', (int)$agendamento['duracao']
            );
            if (!$id_funcionario || $erro) {
                voltarAoPainel($formulario, $erro ?? 'Escolha o profissional.', true);
            }
            if ($inicio == new DateTime($antes) && $id_funcionario == $agendamento['id_funcionario']) {
                voltarAoPainel($formulario, 'Escolha um horário diferente do atual.', true);
            }

            travarAgenda((int)$agendamento['id_negocio']);
            if (!buscarProfissionalLivre((int)$agendamento['id_negocio'], $id_funcionario, $inicio, $fim, $id)) {
                $pdo->rollBack();
                voltarAoPainel($formulario, 'Este horário não está mais disponível. Escolha outro.', true);
            }
            $aviso = 'Remarcado pelo estabelecimento. Antes era ' . date('d/m/Y \à\s H:i', strtotime($antes)) .
                ' com ' . nome_curto($agendamento['funcionario_nome']) . '.' . $complemento;
            $stmt = $pdo->prepare(
                "UPDATE agendamentos
                 SET id_funcionario = :funcionario, data_hora_inicio = :inicio, data_hora_fim = :fim,
                     aviso_cliente = :aviso, aviso_em = NOW(), aviso_lido = 0
                 WHERE id = :id AND status = 'confirmado' AND data_hora_fim > NOW()"
            );
            $stmt->execute([
                'funcionario' => $id_funcionario,
                'inicio' => $inicio->format('Y-m-d H:i:s'),
                'fim' => $fim->format('Y-m-d H:i:s'),
                'aviso' => $aviso,
                'id' => $id
            ]);
            $pdo->commit();

            $busca = $pdo->prepare('SELECT nome, email FROM usuarios WHERE id = :id');
            $busca->execute(['id' => $id_funcionario]);
            $novo_funcionario = $busca->fetch(PDO::FETCH_ASSOC);
        }

        if ($stmt->rowCount() === 0) { // O cliente cancelou enquanto esta tela estava aberta
            voltarAoPainel($agenda($antes), 'Este agendamento já terminou ou foi cancelado.', true);
        }

        $e = fn($texto) => htmlspecialchars((string)$texto);
        $assunto = $cancelar ? 'Agendamento cancelado' : 'Agendamento remarcado';
        $detalhes = '<p>Serviço: ' . $e($agendamento['nome_servico']) . ' em ' . $e($agendamento['nome_negocio']) .
            ($cancelar
                ? '<br>Data: ' . date('d/m/Y H:i', strtotime($antes))
                : '<br>Novo horário: ' . $inicio->format('d/m/Y H:i') . ' com ' . $e(nome_curto($novo_funcionario['nome']))) .
            '</p><p>' . $e($aviso) . '</p>';
        enviar_email($agendamento['cliente_email'], $assunto, $detalhes);
        // Os profissionais envolvidos também são avisados, menos quem fez a alteração
        $profissionais = array_unique([$agendamento['id_funcionario'] => $agendamento['funcionario_email']]
            + ($novo_funcionario ? [$id_funcionario => $novo_funcionario['email']] : []));
        unset($profissionais[$_SESSION['usuario_id']]);
        foreach ($profissionais as $email) {
            enviar_email($email, $assunto, '<p>Cliente: ' . $e($agendamento['cliente_nome']) . '</p>' . $detalhes);
        }
        avisarListaEspera($agendamento);

        voltarAoPainel(
            $agenda($cancelar ? $antes : $inicio->format('Y-m-d')),
            $cancelar
                ? 'Agendamento cancelado. O cliente verá o aviso no site.'
                : 'Agendamento remarcado para ' . $inicio->format('d/m/Y \à\s H:i') . '. O cliente verá o aviso no site.'
        );
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        voltarAoPainel($formulario, mensagem_erro($e), true);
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
if ($action === 'cancelar_equipe' || $action === 'remarcar') {
    alterarPelaEquipe($action === 'cancelar_equipe');
}

http_response_code(400);
responderJson(['sucesso' => false, 'erro' => 'Ação de agendamento inválida.']);
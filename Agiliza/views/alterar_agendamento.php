<?php
// Remarcar ou cancelar um agendamento. Usada pelo dono e pelo profissional.
require_once dirname(__DIR__) . '/config/bootstrap.php';
require_once APP_ROOT . '/config/agenda_equipe.php';

if (!isset($_SESSION['usuario_id'], $_SESSION['funcao'])) {
    header('Location: ' . BASE_URL . '/views/login/login.php');
    exit();
}

try {
    $agendamento = buscar_agendamento_da_equipe($pdo, (int)($_GET['id'] ?? 0));
    if (!$agendamento) {
        http_response_code(404);
        die('Agendamento não encontrado.');
    }

    $e_dono = $_SESSION['funcao'] === 'dono';
    $equipe = [];
    if ($e_dono) {
        $stmt = $pdo->prepare(
            "SELECT u.id, u.nome FROM usuarios u JOIN negocio_membros m ON m.id_usuario = u.id
             WHERE m.id_negocio = :negocio AND m.funcao = 'funcionario' ORDER BY u.nome"
        );
        $stmt->execute(['negocio' => $_SESSION['id_negocio']]);
        $equipe = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }
} catch (PDOException $e) {
    die(mensagem_erro($e));
}

$em_aberto = agendamento_em_aberto($agendamento);
$inicio = new DateTime($agendamento['data_hora_inicio']);
$hoje = date('Y-m-d');
$saiu_da_equipe = $e_dono && !isset($equipe[$agendamento['id_funcionario']]);
$url_acao = BASE_URL . '/controllers/AgendamentoController.php';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <link rel="icon" type="image/svg+xml" sizes="any" href="<?= PUBLIC_URL ?>/img/agiliza-icon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alterar agendamento - Agiliza</title>
    <link rel="stylesheet" href="<?= arquivo_url('views/painel_dono/style_painel.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <div class="painel-container">
        <?php require APP_ROOT . '/views/painel_menu.php'; ?>

        <main class="main-content alterar-agendamento">
            <h2>Alterar agendamento</h2>
            <?php mostrar_aviso_painel(); ?>

            <p class="alterar-resumo">
                <strong><?= htmlspecialchars(nome_curto($agendamento['cliente_nome'])) ?></strong>
                <?= htmlspecialchars($agendamento['nome_servico']) ?> com <?= htmlspecialchars(nome_curto($agendamento['funcionario_nome'])) ?>,
                em <?= $inicio->format('d/m/Y') ?> às <?= $inicio->format('H:i') ?>
            </p>

            <?php if (!$em_aberto): ?>
                <div class="form-card"><p>Este agendamento já terminou ou foi cancelado, por isso não pode mais ser alterado.</p></div>
            <?php else: ?>
                <form class="form-card" action="<?= $url_acao ?>" method="POST" id="form-remarcar"><?= csrf_campo() ?>
                    <input type="hidden" name="action" value="remarcar">
                    <input type="hidden" name="id" value="<?= (int)$agendamento['id'] ?>">
                    <h3>Remarcar</h3>

                    <?php if ($saiu_da_equipe): ?>
                        <p><?= htmlspecialchars(nome_curto($agendamento['funcionario_nome'])) ?> não está mais na equipe. Escolha quem vai atender.</p>
                    <?php endif; ?>

                    <div class="alterar-campos">
                        <?php if ($e_dono): ?>
                            <div class="form-group">
                                <label for="id_funcionario">Profissional</label>
                                <select id="id_funcionario" name="id_funcionario" required>
                                    <?php if ($saiu_da_equipe): ?><option value="">Selecione</option><?php endif; ?>
                                    <?php foreach ($equipe as $id_membro => $nome_membro): ?>
                                        <option value="<?= (int)$id_membro ?>" <?= $id_membro == $agendamento['id_funcionario'] ? 'selected' : '' ?>><?= htmlspecialchars(nome_curto($nome_membro)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>
                        <div class="form-group">
                            <label for="data">Novo dia</label>
                            <input type="date" id="data" min="<?= $hoje ?>" value="<?= max($hoje, $inicio->format('Y-m-d')) ?>" required>
                        </div>
                    </div>

                    <fieldset class="alterar-horarios">
                        <legend>Novo horário</legend>
                        <div id="horarios" aria-live="polite"></div>
                    </fieldset>

                    <div class="form-group">
                        <label for="motivo-remarcar">Motivo (opcional, o cliente vai ver)</label>
                        <input type="text" id="motivo-remarcar" name="motivo" maxlength="200">
                    </div>
                    <button type="submit" class="form-button" id="btn-remarcar" disabled>Remarcar agendamento</button>
                </form>

                <form class="form-card" action="<?= $url_acao ?>" method="POST" onsubmit="return confirm('Cancelar este agendamento? O horário ficará livre para outros clientes.');"><?= csrf_campo() ?>
                    <input type="hidden" name="action" value="cancelar_equipe">
                    <input type="hidden" name="id" value="<?= (int)$agendamento['id'] ?>">
                    <h3>Cancelar</h3>
                    <div class="form-group">
                        <label for="motivo-cancelar">Motivo (opcional, o cliente vai ver)</label>
                        <input type="text" id="motivo-cancelar" name="motivo" maxlength="200">
                    </div>
                    <button type="submit" class="botao-perigo">Cancelar agendamento</button>
                </form>
            <?php endif; ?>
        </main>
    </div>

    <?php if ($em_aberto): ?>
    <script>
        const campoData = document.getElementById('data');
        const campoProfissional = document.getElementById('id_funcionario');
        const listaHorarios = document.getElementById('horarios');
        const botaoRemarcar = document.getElementById('btn-remarcar');
        const horarioAtual = { profissional: '<?= (int)$agendamento['id_funcionario'] ?>', inicio: '<?= $inicio->format('Y-m-d H:i') ?>' };
        let pedido = 0;

        async function carregarHorarios() {
            const numero = ++pedido; // Só a resposta do último dia escolhido vale
            const profissional = campoProfissional ? campoProfissional.value : horarioAtual.profissional;
            const data = campoData.value;
            botaoRemarcar.disabled = true;
            if (!profissional || !data) {
                listaHorarios.textContent = 'Escolha o profissional e o dia.';
                return;
            }
            listaHorarios.textContent = 'Carregando horários...';

            let horarios;
            try {
                const parametros = new URLSearchParams({
                    action: 'dados', subaction: 'horarios', data,
                    id_negocio: <?= (int)$agendamento['id_negocio'] ?>, id_servico: <?= (int)$agendamento['id_servico'] ?>,
                    id_funcionario: profissional, id_agendamento: <?= (int)$agendamento['id'] ?>
                });
                horarios = await (await fetch('<?= $url_acao ?>?' + parametros)).json();
            } catch (erro) {
                horarios = { erro: 'Não foi possível carregar os horários. Escolha o dia de novo.' };
            }
            if (numero !== pedido) return;

            const mesmaAgenda = profissional === horarioAtual.profissional;
            const livres = horarios.erro ? [] : horarios.filter(h => !(mesmaAgenda && `${data} ${h}` === horarioAtual.inicio));
            if (!livres.length) {
                listaHorarios.textContent = horarios.erro || 'Nenhum horário livre neste dia. Tente outro dia.';
                return;
            }
            listaHorarios.replaceChildren(...livres.map(h => {
                const opcao = document.createElement('label');
                const radio = document.createElement('input');
                radio.type = 'radio';
                radio.name = 'data_hora_inicio';
                radio.value = `${data} ${h}`;
                radio.required = true;
                radio.addEventListener('change', () => botaoRemarcar.disabled = false);
                const texto = document.createElement('span');
                texto.textContent = h;
                opcao.append(radio, texto);
                return opcao;
            }));
        }

        campoData.addEventListener('change', carregarHorarios);
        campoProfissional?.addEventListener('change', carregarHorarios);
        carregarHorarios();
    </script>
    <?php endif; ?>
</body>
</html>

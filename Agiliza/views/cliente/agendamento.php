<?php
session_start();
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

// --- 1. O "Porteiro" (Auth-Guard) ---
if (!isset($_SESSION['usuario_id'])) {
    // Depois de entrar ou se cadastrar, a pessoa volta para este agendamento
    $_SESSION['voltar_para'] = BASE_URL . '/views/cliente/agendamento.php?id_negocio=' . (int)($_GET['id_negocio'] ?? 0);
    header("Location: " . BASE_URL . "/views/login/login.php");
    exit();
}

// --- 2. Validar o Negócio ---
if (!isset($_GET['id_negocio'])) {
    die("Erro: ID do negócio não fornecido.");
}
$id_negocio = (int)$_GET['id_negocio'];

try {
    // Busca dados do negócio (para o título)
    $stmt_negocio = $pdo->prepare("SELECT nome_negocio, endereco_texto, foto_perfil_url FROM negocios WHERE id = :id AND encerrado_em IS NULL AND suspenso_em IS NULL");
    $stmt_negocio->execute(['id' => $id_negocio]);
    $negocio = $stmt_negocio->fetch(PDO::FETCH_ASSOC);

    if (!$negocio) {
        die("Negócio não encontrado.");
    }

    // Próximas duas semanas, com os dias em que o negócio não abre
    $dias = [];
    for ($i = 0; $i < 14; $i++) {
        $dia = new DateTime("today +$i days");
        $dias[] = [
            'data' => $dia->format('Y-m-d'), 'numero' => $dia->format('j'),
            'nome' => ['Hoje', 'Amanhã'][$i] ?? ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'][$dia->format('w')],
            'mes' => ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'][$dia->format('n') - 1],
            'fechado' => isset(turnos_do_dia($pdo, $id_negocio, $dia)['erro']),
        ];
    }

    // Busca dados do usuário (para o header)
    $stmt_user = $pdo->prepare("SELECT nome, foto_perfil_url FROM usuarios WHERE id = :id");
    $stmt_user->execute(['id' => $_SESSION['usuario_id']]);
    $usuario = $stmt_user->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Erro ao carregar dados: " . mensagem_erro($e));
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <link rel="icon" type="image/svg+xml" sizes="any" href="<?= PUBLIC_URL ?>/img/agiliza-icon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agendamento - Agiliza</title>
    <link rel="stylesheet" href="<?= css_url('style_site.css') ?>">
    <link rel="stylesheet" href="<?= css_url('agendar.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

    <header class="site-header">
        <a href="<?= PUBLIC_URL ?>/index.php" class="logo"><img src="<?= PUBLIC_URL ?>/img/agiliza.png" alt="Agiliza" width="128" height="34"></a>
        <nav>
            <div class="user-dropdown">
                <button class="dropdown-btn">
                    <?php require APP_ROOT . '/views/cliente/usuario_topo.php'; ?>
                    <i class="fas fa-chevron-down"></i>
                </button>
                <div class="dropdown-content">
                    <a href="meu_perfil.php">Meu Perfil</a>
                    <a href="meus_agendamentos.php">Meus Agendamentos</a>
                    <div class="dropdown-divider"></div>
                    <a href="<?= BASE_URL ?>/controllers/logout.php" class="logout-link">Sair</a>
                </div>
            </div>
        </nav>
    </header>

    <main class="site-container agendar">
        <h1>Agendar horário</h1>
        <a class="agendar-negocio" href="perfil_negocio.php?id=<?= $id_negocio ?>">
            <?php if ($negocio['foto_perfil_url']): ?>
                <img src="<?= htmlspecialchars(public_asset_url($negocio['foto_perfil_url'])) ?>" alt="">
            <?php else: ?>
                <i class="fas fa-store" aria-hidden="true"></i>
            <?php endif; ?>
            <span><strong><?= htmlspecialchars($negocio['nome_negocio']) ?></strong> <?= htmlspecialchars($negocio['endereco_texto'] ?? '') ?></span>
        </a>

        <ol class="etapas" id="etapas">
            <li class="etapa aberta" data-etapa="servico">
                <div class="etapa-topo">
                    <h2 tabindex="-1">Serviço</h2>
                    <p class="etapa-escolha"></p>
                    <button type="button" class="etapa-trocar" aria-label="Trocar o serviço">Trocar</button>
                </div>
                <div class="etapa-corpo"><div class="opcoes" id="lista-servicos" aria-live="polite"></div></div>
            </li>

            <li class="etapa" data-etapa="profissional">
                <div class="etapa-topo">
                    <h2 tabindex="-1">Profissional</h2>
                    <p class="etapa-escolha"></p>
                    <button type="button" class="etapa-trocar" aria-label="Trocar o profissional">Trocar</button>
                </div>
                <div class="etapa-corpo"><div class="opcoes" id="lista-profissionais" aria-live="polite"></div></div>
            </li>

            <li class="etapa" data-etapa="hora">
                <div class="etapa-topo">
                    <h2 tabindex="-1">Dia e horário</h2>
                    <p class="etapa-escolha"></p>
                    <button type="button" class="etapa-trocar" aria-label="Trocar o dia e o horário">Trocar</button>
                </div>
                <div class="etapa-corpo">
                    <div class="dias" id="dias">
                        <?php foreach ($dias as $dia): ?>
                            <button type="button" data-dia="<?= $dia['data'] ?>" aria-pressed="false" <?= $dia['fechado'] ? 'disabled' : '' ?>>
                                <span><?= $dia['nome'] ?></span>
                                <strong><?= $dia['numero'] ?></strong>
                                <span><?= $dia['fechado'] ? 'fechado' : $dia['mes'] ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <label class="outra-data">Outra data <input type="date" id="outra-data" class="search-input" min="<?= date('Y-m-d') ?>"></label>

                    <div id="horarios" aria-live="polite"></div>

                    <div class="espera" id="espera" hidden>
                        <p id="espera-texto"></p>
                        <button type="button" id="btn-espera"><i class="fas fa-bell" aria-hidden="true"></i> Entrar na lista de espera</button>
                    </div>
                </div>
            </li>

            <li class="etapa" data-etapa="confirmar">
                <div class="etapa-topo"><h2 tabindex="-1">Confirmar</h2></div>
                <div class="etapa-corpo">
                    <p class="resumo" id="resumo"></p>
                    <p class="agendar-erro" id="erro-reserva" role="alert" hidden></p>
                    <button type="button" class="form-button" id="btn-confirmar">Confirmar agendamento</button>
                </div>
            </li>
        </ol>

        <section class="reservado" id="reservado" hidden>
            <i class="fas fa-check" aria-hidden="true"></i>
            <h2 tabindex="-1">Horário reservado</h2>
            <p id="reservado-texto"></p>
            <p>Para ver ou cancelar, abra Meus Agendamentos.</p>
            <a href="meus_agendamentos.php" class="form-button">Ver meus agendamentos</a>
        </section>
    </main>

<script src="<?= arquivo_url('public/js/texto.js') ?>"></script>
<script>
    const AGENDA = '<?= BASE_URL ?>/controllers/AgendamentoController.php';
    const TOKEN = '<?= csrf_token() ?>';
    const id_negocio = <?= $id_negocio ?>;
    const el = (id) => document.getElementById(id);
    const etapas = [...document.querySelectorAll('.etapa')];
    const escolha = { servico: null, profissional: null, dia: null, hora: null };
    let pedido = 0; // Só a última consulta de horários vale: a pessoa pode trocar de dia antes da resposta

    const reais = (valor) => Number(valor).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
    const diaPorExtenso = (dia) => new Date(dia + 'T00:00:00').toLocaleDateString('pt-BR', { weekday: 'long', day: 'numeric', month: 'long' });
    const buscar = async (filtros) => (await fetch(`${AGENDA}?${new URLSearchParams({ action: 'dados', id_negocio, ...filtros })}`)).json();

    // --- Etapas: uma aberta por vez; as já escolhidas mostram a escolha e o botão Trocar ---
    function abrir(nome, rolar = true) {
        const textos = {
            servico: escolha.servico && `${escolha.servico.nome_servico}, ${reais(escolha.servico.preco)}`,
            profissional: escolha.profissional?.nome,
            hora: escolha.hora && `${diaPorExtenso(escolha.dia)}, às ${escolha.hora}`
        };
        etapas.forEach((etapa) => {
            const aberta = etapa.dataset.etapa === nome;
            const texto = textos[etapa.dataset.etapa];
            etapa.classList.toggle('aberta', aberta);
            etapa.classList.toggle('feita', !aberta && !!texto);
            if (etapa.querySelector('.etapa-escolha')) {
                etapa.querySelector('.etapa-escolha').textContent = texto || '';
            }
        });
        if (rolar) {
            const etapa = document.querySelector('.etapa.aberta');
            etapa.querySelector('h2').focus({ preventScroll: true });
            etapa.scrollIntoView({ block: 'nearest' });
        }
    }

    function seguir() {
        if (!escolha.servico) return abrir('servico');
        if (!escolha.profissional) {
            abrir('profissional');
            return carregarProfissionais();
        }
        if (!escolha.hora) {
            abrir('hora');
            return carregarHorarios();
        }
        el('erro-reserva').hidden = true;
        el('resumo').innerHTML = resumo();
        abrir('confirmar');
    }

    const resumo = () => `<strong>${escaparHtml(escolha.servico.nome_servico)}</strong> ${escolha.profissional.id ? 'com ' + escaparHtml(escolha.profissional.nome) : 'com o profissional que estiver livre'}, `
        + `${escaparHtml(diaPorExtenso(escolha.dia))}, às <strong>${escaparHtml(escolha.hora)}</strong>. `
        + `Dura ${escaparHtml(escolha.servico.duracao_minutos)} minutos e custa <strong>${reais(escolha.servico.preco)}</strong>.`;

    document.querySelectorAll('.etapa-trocar').forEach((botao) => botao.addEventListener('click', () => {
        const nome = botao.closest('.etapa').dataset.etapa;
        escolha.hora = null; // Os horários livres dependem do serviço e do profissional
        abrir(nome);
        if (nome === 'hora') carregarHorarios();
    }));

    // --- Listas de serviços e profissionais ---
    function falhou(area, tentarDeNovo) {
        area.innerHTML = '<p>Não foi possível carregar. Confira sua internet.</p>';
        const botao = document.createElement('button');
        botao.type = 'button';
        botao.className = 'agendar-tentar';
        botao.textContent = 'Tentar de novo';
        botao.addEventListener('click', tentarDeNovo);
        area.append(botao);
    }

    function mostrarOpcoes(area, opcoes, html, escolher) {
        area.innerHTML = '';
        opcoes.forEach((opcao) => {
            const botao = document.createElement('button');
            botao.type = 'button';
            botao.className = 'opcao-agenda';
            botao.innerHTML = html(opcao);
            botao.addEventListener('click', () => { escolher(opcao); seguir(); });
            area.append(botao);
        });
    }

    async function carregarServicos() {
        const area = el('lista-servicos');
        area.innerHTML = '<p>Carregando serviços...</p>';
        try {
            const servicos = await buscar({ subaction: 'servicos' });
            if (servicos.erro) throw new Error(servicos.erro);
            if (!servicos.length) {
                area.innerHTML = '<p>Este negócio ainda não tem serviços para agendar.</p>';
                return;
            }
            mostrarOpcoes(area, servicos, (s) => `<span class="opcao-texto"><strong>${escaparHtml(s.nome_servico)}</strong><span>${escaparHtml(s.duracao_minutos)} minutos</span></span><strong class="opcao-preco">${reais(s.preco)}</strong>`,
                (s) => { escolha.servico = s; });
        } catch (erro) {
            console.error(erro);
            falhou(area, carregarServicos);
        }
    }

    async function carregarProfissionais() {
        const area = el('lista-profissionais');
        area.innerHTML = '<p>Carregando profissionais...</p>';
        try {
            const profissionais = await buscar({ subaction: 'profissionais' });
            if (profissionais.erro) throw new Error(profissionais.erro);
            if (!profissionais.length) {
                area.innerHTML = '<p>Este negócio ainda não tem profissionais para agendar.</p>';
                return;
            }
            const opcoes = profissionais.length > 1 ? [{ id: 0, nome: 'Sem preferência' }, ...profissionais] : profissionais;
            mostrarOpcoes(area, opcoes, (p) => (p.id
                ? `<img class="opcao-foto" src="${escaparHtml(p.foto_perfil_url)}" alt=""><span class="opcao-texto"><strong>${escaparHtml(p.nome)}</strong></span>`
                    + `<span class="opcao-trabalhos">${p.portfolio.map((url) => `<img src="${escaparHtml(url)}" alt="">`).join('')}</span>`
                : `<i class="opcao-foto fas fa-users" aria-hidden="true"></i><span class="opcao-texto"><strong>${p.nome}</strong><span>Quem estiver livre no horário</span></span>`),
                (p) => { escolha.profissional = p; });
        } catch (erro) {
            console.error(erro);
            falhou(area, carregarProfissionais);
        }
    }

    // --- Dia e horário ---
    const botoesDia = [...document.querySelectorAll('#dias button')];
    const escolherDia = (dia) => { escolha.dia = dia; carregarHorarios(); };
    botoesDia.forEach((botao) => botao.addEventListener('click', () => {
        el('outra-data').value = '';
        escolherDia(botao.dataset.dia);
    }));
    el('outra-data').addEventListener('change', (evento) => { if (evento.target.value) escolherDia(evento.target.value); });

    async function carregarHorarios() {
        escolha.dia ??= botoesDia.find((botao) => !botao.disabled)?.dataset.dia;
        botoesDia.forEach((botao) => botao.setAttribute('aria-pressed', botao.dataset.dia === escolha.dia));
        const area = el('horarios');
        el('espera').hidden = true;
        if (!escolha.dia) {
            area.innerHTML = '<p>Este negócio não abre nas próximas duas semanas. Escolha outra data.</p>';
            return;
        }
        area.innerHTML = '<p>Carregando horários...</p>';
        const este = ++pedido;
        try {
            const horarios = await buscar({ subaction: 'horarios', id_funcionario: escolha.profissional.id, id_servico: escolha.servico.id, data: escolha.dia });
            if (este !== pedido) return;
            if (horarios.erro) {
                area.innerHTML = `<p>${escaparHtml(horarios.erro)} Escolha outro dia.</p>`;
                return;
            }
            area.innerHTML = horarios.length ? '' : `<p>Nenhum horário livre para ${escaparHtml(diaPorExtenso(escolha.dia))}.</p>`;
            [['Manhã', '00:00', '12:00'], ['Tarde', '12:00', '18:00'], ['Noite', '18:00', '24:00']].forEach(([periodo, de, ate]) => {
                const doPeriodo = horarios.filter((hora) => hora >= de && hora < ate);
                if (!doPeriodo.length) return;
                const grupo = document.createElement('div');
                grupo.className = 'horas';
                grupo.innerHTML = `<h3>${periodo}</h3>`;
                doPeriodo.forEach((hora) => {
                    const botao = document.createElement('button');
                    botao.type = 'button';
                    botao.textContent = hora;
                    botao.addEventListener('click', () => { escolha.hora = hora; seguir(); });
                    grupo.append(botao);
                });
                area.append(grupo);
            });
            el('espera').hidden = false;
            el('espera-texto').textContent = `${horarios.length ? 'Nenhum horário serve?' : 'Quer esperar uma vaga?'} Avisamos por e-mail se alguém cancelar neste dia.`;
            el('btn-espera').hidden = false;
        } catch (erro) {
            console.error(erro);
            if (este === pedido) falhou(area, carregarHorarios);
        }
    }

    el('btn-espera').addEventListener('click', async () => {
        const botao = el('btn-espera');
        const dia = escolha.dia;
        botao.disabled = true;
        let texto = 'Sem conexão. Tente de novo.';
        try {
            const resposta = await (await fetch('<?= BASE_URL ?>/controllers/processar_lista_espera.php', {
                method: 'POST',
                headers: { 'X-CSRF-Token': TOKEN },
                body: new URLSearchParams({ id_negocio, id_funcionario: escolha.profissional.id, data: dia })
            })).json();
            texto = resposta.sucesso ? `Você está na lista de espera de ${diaPorExtenso(dia)}.` : resposta.erro;
            if (dia === escolha.dia) botao.hidden = !!resposta.sucesso;
        } catch (erro) {
            console.error(erro);
        }
        if (dia === escolha.dia) el('espera-texto').textContent = texto;
        botao.disabled = false;
    });

    // --- Confirmar ---
    el('btn-confirmar').addEventListener('click', async () => {
        const botao = el('btn-confirmar');
        const trocar = document.querySelectorAll('.etapa-trocar');
        const erroNaTela = (texto) => { el('erro-reserva').textContent = texto; el('erro-reserva').hidden = false; };
        const travar = (sim) => { [botao, ...trocar].forEach((b) => { b.disabled = sim; }); };
        travar(true);
        botao.textContent = 'Agendando...';
        el('erro-reserva').hidden = true;
        try {
            const resposta = await (await fetch(`${AGENDA}?action=processar`, {
                method: 'POST',
                headers: { 'X-CSRF-Token': TOKEN },
                body: new URLSearchParams({
                    id_negocio, id_servico: escolha.servico.id, id_funcionario: escolha.profissional.id,
                    data_hora_inicio: `${escolha.dia} ${escolha.hora}`
                })
            })).json();
            if (resposta.sucesso) {
                el('reservado-texto').innerHTML = resumo();
                el('etapas').hidden = true;
                el('reservado').hidden = false;
                el('reservado').querySelector('h2').focus();
                window.scrollTo(0, 0);
                return;
            }
            erroNaTela(resposta.erro);
        } catch (erro) {
            console.error(erro);
            erroNaTela('A conexão falhou. Antes de tentar de novo, veja em Meus Agendamentos se o horário já foi reservado.');
        }
        travar(false);
        botao.textContent = 'Confirmar agendamento';
    });

    carregarServicos();

    // Menu do topo
    const dropdownBtn = document.querySelector('.dropdown-btn');
    const dropdownContent = document.querySelector('.dropdown-content');
    dropdownBtn.addEventListener('click', (e) => { e.stopPropagation(); dropdownContent.classList.toggle('show'); });
    window.addEventListener('click', (e) => { if (!e.target.closest('.user-dropdown')) dropdownContent.classList.remove('show'); });
</script>
<?php require 'footer.php'; ?>
</body>
</html>

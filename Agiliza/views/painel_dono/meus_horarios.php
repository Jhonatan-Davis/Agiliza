<?php
session_start();
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
require_once APP_ROOT . '/config/negocio.php';
if (!isset($_SESSION['usuario_id']) || $_SESSION['funcao'] != 'dono') { header("Location: " . BASE_URL . "/views/login/login.php"); exit(); }
$id_negocio=$_SESSION['id_negocio'];$id_dono=$_SESSION['usuario_id'];
$horarios_db=[];try{$stmt=$pdo->prepare("SELECT * FROM horarios_funcionamento WHERE id_negocio=:id");$stmt->execute(['id'=>$id_negocio]);foreach($stmt->fetchAll(PDO::FETCH_ASSOC) as $d)$horarios_db[$d['dia_semana']]=$d;$stmt_locais=$pdo->prepare("SELECT * FROM feriados_personalizados WHERE id_negocio=:id ORDER BY data ASC");$stmt_locais->execute(['id'=>$id_negocio]);$feriados_locais=$stmt_locais->fetchAll(PDO::FETCH_ASSOC);$stmt_feriado_config=$pdo->prepare("SELECT bloquear_feriados_auto FROM negocios WHERE id=:id");$stmt_feriado_config->execute(['id'=>$id_negocio]);$bloquear_feriados_auto=$stmt_feriado_config->fetchColumn();}catch(PDOException $e){die("Erro: ".mensagem_erro($e));}
$dias_da_semana = [1 => 'Segunda-feira', 2 => 'Terça-feira', 3 => 'Quarta-feira', 4 => 'Quinta-feira', 5 => 'Sexta-feira', 6 => 'Sábado', 0 => 'Domingo'];
$colunas = [
    'abertura_manha' => ['hora_abertura_manha', 'Abre'], 'fechamento_manha' => ['hora_fechamento_manha', 'Sai para o almoço'],
    'abertura_tarde' => ['hora_abertura_tarde', 'Volta do almoço'], 'fechamento_tarde' => ['hora_fechamento_tarde', 'Fecha']
];
$primeira_vez = empty($horarios_db);
$modo_edicao = isset($_GET['editar']) || $primeira_vez;
$erros_horario = [];
if ($modo_edicao && isset($_SESSION['horarios_form'])) {
    ['horarios' => $horarios_db, 'erros' => $erros_horario, 'feriados' => $bloquear_feriados_auto] = $_SESSION['horarios_form'];
    $primeira_vez = false;
}
unset($_SESSION['horarios_form']);
$hora = fn(int $dia, string $coluna) => substr($horarios_db[$dia][$coluna] ?? '', 0, 5);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <link rel="icon" type="image/svg+xml" sizes="any" href="<?= PUBLIC_URL ?>/img/agiliza-icon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meus Horários - Agiliza</title>
    <link rel="stylesheet" href="<?= arquivo_url('views/painel_dono/style_painel.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <div class="painel-container">
        <?php require APP_ROOT . '/views/painel_menu.php'; ?>

        <main class="main-content">
            <div class="pagina">
                <h2>Meus Horários</h2>
                <p>Os clientes só conseguem agendar dentro destes horários.</p>
                <?php mostrar_pendencias($pdo, (int)$id_negocio); ?>
                <?php aviso_painel(isset($_GET['sucesso']) ? 'Horários atualizados.' : null); ?>

            <?php if ($modo_edicao): ?>
                <?php if ($erros_horario): ?>
                    <div class="aviso-painel aviso-erro" role="alert"><strong>Os horários ainda não foram salvos.</strong><br><?= implode('<br>', array_map('htmlspecialchars', $erros_horario)) ?></div>
                <?php endif; ?>
                <form action="processar_horarios.php" method="POST" id="form-horarios"><?= csrf_campo() ?>
                    <ul class="lista-itens">
                        <?php foreach ($dias_da_semana as $n => $nome): ?>
                            <?php $aberto = $primeira_vez ? $n >= 1 && $n <= 5 : !empty($horarios_db[$n]['aberto']); ?>
                            <li class="dia">
                                <label class="dia-nome"><input type="checkbox" name="aberto[<?= $n ?>]" <?= $aberto ? 'checked' : '' ?>> <?= $nome ?></label>
                                <div class="dia-horas">
                                    <?php foreach ($colunas as $campo => [$coluna, $rotulo]): ?>
                                        <label><?= $rotulo ?> <input type="time" name="<?= $campo ?>[<?= $n ?>]" value="<?= htmlspecialchars($hora($n, $coluna)) ?>"></label>
                                    <?php endforeach; ?>
                                    <button type="button" class="copiar-dia" data-copiar>Usar nos outros dias abertos</button>
                                </div>
                                <span class="dia-fechado">Fechado</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="dica">Não fecha para o almoço? Preencha só a hora em que abre e a hora em que fecha.</p>
                    <label class="opcao"><input type="checkbox" name="bloquear_feriados" <?= $bloquear_feriados_auto ? 'checked' : '' ?>> Fechar nos feriados nacionais</label>
                    <div class="barra-salvar">
                        <span></span>
                        <a href="<?= $primeira_vez ? 'index.php' : 'meus_horarios.php' ?>"><?= $primeira_vez ? 'Fazer depois' : 'Cancelar' ?></a>
                        <button type="submit" class="form-button">Salvar horários</button>
                    </div>
                </form>
                <script>
                    document.querySelectorAll('[data-copiar]').forEach((botao) => botao.addEventListener('click', () => {
                        const origem = [...botao.parentNode.querySelectorAll('input')];
                        document.querySelectorAll('.dia:has(.dia-nome input:checked) .dia-horas').forEach((dia) => {
                            dia.querySelectorAll('input').forEach((campo, i) => { campo.value = origem[i].value; });
                        });
                        botao.textContent = 'Copiado';
                        setTimeout(() => { botao.textContent = 'Usar nos outros dias abertos'; }, 2000);
                    }));
                </script>
            <?php else: ?>
                <ul class="lista-itens">
                    <?php foreach ($dias_da_semana as $n => $nome): ?>
                        <li>
                            <div class="item-texto"><strong><?= $nome ?></strong></div>
                            <?php if (!empty($horarios_db[$n]['aberto'])): ?>
                                <span class="dia-turnos"><?= implode('<br>', array_map(
                                    fn($turno) => substr($turno[0], 0, 5) . ' às ' . substr($turno[1], 0, 5),
                                    turnos_do_horario($horarios_db[$n])
                                )) ?: 'Horário não definido' ?></span>
                            <?php else: ?>
                                <span>Fechado</span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <p><a href="meus_horarios.php?editar=1" class="form-button">Editar horários</a></p>

                <h3>Feriados e folgas</h3>
                <p>Feriados nacionais: <strong><?= $bloquear_feriados_auto ? 'fechado' : 'abre normalmente' ?></strong>. Para mudar, clique em Editar horários.</p>
                <details class="novo">
                    <summary><i class="fas fa-plus" aria-hidden="true"></i> Novo dia fechado</summary>
                    <form action="processar_feriados.php" method="POST"><?= csrf_campo() ?>
                        <input type="hidden" name="action" value="add_feriado">
                        <div class="campos">
                            <div class="form-group">
                                <label for="data_feriado">Data</label>
                                <input type="date" id="data_feriado" name="data_feriado" required>
                            </div>
                            <div class="form-group">
                                <label for="descricao_feriado">Descrição</label>
                                <input type="text" id="descricao_feriado" name="descricao_feriado" placeholder="Ex: aniversário da cidade" required>
                            </div>
                        </div>
                        <button type="submit" class="form-button">Adicionar</button>
                    </form>
                </details>
                <?php if ($feriados_locais): ?>
                    <ul class="lista-itens">
                        <?php foreach ($feriados_locais as $f): ?>
                            <li>
                                <div class="item-texto">
                                    <strong><?= htmlspecialchars($f['descricao']) ?></strong>
                                    <span><?= date('d/m/Y', strtotime($f['data'])) ?></span>
                                </div>
                                <div class="item-acoes">
                                    <?= botao_post('processar_feriados.php', ['action' => 'del_feriado', 'id' => $f['id']], 'acao acao-excluir', '<i class="fas fa-trash-alt" aria-hidden="true"></i>', 'Excluir este dia fechado?', 'Excluir dia fechado') ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>

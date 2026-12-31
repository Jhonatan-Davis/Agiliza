<?php
// Salva um passo do pop-up "Complete seu negocio" e volta para ele, que mostra o proximo.
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
require_once APP_ROOT . '/config/negocio.php';
require_once APP_ROOT . '/config/cadastro.php';
require_once APP_ROOT . '/config/documento.php';

// --- Porteiro ---
if (!isset($_SESSION['usuario_id']) || $_SESSION['funcao'] != 'dono' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Acesso negado.");
}

$id_dono = (int)$_SESSION['usuario_id'];
$id_negocio = (int)$_SESSION['id_negocio'];
$passo = texto_enviado('passo');

function voltar_ao_popup(?string $erro = null): never
{
    if ($erro) {
        // Devolve o que foi digitado, menos o documento
        $_SESSION['completar'] = ['erro' => $erro, 'dados' => array_diff_key($_POST, ['documento' => 1, 'csrf_token' => 1])];
    }
    header('Location: meu_negocio.php');
    exit();
}

// 1. Confere o que foi enviado
$dados = [];
$erro = null;
try {
    if ($passo === 'documento') {
        if (time() - ($_SESSION['cnpj_consultado_em'] ?? 0) < 3) {
            voltar_ao_popup('Espere alguns segundos para tentar de novo.');
        }
        $_SESSION['cnpj_consultado_em'] = time();
        $dados = conferir_documento($pdo, $id_dono, texto_enviado('documento'));
        $erro = $dados['erro'] ?? null;
    } elseif ($passo === 'endereco') {
        $dados = ['endereco' => texto_enviado('endereco')];
        $erro = erro_do_negocio('Negócio', $dados['endereco'], '');
    } elseif ($passo === 'servico') {
        $dados = [
            'nome' => texto_enviado('nome'),
            'preco' => str_replace(',', '.', texto_enviado('preco')),
            'duracao' => filter_var(texto_enviado('duracao'), FILTER_VALIDATE_INT)
        ];
        $erro = match (true) {
            mb_strlen($dados['nome']) < 2 || mb_strlen($dados['nome']) > 150 => 'Digite o nome do serviço, com 2 a 150 letras.',
            !preg_match('/^\d{1,5}(\.\d{1,2})?$/', $dados['preco']) => 'Digite o preço só com números, por exemplo 35,50.',
            $dados['duracao'] === false || $dados['duracao'] < 5 || $dados['duracao'] > 720 => 'A duração precisa ter de 5 a 720 minutos.',
            default => null
        };
    } elseif ($passo === 'horario') {
        $dias = is_array($_POST['dias'] ?? null) ? array_intersect(range(0, 6), $_POST['dias']) : [];
        [$abre, $almoco, $volta, $fecha] = array_map('texto_enviado', ['abre', 'almoco', 'volta', 'fecha']);
        $dados = ['dias' => $dias, 'horas' => [
            'hora_abertura_manha' => $abre, 'hora_fechamento_manha' => $almoco,
            'hora_abertura_tarde' => $volta, 'hora_fechamento_tarde' => $fecha
        ]];
        $erro = match (true) {
            !$dias => 'Escolha pelo menos um dia.',
            $abre === '' || $fecha === '' => 'Informe a hora em que abre e a hora em que fecha.',
            default => erro_do_horario($dados['horas'])
        };
        $erro = $erro ? mb_strtoupper(mb_substr($erro, 0, 1)) . mb_substr($erro, 1) : null;
    } elseif ($passo !== 'equipe') {
        voltar_ao_popup();
    }
    if ($erro) {
        voltar_ao_popup($erro);
    }

    // 2. Salva. Com o negocio travado, dois cliques no botao nao criam o servico duas vezes
    $rodar = fn(string $sql, array $valores) => $pdo->prepare($sql)->execute($valores);
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT id FROM negocios WHERE id = :id FOR UPDATE');
    $stmt->execute(['id' => $id_negocio]);
    if (in_array($passo, pendencias_do_negocio($pdo, $id_negocio), true)) {
        if ($passo === 'documento') {
            salvar_documento($pdo, $id_dono, $id_negocio, $dados);
        } elseif ($passo === 'endereco') {
            $rodar('UPDATE negocios SET endereco_texto = :endereco WHERE id = :id', $dados + ['id' => $id_negocio]);
        } elseif ($passo === 'servico') {
            $rodar(
                'INSERT INTO servicos (id_negocio, nome_servico, preco, duracao_minutos) VALUES (:id, :nome, :preco, :duracao)',
                $dados + ['id' => $id_negocio]
            );
        } elseif ($passo === 'horario') {
            foreach (range(0, 6) as $dia) {
                $aberto = in_array($dia, $dados['dias'], true);
                $rodar(
                    'INSERT INTO horarios_funcionamento (id_negocio, dia_semana, aberto, hora_abertura_manha,
                            hora_fechamento_manha, hora_abertura_tarde, hora_fechamento_tarde)
                     VALUES (:id, :dia, :aberto, :hora_abertura_manha, :hora_fechamento_manha, :hora_abertura_tarde, :hora_fechamento_tarde)
                     ON DUPLICATE KEY UPDATE aberto = VALUES(aberto), hora_abertura_manha = VALUES(hora_abertura_manha),
                            hora_fechamento_manha = VALUES(hora_fechamento_manha), hora_abertura_tarde = VALUES(hora_abertura_tarde),
                            hora_fechamento_tarde = VALUES(hora_fechamento_tarde)',
                    array_map(fn($hora) => $aberto && $hora !== '' ? $hora : null, $dados['horas'])
                        + ['id' => $id_negocio, 'dia' => $dia, 'aberto' => (int)$aberto]
                );
            }
        } else {
            $rodar(
                "INSERT IGNORE INTO negocio_membros (id_usuario, id_negocio, funcao) VALUES (:dono, :id, 'funcionario')",
                ['dono' => $id_dono, 'id' => $id_negocio]
            );
        }
    }
    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    voltar_ao_popup(erro_ao_salvar_documento($e));
}
voltar_ao_popup();

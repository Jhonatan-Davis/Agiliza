<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once APP_ROOT . '/config/cadastro.php';
require_once APP_ROOT . '/config/confirmacao.php';
require_once APP_ROOT . '/config/senha.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/cadastro/selecao.php');
    exit();
}

$tipo = ($_POST['tipo_usuario'] ?? '') === 'dono' ? 'dono' : 'cliente';
$nome = texto_enviado('nome');
$email = mb_strtolower(texto_enviado('email'));
$telefone = formatar_telefone(texto_enviado('telefone'));
$senha = $_POST['senha'] ?? '';

function voltar_ao_cadastro(string $erro): never
{
    global $tipo, $nome, $email;
    $_SESSION['erro_cadastro'] = $erro;
    // Para a pessoa nao digitar tudo de novo. A senha nunca volta
    $_SESSION['dados_cadastro'] = ['nome' => $nome, 'email' => $email, 'telefone' => texto_enviado('telefone')];
    header('Location: ' . BASE_URL . '/cadastro/cadastro.php?tipo=' . $tipo);
    exit();
}

$erro = erro_do_nome($nome)
    ?? erro_do_email($email)
    ?? ($telefone === null ? 'Digite um telefone válido, com DDD.' : null)
    ?? erro_da_senha($senha, $_POST['confirma_senha'] ?? '');
if ($erro) {
    voltar_ao_cadastro($erro);
}

$link = null;
try {
    $hash = password_hash($senha, PASSWORD_DEFAULT);
    $pdo->prepare('INSERT INTO usuarios (nome, email, senha, telefone) VALUES (:nome, :email, :senha, :telefone)')
        ->execute(['nome' => $nome, 'email' => $email, 'senha' => $hash, 'telefone' => $telefone]);
    $id = (int)$pdo->lastInsertId();
    $link = criar_link_de_confirmacao($pdo, $id);
} catch (PDOException $e) {
    if (empty($id)) { // A conta nao foi criada. 1062: o e-mail ja existe, mesmo em dois envios ao mesmo tempo
        voltar_ao_cadastro(($e->errorInfo[1] ?? 0) == 1062 ? 'Este e-mail já está cadastrado.' : mensagem_erro($e));
    }
    mensagem_erro($e); // So o link falhou: a pessoa entra e pede outro
}

// Ja entra na conta
$voltar_para = $_SESSION['voltar_para'] ?? null; // Agendamento que a pessoa estava fazendo
unset($_SESSION['voltar_para'], $_SESSION['funcao'], $_SESSION['id_negocio']);
session_regenerate_id(true);
$_SESSION['usuario_id'] = $id;
$_SESSION['usuario_nome'] = $nome;
$_SESSION['usuario_foto'] = null;
$_SESSION['senha_marca'] = marca_da_senha($hash);

redirecionar_e_continuar($tipo === 'dono'
    ? BASE_URL . '/views/negocio/criar_negocio.php'
    : $voltar_para ?? PUBLIC_URL . '/index.php');
if ($link) {
    enviar_link_de_confirmacao($nome, $email, $link);
}

<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once APP_ROOT . '/config/mail.php';
require_once APP_ROOT . '/config/agenda_equipe.php';
require_once APP_ROOT . '/config/exclusao_conta.php';
require_once APP_ROOT . '/config/tentativas_login.php';

if (!isset($_SESSION['usuario_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(403);
    exit('Acesso negado.');
}

function voltar_com_erro(string $erro): never
{
    $_SESSION['erro_exclusao'] = $erro;
    header('Location: ' . BASE_URL . '/views/institucional/excluir_conta.php');
    exit();
}

$id = (int)$_SESSION['usuario_id'];
$senha = is_string($_POST['senha'] ?? null) ? $_POST['senha'] : '';
if (empty($_POST['confirmo'])) {
    voltar_com_erro('Marque a caixa para confirmar que quer excluir a conta.');
}

try {
    $stmt = $pdo->prepare('SELECT email, senha FROM usuarios WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    // O mesmo limite do login, para ninguem adivinhar a senha por aqui
    if (!registrar_tentativa_login($pdo, $usuario['email'], $_SERVER['REMOTE_ADDR'])) {
        voltar_com_erro('Muitas tentativas. Aguarde ' . LOGIN_MINUTOS . ' minutos e tente de novo.');
    }
    if (!password_verify($senha, $usuario['senha'])) {
        voltar_com_erro('Senha incorreta. A conta não foi excluída.');
    }
    $resultado = excluir_conta($pdo, $id);
} catch (RuntimeException $e) { // Inclui PDOException
    voltar_com_erro(mensagem_erro($e));
}

session_unset();
session_regenerate_id(true);
$_SESSION['sucesso_login'] = 'Sua conta foi excluída.';
redirecionar_e_continuar(BASE_URL . '/views/login/login.php');

foreach ($resultado['emails'] as [$para, $assunto, $html]) {
    enviar_email($para, $assunto, $html);
}
foreach ($resultado['vagas'] as $vaga) {
    avisar_lista_espera($pdo, $vaga);
}

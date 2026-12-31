<?php
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
require_once APP_ROOT . '/config/mail.php';
require_once APP_ROOT . '/config/senha.php';

$pagina = BASE_URL . '/views/login/esqueci_senha.php';

function voltar_com_aviso(string $texto, bool $erro): never
{
    global $pagina;
    $_SESSION['aviso_recuperacao'] = ['texto' => $texto, 'erro' => $erro];
    header("Location: $pagina");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: $pagina");
    exit();
}

$email = is_string($_POST['email'] ?? null) ? mb_strtolower(trim($_POST['email'])) : '';
if (mb_strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    voltar_com_aviso('Digite um e-mail válido.', true);
}
if (env('APP_URL') === '' || (env('MAIL_PASSWORD') === '' && !email_em_teste())) {
    error_log('Agiliza: recuperacao de senha indisponivel. Preencha APP_URL e MAIL_* no .env.');
    voltar_com_aviso('A recuperação de senha está indisponível no momento. Tente mais tarde.', true);
}

try {
    $id_pedido = registrar_pedido_de_senha($pdo, $email, $_SERVER['REMOTE_ADDR']);
    if (!$id_pedido) {
        voltar_com_aviso('Muitos pedidos de recuperação. Confira os e-mails que já enviamos ou tente de novo daqui a 1 hora.', true);
    }

    $stmt = $pdo->prepare('SELECT id, nome, email FROM usuarios WHERE email = :email');
    $stmt->execute(['email' => $email]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    $link = $usuario ? criar_link_de_senha($pdo, $id_pedido, (int)$usuario['id']) : '';
} catch (PDOException $e) {
    voltar_com_aviso(mensagem_erro($e), true);
}

// A resposta e a mesma exista a conta ou nao, para ninguem descobrir quem tem cadastro.
$texto = 'Se este e-mail tiver uma conta, você vai receber um link em alguns minutos. Ele vale por 1 hora. Confira também a caixa de spam.';
if (email_em_teste()) {
    $texto .= ' MODO DE TESTE: o e-mail não é enviado. Se a conta existir, ele fica em ' . arquivo_email_teste();
}
$_SESSION['aviso_recuperacao'] = ['texto' => $texto, 'erro' => false];
session_write_close();

// Responde antes de enviar: a demora do envio tambem revelaria que a conta existe.
ignore_user_abort(true);
header("Location: $pagina");
header('Content-Length: 0');
header('Connection: close');
while (ob_get_level() > 0) {
    ob_end_clean();
}
flush();

if ($usuario) {
    enviar_email(
        $usuario['email'],
        'Crie uma nova senha no Agiliza',
        '<p>Olá, ' . htmlspecialchars(nome_curto($usuario['nome'])) . '.</p>' .
            '<p>Recebemos um pedido para trocar a senha da sua conta. Para criar uma senha nova, abra o link abaixo:</p>' .
            '<p><a href="' . htmlspecialchars($link) . '">Criar nova senha</a></p>' .
            '<p>O link vale por 1 hora e só funciona uma vez.</p>' .
            '<p>Se não foi você que pediu, ignore este e-mail. Sua senha continua a mesma.</p>'
    );
}

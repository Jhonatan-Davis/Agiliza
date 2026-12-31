<?php

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

require_once APP_ROOT . '/src/Exception.php';
require_once APP_ROOT . '/src/PHPMailer.php';
require_once APP_ROOT . '/src/SMTP.php';

function criarMailer(string $remetente): PHPMailer
{
    if (env('MAIL_PASSWORD') === '') {
        throw new Exception('MAIL_PASSWORD não está preenchida no .env.');
    }

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = env('MAIL_HOST', 'smtp.gmail.com');
    $mail->SMTPAuth = true;
    $mail->Username = env('MAIL_USERNAME');
    $mail->Password = env('MAIL_PASSWORD');
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port = (int)env('MAIL_PORT', '465');
    $mail->Timeout = 15; // Segundos. O padrão (300) travaria a página se o servidor de e-mail caísse
    $mail->CharSet = 'UTF-8';
    $mail->setFrom(env('MAIL_USERNAME'), $remetente);
    return $mail;
}

// No seu computador (APP_DEBUG=1) e sem conta de e-mail, a mensagem vai para um arquivo em vez de ser enviada.
function email_em_teste(): bool
{
    return env('MAIL_PASSWORD') === '' && env('APP_DEBUG', '0') === '1';
}

// Fica fora da pasta do site, para ninguem abrir pelo navegador.
function arquivo_email_teste(): string
{
    return rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'agiliza_ultimo_email.html';
}

// Envia um e-mail. Se falhar, registra no log e retorna false: a agenda nunca para por causa do e-mail.
function enviar_email(string $para, string $assunto, string $html, string $responder_para = ''): bool
{
    if (email_em_teste()) {
        file_put_contents(
            arquivo_email_teste(),
            '<meta charset="UTF-8"><p>Para: ' . htmlspecialchars($para) . '<br>Assunto: ' . htmlspecialchars($assunto) . '</p><hr>' . $html
        );
        return false;
    }

    try {
        $mail = criarMailer('Agiliza - Notificações');
        $mail->addAddress($para);
        if ($responder_para !== '') {
            $mail->addReplyTo($responder_para);
        }
        $mail->isHTML(true);
        $mail->Subject = $assunto;
        $mail->Body = $html;
        return $mail->send();
    } catch (Exception $e) {
        error_log('Agiliza e-mail: ' . $e->getMessage());
        return false;
    }
}

// Manda o navegador para a proxima pagina e segue rodando, para os e-mails nao fazerem ninguem esperar.
// Depois desta chamada, nada mais chega ao navegador e a sessao nao pode mudar.
function redirecionar_e_continuar(string $url): void
{
    session_write_close();
    ignore_user_abort(true);
    set_time_limit(0);
    header("Location: $url");
    header('Content-Length: 0');
    header('Connection: close');
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    flush();
}

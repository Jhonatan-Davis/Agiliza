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
    $mail->CharSet = 'UTF-8';
    $mail->setFrom(env('MAIL_USERNAME'), $remetente);
    return $mail;
}

// Envia um e-mail. Se falhar, registra no log e retorna false: a agenda nunca para por causa do e-mail.
function enviar_email(string $para, string $assunto, string $html, string $responder_para = ''): bool
{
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

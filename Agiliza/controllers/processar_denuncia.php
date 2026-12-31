<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once APP_ROOT . '/config/negocio.php';
require_once APP_ROOT . '/config/mail.php';

const DENUNCIAS_POR_DIA = 5; // Por pessoa

if (!isset($_SESSION['usuario_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(403);
    exit('Acesso negado.');
}

$id_negocio = (int)($_POST['id_negocio'] ?? 0);
$id_usuario = (int)$_SESSION['usuario_id'];
$pagina = BASE_URL . '/views/cliente/denunciar.php?id=' . $id_negocio;

function voltar_da_denuncia(string $texto): never
{
    global $pagina;
    $_SESSION['aviso_denuncia'] = ['texto' => $texto, 'erro' => true];
    header("Location: $pagina");
    exit();
}

$motivo = $_POST['motivo'] ?? '';
if (!is_string($motivo) || !isset(MOTIVOS_DENUNCIA[$motivo])) {
    voltar_da_denuncia('Escolha o motivo da denúncia.');
}
$detalhes = is_string($_POST['detalhes'] ?? null) ? mb_substr(trim($_POST['detalhes']), 0, 500) : '';

try {
    $stmt = $pdo->prepare(
        'SELECT n.nome_negocio, EXISTS (SELECT 1 FROM negocio_membros m WHERE m.id_negocio = n.id AND m.id_usuario = :usuario) AS da_equipe
         FROM negocios n WHERE n.id = :id AND n.encerrado_em IS NULL AND n.suspenso_em IS NULL'
    );
    $stmt->execute(['id' => $id_negocio, 'usuario' => $id_usuario]);
    $negocio = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$negocio) {
        voltar_da_denuncia('Este negócio não está mais no Agiliza.');
    }
    if ($negocio['da_equipe']) {
        voltar_da_denuncia('Você faz parte da equipe deste negócio.');
    }
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM denuncias WHERE id_usuario = :id AND criado_em > NOW() - INTERVAL 1 DAY');
    $stmt->execute(['id' => $id_usuario]);
    if ($stmt->fetchColumn() >= DENUNCIAS_POR_DIA) {
        voltar_da_denuncia('Você já enviou várias denúncias hoje. Tente de novo amanhã.');
    }

    // Cada pessoa conta uma vez por negocio. Denunciar de novo atualiza a anterior
    $pdo->prepare(
        'INSERT INTO denuncias (id_negocio, id_usuario, motivo, detalhes) VALUES (:negocio, :usuario, :motivo, :detalhes)
         ON DUPLICATE KEY UPDATE motivo = VALUES(motivo), detalhes = VALUES(detalhes), criado_em = NOW(), resolvida_em = NULL'
    )->execute(['negocio' => $id_negocio, 'usuario' => $id_usuario, 'motivo' => $motivo, 'detalhes' => $detalhes]);
} catch (PDOException $e) {
    voltar_da_denuncia(mensagem_erro($e));
}

$_SESSION['aviso_denuncia'] = ['texto' => 'Denúncia enviada. Obrigado por avisar.', 'erro' => false];
redirecionar_e_continuar($pagina);
if (env('ADMIN_EMAIL') !== '') {
    enviar_email(
        env('ADMIN_EMAIL'),
        'Nova denúncia no Agiliza',
        '<p>Negócio: ' . htmlspecialchars($negocio['nome_negocio']) . '<br>Motivo: ' . MOTIVOS_DENUNCIA[$motivo] . '</p>' .
            '<p>Abra a página de administração do site para conferir.</p>'
    );
}

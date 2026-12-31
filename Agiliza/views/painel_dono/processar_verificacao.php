<?php
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
require_once APP_ROOT . '/config/documento.php';

// --- Porteiro ---
if (!isset($_SESSION['usuario_id']) || $_SESSION['funcao'] != 'dono' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Acesso negado.");
}

$id_negocio = (int)$_SESSION['id_negocio'];
$erro = null;
$sucesso = '';
try {
    if (($_POST['action'] ?? '') === 'remover') {
        $pdo->prepare('UPDATE negocios SET cnpj = NULL, cnpj_dados = NULL, verificacao = NULL, verificacao_em = NULL WHERE id = :id')
            ->execute(['id' => $id_negocio]);
        $sucesso = 'CNPJ apagado.';
    } elseif (time() - ($_SESSION['cnpj_consultado_em'] ?? 0) < 20) { // A consulta e um servico gratuito de terceiros
        $erro = 'Espere alguns segundos para consultar de novo.';
    } else {
        $_SESSION['cnpj_consultado_em'] = time();
        $id_dono = (int)$_SESSION['usuario_id'];
        $documento = conferir_documento($pdo, $id_dono, is_string($_POST['documento'] ?? null) ? $_POST['documento'] : '');
        $erro = $documento['erro'] ?? null;
        if (!$erro) {
            salvar_documento($pdo, $id_dono, $id_negocio, $documento);
            $sucesso = isset($documento['cnpj'])
                ? 'CNPJ salvo. O selo aparece depois da nossa conferência.'
                : 'CPF salvo.';
        }
    }
} catch (PDOException $e) {
    $erro = erro_ao_salvar_documento($e);
}
$_SESSION['aviso_documento'] = ['texto' => $erro ?? $sucesso, 'erro' => $erro !== null];
header('Location: meu_negocio.php#documento'); // Volta para o mesmo quadro, e nao para o topo
exit();

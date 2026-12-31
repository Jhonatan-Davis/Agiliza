<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
require_once APP_ROOT . '/config/upload.php';

// --- Porteiro ---
if (!isset($_SESSION['usuario_id'], $_SESSION['funcao'])) {
    die("Acesso negado.");
}
// [CORREÇÃO] Verifica se é o dono ou o funcionário
$e_dono = ($_SESSION['funcao'] == 'dono');
$pagina_retorno = $e_dono ? '../painel_dono/meu_portfolio.php' : 'meu_portfolio.php';


$id_funcionario = $_SESSION['usuario_id']; // Pega o ID de quem está logado
$id_negocio = $_SESSION['id_negocio'];
$action = $_REQUEST['action'] ?? null;

// --- AÇÃO 1: ADICIONAR FOTO ---
if ($action == 'add' && $_SERVER["REQUEST_METHOD"] == "POST") {
    
    $legenda = $_POST['legenda'] ?? 'Trabalho';
    $destaque = isset($_POST['destaque_popup']) ? 1 : 0;

    try {
        $arquivo = salvarImagem('foto_portfolio', 'func_' . $id_funcionario . '_');
        if ($arquivo === null) {
            throw new RuntimeException('Nenhuma foto foi enviada.');
        }
        $url_relativa = PUBLIC_URL . '/uploads/' . $arquivo;

        
        $stmt = $pdo->prepare(
            "INSERT INTO portfolio_fotos (id_funcionario, id_negocio, url_imagem, legenda, destaque_popup)
             VALUES (:id_func, :id_neg, :url, :legenda, :destaque)"
        );
        $stmt->execute([
            'id_func' => $id_funcionario,
            'id_neg' => $id_negocio,
            'url' => $url_relativa,
            'legenda' => $legenda,
            'destaque' => $destaque
        ]);
        
        header("Location: $pagina_retorno?sucesso=1");
        exit();

    } catch (Exception $e) {
        header("Location: $pagina_retorno?erro=" . urlencode(mensagem_erro($e)));
        exit();
    }
}

// --- AÇÃO 2: DELETAR FOTO ---
else if ($action == 'delete' && $_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
    
    $id_foto = $_POST['id'];
    
    try {
        $stmt_get = $pdo->prepare(
            "SELECT url_imagem FROM portfolio_fotos 
             WHERE id = :id_foto AND id_funcionario = :id_func"
        );
        $stmt_get->execute(['id_foto' => $id_foto, 'id_func' => $id_funcionario]);
        $url_imagem = $stmt_get->fetchColumn();

        if ($url_imagem) {
            $caminho_fisico = APP_ROOT . '/public/' . ltrim(str_replace(PUBLIC_URL, '', $url_imagem), '/');
            if (file_exists($caminho_fisico)) {
                unlink($caminho_fisico);
            }
        }

        $stmt_del = $pdo->prepare(
            "DELETE FROM portfolio_fotos 
             WHERE id = :id_foto AND id_funcionario = :id_func"
        );
        $stmt_del->execute(['id_foto' => $id_foto, 'id_func' => $id_funcionario]);

        header("Location: $pagina_retorno?sucesso=1");
        exit();
        
    } catch (PDOException $e) {
        header("Location: $pagina_retorno?erro=" . urlencode(mensagem_erro($e)));
        exit();
    }
}

header("Location: $pagina_retorno");
exit();
?>
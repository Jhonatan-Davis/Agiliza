<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
require_once APP_ROOT . '/config/upload.php';
require_once APP_ROOT . '/config/senha.php';
require_once APP_ROOT . '/config/cadastro.php';
require_once APP_ROOT . '/config/confirmacao.php';

// --- Porteiro ---
if (!isset($_SESSION['usuario_id'], $_SESSION['funcao'])) {
    die("Acesso negado.");
}

// [NOVO] Verifica quem está editando
$e_dono = ($_SESSION['funcao'] == 'dono');
// [NOVO] Define para onde voltar em caso de erro/sucesso
$pagina_retorno = $e_dono ? '../painel_dono/meu_perfil.php' : 'meu_perfil.php';


$id_funcionario = $_SESSION['usuario_id']; // Pega o ID de quem está logado
$action = $_POST['action'] ?? 'salvar_perfil';

try {
    // --- AÇÃO 1: MUDAR A SENHA ---
    if ($action == 'mudar_senha') {
        
        $senha_atual = $_POST['senha_atual'];
        $nova_senha = $_POST['nova_senha'];
        $confirmar_nova_senha = $_POST['confirmar_nova_senha'];

        $stmt_check = $pdo->prepare("SELECT senha FROM usuarios WHERE id = :id");
        $stmt_check->execute(['id' => $id_funcionario]);
        $usuario = $stmt_check->fetch(PDO::FETCH_ASSOC);

        if (!$usuario || !password_verify($senha_atual, $usuario['senha'])) {
            $_SESSION['erro_senha'] = "A sua Senha Atual está incorreta.";
            header("Location: $pagina_retorno");
            exit();
        }

        $erro = erro_da_senha($nova_senha, $confirmar_nova_senha);
        if ($erro) {
            $_SESSION['erro_senha'] = $erro;
            header("Location: " . $pagina_retorno);
            exit();
        }

        // 4. Salva a nova senha. Esta sessão continua; as outras desta conta caem
        trocar_senha($pdo, (int)$id_funcionario, $nova_senha);
        unset($_SESSION['senha_marca']);

        $_SESSION['sucesso_senha'] = "Senha alterada com sucesso!";
        header("Location: $pagina_retorno");
        exit();
    }

    // --- AÇÃO 2: SALVAR PERFIL (Nome, Email, Foto) ---
    if ($action == 'salvar_perfil') {
        
        $stmt_current = $pdo->prepare("SELECT nome, email, foto_perfil_url FROM usuarios WHERE id = :id");
        $stmt_current->execute(['id' => $id_funcionario]);
        $usuario_atual = $stmt_current->fetch(PDO::FETCH_ASSOC);

        $nova_foto_url = $usuario_atual['foto_perfil_url'];
        [$novo_nome, $novo_email, $erro] = conferir_perfil($pdo, $usuario_atual);
        if ($erro) {
            $_SESSION['erro_perfil'] = $erro;
            header("Location: $pagina_retorno");
            exit();
        }

        $arquivo = salvarImagem('foto_perfil', 'user_' . $id_funcionario . '_');
        if ($arquivo !== null) {
            $nova_foto_url = PUBLIC_URL . '/uploads/' . $arquivo;
        }

        $stmt_update = $pdo->prepare(
            "UPDATE usuarios SET 
                nome = :nome, 
                email_confirmado_em = IF(email = :email_atual, email_confirmado_em, NULL),
                email_token_hash = IF(email = :email_atual2, email_token_hash, NULL),
                email = :email,
                foto_perfil_url = :foto 
            WHERE id = :id"
        );
        $stmt_update->execute([
            'nome' => $novo_nome,
            'email' => $novo_email,
            'email_atual' => $novo_email,
            'email_atual2' => $novo_email,
            'foto' => $nova_foto_url,
            'id' => $id_funcionario
        ]);
        
        $link = null;
        if ($novo_email !== mb_strtolower($usuario_atual['email'])) {
            $link = criar_link_de_confirmacao($pdo, (int)$id_funcionario);
            cancelar_links_de_senha($pdo, (int)$id_funcionario); // Foram enviados para o endereço antigo
        }
        $_SESSION['usuario_nome'] = $novo_nome;
        $_SESSION['usuario_foto'] = $nova_foto_url;
        
        redirecionar_e_continuar("$pagina_retorno?sucesso=1");
        if ($link) {
            enviar_link_de_confirmacao($novo_nome, $novo_email, $link);
        }
        exit();
    }

} catch (RuntimeException $e) {
    // PDOException também é RuntimeException, então separa o erro de banco do erro de imagem.
    $_SESSION['erro_perfil'] = mensagem_erro($e);
    header("Location: $pagina_retorno");
    exit();
}
?>
<?php
session_start();
require_once __DIR__ . '/../config/bootstrap.php';
require_once APP_ROOT . '/config/upload.php';
require_once APP_ROOT . '/config/senha.php';
require_once APP_ROOT . '/config/cadastro.php';
require_once APP_ROOT . '/config/confirmacao.php';

// --- Porteiro ---
if (!isset($_SESSION['usuario_id']) || $_SERVER["REQUEST_METHOD"] != "POST") {
    die("Acesso negado.");
}

// [CORREÇÃO] A variável correta é '$id_usuario'
$id_usuario = $_SESSION['usuario_id']; 

$action = $_POST['action'] ?? 'salvar_perfil';

try {
    // --- AÇÃO 1: MUDAR A SENHA ---
    if ($action == 'mudar_senha') {
        
        $senha_atual = $_POST['senha_atual'];
        $nova_senha = $_POST['nova_senha'];
        $confirmar_nova_senha = $_POST['confirmar_nova_senha'];

        // 1. Busca o HASH da senha atual
        $stmt_check = $pdo->prepare("SELECT senha FROM usuarios WHERE id = :id");
        $stmt_check->execute(['id' => $id_usuario]); // [CORREÇÃO] Usando $id_usuario
        $usuario = $stmt_check->fetch(PDO::FETCH_ASSOC);

        // 2. Verifica se a senha atual está correta
        if (!$usuario || !password_verify($senha_atual, $usuario['senha'])) {
            $_SESSION['erro_senha'] = "A sua Senha Atual está incorreta.";
            header("Location: " . BASE_URL . "/views/cliente/meu_perfil.php");
            exit();
        }

        // 3. Verifica as regras da nova senha
        $erro = erro_da_senha($nova_senha, $confirmar_nova_senha);
        if ($erro) {
            $_SESSION['erro_senha'] = $erro;
            header("Location: " . BASE_URL . "/views/cliente/meu_perfil.php");
            exit();
        }

        // 4. Salva a nova senha. Esta sessão continua; as outras desta conta caem
        trocar_senha($pdo, (int)$id_usuario, $nova_senha);
        unset($_SESSION['senha_marca']);

        $_SESSION['sucesso_senha'] = "Senha alterada com sucesso!";
        header("Location: " . BASE_URL . "/views/cliente/meu_perfil.php");
        exit();
    }

    // --- AÇÃO 2: SALVAR PERFIL (Nome e Foto) ---
    if ($action == 'salvar_perfil') {
        
        $stmt_current = $pdo->prepare("SELECT nome, email, foto_perfil_url FROM usuarios WHERE id = :id");
        $stmt_current->execute(['id' => $id_usuario]); // [CORREÇÃO] Usando $id_usuario
        $usuario_atual = $stmt_current->fetch(PDO::FETCH_ASSOC);

        $nova_foto_url = $usuario_atual['foto_perfil_url'];

        // 1. Confere o nome e o e-mail
        [$novo_nome, $novo_email, $erro] = conferir_perfil($pdo, $usuario_atual);
        if ($erro) {
            $_SESSION['erro_perfil'] = $erro;
            header("Location: " . BASE_URL . "/views/cliente/meu_perfil.php");
            exit();
        }

        // 2. Processa a FOTO DE PERFIL
        $arquivo = salvarImagem('foto_perfil', 'user_' . $id_usuario . '_');
        if ($arquivo !== null) {
            $nova_foto_url = 'uploads/' . $arquivo;
        }

        // 3. Atualiza o banco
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
            'id' => $id_usuario // [CORREÇÃO] Usando $id_usuario
        ]);
        
        // 4. Atualiza a SESSÃO
        $link = null;
        if ($novo_email !== mb_strtolower($usuario_atual['email'])) {
            $link = criar_link_de_confirmacao($pdo, (int)$id_usuario);
            cancelar_links_de_senha($pdo, (int)$id_usuario); // Foram enviados para o endereço antigo
        }
        $_SESSION['usuario_nome'] = $novo_nome;
        $_SESSION['usuario_foto'] = $nova_foto_url;

        // Sucesso!
        redirecionar_e_continuar(BASE_URL . "/views/cliente/meu_perfil.php?sucesso=1");
        if ($link) {
            enviar_link_de_confirmacao($novo_nome, $novo_email, $link);
        }
        exit();
    }

} catch (RuntimeException $e) {
    // PDOException também é RuntimeException, então separa o erro de banco do erro de imagem.
    $_SESSION['erro_perfil'] = mensagem_erro($e);
    header("Location: " . BASE_URL . "/views/cliente/meu_perfil.php");
    exit();
}
?>
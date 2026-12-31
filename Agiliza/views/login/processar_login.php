<?php
// 1. Iniciar a sessão
session_start();

// 2. Incluir o arquivo de conexão
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
require_once APP_ROOT . '/config/tentativas_login.php';

// 3. Verificar se o formulário foi enviado (método POST)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $email = is_string($_POST['email'] ?? null) ? mb_substr(mb_strtolower(trim($_POST['email'])), 0, 190) : '';
    $senha_digitada = is_string($_POST['senha'] ?? null) ? $_POST['senha'] : '';
    $ip = $_SERVER['REMOTE_ADDR'];

    try {
        if (!registrar_tentativa_login($pdo, $email, $ip)) {
            $_SESSION['erro_login'] = "Muitas tentativas. Aguarde " . LOGIN_MINUTOS . " minutos e tente de novo.";
            header("Location: " . BASE_URL . "/views/login/login.php");
            exit();
        }

        // 4. Buscar o usuário pelo E-MAIL
        // Usamos Prepared Statements para segurança MÁXIMA contra SQL Injection
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = :email");
        $stmt->execute(['email' => $email]);
        
        // fetch() pega o primeiro (e único) resultado
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        // 5. Verificar se o usuário existe E se a senha está correta
        // password_verify() compara a senha digitada com o HASH salvo no banco
        if ($usuario && password_verify($senha_digitada, $usuario['senha'])) {
            
            // 6. SUCESSO! Senha correta!
            // Guardamos os dados importantes do usuário na sessão
            limpar_tentativas_login($pdo, $email, $ip);
            session_regenerate_id(true); // Impede o uso de um ID de sessão conhecido antes do login
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nome'] = $usuario['nome'];
            $_SESSION['senha_marca'] = marca_da_senha($usuario['senha']);
            
            // Limpa qualquer erro de login antigo que possa existir
            unset($_SESSION['erro_login']);

            // 7. Redirecionar para o painel principal
            // O dashboard.php vai ler a sessão e descobrir o que fazer.
            header("Location: " . BASE_URL . "/controllers/NegocioController.php");
            exit();

        } else {
            // 8. FALHA no login (email não encontrado ou senha errada)
            $_SESSION['erro_login'] = "E-mail ou senha inválidos.";
            header("Location: " . BASE_URL . "/views/login/login.php");
            exit();
        }

    } catch (PDOException $e) {
        mensagem_erro($e); // Registra no log
        $_SESSION['erro_login'] = "Erro no sistema. Tente novamente mais tarde.";
        header("Location: " . BASE_URL . "/views/login/login.php");
        exit();
    }

} else {
    // Se alguém tentar acessar esse arquivo direto pela URL
    header("Location: " . BASE_URL . "/views/login/login.php");
    exit();
}
?>
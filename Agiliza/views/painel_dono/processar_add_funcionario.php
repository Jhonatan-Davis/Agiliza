<?php
session_start();
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

// --- Porteiro ---
if (!isset($_SESSION['usuario_id']) || $_SESSION['funcao'] != 'dono') {
    die("Acesso negado.");
}

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: minha_equipe.php");
    exit();
}

function voltar(string $parametro): never
{
    header("Location: minha_equipe.php?" . $parametro);
    exit();
}

$id_negocio = $_SESSION['id_negocio'];
$nome = trim($_POST['nome'] ?? '');
$email = trim($_POST['email'] ?? '');
$senha = $_POST['senha'] ?? '';

if ($nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    voltar('erro=' . urlencode('Preencha o nome e um e-mail válido.'));
}

try {
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = :email");
    $stmt->execute(['email' => $email]);
    $id_existente = $stmt->fetchColumn();

    if ($id_existente) {
        if ($id_existente == $_SESSION['usuario_id']) {
            voltar('erro=' . urlencode('Para atender clientes, use o botão "Sim, me adicionar à lista".'));
        }

        $stmt = $pdo->prepare(
            "SELECT 1 FROM negocio_membros
             WHERE id_usuario = :id_usuario AND id_negocio = :id_negocio AND funcao = 'funcionario'"
        );
        $stmt->execute(['id_usuario' => $id_existente, 'id_negocio' => $id_negocio]);
        if ($stmt->fetchColumn()) {
            voltar('erro=' . urlencode('Esta pessoa já faz parte da sua equipe.'));
        }

        // A conta é de outra pessoa: ela só entra na equipe se aceitar o convite.
        $stmt = $pdo->prepare(
            "INSERT IGNORE INTO convites_equipe (id_usuario, id_negocio) VALUES (:id_usuario, :id_negocio)"
        );
        $stmt->execute(['id_usuario' => $id_existente, 'id_negocio' => $id_negocio]);
        voltar('sucesso=convite');
    }

    if (strlen($senha) < 6) {
        voltar('erro=' . urlencode('A senha deve ter pelo menos 6 caracteres.'));
    }

    // Conta nova: criada pelo dono, já ligada ao negócio.
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, senha) VALUES (:nome, :email, :senha)");
    $stmt->execute(['nome' => $nome, 'email' => $email, 'senha' => password_hash($senha, PASSWORD_DEFAULT)]);
    $stmt = $pdo->prepare(
        "INSERT INTO negocio_membros (id_usuario, id_negocio, funcao) VALUES (:id_usuario, :id_negocio, 'funcionario')"
    );
    $stmt->execute(['id_usuario' => $pdo->lastInsertId(), 'id_negocio' => $id_negocio]);
    $pdo->commit();
    voltar('sucesso=1');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    voltar('erro=' . urlencode(mensagem_erro($e)));
}

<?php
// --- conexao.php ---
$host = env('DB_HOST', 'localhost');
$dbname = env('DB_NAME', 'agiliza');
$user = env('DB_USER', 'root');
$pass = env('DB_PASS', '');

try {
    // A conexão usa PDO - é mais seguro contra SQL Injection
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("SET time_zone = '" . date('P') . "'"); // NOW() do banco igual ao relógio do PHP
} catch (PDOException $e) {
    http_response_code(503);
    die(mensagem_erro($e));
}
?>
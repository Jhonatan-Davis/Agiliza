<?php
// --- conexao.php ---
$host = env('DB_HOST', 'localhost');
$dbname = env('DB_NAME', 'agiliza');
$user = env('DB_USER', 'root');
$pass = env('DB_PASS', '');

try {
    // A conexão usa PDO - é mais seguro contra SQL Injection
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erro ao conectar ao banco de dados: " . $e->getMessage());
}
?>
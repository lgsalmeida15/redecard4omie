<?php
require_once __DIR__ . '/vendor/autoload.php';

use Dotenv\Dotenv;

// Carrega o .env
$dotenv = Dotenv::createImmutable(__DIR__);
$dotenv->load();

// Variáveis do .env
$host = $_ENV['DB_HOST'];
$port = $_ENV['DB_PORT'];
$usuario = $_ENV['DB_USER'];
$senha = $_ENV['DB_PASS'];

// Banco vindo da sessão ou fallback
$banco = $_SESSION['banco_selecionado'] ?? $_ENV['DB_NAME'];

try {
    $pdo = new PDO(
        "pgsql:host=$host;port=$port;dbname=$banco",
        $usuario,
        $senha
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {
    // Em produção, não exibir detalhes técnicos
    error_log("Erro na conexão com o banco de dados: " . $e->getMessage());
    die("Erro interno no servidor. Por favor, tente novamente mais tarde.");
}

?>

<?php
session_start();

require_once __DIR__ . '/vendor/autoload.php';
use Dotenv\Dotenv;

// Carrega o .env
$dotenv = Dotenv::createImmutable(__DIR__);
$dotenv->load();

// Conectar sempre ao banco ULO01 para autenticar os usuários (conforme .env)
$host = $_ENV['DB_HOST'];
$port = $_ENV['DB_PORT'];
$db   = $_ENV['DB_NAME'];
$user = $_ENV['DB_USER'];
$pass = $_ENV['DB_PASS'];

$dsn = "pgsql:host=$host;port=$port;dbname=$db";

try {
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // Em produção, evite exibir o erro detalhado. Use error_log().
    die("Erro na conexão com o banco de dados.");
}

// Se já está logado, redireciona
if (isset($_SESSION['usuario'])) {
    header("Location: index.php");
    exit();
}

// Processa o login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = $_POST['login'];
    $senha = $_POST['senha'];
    $bancoSelecionado = $_POST['banco'] ?? 'ulo01';

    // Whitelist de bancos permitidos para evitar manipulação
    $bancosPermitidos = ['ulo01', 'ulo02', 'ulo03'];
    if (!in_array($bancoSelecionado, $bancosPermitidos)) {
        $bancoSelecionado = 'ulo01';
    }

    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE login = ?");
    $stmt->execute([$login]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($usuario && password_verify($senha, $usuario['senha'])) {
        // Regenerar ID da sessão para evitar Session Fixation
        session_regenerate_id(true);
        
        $_SESSION['usuario'] = $usuario['login'];
        $_SESSION['banco_selecionado'] = $bancoSelecionado; // ✅ Salva o banco escolhido
        header("Location: index.php");
        exit();
    } else {
        $erro = "Login ou senha inválidos.";
    }
}
?>




<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Redecard - Conciliação</title>
    <link rel="icon" type="image/png" href="https://www.itau.com.br/media/dam/m/9a0562546b22f66/original/lp-laranjinha.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(to right, #f0f2f5, #d6e4f0);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            background-color: #fff;
            padding: 2rem;
            border-radius: 16px;
            box-shadow: 0 0 30px rgba(0, 0, 0, 0.08);
            width: 100%;
            max-width: 400px;
        }
        .logo {
            width: 120px;
            display: block;
            margin: 0 auto 20px;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <img src="https://www.itau.com.br/media/dam/m/9a0562546b22f66/original/lp-laranjinha.png" alt="Logo" style="width: 150px; display: block; margin: 0 auto 20px;">

        <h4 class="text-center mb-4">Conciliação Redecard</h4>

        <?php if (!empty($erro)) echo "<div class='alert alert-danger'>$erro</div>"; ?>

        <form method="POST">
            <div class="mb-3">
                <label>Login</label>
                <input type="text" name="login" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Senha</label>
                <input type="password" name="senha" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Empresa - Conciliação</label>
                <select name="banco" class="form-select" required>
                    <option value="ulo01">ULO01</option>
                    <option value="ulo02">ULO02</option>
                    <option value="ulo03">ULO03</option>
                </select>
            </div>
            <button type="submit" class="btn btn-warning w-100">Entrar</button>
        </form>

        <div class="text-center mt-3">
            <!--<a href="cadastro.php">Cadastrar novo usuário</a>-->
        </div>
    </div>
</body>
</html>



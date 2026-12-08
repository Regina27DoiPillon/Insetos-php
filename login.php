<?php
require_once __DIR__ . '/funcoes.php';

// Quem já está logado não precisa ver o login.
if (usuario_logado()) {
    header('Location: index.php');
    exit;
}

$erro  = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email-login'] ?? '');
    $senha = $_POST['senha-login'] ?? '';

    if ($email === '' || $senha === '') {
        $erro = 'Informe e-mail e senha.';
    } else {
        $stmt = mysqli_prepare(
            $conexao,
            'SELECT id_usu, nome_usu, senha FROM usuarios WHERE email = ?'
        );
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $usuario = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if ($usuario && password_verify($senha, $usuario['senha'])) {
            session_regenerate_id(true);   // evita fixação de sessão
            $_SESSION['usuario_id']   = (int) $usuario['id_usu'];
            $_SESSION['usuario_nome'] = $usuario['nome_usu'];
            header('Location: index.php');
            exit;
        }
        $erro = 'E-mail ou senha incorretos.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body style="display:flex; margin:15px; gap:20px;" class="column login-bg">
<button type="button" onclick="history.back()" style="width:30px;">&lt;</button>
    <div class="centro-nova-conta">
        <h2>Bem-vindo de volta!</h2>

        <?php if (isset($_GET['cadastro']) && $_GET['cadastro'] === 'ok'): ?>
            <p style="color:green;">Conta criada com sucesso! Faça login para continuar.</p>
        <?php endif; ?>
        <?php if ($erro !== ''): ?>
            <p style="color:crimson;" role="alert"><?= e($erro) ?></p>
        <?php endif; ?>

        <form action="login.php" method="POST" class="flex column container" style="justify-content:center; align-items:center; gap:25px;">

            <div class="flex column">
                <label for="email-login">Email</label>
                <input type="email" id="email-login" name="email-login" placeholder="admin@gmail.com" value="<?= e($email) ?>" required>
            </div>
            <div class="flex column">
                <label for="senha-login">Senha</label>
                <input type="password" id="senha-login" name="senha-login" required>
            </div>

            <button type="submit" style="padding:10px 20px 10px 20px; border-radius:10px;">Entrar</button>
            <div class="flex" style="gap:5px;"><p>Não tem conta?</p><a href="nova_conta.php">Criar agora</a></div>
        </form>
    </div>
</body>
</html>

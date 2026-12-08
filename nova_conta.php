<?php
require_once __DIR__ . '/funcoes.php';

if (usuario_logado()) {
    header('Location: index.php');
    exit;
}

$erros = [];
$v = ['nome' => '', 'email' => '', 'fone' => '', 'nasc' => ''];   // valores para reexibir no form

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $v['nome']  = trim($_POST['nome-new'] ?? '');
    $v['email'] = trim($_POST['email-new'] ?? '');
    $v['fone']  = trim($_POST['fone-new'] ?? '');
    $v['nasc']  = trim($_POST['nasc-new'] ?? '');
    $senha      = $_POST['senha-new'] ?? '';
    $confirma   = $_POST['senha-confirmacao'] ?? '';

    // ----- validação no servidor (o JavaScript não substitui isto) -----
    if ($v['nome'] === '' || strlen($v['nome']) > 250) {
        $erros[] = 'Informe seu nome (até 250 caracteres).';
    }
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || strlen($v['email']) > 250) {
        $erros[] = 'Informe um e-mail válido.';
    }
    if (strlen($senha) < 6) {
        $erros[] = 'A senha deve ter pelo menos 6 caracteres.';
    }
    if ($senha !== $confirma) {
        $erros[] = 'A confirmação de senha não confere.';
    }
    if ($v['fone'] !== '' && !preg_match('/^[0-9+()\s-]{8,20}$/', $v['fone'])) {
        $erros[] = 'Telefone inválido.';
    }
    $nascimento = null;
    if ($v['nasc'] !== '') {
        $d = DateTime::createFromFormat('Y-m-d', $v['nasc']);
        if (!$d || $d->format('Y-m-d') !== $v['nasc'] || $d > new DateTime('today')) {
            $erros[] = 'Data de nascimento inválida.';
        } else {
            $nascimento = $v['nasc'];
        }
    }

    // ----- grava no banco -----
    if (!$erros) {
        $hash     = password_hash($senha, PASSWORD_DEFAULT);
        $telefone = $v['fone'] !== '' ? $v['fone'] : null;

        try {
            $stmt = mysqli_prepare(
                $conexao,
                'INSERT INTO usuarios (nome_usu, email, senha, telefone, data_nasc)
                 VALUES (?, ?, ?, ?, ?)'
            );
            mysqli_stmt_bind_param($stmt, 'sssss', $v['nome'], $v['email'], $hash, $telefone, $nascimento);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            header('Location: login.php?cadastro=ok');
            exit;
        } catch (mysqli_sql_exception $ex) {
            if ($ex->getCode() === 1062) {          // chave duplicada (e-mail único)
                $erros[] = 'Já existe uma conta com esse e-mail.';
            } else {
                error_log('Erro ao criar conta: ' . $ex->getMessage());
                $erros[] = 'Não foi possível criar a conta agora. Tente novamente.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criar conta</title>
    <link rel="stylesheet" href="style.css">
</head>
<body style="display:flex; gap:20px; padding:10px;" class="column login-bg criar-conta">

    <button type="button" onclick="history.back()" style="width:30px;">&lt;</button>
    <div class="centro-nova-conta">
        <h2>Crie uma conta!</h2>

        <?php if ($erros): ?>
            <div style="color:crimson;" role="alert">
                <?php foreach ($erros as $msg): ?>
                    <p><?= e($msg) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form action="nova_conta.php" method="POST" id="form-conta" class="flex column container" style="justify-content:center; align-items:center; gap:25px; height:70vh; padding:20px 0;">

            <div class="flex column">
                <label for="nome-new">Nome</label>
                <input type="text" id="nome-new" name="nome-new" placeholder="Regina Doi" maxlength="250" value="<?= e($v['nome']) ?>" required>
            </div>

            <div class="flex column">
                <label for="email-new">Email</label>
                <input type="email" id="email-new" name="email-new" placeholder="admin@gmail.com" maxlength="250" value="<?= e($v['email']) ?>" required>
            </div>

            <div class="flex column">
                <label for="senha-new">Senha</label>
                <input type="password" id="senha-new" name="senha-new" minlength="6" required>
            </div>
            <div class="flex column">
                <label for="senha-confirmacao">Confirme sua senha</label>
                <input type="password" id="senha-confirmacao" name="senha-confirmacao" required>
            </div>

            <div class="flex column">
                <label for="fone-new">Telefone</label>
                <input type="text" name="fone-new" id="fone-new" placeholder="+55 (14) 11234-5567" maxlength="20" value="<?= e($v['fone']) ?>">
            </div>

            <div class="flex column">
                <label for="nasc-new">Data de Nascimento</label>
                <input type="date" name="nasc-new" id="nasc-new" max="<?= date('Y-m-d') ?>" value="<?= e($v['nasc']) ?>">
            </div>
            <button type="submit" style="padding:10px 20px 10px 20px; border-radius:10px;">Criar</button>
        </form>
    </div>

    <script>
        // Conveniência para o usuário; o PHP valida de novo no servidor.
        const senha = document.getElementById('senha-new');
        const confirma = document.getElementById('senha-confirmacao');
        function conferirSenhas() {
            confirma.setCustomValidity(
                senha.value === confirma.value ? '' : 'As senhas não conferem.'
            );
        }
        senha.addEventListener('input', conferirSenhas);
        confirma.addEventListener('input', conferirSenhas);
    </script>
</body>
</html>

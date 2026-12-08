<?php
require_once __DIR__ . '/funcoes.php';

if (!usuario_logado()) {
    header('Location: login.php');
    exit;
}
if (usuario_admin()) {          // a conta de administrador não pede exclusão por aqui
    header('Location: index.php');
    exit;
}
$uid = usuario_id();

$stmt = mysqli_prepare($conexao, 'SELECT * FROM pedidos_exclusao WHERE usu_id = ? ORDER BY criado_em DESC, id_pedido DESC LIMIT 1');
mysqli_stmt_bind_param($stmt, 'i', $uid);
mysqli_stmt_execute($stmt);
$pedido = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);
$pendente = $pedido && $pedido['status'] === 'pendente';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$pendente) {
    exigir_csrf();
    $motivo = trim($_POST['motivo'] ?? '');
    if (mb_strlen($motivo) > 500) {
        flash('O motivo passa de 500 caracteres.', 'erro');
    } else {
        $stmt = mysqli_prepare($conexao, 'INSERT INTO pedidos_exclusao (usu_id, motivo) VALUES (?, ?)');
        mysqli_stmt_bind_param($stmt, 'is', $uid, $motivo);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        flash('Pedido enviado. Um administrador vai analisá-lo.');
    }
    header('Location: excluir_conta.php');
    exit;
}

$titulo = 'Excluir conta';
include __DIR__ . '/header.php';
?>
<main class="pagina">
    <p><a href="index.php">&larr; Voltar</a></p>
    <h2>Solicitar exclusão da conta</h2>
    <?php exibir_flash(); ?>

    <?php if ($pendente): ?>
        <p>Seu pedido de <?= e(data_br($pedido['criado_em'])) ?> está <strong>aguardando análise</strong>.</p>
    <?php else: ?>
        <?php if ($pedido && $pedido['status'] === 'recusado'): ?>
            <div class="aviso aviso-erro">Seu último pedido (<?= e(data_br($pedido['criado_em'])) ?>) foi recusado.</div>
        <?php endif; ?>
        <p>Um administrador analisa o pedido. Se for aprovado, sua conta e seus favoritos são apagados.</p>
        <form method="POST" class="form-adm" style="max-width:28rem;">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <label>Motivo (opcional)
                <textarea name="motivo" maxlength="500" rows="4"></textarea>
            </label>
            <button type="submit" class="btn-adm btn-perigo">Enviar pedido de exclusão</button>
        </form>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/footer.php'; ?>
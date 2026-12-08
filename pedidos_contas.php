<?php
require_once __DIR__ . '/funcoes.php';
exigir_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_csrf();
    $id   = (int) ($_POST['id_pedido'] ?? 0);
    $acao = $_POST['acao'] ?? '';

    if ($id > 0 && $acao === 'aprovar') {
        // Contas de administrador nunca são apagadas por aqui.
        // Favoritos, visitas e o próprio pedido saem junto (ON DELETE CASCADE).
        $stmt = mysqli_prepare($conexao, "
            DELETE FROM usuarios
            WHERE papel <> 'admin'
              AND id_usu = (SELECT usu_id FROM pedidos_exclusao WHERE id_pedido = ? AND status = 'pendente')
        ");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $apagou = mysqli_stmt_affected_rows($stmt) > 0;
        mysqli_stmt_close($stmt);
        flash($apagou ? 'Conta excluída.' : 'Não foi possível excluir (pedido já tratado ou conta de administrador).',
              $apagou ? 'ok' : 'erro');
    } elseif ($id > 0 && $acao === 'recusar') {
        $stmt = mysqli_prepare($conexao, "UPDATE pedidos_exclusao SET status = 'recusado' WHERE id_pedido = ? AND status = 'pendente'");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        flash('Pedido recusado. A conta continua ativa.');
    }
    header('Location: pedidos_contas.php');
    exit;
}

$pedidos = mysqli_fetch_all(mysqli_query($conexao, "
    SELECT p.*, u.nome_usu, u.email, u.entrou_em
    FROM pedidos_exclusao p
    JOIN usuarios u ON u.id_usu = p.usu_id
    ORDER BY (p.status = 'pendente') DESC, p.criado_em DESC
"), MYSQLI_ASSOC);

$titulo = 'Pedidos de exclusão de conta';
include __DIR__ . '/header.php';
?>
<main class="pagina">
    <p><a href="index.php#favoritos">&larr; Voltar</a></p>
    <h2>Pedidos de exclusão de conta</h2>
    <?php exibir_flash(); ?>

    <?php if (!$pedidos): ?>
        <p>Nenhum pedido de exclusão.</p>
    <?php else: ?>
    <div class="tabela-rolavel">
    <table class="tabela">
        <thead>
            <tr><th>Pedido em</th><th>Usuário</th><th>Motivo</th><th>Status</th><th>Ações</th></tr>
        </thead>
        <tbody>
        <?php foreach ($pedidos as $p): ?>
            <tr>
                <td><?= e(data_br($p['criado_em'])) ?></td>
                <td><?= e($p['nome_usu']) ?><br><small><?= e($p['email']) ?> · conta de <?= e(data_br($p['entrou_em'])) ?></small></td>
                <td><?= e($p['motivo']) ?></td>
                <td><span class="selo selo-<?= e($p['status']) ?>"><?= e($p['status']) ?></span></td>
                <td>
                    <?php if ($p['status'] === 'pendente'): ?>
                    <form method="POST" class="acoes">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="id_pedido" value="<?= (int) $p['id_pedido'] ?>">
                        <button class="btn-adm btn-perigo" name="acao" value="aprovar"
                                onclick="return confirm('Excluir DEFINITIVAMENTE a conta de <?= e(addslashes($p['nome_usu'])) ?>?')">Aprovar (excluir conta)</button>
                        <button class="btn-adm" name="acao" value="recusar">Recusar</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/footer.php'; ?>
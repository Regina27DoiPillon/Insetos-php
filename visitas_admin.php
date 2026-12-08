<?php
require_once __DIR__ . '/funcoes.php';
exigir_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_csrf();
    $id   = (int) ($_POST['id_visita'] ?? 0);
    $acao = $_POST['acao'] ?? '';

    if ($id > 0 && in_array($acao, ['confirmar', 'recusar'], true)) {
        $status = $acao === 'confirmar' ? 'confirmada' : 'recusada';
        $stmt = mysqli_prepare($conexao, 'UPDATE visitas SET status = ? WHERE id_visita = ?');
        mysqli_stmt_bind_param($stmt, 'si', $status, $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        flash('Visita ' . $status . '.');
    } elseif ($id > 0 && $acao === 'excluir') {
        $stmt = mysqli_prepare($conexao, 'DELETE FROM visitas WHERE id_visita = ?');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        flash('Pedido de visita excluído.');
    }
    header('Location: visitas_admin.php');
    exit;
}

$visitas = mysqli_fetch_all(mysqli_query($conexao, "
    SELECT v.*, u.nome_usu, u.email, u.telefone, f.nome_filia
    FROM visitas v
    JOIN usuarios u ON u.id_usu = v.usu_id
    JOIN filiados f ON f.id_fili = v.filiado_id
    ORDER BY (v.status = 'pendente') DESC, v.data_visita
"), MYSQLI_ASSOC);

$titulo = 'Gerenciar visitas';
include __DIR__ . '/header.php';
?>
<main class="pagina">
    <p><a href="index.php#favoritos">&larr; Voltar</a></p>
    <h2>Gerenciar visitas</h2>
    <?php exibir_flash(); ?>

    <?php if (!$visitas): ?>
        <p>Nenhum pedido de visita ainda.</p>
    <?php else: ?>
    <div class="tabela-rolavel">
    <table class="tabela">
        <thead>
            <tr><th>Quando</th><th>Filiado</th><th>Visitante</th><th>Pessoas</th><th>Observação</th><th>Status</th><th>Ações</th></tr>
        </thead>
        <tbody>
        <?php foreach ($visitas as $v): ?>
            <tr>
                <td><?= e(data_br($v['data_visita'])) ?></td>
                <td><?= e($v['nome_filia']) ?></td>
                <td><?= e($v['nome_usu']) ?><br><small><?= e($v['email']) ?><?= $v['telefone'] ? ' · ' . e($v['telefone']) : '' ?></small></td>
                <td><?= (int) $v['pessoas'] ?></td>
                <td><?= e($v['obs']) ?></td>
                <td><span class="selo selo-<?= e($v['status']) ?>"><?= e($v['status']) ?></span></td>
                <td>
                    <form method="POST" class="acoes">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="id_visita" value="<?= (int) $v['id_visita'] ?>">
                        <?php if ($v['status'] !== 'confirmada'): ?>
                            <button class="btn-adm" name="acao" value="confirmar">Confirmar</button>
                        <?php endif; ?>
                        <?php if ($v['status'] !== 'recusada'): ?>
                            <button class="btn-adm" name="acao" value="recusar">Recusar</button>
                        <?php endif; ?>
                        <button class="btn-adm btn-perigo" name="acao" value="excluir"
                                onclick="return confirm('Excluir este pedido de visita?')">Excluir</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/footer.php'; ?>
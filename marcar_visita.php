<?php
require_once __DIR__ . '/funcoes.php';

if (!usuario_logado()) {
    header('Location: login.php');
    exit;
}
$uid = usuario_id();
$erros = [];
$v = ['filiado' => '', 'data' => '', 'pessoas' => '1', 'obs' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_csrf();
    $v['filiado'] = trim($_POST['filiado'] ?? '');
    $v['data']    = trim($_POST['data'] ?? '');
    $v['pessoas'] = trim($_POST['pessoas'] ?? '1');
    $v['obs']     = trim($_POST['obs'] ?? '');

    $filiadoId = (int) $v['filiado'];
    $stmt = mysqli_prepare($conexao, 'SELECT 1 FROM filiados WHERE id_fili = ?');
    mysqli_stmt_bind_param($stmt, 'i', $filiadoId);
    mysqli_stmt_execute($stmt);
    if (!mysqli_fetch_row(mysqli_stmt_get_result($stmt))) {
        $erros[] = 'Escolha um filiado.';
    }
    mysqli_stmt_close($stmt);

    $quando = DateTime::createFromFormat('Y-m-d\TH:i', $v['data']);
    if (!$quando || $quando <= new DateTime()) {
        $erros[] = 'Escolha uma data e hora futuras.';
    }
    $pessoas = filter_var($v['pessoas'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
    if (!$pessoas) {
        $erros[] = 'Informe o número de pessoas (1 a 100).';
    }
    if (mb_strlen($v['obs']) > 500) {
        $erros[] = 'A observação passa de 500 caracteres.';
    }

    if (!$erros) {
        $dataSql = $quando->format('Y-m-d H:i:s');
        $stmt = mysqli_prepare($conexao, 'INSERT INTO visitas (usu_id, filiado_id, data_visita, pessoas, obs) VALUES (?, ?, ?, ?, ?)');
        mysqli_stmt_bind_param($stmt, 'iisis', $uid, $filiadoId, $dataSql, $pessoas, $v['obs']);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        flash('Pedido de visita enviado! Aguarde a confirmação.');
        header('Location: marcar_visita.php');
        exit;
    }
}

$filiados = listar_filiados($conexao);
$stmt = mysqli_prepare($conexao, "
    SELECT v.*, f.nome_filia FROM visitas v JOIN filiados f ON f.id_fili = v.filiado_id
    WHERE v.usu_id = ? ORDER BY v.data_visita DESC
");
mysqli_stmt_bind_param($stmt, 'i', $uid);
mysqli_stmt_execute($stmt);
$minhas = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

$titulo = 'Marcar horário';
include __DIR__ . '/header.php';
?>
<main class="pagina">
    <p><a href="index.php">&larr; Voltar</a></p>
    <h2>Marcar horário de visita</h2>
    <?php exibir_flash(); ?>
    <?php foreach ($erros as $msg): ?><div class="aviso aviso-erro" role="alert"><?= e($msg) ?></div><?php endforeach; ?>

    <form method="POST" class="form-adm" style="max-width:28rem;">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <label>Filiado
            <select name="filiado" required>
                <option value="">Escolha…</option>
                <?php foreach ($filiados as $f): ?>
                    <option value="<?= (int) $f['id_fili'] ?>" <?= (string) $f['id_fili'] === $v['filiado'] ? 'selected' : '' ?>><?= e($f['nome_filia']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Data e hora
            <input type="datetime-local" name="data" min="<?= date('Y-m-d\TH:i') ?>" value="<?= e($v['data']) ?>" required>
        </label>
        <label>Número de pessoas
            <input type="number" name="pessoas" min="1" max="100" value="<?= e($v['pessoas']) ?>" required>
        </label>
        <label>Observação (opcional)
            <textarea name="obs" maxlength="500" rows="3"><?= e($v['obs']) ?></textarea>
        </label>
        <button type="submit" class="btn-adm btn-principal">Enviar pedido</button>
    </form>

    <?php if ($minhas): ?>
    <h3 style="margin-top:2rem;">Meus pedidos</h3>
    <div class="tabela-rolavel">
    <table class="tabela">
        <thead><tr><th>Quando</th><th>Filiado</th><th>Pessoas</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($minhas as $m): ?>
            <tr>
                <td><?= e(data_br($m['data_visita'])) ?></td>
                <td><?= e($m['nome_filia']) ?></td>
                <td><?= (int) $m['pessoas'] ?></td>
                <td><span class="selo selo-<?= e($m['status']) ?>"><?= e($m['status']) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/footer.php'; ?>
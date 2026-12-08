<?php
require_once __DIR__ . '/funcoes.php';

// Só aceita POST de usuário logado, com token CSRF válido.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}
if (!usuario_logado()) {
    header('Location: login.php');
    exit;
}
if (!csrf_valido($_POST['csrf'] ?? null)) {
    http_response_code(403);
    exit('Requisição inválida. Volte e tente novamente.');
}

$uid       = usuario_id();
$idInseto  = filter_var($_POST['id_inseto'] ?? null, FILTER_VALIDATE_INT);

if ($idInseto) {
    // Tenta remover; se nada foi removido, o inseto ainda não era favorito: insere.
    $stmt = mysqli_prepare($conexao, 'DELETE FROM favoritos WHERE usu_id = ? AND ins_id = ?');
    mysqli_stmt_bind_param($stmt, 'ii', $uid, $idInseto);
    mysqli_stmt_execute($stmt);
    $removeu = mysqli_stmt_affected_rows($stmt) > 0;
    mysqli_stmt_close($stmt);

    if (!$removeu) {
        try {
            $stmt = mysqli_prepare(
                $conexao,
                'INSERT INTO favoritos (usu_id, ins_id)
                 SELECT ?, id_inseto FROM insetos WHERE id_inseto = ?'
            );
            mysqli_stmt_bind_param($stmt, 'ii', $uid, $idInseto);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        } catch (mysqli_sql_exception $ex) {
            if ($ex->getCode() !== 1062) {      // 1062 = já favoritado (duplo clique)
                error_log('Erro ao favoritar: ' . $ex->getMessage());
            }
        }
    }
}

// Volta para a página de origem (somente destinos conhecidos) e para o card clicado.
$retorno = $_POST['retorno'] ?? 'index.php';
if (!preg_match('/^index\.php(\?busca=[A-Za-z0-9%+._-]*)?$/', $retorno)) {
    $retorno = 'index.php';
}
$ancora = $_POST['ancora'] ?? '';
$ancora = preg_match('/^[A-Za-z0-9_-]+$/', $ancora) ? '#' . $ancora : '';

header('Location: ' . $retorno . $ancora);
exit;

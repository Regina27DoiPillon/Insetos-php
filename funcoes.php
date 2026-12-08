<?php
/**
 * funcoes.php — funções usadas pelas páginas do site.
 */
require_once __DIR__ . '/conexao.php';

/** Escapa texto para exibir em HTML (evita XSS). */
function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function usuario_logado(): bool
{
    return !empty($_SESSION['usuario_id']);
}

function usuario_id(): int
{
    return (int) ($_SESSION['usuario_id'] ?? 0);
}

/** Token anti-CSRF guardado na sessão. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_valido($token): bool
{
    return is_string($token)
        && !empty($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $token);
}

/**
 * Busca insetos. $uid marca quais são favoritos desse usuário (0 = ninguém logado).
 * $busca (opcional) filtra por nome, descrição, gênero ou nome do filiado.
 */

/** O usuário logado é administrador? (confere no banco, não só na sessão) */
function usuario_admin(): bool
{
    static $cache = [];
    $uid = usuario_id();
    if ($uid <= 0) {
        return false;
    }
    if (!array_key_exists($uid, $cache)) {
        global $conexao;
        try {
            $stmt = mysqli_prepare($conexao, "SELECT 1 FROM usuarios WHERE id_usu = ? AND papel = 'admin'");
            mysqli_stmt_bind_param($stmt, 'i', $uid);
            mysqli_stmt_execute($stmt);
            $cache[$uid] = mysqli_fetch_row(mysqli_stmt_get_result($stmt)) !== null;
            mysqli_stmt_close($stmt);
        } catch (mysqli_sql_exception $ex) {
            error_log('usuario_admin: ' . $ex->getMessage());   // coluna "papel" ainda não existe
            $cache[$uid] = false;
        }
    }
    return $cache[$uid];
}

function exigir_admin(): void
{
    if (!usuario_logado()) {
        header('Location: login.php');
        exit;
    }
    if (!usuario_admin()) {
        http_response_code(403);
        exit('Acesso restrito ao administrador.');
    }
}

function exigir_csrf(): void
{
    if (!csrf_valido($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Requisição inválida. Volte e tente novamente.');
    }
}

/** Mensagem de aviso mostrada uma única vez na próxima página. */
function flash(string $mensagem, string $tipo = 'ok'): void
{
    $_SESSION['flash'] = ['msg' => $mensagem, 'tipo' => $tipo];
}

function exibir_flash(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    echo '<div class="aviso aviso-' . e($f['tipo']) . '" role="status">' . e($f['msg']) . '</div>';
}

/**
 * Guarda uma imagem enviada por <input type="file"> em midia/upload/<subpasta>/.
 * Devolve o caminho relativo ou lança RuntimeException com mensagem em português.
 */
function salvar_imagem(?array $arquivo, string $subpasta): string
{
    $erro = $arquivo['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($erro === UPLOAD_ERR_INI_SIZE || $erro === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException('A imagem é grande demais (máximo 5 MB).');
    }
    if ($erro !== UPLOAD_ERR_OK || !is_uploaded_file($arquivo['tmp_name'])) {
        throw new RuntimeException('Escolha uma imagem para enviar.');
    }
    if ($arquivo['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('A imagem é grande demais (máximo 5 MB).');
    }

    // O tipo é descoberto pelo CONTEÚDO do arquivo, não pelo nome enviado.
    $mime = class_exists('finfo')
        ? (new finfo(FILEINFO_MIME_TYPE))->file($arquivo['tmp_name'])
        : (getimagesize($arquivo['tmp_name'])['mime'] ?? '');
    $extensoes = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp',
        'image/gif'  => 'gif', 'image/avif' => 'avif',
    ];
    if (!isset($extensoes[$mime])) {
        throw new RuntimeException('Formato não aceito. Use JPG, PNG, WEBP, GIF ou AVIF.');
    }

    $pasta = __DIR__ . '/midia/upload/' . $subpasta;
    if (!is_dir($pasta) && !mkdir($pasta, 0755, true) && !is_dir($pasta)) {
        throw new RuntimeException('Não foi possível criar a pasta de imagens.');
    }
    $nome = bin2hex(random_bytes(8)) . '.' . $extensoes[$mime];
    if (!move_uploaded_file($arquivo['tmp_name'], $pasta . '/' . $nome)) {
        throw new RuntimeException('Não foi possível salvar a imagem.');
    }
    return 'midia/upload/' . $subpasta . '/' . $nome;
}

/** Apaga imagem antiga — só dentro de midia/upload/ (nunca as imagens originais do site). */
function apagar_upload(?string $caminho): void
{
    if (!$caminho || strpos($caminho, 'midia/upload/') !== 0) {
        return;
    }
    $base = realpath(__DIR__ . '/midia/upload');
    $real = realpath(__DIR__ . '/' . $caminho);
    if ($base && $real && strpos($real, $base . DIRECTORY_SEPARATOR) === 0 && is_file($real)) {
        @unlink($real);
    }
}

function data_br(?string $data): string
{
    $t = $data ? strtotime($data) : false;
    return $t ? date('d/m/Y H:i', $t) : '';
}

function listar_filiados(mysqli $conexao): array
{
    return mysqli_fetch_all(
        mysqli_query($conexao, 'SELECT id_fili, nome_filia FROM filiados ORDER BY nome_filia'),
        MYSQLI_ASSOC
    );
}

function icone_lapis(int $px = 22): string
{
    return '<img src="midia/icon/lapis.png" alt="" style="width:' . $px . 'px;height:' . $px . 'px;">';
}


function buscar_insetos(mysqli $conexao, int $uid, ?string $busca = null): array
{
    $sql = "
        SELECT i.id_inseto, i.nome_inseto, i.filiado_id, i.img, i.genero, i.descr,
               f.nome_filia,
               fav.criado_em AS favoritado_em,
               (fav.usu_id IS NOT NULL) AS favorito
        FROM insetos i
        LEFT JOIN filiados f   ON f.id_fili = i.filiado_id
        LEFT JOIN favoritos fav ON fav.ins_id = i.id_inseto AND fav.usu_id = ?
    ";
    $tipos  = 'i';
    $params = [$uid];

    if ($busca !== null && $busca !== '') {
        $sql .= " WHERE (i.nome_inseto LIKE ? OR i.descr LIKE ?
                      OR i.genero LIKE ? OR f.nome_filia LIKE ?)";
        $termo = '%' . addcslashes($busca, '%_\\') . '%';
        array_push($params, $termo, $termo, $termo, $termo);
        $tipos .= 'ssss';
    }
    $sql .= " ORDER BY i.nome_inseto";

    $stmt = mysqli_prepare($conexao, $sql);
    mysqli_stmt_bind_param($stmt, $tipos, ...$params);
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);
    $linhas = mysqli_fetch_all($resultado, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $linhas;
}

/**
 * Desenha o card de um inseto.
 * $secao  — prefixo do id HTML (para voltar ao mesmo ponto da página após favoritar)
 * $retorno — página para onde favoritar.php deve redirecionar
 */
function card_inseto(array $i, string $secao, bool $logado, string $retorno): void
{
    $ancora   = "card-{$secao}-{$i['id_inseto']}";
    $favorito = (bool) $i['favorito'];
    $admin    = usuario_admin();

    $dadosEdicao = [];
    if ($admin) {
        foreach (['id_inseto', 'nome_inseto', 'filiado_id', 'descr', 'dominio', 'reino', 'filo',
                  'classe', 'ordem', 'familia', 'genero', 'especie'] as $campo) {
            $dadosEdicao[$campo] = $i[$campo] ?? '';
        }
    }
    $classificacao = [
        'Domínio' => $i['dominio'] ?? '', 'Reino' => $i['reino'] ?? '', 'Filo' => $i['filo'] ?? '',
        'Classe' => $i['classe'] ?? '', 'Ordem' => $i['ordem'] ?? '', 'Família' => $i['familia'] ?? '',
        'Gênero' => $i['genero'] ?? '', 'Espécie' => $i['especie'] ?? '',
    ];
    $classificacao = array_filter($classificacao, fn($v) => $v !== '' && $v !== null);
    ?>
    <div class="card" style="width: 18rem; scroll-margin-top: 90px;" id="<?= e($ancora) ?>">
        <div class="card-body">
            <?php if (!empty($i['img'])): ?>
                <img src="<?= e($i['img']) ?>" class="card-img" alt="<?= e($i['nome_inseto']) ?>"
                     loading="lazy" style="height: 12rem; object-fit: cover;">
            <?php endif; ?>

            <div class="d-flex justify-content-between align-items-center mt-2">
                <h5 class="mb-0"><?= e($i['nome_inseto']) ?></h5>
                <?php if ($admin): ?>
                    <button type="button" class="btn-lapis" data-editar-inseto="<?= e(json_encode($dadosEdicao, JSON_UNESCAPED_UNICODE)) ?>"
                            title="Editar características" aria-label="Editar <?= e($i['nome_inseto']) ?>">
                        <?= icone_lapis(24) ?>
                    </button>
                <?php elseif ($logado): ?>
                    <form action="favoritar.php" method="POST" class="m-0">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="id_inseto" value="<?= (int) $i['id_inseto'] ?>">
                        <input type="hidden" name="retorno" value="<?= e($retorno) ?>">
                        <input type="hidden" name="ancora" value="<?= e($ancora) ?>">
                        <button type="submit"
                                style="background:none; border:0; padding:0; cursor:pointer;"
                                title="<?= $favorito ? 'Remover dos favoritos' : 'Adicionar aos favoritos' ?>"
                                aria-label="<?= $favorito ? 'Remover dos favoritos' : 'Adicionar aos favoritos' ?>">
                            <img src="midia/icon/<?= $favorito ? 'coracao_vermelho' : 'coracao_vazio' ?>.png"
                                 alt="" style="width: 28px;">
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <?php if (!empty($i['genero'])): ?>
                <small class="fg-3"><em><?= e($i['genero']) ?></em></small>
            <?php endif; ?>
            <p class="card-text fg-2"><?= e($i['descr']) ?></p>

            <?php if ($classificacao): ?>
                <details class="classificacao">
                    <summary>Classificação</summary>
                    <dl>
                        <?php foreach ($classificacao as $rotulo => $valor): ?>
                            <dt><?= e($rotulo) ?></dt><dd><?= e($valor) ?></dd>
                        <?php endforeach; ?>
                    </dl>
                </details>
            <?php endif; ?>
        </div>
    </div>
    <?php
}

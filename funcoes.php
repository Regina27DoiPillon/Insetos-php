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
    $ancora = "card-{$secao}-{$i['id_inseto']}";
    $favorito = (bool) $i['favorito'];
    ?>
    <div class="card" style="width: 18rem; scroll-margin-top: 90px;" id="<?= e($ancora) ?>">
        <div class="card-body">
            <?php if (!empty($i['img'])): ?>
                <img src="<?= e($i['img']) ?>" class="card-img" alt="<?= e($i['nome_inseto']) ?>"
                     loading="lazy" style="height: 12rem; object-fit: cover;">
            <?php endif; ?>

            <div class="d-flex justify-content-between align-items-center mt-2">
                <h5 class="mb-0"><?= e($i['nome_inseto']) ?></h5>
                <?php if ($logado): ?>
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
        </div>
    </div>
    <?php
}

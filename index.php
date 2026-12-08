<?php
require_once __DIR__ . '/funcoes.php';

$titulo = 'Index';
$logado = usuario_logado();
$uid    = usuario_id();
$busca  = trim($_GET['busca'] ?? '');

// Página para onde favoritar.php volta depois de (des)favoritar.
$retorno = 'index.php' . ($busca !== '' ? '?busca=' . urlencode($busca) : '');

// Filiados, na ordem alfabética.
$filiados = mysqli_fetch_all(
    mysqli_query($conexao, 'SELECT id_fili, nome_filia FROM filiados ORDER BY nome_filia'),
    MYSQLI_ASSOC
);
/** O usuário logado é administrador? (confere no banco, não só na sessão) */
    


// Todos os insetos (já marcando os favoritos do usuário logado) agrupados por filiado.
$todos = buscar_insetos($conexao, $uid);
$insetosPorFiliado = [];
foreach ($todos as $inseto) {
    $insetosPorFiliado[$inseto['filiado_id']][] = $inseto;
}

// Favoritos do usuário: o mais recente primeiro.
$favoritos = array_filter($todos, fn($i) => $i['favorito']);
usort($favoritos, fn($a, $b) => strcmp($b['favoritado_em'], $a['favoritado_em']));

$admin = usuario_admin();

$banners   = mysqli_fetch_all(mysqli_query($conexao, 'SELECT * FROM banners ORDER BY posicao'), MYSQLI_ASSOC);
$cardsInfo = mysqli_fetch_all(mysqli_query($conexao, 'SELECT * FROM cards_info ORDER BY posicao'), MYSQLI_ASSOC);

if ($admin) {
    $visitasPendentes = (int) mysqli_fetch_row(mysqli_query($conexao, "SELECT COUNT(*) FROM visitas WHERE status = 'pendente'"))[0];
    $pedidosPendentes = (int) mysqli_fetch_row(mysqli_query($conexao, "SELECT COUNT(*) FROM pedidos_exclusao WHERE status = 'pendente'"))[0];
    $listaFiliados = listar_filiados($conexao);
}

// Resultado da pesquisa feita no header.
$resultados = $busca !== '' ? buscar_insetos($conexao, $uid, $busca) : [];

include __DIR__ . '/header.php';
?>
    <body style="display:flex; flex-direction:column; justify-content:center; align-items:center;" class="index-responsividade">
        <br id="topo-menu"><br>
                <?php exibir_flash(); ?>

        <div class="banner-wrap">
        <?php if ($admin): ?>
            <button type="button" class="btn-alterar-banner" id="btn-alterar-banner"><?= icone_lapis(18) ?> Alterar banner</button>
        <?php endif; ?>
        <div id="carouselExampleAutoplaying" class="carousel slide" data-bs-autoplay="true" >
            <div class="carousel-inner">
                <?php foreach ($banners as $n => $b): ?>
                <div class="carousel-item<?= $n === 0 ? ' active' : '' ?>" data-id-banner="<?= (int) $b['id_banner'] ?>" data-posicao="<?= $n + 1 ?>">
                <img src="<?= e($b['img']) ?>" class="d-block w-100 rounded-5" alt="<?= e($b['alt']) ?>">
                </div>
                <?php endforeach; ?>
            </div>
            <div class="d-flex justify-content-between align-items-center">
                <div class="carousel-indicators">
                <?php foreach ($banners as $n => $b): ?>
                <button type="button" data-bs-target="#carouselExampleAutoplaying" data-bs-slide-to="<?= $n ?>"<?= $n === 0 ? ' class="active" aria-current="true"' : '' ?> aria-label="Slide <?= $n + 1 ?>"></button>
                <?php endforeach; ?>
            </div>
                <br>
            <div>
                <button class="btn-icon btn-sm carousel-control-play-pause" type="button" data-bs-target="#carouselExampleAutoplaying" aria-label="Pause" data-bs-pause-label="Pause" data-bs-play-label="Play">
                    <span class="carousel-icon-pause" aria-hidden="true"></span>
                    <span class="carousel-icon-play" aria-hidden="true"></span>
                </button>
                <button class="btn-icon btn-sm" type="button" data-bs-target="#carouselExampleAutoplaying" data-bs-slide="prev">
                    <span class="carousel-icon-prev" aria-hidden="true"></span>
                    <span class="visually-hidden">Previous</span>
                </button>
                <button class="btn-icon btn-sm" type="button" data-bs-target="#carouselExampleAutoplaying" data-bs-slide="next">
                    <span class="carousel-icon-next" aria-hidden="true"></span>
                    <span class="visually-hidden">Next</span>
                </button>
            </div>
        </div>
    </div>
        </div>

        <section id="saiba-mais" class="w-100" style="scroll-margin-top: 90px;">
        <div class="titulo-editavel">
            <h2 style="text-align:center;">Saiba mais sobre invertebrados e insetos!</h2>
            <?php if ($admin): ?>
                <button type="button" class="btn-lapis" id="btn-editar-cards" title="Editar cards" aria-label="Editar cards"><?= icone_lapis(22) ?></button>
            <?php endif; ?>
        </div>
        <div class="d-flex flex-row flex-wrap justify-content-center gap-5">
            <?php foreach ($cardsInfo as $c): ?>
            <div class="card" style="width: 18rem;">
                <div class="card-body">
                    <div class="card-visualizacao">
                        <img src="<?= e($c['img']) ?>" class="card-img" alt="<?= e($c['titulo']) ?>">
                        <h5 class="mt-2 mb-0"><?= e($c['titulo']) ?></h5>
                        <p class="card-text fg-2"><?= e($c['texto']) ?></p>
                        <small class="fg-3">Atualizado em <?= e(data_br($c['atualizado_em'])) ?></small>
                    </div>
                    <?php if ($admin): ?>
                    <form class="form-adm form-card-edicao" action="admin.php" method="POST" enctype="multipart/form-data" style="flex-direction:column;">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="acao" value="card_info">
                        <input type="hidden" name="id_card" value="<?= (int) $c['id_card'] ?>">
                        <label>Título <input type="text" name="titulo" maxlength="100" value="<?= e($c['titulo']) ?>" required></label>
                        <label>Texto <textarea name="texto" maxlength="500" rows="4" required><?= e($c['texto']) ?></textarea></label>
                        <label>Nova imagem (opcional) <input type="file" name="imagem" accept="image/*"></label>
                        <button type="submit" class="btn-adm btn-principal">Salvar</button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        </section>

        <!-- ====== Insetos das filiadas (vindos do banco de dados) ====== -->
        <div class="w-100 px-4">

                        <?php if ($admin): ?>
            <section id="favoritos" style="scroll-margin-top: 90px;" class="mb-4">
                <h3>Meus favoritos</h3>
                <div class="d-flex flex-row flex-wrap gap-4">
                    <button type="button" class="painel-card" data-abrir="dlg-filiado">
                        <strong>Adicionar filiado</strong>Cadastrar uma nova filiada.
                    </button>
                    <button type="button" class="painel-card" data-adicionar-inseto>
                        <strong>Adicionar inseto</strong>Cadastrar um novo inseto.
                    </button>
                    <a class="painel-card" href="visitas_admin.php">
                        <strong>Gerenciar visitas<?php if ($visitasPendentes): ?><span class="badge-n"><?= $visitasPendentes ?></span><?php endif; ?></strong>Confirmar ou recusar pedidos de horário.
                    </a>
                    <a class="painel-card" href="pedidos_contas.php">
                        <strong>Analisar pedidos de contas<?php if ($pedidosPendentes): ?><span class="badge-n"><?= $pedidosPendentes ?></span><?php endif; ?></strong>Pedidos de exclusão de conta.
                    </a>
                </div>
            </section>
            <?php elseif ($logado): ?>
            <section id="favoritos" style="scroll-margin-top: 90px;" class="mb-4">
                <h3>Meus favoritos</h3>
                <?php if ($favoritos): ?>
                    <div class="d-flex flex-row flex-wrap gap-4">
                        <?php foreach ($favoritos as $inseto) card_inseto($inseto, 'fav', $logado, $retorno); ?>
                    </div>
                <?php else: ?>
                    <p>Você ainda não favoritou nenhum inseto. Clique no coração de um card para adicioná-lo aqui.</p>
                <?php endif; ?>
            </section>
            <?php endif; ?>

            <?php if ($busca !== ''): ?>
            <section id="resultados" style="scroll-margin-top: 90px;" class="mb-4">
                <h3>Resultados para “<?= e($busca) ?>”</h3>
                <?php if ($resultados): ?>
                    <div class="d-flex flex-row flex-wrap gap-4">
                        <?php foreach ($resultados as $inseto) card_inseto($inseto, 'busca', $logado, $retorno); ?>
                    </div>
                <?php else: ?>
                    <p>Nenhum inseto encontrado.</p>
                <?php endif; ?>
            </section>
            <?php endif; ?>

            <section id="filiadas" style="scroll-margin-top: 90px;">
                <h2 class="text-center">Nossas filiadas</h2>
                <?php foreach ($filiados as $filiado): ?>
                    <?php $lista = $insetosPorFiliado[$filiado['id_fili']] ?? []; ?>
                    <div class="mb-4" style="padding:10px;">
                        <h4><?= e($filiado['nome_filia']) ?></h4>
                        <?php if ($lista): ?>
                            <div class="carrossel" data-carrossel>
                                <button type="button" class="carrossel-btn" data-dir="-1" aria-label="Ver anteriores">&#8249;</button>
                                <div class="carrossel-trilho" tabindex="0">
                                    <?php foreach ($lista as $inseto) card_inseto($inseto, 'fili' . $filiado['id_fili'], $logado, $retorno); ?>
                                </div>
                                <button type="button" class="carrossel-btn" data-dir="1" aria-label="Ver próximos">&#8250;</button>
                            </div>
                        <?php else: ?>
                            <p>Nenhum inseto cadastrado ainda.</p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </section>
        </div>
        <br>

        <style>
            /* Linha de cards de cada filiado: não quebra, rola na horizontal */
            .carrossel { display: flex; align-items: center; gap: .5rem; }
            .carrossel-trilho {
                display: flex; flex-wrap: nowrap; justify-content: flex-start;
                gap: 1.5rem; flex: 1; min-width: 0;
                overflow-x: auto; scroll-behavior: smooth;
                scroll-snap-type: x proximity; padding: .5rem .25rem 1rem;
            }
            .carrossel-trilho > .card { flex: 0 0 auto; scroll-snap-align: start; }
            .carrossel-btn {
                flex: 0 0 auto; width: 2.5rem; height: 2.5rem; border-radius: 50%;
                border: 1px solid currentColor; background: transparent; color: inherit;
                font-size: 1.6rem; line-height: 1; cursor: pointer;
            }
            .carrossel-btn:disabled { opacity: .3; cursor: default; }
            /* Sem overflow (poucos cards), os botões ficam escondidos */
            .carrossel:not(.tem-overflow) .carrossel-btn { display: none; }
        </style>
        <script>
            document.querySelectorAll('[data-carrossel]').forEach(function (c) {
                var trilho = c.querySelector('.carrossel-trilho');
                var botoes = c.querySelectorAll('.carrossel-btn');
                function atualizar() {
                    var max = trilho.scrollWidth - trilho.clientWidth;
                    c.classList.toggle('tem-overflow', max > 1);
                    botoes[0].disabled = trilho.scrollLeft <= 1;
                    botoes[1].disabled = trilho.scrollLeft >= max - 1;
                }
                botoes.forEach(function (b) {
                    b.addEventListener('click', function () {
                        trilho.scrollBy({ left: Number(b.dataset.dir) * trilho.clientWidth * 0.8 });
                    });
                });
                trilho.addEventListener('scroll', atualizar, { passive: true });
                window.addEventListener('resize', atualizar);
                atualizar();
            });
        </script>
                <?php if ($admin): ?>
        <dialog class="dlg" id="dlg-banner">
            <form class="form-adm" action="admin.php" method="POST" enctype="multipart/form-data">
                <h3>Alterar banner</h3>
                <p id="banner-info"></p>
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="acao" value="banner">
                <input type="hidden" name="id_banner" id="banner-id">
                <label>Nova imagem <input type="file" name="imagem" accept="image/*" required></label>
                <div class="dlg-rodape">
                    <button type="button" class="btn-adm" data-fechar>Cancelar</button>
                    <button type="submit" class="btn-adm btn-principal">Salvar</button>
                </div>
            </form>
        </dialog>

        <dialog class="dlg" id="dlg-filiado">
            <form class="form-adm" action="admin.php" method="POST">
                <h3>Adicionar filiado</h3>
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="acao" value="filiado">
                <label>Código <input type="number" name="id_fili" min="1" required></label>
                <label>Nome <input type="text" name="nome_filia" maxlength="250" required></label>
                <label>Endereço <input type="text" name="endereco" maxlength="250" required></label>
                <label>Telefone <input type="text" name="telefone" maxlength="15"></label>
                <label>E-mail <input type="email" name="email" maxlength="250" required></label>
                <div class="dlg-rodape">
                    <button type="button" class="btn-adm" data-fechar>Cancelar</button>
                    <button type="submit" class="btn-adm btn-principal">Adicionar</button>
                </div>
            </form>
        </dialog>

        <dialog class="dlg" id="dlg-inseto">
            <form class="form-adm" action="admin.php" method="POST" enctype="multipart/form-data" id="form-inseto">
                <h3 id="inseto-titulo">Adicionar inseto</h3>
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="acao" value="inseto">
                <input type="hidden" name="id_inseto" value="0">
                <label>Nome <input type="text" name="nome_inseto" maxlength="250" required></label>
                <label>Filiado
                    <select name="filiado_id">
                        <option value="0">— nenhum —</option>
                        <?php foreach ($listaFiliados as $f): ?>
                            <option value="<?= (int) $f['id_fili'] ?>"><?= e($f['nome_filia']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Descrição <textarea name="descr" maxlength="1000" rows="3"></textarea></label>
                <div class="grade-2">
                    <label>Domínio <input type="text" name="dominio" maxlength="100"></label>
                    <label>Reino <input type="text" name="reino" maxlength="100"></label>
                    <label>Filo <input type="text" name="filo" maxlength="100"></label>
                    <label>Classe <input type="text" name="classe" maxlength="100"></label>
                    <label>Ordem <input type="text" name="ordem" maxlength="100"></label>
                    <label>Família <input type="text" name="familia" maxlength="100"></label>
                    <label>Gênero <input type="text" name="genero" maxlength="100"></label>
                    <label>Espécie <input type="text" name="especie" maxlength="100"></label>
                </div>
                <label>Imagem <small id="inseto-img-dica"></small> <input type="file" name="imagem" accept="image/*"></label>
                <div class="dlg-rodape">
                    <button type="button" class="btn-adm" data-fechar>Cancelar</button>
                    <button type="submit" class="btn-adm btn-principal">Salvar</button>
                </div>
            </form>
        </dialog>

        <script>
            (function () {
                var $ = function (id) { return document.getElementById(id); };

                document.querySelectorAll('dialog.dlg').forEach(function (d) {
                    d.addEventListener('click', function (ev) { if (ev.target === d) d.close(); });
                });
                document.querySelectorAll('[data-fechar]').forEach(function (b) {
                    b.addEventListener('click', function () { b.closest('dialog').close(); });
                });
                document.querySelectorAll('[data-abrir]').forEach(function (b) {
                    b.addEventListener('click', function () { $(b.dataset.abrir).showModal(); });
                });

                // banner: altera o slide que está aparecendo
                $('btn-alterar-banner').addEventListener('click', function () {
                    var slide = document.querySelector('.carousel-item.active') || document.querySelector('.carousel-item');
                    if (!slide) return;
                    $('banner-id').value = slide.dataset.idBanner;
                    $('banner-info').textContent = 'Você vai trocar a imagem do slide ' + slide.dataset.posicao + '.';
                    $('dlg-banner').showModal();
                });

                // cards "Saiba mais": o lápis liga/desliga o modo de edição
                $('btn-editar-cards').addEventListener('click', function () {
                    $('saiba-mais').classList.toggle('editando');
                });

                // inseto: adicionar ou editar
                var form = $('form-inseto');
                function abrirInseto(dados) {
                    form.reset();
                    var novo = !dados;
                    $('inseto-titulo').textContent = novo ? 'Adicionar inseto' : 'Editar inseto';
                    $('inseto-img-dica').textContent = novo ? '' : '(deixe vazio para manter a atual)';
                    form.elements.id_inseto.value = novo ? 0 : dados.id_inseto;
                    ['nome_inseto', 'descr', 'dominio', 'reino', 'filo', 'classe', 'ordem', 'familia', 'genero', 'especie']
                        .forEach(function (c) { form.elements[c].value = novo ? '' : (dados[c] || ''); });
                    form.elements.filiado_id.value = novo ? 0 : (dados.filiado_id || 0);
                    $('dlg-inseto').showModal();
                }
                document.addEventListener('click', function (ev) {
                    var editar = ev.target.closest('[data-editar-inseto]');
                    if (editar) { abrirInseto(JSON.parse(editar.dataset.editarInseto)); return; }
                    if (ev.target.closest('[data-adicionar-inseto]')) abrirInseto(null);
                });
            })();
        </script>
        <?php endif; ?>
      <?php include __DIR__ . '/footer.php'; ?>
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

// Todos os insetos (já marcando os favoritos do usuário logado) agrupados por filiado.
$todos = buscar_insetos($conexao, $uid);
$insetosPorFiliado = [];
foreach ($todos as $inseto) {
    $insetosPorFiliado[$inseto['filiado_id']][] = $inseto;
}

// Favoritos do usuário: o mais recente primeiro.
$favoritos = array_filter($todos, fn($i) => $i['favorito']);
usort($favoritos, fn($a, $b) => strcmp($b['favoritado_em'], $a['favoritado_em']));

// Resultado da pesquisa feita no header.
$resultados = $busca !== '' ? buscar_insetos($conexao, $uid, $busca) : [];

include __DIR__ . '/header.php';
?>
    <body style="display:flex; flex-direction:column; justify-content:center; align-items:center;" class="index-responsividade">
        <br id="topo-menu"><br>
        <div id="carouselExampleAutoplaying" class="carousel slide" data-bs-autoplay="true" >
            <div class="carousel-inner">
                <div class="carousel-item active">
                <img src="midia/img/Abelhas-Safra-de-mel.jpg" class="d-block w-100 rounded-5" alt="abelha na colmeia">
                </div>
                <div class="carousel-item">
                <img src="midia/img/besouro-verde.jpg" class="d-block w-100 rounded-5" alt="besouro verde">
                </div>
                <div class="carousel-item">
                <img src="midia/img/borboleta.png" class="d-block w-100 rounded-5" alt="borboleta monarca na flor">
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-center">
                <div class="carousel-indicators">
                <button type="button" data-bs-target="#carouselExampleAutoplaying" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
                <button type="button" data-bs-target="#carouselExampleAutoplaying" data-bs-slide-to="1" aria-label="Slide 2"></button>
                <button type="button" data-bs-target="#carouselExampleAutoplaying" data-bs-slide-to="2" aria-label="Slide 3"></button>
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

        <h2 style="text-align:center;">Saiba mais sobre invertebrados e insetos!</h2>
        <div class="d-flex flex-row flex-wrap justify-content-center gap-5">
            <div class="card" style="width: 18rem;">
                <div class="card-body">
                    <img src="midia/img/abelha-flor.jpg" class="card-img" alt="abelha na flor">
                    <h5 class="mt-2 mb-0">Polinizadores</h5>
                    <p class="card-text fg-2">Some quick example text to build on the card title and make up the bulk of the card’s content.</p>
                    <small class="fg-3">Last updated 3 mins ago</small>
                </div>
            </div>
            <div class="card" style="width: 18rem;">
                <div class="card-body">
                    <img src="midia/img/besouro-japones.jpg" class="card-img" alt="varios besouros verdes">
                    <h5 class="mt-2 mb-0">Exoesqueletos</h5>
                    <p class="card-text fg-2">Some quick example text to build on the card title and make up the bulk of the card’s content.</p>
                    <small class="fg-3">Last updated 3 mins ago</small>
                </div>
            </div>
            <div class="card" style="width: 18rem;">
                <div class="card-body">
                    <img src="midia/img/varias-monarcas.jpg" class="card-img" alt="borboleta monarca">
                    <h5 class="mt-2 mb-0">Migrações</h5>
                    <p class="card-text fg-2">Some quick example text to build on the card title and make up the bulk of the card’s content.</p>
                    <small class="fg-3">Last updated 3 mins ago</small>
                </div>
            </div>
        </div>

        <!-- ====== Insetos das filiadas (vindos do banco de dados) ====== -->
        <div class="w-100 px-4">

            <?php if ($logado): ?>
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
      <?php include __DIR__ . '/footer.php'; ?>
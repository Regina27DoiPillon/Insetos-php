<?php
require_once __DIR__ . '/funcoes.php';
$logado = usuario_logado();
$buscaAtual = trim($_GET['busca'] ?? '');
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo ?? 'Encitopéia') ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@6.0.0-alpha.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="admin.css">
    
</head>
<body style="width:100%;">
    <nav class="navbar md:navbar-expand bg-1" style="position: fixed; top: 0; left: 0; width: 100%; z-index: 1000;">
        <div class="container-fluid">
            <a class="navbar-brand" >Encitopéia</a>
            <button class="btn-icon navbar-toggler" type="button" data-bs-toggle="drawer" data-bs-target="#navbarDrawer" aria-controls="navbarDrawer" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon" aria-hidden="true"></span>
            </button>
            <dialog class="drawer drawer-end" id="navbarDrawer" aria-labelledby="navbarDrawerLabel">
            <div class="drawer-header">
                <h5 class="drawer-title" id="navbarDrawerLabel">Menu</h5>
                <button type="button" class="btn-close" data-bs-dismiss="drawer" aria-label="Close"></button>
            </div>
            <div class="drawer-body mb-2 md:mb-0">
                <ul class="nav navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link active" aria-current="page" href="#topo-menu">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" aria-current="page" href="#footer">Créditos</a>
                </li>
                <li class="nav-item">
                    <button class="nav-link" type="button" data-bs-toggle="menu" aria-expanded="false">
                    Visitar
                    </button>
                    <div class="menu">
                    <a class="menu-item" href="#">Marcar horário</a>
                    <a class="menu-item" href="#">Ver localização</a>
                    <hr class="menu-divider">
                    <a class="menu-item" href="#filiadas">Nossas filiadas</a>
                    </div>
                </li>
                </ul>
                <form class="hstack gap-2" role="search" action="index.php#resultados" method="GET">
                <input class="form-control" type="search" name="busca" value="<?= e($buscaAtual) ?>" placeholder="Procurar inseto..." aria-label="Search"/>
                <button class="btn-solid btn-icon theme-secondary" type="submit">
                    <img src="midia/icon/lupa.png" alt="procurar" style="width:30px;">
                </button>
                </form>

                <?php if ($logado): ?>
                <a href="#favoritos" title="Meus favoritos">
                    <span>
                    <img style="width:30px;" src="midia/icon/coracao_vermelho.png" alt="favoritos" >
                </span></a>
                <?php endif; ?>


                
                <button class="avatar nav-link" type="button" data-bs-toggle="menu" aria-expanded="false">
                    <img class="avatar-img" src="midia/icon/perfil.png" alt="perfil" >
                </button>
            <div class="menu">
              <?php if ($logado): ?>
                <span class="menu-item">Olá, <?= e($_SESSION['usuario_nome'] ?? '') ?></span>
                <hr class="menu-divider">
                <a class="menu-item" href="sair.php">Sair</a>
              <?php else: ?>
                <a class="menu-item" href="login.php">Entrar</a>
                <a class="menu-item" href="nova_conta.php">Criar conta</a>
              <?php endif; ?>
            </div>


            </div>
            </dialog>
        </div>
    </nav>
<?php
/**
 * admin.php — ações do administrador (somente POST, somente admin, com CSRF).
 *   acao=banner | card_info | inseto (id_inseto=0 cria) | filiado
 */
require_once __DIR__ . '/funcoes.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}
exigir_admin();
exigir_csrf();

function campo(string $nome): string
{
    return trim((string) ($_POST[$nome] ?? ''));
}

function terminar(string $mensagem, string $tipo, string $ancora = ''): void
{
    flash($mensagem, $tipo);
    header('Location: index.php' . $ancora);
    exit;
}

$acao = campo('acao');

try {
    switch ($acao) {

        case 'banner':
            $id = (int) campo('id_banner');
            $stmt = mysqli_prepare($conexao, 'SELECT img FROM banners WHERE id_banner = ?');
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            $atual = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            if (!$atual) {
                terminar('Banner não encontrado.', 'erro');
            }

            $novo = salvar_imagem($_FILES['imagem'] ?? null, 'banners');
            $stmt = mysqli_prepare($conexao, 'UPDATE banners SET img = ? WHERE id_banner = ?');
            mysqli_stmt_bind_param($stmt, 'si', $novo, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            apagar_upload($atual['img']);
            terminar('Banner alterado.', 'ok');

        case 'card_info':
            $id     = (int) campo('id_card');
            $titulo = campo('titulo');
            $texto  = campo('texto');
            if ($titulo === '' || mb_strlen($titulo) > 100) {
                terminar('O título é obrigatório (até 100 caracteres).', 'erro', '#saiba-mais');
            }
            if ($texto === '' || mb_strlen($texto) > 500) {
                terminar('O texto é obrigatório (até 500 caracteres).', 'erro', '#saiba-mais');
            }

            $stmt = mysqli_prepare($conexao, 'SELECT img FROM cards_info WHERE id_card = ?');
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            $atual = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            if (!$atual) {
                terminar('Card não encontrado.', 'erro', '#saiba-mais');
            }

            $img = $atual['img'];
            $temImagemNova = ($_FILES['imagem']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
            if ($temImagemNova) {
                $img = salvar_imagem($_FILES['imagem'], 'cards');
            }
            $stmt = mysqli_prepare($conexao, 'UPDATE cards_info SET titulo = ?, texto = ?, img = ? WHERE id_card = ?');
            mysqli_stmt_bind_param($stmt, 'sssi', $titulo, $texto, $img, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            if ($temImagemNova) {
                apagar_upload($atual['img']);
            }
            terminar('Card atualizado.', 'ok', '#saiba-mais');

        case 'inseto':
            $id        = (int) campo('id_inseto');
            $nome      = campo('nome_inseto');
            $descr     = campo('descr');
            $filiadoId = (int) campo('filiado_id');
            if ($nome === '' || mb_strlen($nome) > 250) {
                terminar('O nome do inseto é obrigatório (até 250 caracteres).', 'erro');
            }
            if (mb_strlen($descr) > 1000) {
                terminar('A descrição passa de 1000 caracteres.', 'erro');
            }
            $taxo = [];
            foreach (['dominio', 'reino', 'filo', 'classe', 'ordem', 'familia', 'genero', 'especie'] as $t) {
                $taxo[$t] = campo($t);
                if (mb_strlen($taxo[$t]) > 100) {
                    terminar('Os campos de classificação aceitam até 100 caracteres.', 'erro');
                }
            }

            $filiadoParam = null;
            if ($filiadoId > 0) {
                $stmt = mysqli_prepare($conexao, 'SELECT 1 FROM filiados WHERE id_fili = ?');
                mysqli_stmt_bind_param($stmt, 'i', $filiadoId);
                mysqli_stmt_execute($stmt);
                $existe = mysqli_fetch_row(mysqli_stmt_get_result($stmt)) !== null;
                mysqli_stmt_close($stmt);
                if (!$existe) {
                    terminar('Filiado inválido.', 'erro');
                }
                $filiadoParam = $filiadoId;
            }

            $temImagemNova = ($_FILES['imagem']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
            $imgNova = $temImagemNova ? salvar_imagem($_FILES['imagem'], 'insetos') : null;

            if ($id === 0) {
                $stmt = mysqli_prepare(
                    $conexao,
                    'INSERT INTO insetos (nome_inseto, filiado_id, img, dominio, reino, filo, classe, ordem, familia, genero, especie, descr)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                mysqli_stmt_bind_param(
                    $stmt, 'sissssssssss',
                    $nome, $filiadoParam, $imgNova, $taxo['dominio'], $taxo['reino'], $taxo['filo'],
                    $taxo['classe'], $taxo['ordem'], $taxo['familia'], $taxo['genero'], $taxo['especie'], $descr
                );
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                terminar('Inseto adicionado.', 'ok', '#filiadas');
            }

            $stmt = mysqli_prepare($conexao, 'SELECT img FROM insetos WHERE id_inseto = ?');
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            $atual = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            if (!$atual) {
                apagar_upload($imgNova);
                terminar('Inseto não encontrado.', 'erro');
            }
            $img = $imgNova ?? $atual['img'];

            $stmt = mysqli_prepare(
                $conexao,
                'UPDATE insetos SET nome_inseto = ?, filiado_id = ?, img = ?, dominio = ?, reino = ?, filo = ?,
                        classe = ?, ordem = ?, familia = ?, genero = ?, especie = ?, descr = ?
                 WHERE id_inseto = ?'
            );
            mysqli_stmt_bind_param(
                $stmt, 'sissssssssssi',
                $nome, $filiadoParam, $img, $taxo['dominio'], $taxo['reino'], $taxo['filo'],
                $taxo['classe'], $taxo['ordem'], $taxo['familia'], $taxo['genero'], $taxo['especie'], $descr, $id
            );
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            if ($imgNova) {
                apagar_upload($atual['img']);
            }
            terminar('Inseto atualizado.', 'ok', '#card-fili' . (int) $filiadoId . '-' . $id);

        case 'filiado':
            $id       = (int) campo('id_fili');
            $nome     = campo('nome_filia');
            $endereco = campo('endereco');
            $telefone = campo('telefone');
            $email    = campo('email');
            if ($id <= 0) {
                terminar('Informe o código do filiado (número maior que zero).', 'erro');
            }
            if ($nome === '' || mb_strlen($nome) > 250 || $endereco === '' || mb_strlen($endereco) > 250) {
                terminar('Nome e endereço são obrigatórios (até 250 caracteres).', 'erro');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 250) {
                terminar('Informe um e-mail válido.', 'erro');
            }
            if ($telefone !== '' && !preg_match('/^[0-9+()\s-]{8,15}$/', $telefone)) {
                terminar('Telefone inválido (até 15 caracteres).', 'erro');
            }
            $telefoneParam = $telefone !== '' ? $telefone : null;

            try {
                $stmt = mysqli_prepare(
                    $conexao,
                    'INSERT INTO filiados (id_fili, nome_filia, endereco, telefone, email) VALUES (?, ?, ?, ?, ?)'
                );
                mysqli_stmt_bind_param($stmt, 'issss', $id, $nome, $endereco, $telefoneParam, $email);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            } catch (mysqli_sql_exception $ex) {
                if ($ex->getCode() === 1062) {
                    terminar('Já existe um filiado com esse código ou e-mail.', 'erro');
                }
                throw $ex;
            }
            terminar('Filiado adicionado.', 'ok', '#filiadas');

        default:
            terminar('Ação desconhecida.', 'erro');
    }
} catch (RuntimeException $ex) {          // erros de upload
    terminar($ex->getMessage(), 'erro');
} catch (mysqli_sql_exception $ex) {
    error_log('admin.php: ' . $ex->getMessage());
    terminar('Não foi possível salvar agora. Tente novamente.', 'erro');
}
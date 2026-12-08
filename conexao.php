<?php
/**
 * conexao.php — configuração do PHP, conexão com o MySQL e sessão.
 * Incluído (via funcoes.php) por todas as páginas que usam banco ou login.
 */

// ---------- Configurações do PHP ----------
date_default_timezone_set('America/Sao_Paulo');

// Em desenvolvimento (XAMPP/WAMP/Laragon) mostramos os erros.
// Em produção, troque para 0 e mantenha o log ligado.
ini_set('display_errors', '1');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// ---------- Dados da conexão (padrão: root sem senha) ----------
const DB_HOST  = 'localhost';
const DB_USER  = 'root';
const DB_PASS  = '';
const DB_NAME  = 'insetos';
const DB_PORT  = 3306;

// Faz o mysqli lançar exceções em vez de falhar em silêncio.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conexao = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    mysqli_set_charset($conexao, 'utf8mb4');
} catch (mysqli_sql_exception $erro) {
    error_log('Erro de conexão MySQL: ' . $erro->getMessage());
    http_response_code(500);
    exit(
        'Não foi possível conectar ao banco de dados.<br>'
        . 'Verifique se o MySQL está ligado e se o arquivo <code>db_insetos.sql</code> '
        . 'foi importado.'
    );
}

// ---------- Sessão (login) ----------
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,     // JavaScript não lê o cookie
        'samesite' => 'Lax',
    ]);
    session_start();
}

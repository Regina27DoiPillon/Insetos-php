<!-- # Encitopédia — configuração

## 1. Requisitos
- XAMPP / WAMP / Laragon (Apache + PHP 8+ + MySQL/MariaDB)
- Extensão `mysqli` ativa (já vem ativa no XAMPP; no `php.ini`: `extension=mysqli`)

## 2. Instalação
1. Copie a pasta `insetos/` para `C:\xampp\htdocs\` (ou `/opt/lampp/htdocs/`).
2. Inicie **Apache** e **MySQL** no painel do XAMPP.
3. Abra o phpMyAdmin (`http://localhost/phpmyadmin`) → aba **Importar** → escolha `db_insetos.sql` → **Importar**.
   (Atenção: o script recria o banco `insetos` do zero.)
4. Acesse `http://localhost/insetos/`.

## 3. Conexão com o banco
Em `conexao.php` (padrão: usuário `root`, sem senha):

    DB_HOST = 'localhost'   DB_USER = 'root'   DB_PASS = ''   DB_NAME = 'insetos'

## 4. Arquivos
| Arquivo | Função |
|---|---|
| `conexao.php` | configs do PHP, conexão MySQLi, sessão |
| `funcoes.php` | helpers (`e()`, login, CSRF, busca de insetos, card) |
| `index.php` / `header.php` / `footer.php` | página inicial |
| `login.php` / `nova_conta.php` / `sair.php` | autenticação |
| `favoritar.php` | adiciona/remove favorito (POST) |
| `db_insetos.sql` | estrutura e dados do banco |

## 5. Mudanças no banco (db_insetos.sql)
- `usuarios.senha` agora é `varchar(255)` (guarda o hash de `password_hash()`; `varchar(20)` não comporta).
- `usuarios.cpf` foi substituído por `telefone` e `data_nasc`, que são os campos do formulário de cadastro.
 -->
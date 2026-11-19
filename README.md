# VulnLab (PHP + MySQL) — propositadamente vulnerável, só localhost

Versão PHP/MySQL do VulnLab (original em Node.js). **Não publiques isto na internet.**

## Instalar (XAMPP)

1. Inicia **Apache** e **MySQL** no painel do XAMPP.
2. Importa a base de dados: abre `http://localhost/phpmyadmin` → **Importar** → escolhe `schema.sql` → **Executar**
   (cria a base `vulnlab` com utilizadores e notas).
3. Se o teu MySQL não for `root` sem password, edita `src/config.php`.

## Correr

**Opção A — servidor embutido do PHP** (na pasta do projeto, com o MySQL a correr):

    php -S 127.0.0.1:3000 -t public router.php

abre http://localhost:3000

**Opção B — Apache do XAMPP:** copia a pasta para `C:\xampp\htdocs\vulnlab-php` e abre
`http://localhost/vulnlab-php/public/` (o `.htaccess` precisa de `mod_rewrite`, que o XAMPP já traz ativo).

## Páginas

- `/`     landing educativa
- `/lab`  mini-exercícios (IDOR, JWT, supply chain)
- `/app`  desafio CTF (login: ana@cloudnotes.local / ana123)

## O que mudou face à versão Node

- Express → PHP (`public/api.php`), dados em MySQL (`schema.sql`), passwords em bcrypt.
- JWT HS256 implementado à mão em `src/jwt.php` (sem Composer). A verificação é correta; a falha é só o segredo fraco.
- **Supply chain:** o PHP não tem `__proto__`, por isso o lodash foi substituído por uma biblioteca fictícia
  `acme/deepset 1.2.0` (em `vendor/`) que reproduz o mesmo padrão: o caminho `__proto__` escreve num armazém
  partilhado que afeta todos os objetos (persistido na tabela `shared_state`). O `php audit.php` faz de `npm audit`
  (cruza `composer.lock` com `advisories.json`). O id VULNLAB-2026-0001 é inventado, não é um CVE real.

## Soluções (NÃO mostrar aos alunos)
1. IDOR: `GET /api/notes/3` -> parte 1 da flag.
2. JWT: segredo `secret123`; assinar token com `role: admin` e `id: 3`, pôr no cookie `token`, abrir `/api/admin` -> parte 2.
3. Supply chain: `php audit.php` mostra acme/deepset 1.2.0. `POST /api/settings` com `{"path":"__proto__.isAdmin","value":true}` -> parte 3. O botão "Reiniciar estado do servidor" limpa a poluição.
4. Flag final: `FLAG{1d0r-jwt_f0rg3d-pr0t0_p0llut3d}` (submeter no /app).

## Correções
1. `SELECT ... WHERE id = ? AND user_id = ?` (user_id vindo do token).
2. Segredo forte em variável de ambiente, consultar o role na BD, rate limit no login.
3. Atualizar para acme/deepset 1.2.1 (ou rejeitar `__proto__` / não usar caminhos do utilizador).

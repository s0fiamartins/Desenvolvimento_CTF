# VulnLab — CTF educativo em PHP

O VulnLab é uma aplicação web local para aprender sobre segurança de aplicações através de explicações, exercícios curtos e um desafio Capture the Flag (CTF). O desafio principal está apresentado como o **CloudNotes**, uma aplicação fictícia de notas.

> **Aviso:** algumas falhas são intencionais para fins didáticos. Executa o projeto apenas num ambiente local ou isolado; não o publiques na internet nem uses os exemplos contra sistemas reais.

## Estado atual

O projeto é uma versão em PHP e MySQL de um VulnLab inicialmente desenvolvido em Node.js. A interface e a API estão implementadas o suficiente para percorrer o material, realizar os mini-exercícios e experimentar o desafio localmente.

O conteúdo educativo aborda três áreas:

- **Controlo de acesso:** autorização de acesso a recursos e dados.
- **Autenticação com JWT:** assinatura, validação e confiança nos dados da sessão.
- **Cadeia de fornecimento de software:** dependências e identificação de versões vulneráveis.

As falhas estão deliberadamente limitadas à aplicação de demonstração. O exercício de cadeia de fornecimento usa uma biblioteca fictícia e um aviso didático próprio; não representa uma dependência real nem um CVE real.

## Tecnologias e estrutura

- **PHP 8.1 ou superior**, sem framework.
- **MySQL** para utilizadores, notas e estado partilhado do exercício.
- **HTML, CSS e JavaScript** no frontend, sem processo de compilação.
- **PDO** para acesso à base de dados; as palavras-passe semeadas são armazenadas com bcrypt.
- Um JWT HS256 mínimo, implementado no projeto para fins pedagógicos.

```text
public/
  index.html       Página principal e explicações
  lab.html         Mini-exercícios
  app.html         Interface do desafio CloudNotes
  api.php          API e lógica dos exercícios
  style.css        Estilos partilhados
src/
  config.php       Configuração da ligação à base de dados
  jwt.php          Criação e validação de JWT
vendor/
  acme/deepset/    Biblioteca fictícia usada no exercício de dependências
schema.sql         Base de dados e dados de demonstração
audit.php          Verificação didática das dependências bloqueadas
composer.lock      Lista simplificada de dependências do exercício
advisories.json    Avisos didáticos usados por audit.php
router.php         Rotas para o servidor embutido do PHP
```

### Como a aplicação está organizada

1. A página principal (`/`) apresenta o contexto e as explicações.
2. A página `/lab` contém exercícios interativos independentes para praticar os conceitos.
3. A página `/app` apresenta o CloudNotes: autenticação, notas, painel administrativo, preferências e submissão da flag.
4. O frontend comunica com `public/api.php`, que valida os pedidos e acede à base de dados através de PDO.
5. `schema.sql` cria as tabelas `users`, `notes` e `shared_state` e insere dados de demonstração.
6. `audit.php` compara o ficheiro simplificado `composer.lock` com os avisos de `advisories.json`.

O estado partilhado do exercício de dependências é guardado na base de dados para persistir entre pedidos. Existe também uma ação na interface para reiniciar esse estado durante uma sessão local.

## O que mudou na versão PHP

- A camada de servidor foi portada de **Node.js/Express para PHP**: as rotas da API passaram para `public/api.php`.
- Os dados que eram mantidos pela aplicação passaram a ser armazenados em **MySQL**, com o esquema definido em `schema.sql`.
- A autenticação usa registos de utilizador semeados na base de dados, verificação de palavras-passe bcrypt e um token JWT guardado em cookie.
- O JWT HS256 foi implementado em `src/jwt.php`, sem dependência externa.
- Como o PHP não tem a cadeia de protótipos do JavaScript, o exercício de dependências usa `acme/deepset`, uma biblioteca fictícia que simula o efeito pedagógico num estado partilhado.
- O exercício de auditoria foi adaptado para PHP: `php audit.php` lê a lista simplificada de dependências e os avisos locais.
- A interface foi mantida como ficheiros estáticos de HTML, CSS e JavaScript, sem etapa de build.

As fragilidades de autenticação, autorização e dependências presentes no laboratório são intencionais. A implementação não é adequada para produção; o objetivo é permitir analisar os conceitos num ambiente controlado.

## Requisitos

- PHP **8.1+**, com as extensões `PDO` e `pdo_mysql`.
- MySQL (por exemplo, o incluído no XAMPP).
- Um navegador moderno.

Não é necessário instalar dependências com Composer para executar a aplicação.

## Preparar a base de dados

Na pasta do projeto, importa `schema.sql` através do phpMyAdmin ou da linha de comandos:

```sh
mysql -u root < schema.sql
```

O script cria a base de dados `vulnlab`, recria as tabelas do laboratório e insere os dados iniciais. **Atenção:** ao importar novamente, as tabelas existentes com esses nomes são removidas e recriadas.

Por omissão, a configuração em `src/config.php` espera um MySQL em `127.0.0.1`, base de dados `vulnlab` e utilizador `root` sem palavra-passe (configuração comum do XAMPP). Podes alterar o ficheiro ou definir estas variáveis de ambiente:

- `VULNLAB_DSN`
- `VULNLAB_DB_USER`
- `VULNLAB_DB_PASS`

## Executar localmente

Com o MySQL em execução e estando na pasta do projeto:

```sh
php -S 127.0.0.1:3000 -t public router.php
```

Depois, abre <http://localhost:3000>.

Também é possível usar o Apache do XAMPP: copia a pasta do projeto para `C:\xampp\htdocs\vulnlab-php` e abre <http://localhost/vulnlab-php/public/>. As rotas amigáveis para `/lab`, `/app` e `/api/` usam as regras em `public/.htaccess`.

## Verificação do exercício de dependências

Na pasta do projeto, executa:

```sh
php audit.php
```

O comando apresenta os avisos aplicáveis às versões listadas em `composer.lock`. Neste projeto, os dados são simplificados e locais ao exercício; não correspondem a uma auditoria completa do Composer nem substituem ferramentas de análise de dependências reais.

## Próximos passos

O estado atual é uma base funcional para o laboratório. Evoluções possíveis incluem melhorar a documentação dos exercícios, separar a configuração por ambiente, acrescentar testes automatizados e criar uma versão corrigida para comparar com a implementação didática.

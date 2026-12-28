<?php
// Exercícios da página /lab. Sem base de dados e sem estado guardado no servidor.
// Incluído por public/api.php, que já definiu $route, $method, $body, out(), LAB_SECRET
// e as funções jwt_sign/jwt_verify. PROPOSITADAMENTE VULNERÁVEL. Só para uso local/educativo.
use Acme\Deepset\Deepset;

// =====================================================================
// 1. Broken Access Control  —  Insecure Direct Object Reference (IDOR)
// O id da conta vem do URL e é servido tal como está, sem confirmar de
// quem é a sessão. O directório (/membros) está correto: nunca devolve
// campos privados. O erro está no endpoint de detalhe (/conta/{id}).
// =====================================================================
$MEMBROS = [
    100 => ['id' => 100, 'nome' => 'Marco Dias',     'plano' => 'grátis'],
    101 => ['id' => 101, 'nome' => 'Helena Sousa',   'plano' => 'grátis'],
    102 => ['id' => 102, 'nome' => 'A tua conta',    'plano' => 'grátis', 'email' => 'tu@cloudnotes.local'],
    103 => ['id' => 103, 'nome' => 'Tomás Brito',    'plano' => 'pro'],
    1   => ['id' => 1,   'nome' => 'Administração',  'plano' => 'interno',
            'nota_privada' => 'LAB{acesso_direto_a_objetos}'],
];
if ($route === '/lab/membros' && $method === 'GET') {
    $publico = array_map(fn($m) => ['id' => $m['id'], 'nome' => $m['nome']], array_values($MEMBROS));
    out($publico);
}
if (preg_match('#^/lab/conta/(\d{1,7})$#', $route, $m) && $method === 'GET') {
    // A tua sessão é a conta 102. FALTA aqui: exigir que (int)$m[1] === 102.
    $conta = $MEMBROS[(int) $m[1]] ?? null;
    $conta ? out($conta) : out(['error' => 'conta não encontrada'], 404);
}

// =====================================================================
// 2. Authentication Failures  —  palavra-passe fraca + sem limite de tentativas
// A conta de administrador tem uma password fraca e o login deixa tentar as
// vezes que forem precisas. Com uma lista de passwords comuns, entra-se.
// A "defesa" (bloquear ao fim de 3 falhas) mostra como se trava o ataque.
// =====================================================================
$ADMIN = ['user' => 'admin@cloudnotes.local', 'pass' => 'primavera'];
if ($route === '/lab/login' && $method === 'POST') {
    $user   = (string) ($body['user'] ?? '');
    $pass   = (string) ($body['pass'] ?? '');
    $tent   = (int) ($body['tentativas'] ?? 0);      // falhas já contadas pelo cliente
    $defesa = ($body['defesa'] ?? false) === true;
    if ($defesa && $tent >= 3) {
        out(['bloqueado' => true, 'error' => 'conta bloqueada: demasiadas tentativas falhadas'], 429);
    }
    if ($user !== $ADMIN['user'] || $pass !== $ADMIN['pass']) {
        out(['error' => 'palavra-passe incorreta'], 401);
    }
    out(['ok' => true, 'flag' => 'LAB{forca_bruta}', 'msg' => 'Entraste na conta de administrador.']);
}

// =====================================================================
// 3. Supply Chain  —  componente vulnerável (acme/deepset)
// =====================================================================
if ($route === '/lab/audit' && $method === 'GET') {
    $raiz = __DIR__ . '/..';
    $lock = json_decode(file_get_contents("$raiz/composer.lock"), true);
    $adv  = json_decode(file_get_contents("$raiz/advisories.json"), true);
    $avisos = [];
    foreach ($lock['packages'] as $pkg) {
        foreach ($adv[$pkg['name']] ?? [] as $a) {
            if (version_compare($pkg['version'], ltrim($a['affected'], '<'), '<')) {
                $avisos[] = ['package' => $pkg['name'], 'instalada' => $pkg['version']] + $a;
            }
        }
    }
    out(['packages' => $lock['packages'], 'avisos' => $avisos]);
}
// Demonstra o efeito: um caminho __proto__ escreve no estado partilhado e passa
// a afetar objetos que ninguém tocou. A 1.2.1 recusa esse caminho.
if ($route === '/lab/preferencia' && $method === 'POST') {
    $path   = $body['path'] ?? null;
    $versao = (string) ($body['versao'] ?? '1.2.0');
    $value  = (string) ($body['value'] ?? 'escuro');
    if (!is_string($path) || $path === '') out(['error' => 'indica o caminho da preferência'], 400);
    if (version_compare($versao, '1.2.1', '>=') && explode('.', $path)[0] === '__proto__') {
        out(['error' => "acme/deepset $versao: caminho '__proto__' recusado"], 400);
    }
    Deepset::$shared = [];
    $teu   = Deepset::zipObjectDeep([$path], [$value]);
    $outro = [];                                   // objeto de outra conta, sem preferências
    $poluiu = Deepset::get($outro, 'tema') !== null;
    $res = [
        'o_teu_tema'   => Deepset::get($teu, 'tema')   ?? 'claro (por omissão)',
        'tema_de_outro'=> Deepset::get($outro, 'tema') ?? 'claro (por omissão)',
        'poluiu_outros'=> $poluiu,
    ];
    Deepset::$shared = [];
    if ($poluiu) $res['flag'] = 'LAB{cadeia_de_fornecimento}';
    out($res);
}

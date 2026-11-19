<?php
// VulnLab (PHP) - API. PROPOSITADAMENTE VULNERÁVEL. Só para uso local/educativo.
require __DIR__ . '/../src/jwt.php';
require __DIR__ . '/../vendor/acme/deepset/src/Deepset.php';
use Acme\Deepset\Deepset;

header('Content-Type: application/json; charset=utf-8');

const JWT_SECRET = 'secret123';          // [BROKEN AUTH] segredo fraco
const FLAG_1 = '1d0r';
const FLAG_2 = 'jwt_f0rg3d';
const FLAG_3 = 'pr0t0_p0llut3d';
const FULL_FLAG = 'FLAG{' . FLAG_1 . '-' . FLAG_2 . '-' . FLAG_3 . '}';
const LAB_SECRET = 'secret';

function out(array $data, int $status = 200): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function db(): PDO {
    static $pdo = null;
    if (!$pdo) {
        $c = require __DIR__ . '/../src/config.php';
        try {
            $pdo = new PDO($c['dsn'], $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            out(['error' => 'sem ligação à base de dados: corre o schema.sql e confirma o src/config.php'], 500);
        }
    }
    return $pdo;
}

$method = $_SERVER['REQUEST_METHOD'];
$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$route  = '/' . trim(substr($uri, strpos($uri, '/api/') + 5), '/');
$body   = json_decode(file_get_contents('php://input') ?: '{}', true);
if (!is_array($body)) $body = [];

function current_user(): array {
    $token = $_COOKIE['token'] ?? null;
    if (!$token) out(['error' => 'não autenticado'], 401);
    $u = jwt_verify($token, JWT_SECRET);      // role vem do token, sem consultar a BD
    if (!$u) out(['error' => 'token inválido'], 401);
    return $u;
}

// estado partilhado ("prototype") persistido na BD, carregado em cada pedido
function load_shared(): void {
    $r = db()->query("SELECT v FROM shared_state WHERE k = 'shared'")->fetch();
    Deepset::$shared = $r ? (json_decode($r['v'], true) ?: []) : [];
}
function save_shared(): void {
    db()->prepare("REPLACE INTO shared_state (k, v) VALUES ('shared', ?)")
        ->execute([json_encode(Deepset::$shared)]);
}

// ---------- auth ----------
if ($route === '/login' && $method === 'POST') {
    // [BROKEN AUTH] sem rate limit
    $st = db()->prepare('SELECT * FROM users WHERE email = ?');
    $st->execute([(string) ($body['email'] ?? '')]);
    $u = $st->fetch();
    if (!$u || !password_verify((string) ($body['password'] ?? ''), $u['password_hash'])) {
        out(['error' => 'credenciais inválidas'], 401);
    }
    $token = jwt_sign(['id' => (int) $u['id'], 'email' => $u['email'], 'role' => $u['role']], JWT_SECRET);
    setcookie('token', $token, ['path' => '/', 'httponly' => false, 'samesite' => 'Lax']); // sem httpOnly, de propósito
    out(['ok' => true]);
}
if ($route === '/logout' && $method === 'POST') {
    setcookie('token', '', ['expires' => 1, 'path' => '/']);
    out(['ok' => true]);
}
if ($route === '/me' && $method === 'GET') out(current_user());

// ---------- [BROKEN ACCESS CONTROL] IDOR ----------
if ($route === '/notes' && $method === 'GET') {
    $u = current_user();
    $st = db()->prepare('SELECT id FROM notes WHERE user_id = ?');
    $st->execute([$u['id']]);
    out($st->fetchAll());
}
if (preg_match('#^/notes/(\d+)$#', $route, $m) && $method === 'GET') {
    current_user();
    $st = db()->prepare('SELECT id, user_id, text FROM notes WHERE id = ?');
    $st->execute([(int) $m[1]]);                       // FALTA: AND user_id = <utilizador do token>
    $note = $st->fetch();
    $note ? out($note) : out(['error' => 'não encontrada'], 404);
}

// ---------- painel admin (precisa de forjar o JWT) ----------
if ($route === '/admin' && $method === 'GET') {
    $u = current_user();
    if (($u['role'] ?? null) !== 'admin') out(['error' => 'só admin'], 403);
    out(['msg' => 'Bem-vindo, admin.', 'secret' => 'PARTE 2/3 da flag: ' . FLAG_2]);
}

// ---------- [SUPPLY CHAIN] acme/deepset 1.2.0 ----------
if ($route === '/settings' && $method === 'POST') {
    current_user();
    $p = $body['path'] ?? null;
    if (!is_string($p)) out(['error' => 'envia {"path":"a.b","value":...}'], 400);
    load_shared();
    $prefs = Deepset::zipObjectDeep([$p], [$body['value'] ?? null]);   // VULNERÁVEL (VULNLAB-2026-0001)
    save_shared();
    $res = ['prefs' => (object) $prefs];
    if (Deepset::get([], 'isAdmin') === true) {
        $res['secret'] = 'PARTE 3/3 da flag: ' . FLAG_3;
    }
    out($res);
}
if ($route === '/reset' && $method === 'POST') {   // ajuda para o CTF: limpa a poluição
    db()->exec("DELETE FROM shared_state WHERE k = 'shared'");
    out(['ok' => true]);
}

// ---------- submissão da flag ----------
if ($route === '/flag' && $method === 'POST') {
    $ok = ($body['flag'] ?? null) === FULL_FLAG;
    out(['correct' => $ok, 'msg' => $ok ? '🚩 Parabéns, completaste o desafio!' : 'Flag errada.']);
}

// ---------- mini-exercícios (labs, sem BD) ----------
if (preg_match('#^/lab/idor/(\d+)$#', $route, $m) && $method === 'GET') {
    $profiles = [
        1 => ['id' => 1, 'name' => 'visitante', 'bio' => 'Perfil normal.'],
        2 => ['id' => 2, 'name' => 'colega',    'bio' => 'Outro perfil normal.'],
        7 => ['id' => 7, 'name' => 'secreto',   'bio' => 'LAB{idor_encontrado}'],
    ];
    $p = $profiles[(int) $m[1]] ?? null;
    $p ? out($p) : out(['error' => 'não existe'], 404);
}
if ($route === '/lab/jwt/token' && $method === 'GET') {
    out(['token' => jwt_sign(['user' => 'aluno', 'role' => 'user'], LAB_SECRET)]);
}
if ($route === '/lab/jwt' && $method === 'POST') {
    $d = jwt_verify((string) ($body['token'] ?? ''), LAB_SECRET);
    if (!$d) out(['error' => 'token inválido'], 401);
    out(($d['role'] ?? null) === 'admin' ? ['flag' => 'LAB{jwt_forjado}'] : ['msg' => 'És só user.']);
}
if ($route === '/lab/supply' && $method === 'POST') {
    $a = strtolower(trim((string) ($body['answer'] ?? '')));
    $ok = in_array($a, ['acme/deepset', 'deepset'], true);
    out($ok ? ['flag' => 'LAB{supply_chain_ok}'] : ['msg' => 'Não é esse. Corre php audit.php.']);
}

out(['error' => 'rota não encontrada'], 404);

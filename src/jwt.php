<?php
// JWT HS256 mínimo, sem dependências. A verificação em si é correta (alg fixo, comparação
// em tempo constante): a única fraqueza é o SEGREDO fraco (ver api.php).
function b64u_enc(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
function b64u_dec(string $s): string|false { return base64_decode(strtr($s, '-_', '+/')); }

function jwt_sign(array $payload, string $secret): string {
    $h = b64u_enc(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $p = b64u_enc(json_encode($payload + ['iat' => time()]));
    return "$h.$p." . b64u_enc(hash_hmac('sha256', "$h.$p", $secret, true));
}

function jwt_verify(string $token, string $secret): ?array {
    $parts = explode('.', $token);
    if (count($parts) !== 3) return null;
    [$h, $p, $s] = $parts;
    $header = json_decode((string) b64u_dec($h), true);
    if (!is_array($header) || ($header['alg'] ?? null) !== 'HS256') return null;
    $expected = b64u_enc(hash_hmac('sha256', "$h.$p", $secret, true));
    if (!hash_equals($expected, $s)) return null;
    $payload = json_decode((string) b64u_dec($p), true);
    return is_array($payload) ? $payload : null;
}

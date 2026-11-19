<?php
namespace Acme\Deepset;

/**
 * acme/deepset 1.2.0  (BIBLIOTECA FICTÍCIA, VULNERÁVEL DE PROPÓSITO)
 *
 * Analogia PHP do prototype pollution do lodash (CVE-2020-8203): o PHP não tem cadeia de
 * protótipos, por isso a biblioteca simula-a com um "armazém partilhado" ($shared) onde
 * get() vai buscar valores que o objeto não tem. O caminho "__proto__" é um alias antigo
 * para esse armazém e nunca foi bloqueado em zipObjectDeep(): quem controla o caminho
 * consegue escrever em dados que afetam TODOS os objetos.
 */
class Deepset
{
    /** Valores herdados por qualquer objeto (o "Object.prototype" desta biblioteca). */
    public static array $shared = [];

    public static function zipObjectDeep(array $paths, array $values): array
    {
        $result = [];
        foreach ($paths as $i => $path) {
            self::set($result, (string) $path, $values[$i] ?? null);
        }
        return $result;
    }

    private static function set(array &$obj, string $path, mixed $value): void
    {
        $keys = explode('.', $path);
        $ref = &$obj;
        foreach ($keys as $n => $key) {
            // VULNERÁVEL: devia rejeitar "__proto__" (corrigido na 1.2.1)
            if ($n === 0 && $key === '__proto__') {
                $ref = &self::$shared;
                continue;
            }
            if ($n === count($keys) - 1) {
                $ref[$key] = $value;
            } else {
                if (!isset($ref[$key]) || !is_array($ref[$key])) $ref[$key] = [];
                $ref = &$ref[$key];
            }
        }
    }

    /** Lê uma chave; se o objeto não a tiver, herda do armazém partilhado. */
    public static function get(array $obj, string $key): mixed
    {
        return array_key_exists($key, $obj) ? $obj[$key] : (self::$shared[$key] ?? null);
    }
}

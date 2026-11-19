<?php
// Mini "composer audit" para o exercício de supply chain: cruza composer.lock com advisories.json.
// Uso:  php audit.php
$lock = json_decode(file_get_contents(__DIR__ . '/composer.lock'), true);
$adv  = json_decode(file_get_contents(__DIR__ . '/advisories.json'), true);
$found = 0;
foreach ($lock['packages'] as $p) {
    foreach ($adv[$p['name']] ?? [] as $a) {
        // o intervalo afetado é sempre "<X"
        if (version_compare($p['version'], ltrim($a['affected'], '<'), '<')) {
            $found++;
            echo "Package: {$p['name']}\n";
            echo "Installed: {$p['version']}   Fixed in: {$a['fixed']}\n";
            echo "Severity: " . strtoupper($a['severity']) . "\n";
            echo "Advisory: {$a['id']}  {$a['title']}\n\n";
        }
    }
}
echo $found ? "$found vulnerabilidade(s) encontrada(s).\n" : "Sem vulnerabilidades conhecidas.\n";
exit($found ? 1 : 0);

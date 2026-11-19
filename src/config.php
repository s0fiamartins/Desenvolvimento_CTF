<?php
// VulnLab (PHP) - configuração. Valores por defeito do XAMPP: utilizador root sem password.
return [
    'dsn'  => getenv('VULNLAB_DSN') ?: 'mysql:host=127.0.0.1;dbname=vulnlab;charset=utf8mb4',
    'user' => getenv('VULNLAB_DB_USER') !== false ? getenv('VULNLAB_DB_USER') : 'root',
    'pass' => getenv('VULNLAB_DB_PASS') !== false ? getenv('VULNLAB_DB_PASS') : '',
];

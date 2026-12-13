
<?php

$environment = getenv('APP_ENV') ?: 'development';

$allowedEnvironments = [
    'development',
    'testing',
    'production',
];

if (!in_array($environment, $allowedEnvironments, true)) {
    throw new RuntimeException('Environment tidak valid.');
}

$configFile = __DIR__ . '/environments/' . $environment . '.php';

if (!file_exists($configFile)) {
    throw new RuntimeException('File konfigurasi tidak ditemukan.');
}

return require $configFile;

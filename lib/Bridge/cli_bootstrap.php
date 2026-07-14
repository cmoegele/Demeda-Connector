<?php
declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'MosesConnector\\')) {
        return;
    }

    $relative = str_replace('\\', '/', substr($class, 15));
    $paths = [
        dirname(__DIR__, 2) . '/lib/' . $relative . '.php',
        dirname(__DIR__, 2) . '/lib/Bridge/' . basename($relative) . '.php',
    ];

    foreach ($paths as $path) {
        if (is_file($path)) {
            require $path;
            return;
        }
    }
});

<?php

declare(strict_types=1);

spl_autoload_register(function (string $class): void {
    $prefixes = [
        'App\\' => __DIR__.'/app/',
        'Tests\\' => __DIR__.'/tests/',
    ];

    foreach ($prefixes as $prefix => $baseDir) {
        if (! str_starts_with($class, $prefix)) {
            continue;
        }

        $relative = substr($class, strlen($prefix));
        $path = $baseDir.str_replace('\\', '/', $relative).'.php';
        if (is_file($path)) {
            require $path;
        }
    }
});

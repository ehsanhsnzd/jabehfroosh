<?php

$directory = $argv[1] ?? dirname(__DIR__).'/public/themes/shop/shamim-digi-mobile';
$manifestPath = $directory.'/manifest.json';

try {
    if (! is_readable($manifestPath)) {
        throw new RuntimeException("Missing theme manifest: {$manifestPath}");
    }

    $manifest = json_decode(file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);

    if (! is_array($manifest) || $manifest === []) {
        throw new RuntimeException("Empty or invalid theme manifest: {$manifestPath}");
    }

    $files = [];

    foreach ($manifest as $entry) {
        if (! is_array($entry) || empty($entry['file'])) {
            throw new RuntimeException("Invalid theme entry in {$manifestPath}");
        }

        $files = array_merge($files, [$entry['file']], $entry['css'] ?? [], $entry['assets'] ?? []);
    }

    foreach (array_unique($files) as $file) {
        if (! is_readable($directory.'/'.$file) || filesize($directory.'/'.$file) === 0) {
            throw new RuntimeException("Missing or empty theme asset: {$directory}/{$file}");
        }
    }

    printf("Verified %d theme assets in %s\n", count(array_unique($files)), $directory);
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage().PHP_EOL);
    exit(1);
}

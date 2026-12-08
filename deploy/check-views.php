<?php
// Compiles every Blade view and lints the generated PHP. Runs in docker build after
// composer install, so a template syntax error fails the build instead of returning 500s.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../resources/views'));
$compiler = app('blade.compiler');
$failed = 0; $count = 0;
foreach ($files as $file) {
    if (!str_ends_with($file->getFilename(), '.blade.php')) continue;
    $count++;
    $tmp = tempnam(sys_get_temp_dir(), 'blade');
    file_put_contents($tmp, $compiler->compileString(file_get_contents($file->getPathname())));
    exec('php -l '.escapeshellarg($tmp).' 2>&1', $out, $code);
    if ($code !== 0) { $failed++; fwrite(STDERR, "Blade syntax error: ".$file->getPathname()."\n".implode("\n", $out)."\n"); }
    $out = []; unlink($tmp);
}
if ($failed) exit(1);
echo "Blade view checks passed ({$count})\n";

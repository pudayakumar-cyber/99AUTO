<?php

use App\Support\SqlQueryProfiler;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

$path = $argv[1] ?? '/';
if (! str_starts_with($path, '/') || str_starts_with($path, '//')) {
    fwrite(STDERR, "Provide a local path beginning with one slash.\n");
    exit(1);
}

putenv('PERFORMANCE_SQL_PROFILE=true');
$_ENV['PERFORMANCE_SQL_PROFILE'] = 'true';
$_SERVER['PERFORMANCE_SQL_PROFILE'] = 'true';

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';

$kernel = $app->make(Kernel::class);
$applicationUrl = getenv('APP_URL') ?: 'http://localhost';
$request = Request::create($path, 'GET', [], [], [], [
    'HTTP_HOST' => parse_url($applicationUrl, PHP_URL_HOST) ?: 'localhost',
]);
$response = $kernel->handle($request);
$kernel->terminate($request, $response);

/** @var SqlQueryProfiler $profiler */
$profiler = $app->make(SqlQueryProfiler::class);
$reportPath = $profiler->reportPath();

echo 'HTTP status: '.$response->getStatusCode().PHP_EOL;

if ($reportPath === null) {
    fwrite(STDERR, "The SQL profiler did not create a report. Check the Laravel log for the underlying request error.\n");
    exit(1);
}

echo 'Report: '.$reportPath.PHP_EOL;

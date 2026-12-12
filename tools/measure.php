<?php

// One new PHP process per sample. No database or mail service is needed.
use App\Models\User;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';

foreach (['APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => ':memory:', 'SESSION_DRIVER' => 'array', 'CACHE_DRIVER' => 'array',
    'MAIL_MAILER' => 'array', 'BCRYPT_ROUNDS' => '4'] as $name => $value) {
    $_ENV[$name] = $_SERVER[$name] = $value;
}
$app = require __DIR__.'/../bootstrap/app.php';
if ($app->configurationIsCached()) {
    throw new RuntimeException('Use an uncached local checkout.');
}
$console = $app->make(ConsoleKernel::class);
$console->bootstrap();
config(['database.connections.sqlite.url' => null]);
if (DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
    throw new RuntimeException('Only SQLite in memory is allowed.');
}
if ($console->call('migrate') !== 0) {
    throw new RuntimeException($console->output());
}
$users = User::factory()->count(25)->create();
$rows = [];
for ($i = 0; $i < 500; $i++) {
    $time = gmdate('Y-m-d H:i:s', 1700000000 + intdiv($i, 5));
    $rows[] = ['user_id' => $users[$i % 25]->id, 'message' => "audit-row-$i",
        'created_at' => $time, 'updated_at' => $time];
}
foreach (array_chunk($rows, 100) as $chunk) {
    DB::table('chirps')->insert($chunk);
}
unset($rows, $chunk);
Auth::setUser($users->first());
$kernel = $app->make(HttpKernel::class);
$request = Request::create('/chirps', 'GET');
DB::enableQueryLog();
gc_collect_cycles();
memory_reset_peak_usage();
$base = memory_get_usage();
$start = hrtime(true);
$response = $kernel->handle($request);
$ms = (hrtime(true) - $start) / 1e6;
$peak = memory_get_peak_usage() - $base;
$log = DB::getQueryLog();
DB::disableQueryLog();
$html = $response->getContent();
if ($response->getStatusCode() !== 200 || ! str_contains($html, 'audit-row-499')) {
    throw new RuntimeException('Feed rendering failed. HTTP '.$response->getStatusCode());
}
$plan = DB::select('EXPLAIN QUERY PLAN '.$log[0]['query'], $log[0]['bindings']);
echo json_encode([
    'ms' => round($ms, 3), 'peak_delta_bytes' => $peak,
    'html_bytes' => strlen($html), 'rows' => substr_count($html, 'audit-row-'),
    'query_count' => count($log), 'queries' => $log, 'plan' => $plan,
    'sqlite' => DB::selectOne('select sqlite_version() as v')->v,
], JSON_THROW_ON_ERROR).PHP_EOL;
$kernel->terminate($request, $response);

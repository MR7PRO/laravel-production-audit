<?php

// This file runs in the working directory of either prepared Chirper checkout.
use App\Models\User;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

if (PHP_SAPI !== 'cli' || PHP_VERSION_ID < 80200) {
    throw new RuntimeException('Run locally with PHP CLI 8.2 or later.');
}
$case = $argv[1] ?? '';
$posts = (int) ($argv[2] ?? -1);
$version = $argv[3] ?? '';
if (! in_array($posts, [0, 20, 500, 2000], true) || ! in_array($version, ['before', 'after'], true)) {
    throw new InvalidArgumentException('Unknown fixture or version.');
}
$uri = match ($case) {
    'feed' => '/chirps',
    'editor' => '/chirps/1/edit',
    'dashboard' => '/dashboard',
    'profile' => '/profile',
};

require getcwd().'/vendor/autoload.php';
foreach (['APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'APP_URL' => 'http://localhost',
    'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)), 'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => ':memory:', 'DATABASE_URL' => '', 'SESSION_DRIVER' => 'array',
    'CACHE_DRIVER' => 'array', 'MAIL_MAILER' => 'array', 'BCRYPT_ROUNDS' => '4'] as $key => $value) {
    $_SERVER[$key] = $_ENV[$key] = $value;
}
$app = require getcwd().'/bootstrap/app.php';
if ($app->configurationIsCached()) {
    throw new RuntimeException('Use an uncached checkout.');
}
$console = $app->make(ConsoleKernel::class);
$console->bootstrap();
config(['database.connections.sqlite.url' => null]);
if (DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
    throw new RuntimeException('Only in-memory SQLite is permitted.');
}
if ($console->call('migrate') !== 0) {
    throw new RuntimeException($console->output());
}
$authors = User::factory()->count(25)->sequence(fn ($s) => [
    'name' => sprintf('Writer %02d', $s->index),
    'email' => "writer{$s->index}@example.test",
])->create();
for ($offset = 0; $offset < $posts; $offset += 100) {
    $batch = [];
    for ($i = $offset; $i < min($posts, $offset + 100); $i++) {
        $time = gmdate('Y-m-d H:i:s', 1700000000 + intdiv($i, 5));
        $batch[] = ['user_id' => $authors[$i % 25]->id, 'message' => "fixture-post-{$i}.",
            'created_at' => $time, 'updated_at' => $time];
    }
    DB::table('chirps')->insert($batch);
}
unset($batch);
Auth::setUser($authors->first());
$kernel = $app->make(HttpKernel::class);
$request = Request::create($uri, 'GET');
DB::flushQueryLog();
DB::enableQueryLog();
gc_collect_cycles();
memory_reset_peak_usage();
$base = memory_get_usage();
$start = hrtime(true);
$response = $kernel->handle($request);
$ms = (hrtime(true) - $start) / 1e6;
$peak = memory_get_peak_usage() - $base;
$queries = count(DB::getQueryLog());
DB::disableQueryLog();
$html = $response->getContent();
preg_match_all('/fixture-post-(\d+)\./', $html, $matched);
$ids = array_map('intval', $matched[1]);
$valid = match ($case) {
    'dashboard' => str_contains($html, 'Dashboard') && str_contains($html, 'logged in!'),
    'profile' => str_contains($html, 'Profile Information') && str_contains($html, 'Update Password'),
    'editor' => $ids === [0] && str_contains($html, 'Save'),
    'feed' => str_contains($html, 'name="message"') && ($posts === 0
        ? $ids === []
        : ($version === 'after'
            ? $ids === range($posts - 1, max(0, $posts - 20))
            : count($ids) === $posts && count(array_unique($ids)) === $posts && in_array($posts - 1, $ids, true))),
};
if ($response->getStatusCode() !== 200 || ! $valid) {
    throw new RuntimeException("Unexpected {$case} output (HTTP {$response->getStatusCode()}).");
}
echo json_encode(['ms' => round($ms, 3), 'peak_delta_bytes' => $peak, 'html_bytes' => strlen($html),
    'queries' => $queries, 'messages' => count($ids), 'status' => $response->getStatusCode()], JSON_THROW_ON_ERROR).PHP_EOL;
$kernel->terminate($request, $response);

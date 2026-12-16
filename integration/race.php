<?php

// Run only against the isolated integration database.
use App\Models\Booking;
use App\Models\Offering;
use App\Models\User;
use App\Services\BookingInventory;
use Illuminate\Contracts\Console\Kernel;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\Process\Process;

require __DIR__.'/../explorebenin360-backend/vendor/autoload.php';
$app = require __DIR__.'/../explorebenin360-backend/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (!$app->environment('testing') || config('database.default') !== 'sqlite'
    || realpath(config('database.connections.sqlite.database')) !== realpath(database_path('integration.sqlite'))) {
    throw new RuntimeException('A separate integration.sqlite database is required.');
}

if (isset($argv[1])) {
    [$file, $offer, $user, $gate] = $argv;
    touch("$gate.$user");
    $limit = microtime(true) + 15;
    while (!file_exists($gate)) {
        if (microtime(true) > $limit) {
            throw new RuntimeException('Start signal missing');
        }
        usleep(10000);
    }
    try {
        app(BookingInventory::class)->reserve((int) $user, [
            'offering_id' => (int) $offer,
            'start_date' => today()->addYear()->toDateString(),
            'guests' => 1,
        ]);
        echo 'reserved';
    } catch (HttpException $error) {
        if ($error->getStatusCode() !== 409) {
            throw $error;
        }
        echo 'full';
    }
    exit;
}

$users = User::orderBy('id')->limit(2)->pluck('id');
if ($users->count() !== 2) {
    throw new RuntimeException('Seed the database first.');
}
$gate = sys_get_temp_dir().'/eb360-'.bin2hex(random_bytes(12));
$offer = Offering::forceCreate([
    'provider_id' => $users[0], 'title' => 'Integration test', 'type' => 'experience',
    'slug' => basename($gate), 'price' => 1000, 'currency' => 'XOF', 'capacity' => 1,
    'status' => 'published',
]);
$workers = [];
try {
    foreach ($users as $user) {
        $worker = new Process([PHP_BINARY, __FILE__, $offer->id, $user, $gate]);
        $worker->start();
        $workers[] = $worker;
    }
    $limit = microtime(true) + 15;
    while (!file_exists("$gate.$users[0]") || !file_exists("$gate.$users[1]")) {
        if (microtime(true) > $limit) {
            throw new RuntimeException('Workers did not start');
        }
        usleep(10000);
    }
    touch($gate);
    $results = [];
    foreach ($workers as $worker) {
        if ($worker->wait() !== 0) {
            throw new RuntimeException($worker->getErrorOutput());
        }
        $results[] = trim($worker->getOutput());
    }
    sort($results);
    if ($results !== ['full', 'reserved'] || $offer->bookings()->count() !== 1) {
        throw new RuntimeException('Concurrent capacity check failed');
    }
    echo "Concurrency OK: one reservation, one conflict.\n";
} finally {
    foreach ($workers as $worker) {
        $worker->stop();
    }
    foreach ([$gate, "$gate.$users[0]", "$gate.$users[1]"] as $path) {
        if (is_file($path)) {
            unlink($path);
        }
    }
    $offer->bookings()->delete();
    $offer->forceDelete();
}

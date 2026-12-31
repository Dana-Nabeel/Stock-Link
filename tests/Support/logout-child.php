<?php

/*
 * Child process for the Story 16 concurrency test: sends the log out request of one browser through the real HTTP
 * kernel, on its own database connection, and prints the status code. Runs from the repository root.
 * Usage: php logout-child.php <session id>
 */

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Http\Request;

require getcwd().'/vendor/autoload.php';

$app = require getcwd().'/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
config(['session.driver' => 'database']);

$name = (string) config('session.cookie');
$encrypter = $app->make('encrypter');
$cookie = $encrypter->encrypt(CookieValuePrefix::create($name, $encrypter->getKey()).$argv[1], false);
$request = Request::create('http://localhost/api/sessions/current', 'DELETE', cookies: [$name => $cookie], server: [
    'HTTP_ORIGIN' => 'http://localhost',
    'HTTP_ACCEPT' => 'application/json',
]);

echo $kernel->handle($request)->getStatusCode();

<?php

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/*
 * Spec 4.1 "Headers" while a developer runs `npm run dev`: the page may load what the Vite server serves, and the policy
 * of every other environment is exactly what it was. The middleware runs alone, with the real Vite class (the other tests
 * replace it) and a hot file of its own, so neither a running dev server nor a missing build changes the result.
 */
function policyWithHotFile(?string $origin): array
{
    $file = tempnam(sys_get_temp_dir(), 'hot');
    $origin === null ? unlink($file) : file_put_contents($file, $origin);
    test()->withVite();
    Vite::useHotFile($file);

    try {
        $header = (new SecurityHeaders)->handle(Request::create('/login'), fn () => new Response)->headers->get('Content-Security-Policy');
    } finally {
        if (is_file($file)) {
            unlink($file);
        }
    }

    $policy = [];
    foreach (explode('; ', $header) as $directive) {
        [$name, $sources] = explode(' ', $directive, 2);
        $policy[$name] = explode(' ', $sources);
    }

    return $policy;
}

test('sec_13_dev_server_images_and_fonts_are_allowed_while_it_runs', function () {
    $policy = policyWithHotFile('http://127.0.0.1:5173');

    foreach (['script-src', 'style-src', 'img-src', 'font-src', 'connect-src'] as $directive) {
        expect($policy[$directive])->toContain('http://127.0.0.1:5173');
    }
    expect($policy['connect-src'])->toContain('ws://127.0.0.1:5173');
});

test('sec_13_policy_names_no_other_source_without_the_dev_server', function () {
    $policy = policyWithHotFile(null);

    expect($policy['img-src'])->toBe(["'self'", 'data:'])
        ->and($policy['font-src'])->toBe(["'self'"])
        ->and($policy['style-src'])->toBe(["'self'"])
        ->and($policy['script-src'])->toHaveCount(2)
        ->and($policy['script-src'][0])->toBe("'self'")
        ->and($policy['script-src'][1])->toStartWith("'nonce-")
        ->and(implode(' ', array_merge(...array_values($policy))))->not->toContain('5173');
});

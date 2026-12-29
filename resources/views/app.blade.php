<!DOCTYPE html>
<html lang="ar" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>StockLink</title>
        {{-- Story 9: where the browser connects for live notifications; the key is public, the secret never leaves the server. --}}
        @if ($live = \App\Infrastructure\Notifications\LiveServer::address())
            <meta name="live-server" content="{{ json_encode($live) }}">
        @endif
        <link rel="preload" href="/fonts/tajawal-arabic-400.woff2" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="/fonts/tajawal-arabic-700.woff2" as="font" type="font/woff2" crossorigin>
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.jsx'])
    </head>
    <body>
        {{-- Shown until React starts (slow networks): the shape of the auth pages, see design-system.md "Loading states". --}}
        <div id="app">
            <div data-skeleton="app" role="status" aria-busy="true" aria-label="جارٍ التحميل" class="min-h-screen bg-canvas p-2">
                <div class="grid min-h-[calc(100vh-1rem)] gap-2 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)]">
                    <div aria-hidden="true" class="flex flex-col rounded-[28px] bg-surface px-5 py-6 sm:p-10">
                        <div class="flex items-center justify-between gap-4">
                            <div class="animate-pulse rounded-md bg-track motion-reduce:animate-none h-9 w-36 rounded-xl"></div>
                            <div class="animate-pulse rounded-md bg-track motion-reduce:animate-none h-8 w-24 rounded-lg"></div>
                        </div>
                        <div class="mx-auto flex w-full max-w-lg flex-1 flex-col justify-center py-8">
                            <div class="animate-pulse rounded-md bg-track motion-reduce:animate-none h-9 w-2/3 rounded-lg"></div>
                            <div class="animate-pulse rounded-md bg-track motion-reduce:animate-none mt-3 h-4 w-full"></div>
                            <div class="animate-pulse rounded-md bg-track motion-reduce:animate-none mt-2 h-4 w-4/5"></div>
                            <div class="mt-8 grid gap-4 sm:grid-cols-2">
                                <div class="animate-pulse rounded-md bg-track motion-reduce:animate-none h-24 rounded-2xl"></div>
                                <div class="animate-pulse rounded-md bg-track motion-reduce:animate-none h-24 rounded-2xl"></div>
                            </div>
                            <div class="animate-pulse rounded-md bg-track motion-reduce:animate-none mt-5 h-4 w-28"></div>
                            <div class="animate-pulse rounded-md bg-track motion-reduce:animate-none mt-2 h-11 rounded-xl"></div>
                            <div class="animate-pulse rounded-md bg-track motion-reduce:animate-none mt-5 h-4 w-28"></div>
                            <div class="animate-pulse rounded-md bg-track motion-reduce:animate-none mt-2 h-11 rounded-xl"></div>
                            <div class="animate-pulse rounded-md bg-track motion-reduce:animate-none mt-8 h-12 rounded-xl"></div>
                        </div>
                    </div>
                    <div aria-hidden="true" class="hidden rounded-[28px] bg-brand-gradient lg:sticky lg:top-2 lg:block lg:h-[calc(100vh-1rem)]"></div>
                </div>
            </div>
        </div>
    </body>
</html>

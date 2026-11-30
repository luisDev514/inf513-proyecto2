<?php

use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:5,1');
Route::post('/logout', [SessionController::class, 'destroy']);

Route::get('/{path?}', function () {
    $hotFile = public_path('spa/hot');
    $sourceIndex = resource_path('spa/index.html');

    if (File::isFile($hotFile)) {
        $viteUrl = rtrim(trim(File::get($hotFile)), '/');

        abort_unless(
            preg_match('~^http://(?:127\.0\.0\.1|localhost):\d{2,5}$~', $viteUrl) === 1,
            503,
            'La URL local del servidor Vite no es válida.',
        );

        $viteHost = (string) parse_url($viteUrl, PHP_URL_HOST);
        $vitePort = (int) parse_url($viteUrl, PHP_URL_PORT);
        $viteConnection = @fsockopen($viteHost, $vitePort, $errorCode, $errorMessage, 0.2);

        if (is_resource($viteConnection)) {
            fclose($viteConnection);

            $html = File::get($sourceIndex);
            $devScripts = <<<'HTML'
<script type="module">
    import RefreshRuntime from "__VITE_URL__/@react-refresh";

    RefreshRuntime.injectIntoGlobalHook(window);
    window.$RefreshReg$ = () => {};
    window.$RefreshSig$ = () => (type) => type;
    window.__vite_plugin_react_preamble_installed__ = true;
</script>
<script type="module" src="__VITE_URL__/@vite/client"></script>
HTML;

            $devScripts = str_replace('__VITE_URL__', $viteUrl, $devScripts);
            $html = str_replace('<!-- SPA_DEV_SCRIPTS -->', $devScripts, $html);
            $html = str_replace(
                'src="/resources/js/main.tsx"',
                'src="'.$viteUrl.'/resources/js/main.tsx"',
                $html,
            );

            return response($html)->header('Content-Type', 'text/html; charset=UTF-8');
        }

        File::delete($hotFile);
    }

    $builtIndex = public_path('spa/index.html');

    abort_unless(File::isFile($builtIndex), 503, 'La SPA aún no está compilada. Ejecute npm run build.');

    return response(File::get($builtIndex))->header('Content-Type', 'text/html; charset=UTF-8');
})->where(
    'path',
    '^(?!api(?:/|$)|spa(?:/|$)|sanctum(?:/|$)|up(?:/|$)|storage(?:/|$))(?!.*\.[^/]+$).*',
);

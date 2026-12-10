<?php

declare(strict_types=1);

namespace App\Support;

use Exception;
use Illuminate\Foundation\Exceptions\Renderer\Renderer;
use Illuminate\Foundation\Vite;
use LogicException;

use function app;
use function file_get_contents;
use function is_file;
use function is_string;
use function sprintf;

class ExceptionRenderer extends Renderer
{
    public static function css(): string
    {
        return sprintf(
            '<style nonce="%s">%s</style>',
            self::cspNonce(),
            file_get_contents(self::DIST . 'styles.css'),
        );
    }

    /**
     * Get the renderer's JavaScript content.
     *
     * @throws Exception
     */
    public static function js(): string
    {
        $viteJsAutoRefresh = '';

        $vite = app(Vite::class);

        if (is_file($vite->hotFile())) {
            $viteJsAutoRefresh = $vite([]);
        }

        return sprintf(
            '<script nonce="%s">%s</script>%s',
            self::cspNonce(),
            file_get_contents(self::DIST . 'scripts.js'),
            $viteJsAutoRefresh,
        );
    }

    private static function cspNonce(): string
    {
        $nonce = app('csp-nonce');

        if (!is_string($nonce)) {
            throw new LogicException('CSP nonce is not available');
        }

        return $nonce;
    }
}

<?php

declare(strict_types=1);

namespace App\Shared\Http;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class PwaShellController
{
    public function __invoke(Request $request): BinaryFileResponse
    {
        $app = $request->route('app');

        abort_unless(is_string($app) && in_array($app, ['volunteer', 'judge'], true), 404);

        $shell = public_path($app.'/index.html');

        abort_unless(is_file($shell), 404);

        return response()->file($shell, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Cache-Control' => 'no-cache',
        ]);
    }
}

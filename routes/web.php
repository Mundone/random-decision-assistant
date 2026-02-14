<?php

use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Response;

Route::get('/', function () {
    return view('app');
});

Route::get('/health', [HealthController::class, 'show']);

Route::get('/openapi.json', function () {
    $path = public_path('openapi.json');
    if (!file_exists($path)) {
        abort(404);
    }

    return Response::file($path, [
        'Content-Type' => 'application/json',
    ]);
});

Route::get('/docs', function () {
    if (!config('decision.swagger_enabled')) {
        abort(404);
    }

    $html = <<<'HTML'
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>API Docs</title>
        <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5/swagger-ui.css" />
        <style>
            body {
                margin: 0;
                font-family: Arial, sans-serif;
                background: #f5f2ee;
            }
        </style>
    </head>
    <body>
        <div id="swagger-ui"></div>
        <script src="https://unpkg.com/swagger-ui-dist@5/swagger-ui-bundle.js"></script>
        <script>
            window.onload = () => {
                SwaggerUIBundle({
                    url: "/openapi.json",
                    dom_id: "#swagger-ui"
                });
            };
        </script>
    </body>
</html>
HTML;

    return Response::make($html);
});

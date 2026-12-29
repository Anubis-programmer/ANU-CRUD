<?php

use AnuCrud\Request;
use AnuCrud\Router;

$scenario = $_SERVER['HTTP_X_SCENARIO'] ?? '';

if($scenario === 'real-app') {
    require __DIR__ . '/../../public/app.php';

    return;
}

if(in_array($scenario, ['cors', 'cors-credentials'], true)) {
    define('BASE_URI', 'app');
    define('CORS_ALLOWED_ORIGINS', ['https://allowed.example', 'http://localhost:3000']);

    if($scenario === 'cors-credentials') {
        define('CORS_ALLOW_CREDENTIALS', true);
    }
} else {
    require_once __DIR__ . '/../../config.php';
}

require_once __DIR__ . '/../../vendor/autoload.php';

$router = new Router(new Request);

$handler = function($name) {
    return function($request) use ($name) {
        error_log('HANDLER RAN: ' . $name);

        return json_encode([
            'handler' => $name,
            'urlParams' => $request->urlParams,
            'query' => $request->getUrlQueryParams(),
            'body' => $request->getBody(),
            'files' => $request->getFiles()
        ], JSON_THROW_ON_ERROR);
    };
};

$router->get('/forms', $handler('GET /forms'));
$router->post('/forms', $handler('POST /forms'));
$router->get('/forms/:forms', $handler('GET /forms/:forms'));
$router->put('/forms/:forms', $handler('PUT /forms/:forms'));
$router->patch('/forms/:forms', $handler('PATCH /forms/:forms'));
$router->delete('/forms/:forms', $handler('DELETE /forms/:forms'));
$router->get('/forms/new', $handler('GET /forms/new'));
$router->get('/patterns/:patterns/variants/:variants', $handler('GET /patterns/:patterns/variants/:variants'));
$router->get('/app', $handler('GET /app'));

$router->get('/server-value', function($request) {
    return json_encode([
        'method' => $request->getServerValue('REQUEST_METHOD'),
        'missing' => $request->getServerValue('NOT_SET', 'default')
    ]);
});

$router->get('/exception', function() {
    echo 'partial output';

    throw new Exception('secret detail');
});

$router->get('/error', function() {
    return undefined_secret_function();
});

if($scenario === 'hooks' || $scenario === 'cors-credentials') {
    foreach(['first', 'second'] as $name) {
        $router->before(function($request) use ($name) {
            error_log("HOOK $name: {$request->requestMethod} {$request->matchedRoute}");
            $action = $request->getUrlQueryParams()[$name] ?? null;

            if($action === 'stop') {
                http_response_code(403);

                return json_encode(['stoppedBy' => $name, 'urlParams' => $request->urlParams]);
            }

            if($action === 'throw') {
                throw new Exception('secret detail');
            }
        });
    }
}

if($scenario === 'deny-by-default') {
    $rules = [
        'GET /forms' => true,
        'POST /forms' => true
    ];

    $router->before(function($request) use ($rules) {
        if(isset($rules["{$request->requestMethod} {$request->matchedRoute}"])) {
            return null;
        }

        http_response_code(403);

        return json_encode(['error' => ['code' => 'forbidden', 'message' => 'Forbidden']]);
    });
}

if($scenario === 'exception-in-app') {
    ob_start();
    echo 'buffered output';

    throw new Exception('secret detail');
}

if($scenario === 'unsupported-method') {
    $router->gte('/forms', $handler('GTE /forms'));
}

if($scenario === 'exit') {
    echo 'denied';
    exit;
}

if($scenario !== 'no-run') {
    $router->run();
}

if($scenario === 'run-twice') {
    $router->run();
}

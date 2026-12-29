<?php

namespace AnuCrud;

use BadMethodCallException;
use Throwable;

class Router {
    private $request;
    public $urlParams;
    private $routes = [];
    private $beforeHooks = [];
    private $hasRun = false;
    private $supportedHttpMethods = ["GET", "POST", "PUT", "PATCH", "DELETE"];

    function __construct(RequestInterface $request) {
        $this->request = $request;
        $this->urlParams = [];
        $this->registerExceptionHandler();
        $this->sendCorsHeaders();
    }

    function __call($name, $args) {
        if(!in_array(strtoupper($name), $this->supportedHttpMethods)) {
            throw new BadMethodCallException("Router::$name() is not a supported HTTP method");
        }

        list($route, $method) = $args;
        $this->routes[strtoupper($name)][$this->formatRoute($route)] = $method;
    }

    public function before(callable $hook) {
        array_push($this->beforeHooks, $hook);
    }

    private function formatRoute($route) {
        $result = rtrim($route, '/');

        if($result === '') {
            return '/';
        }

        return $result;
    }

    private function defaultRequestHandler() {
        $this->sendError(404, 'not_found', 'Not found');
    }

    private function isOriginAllowed() {
        $origin = $this->request->getServerValue('HTTP_ORIGIN');
        $allowedOrigins = defined('CORS_ALLOWED_ORIGINS') ? CORS_ALLOWED_ORIGINS : [];

        return in_array($origin, $allowedOrigins, true);
    }

    private function sendCorsHeaders() {
        if(!defined('CORS_ALLOWED_ORIGINS') || empty(CORS_ALLOWED_ORIGINS)) {
            return;
        }

        header('Vary: Origin', false);

        if($this->isOriginAllowed()) {
            header('Access-Control-Allow-Origin: ' . $this->request->getServerValue('HTTP_ORIGIN'));

            if($this->isSettingEnabled('CORS_ALLOW_CREDENTIALS')) {
                header('Access-Control-Allow-Credentials: true');
            }
        }
    }

    private function isSettingEnabled($name) {
        return defined($name) && constant($name) === true;
    }

    private function isSameOrigin() {
        if($this->request->getServerValue('HTTP_SEC_FETCH_SITE') === 'same-origin') {
            return true;
        }

        $originParts = explode('://', $this->request->getServerValue('HTTP_ORIGIN'), 2);
        $host = $this->request->getServerValue('HTTP_HOST', '');

        return $host !== '' && strcasecmp($originParts[1] ?? '', $host) === 0;
    }

    private function isForgedRequest() {
        if(!$this->isSettingEnabled('CSRF_PROTECTION') && !$this->isSettingEnabled('CORS_ALLOW_CREDENTIALS')) {
            return false;
        }

        if($this->request->requestMethod === 'GET' || is_null($this->request->getServerValue('HTTP_ORIGIN'))) {
            return false;
        }

        return !$this->isSameOrigin() && !$this->isOriginAllowed();
    }

    private function optionsHandler($allowedMethods) {
        $methodList = implode(', ', $allowedMethods);
        http_response_code(204);
        header('Allow: ' . $methodList);

        if($this->isOriginAllowed()) {
            $requestedHeaders = $this->request->getServerValue('HTTP_ACCESS_CONTROL_REQUEST_HEADERS');
            header('Access-Control-Allow-Methods: ' . $methodList);

            if(!empty($requestedHeaders)) {
                header('Access-Control-Allow-Headers: ' . $requestedHeaders);
            }
        }
    }

    private function methodNotAllowedHandler($allowedMethods) {
        header('Allow: ' . implode(', ', $allowedMethods));
        $this->sendError(405, 'method_not_allowed', 'Method not allowed');
    }

    private function sendError($status, $code, $message) {
        if(headers_sent()) {
            return;
        }

        header_remove('Content-Length');
        header_remove('Content-Encoding');
        header_remove('Content-Disposition');

        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');

        echo json_encode(['error' => ['code' => $code, 'message' => $message]]);
    }

    private function handleRequest($method) {
        if($this->isForgedRequest()) {
            $this->sendError(403, 'origin_not_allowed', 'The origin of the request is not allowed');

            return null;
        }

        foreach($this->beforeHooks as $hook) {
            $response = call_user_func($hook, $this->request);

            if(!is_null($response)) {
                return $response;
            }
        }

        if(!$this->request->hasValidBody()) {
            $this->sendError(400, 'invalid_body', 'The request body must be a JSON object or array');

            return null;
        }

        return call_user_func($method, $this->request);
    }

    private function registerExceptionHandler() {
        $previousHandler = set_exception_handler(function($exception) {
            $this->failRequest($exception, 0);
        });

        if(!is_null($previousHandler)) {
            restore_exception_handler();
        }
    }

    private function failRequest($exception, $bufferLevel) {
        while(ob_get_level() > $bufferLevel) {
            ob_end_clean();
        }

        error_log((string) $exception);
        $this->sendError(500, 'internal_error', 'Internal server error');
    }

    private function callHandler($method) {
        $bufferLevel = ob_get_level();
        ob_start();

        try {
            echo $this->handleRequest($method);
        } catch(Throwable $exception) {
            $this->failRequest($exception, $bufferLevel);

            return;
        }

        while(ob_get_level() > $bufferLevel) {
            ob_end_flush();
        }
    }

    private function findRoute($httpMethod) {
        $methodDictionary = $this->routes[$httpMethod] ?? [];
        $candidates = [
            $this->formatRoute($this->request->requestUri),
            $this->formatRoute($this->request->requestUriSchema)
        ];

        foreach($candidates as $route) {
            if(isset($methodDictionary[$route])) {
                return $route;
            }
        }

        return null;
    }

    private function findAllowedMethods() {
        $allowedMethods = [];

        foreach(array_keys($this->routes) as $httpMethod) {
            if(!is_null($this->findRoute($httpMethod))) {
                array_push($allowedMethods, $httpMethod);

                if($httpMethod === 'GET') {
                    array_push($allowedMethods, 'HEAD');
                }
            }
        }

        if(!empty($allowedMethods)) {
            array_push($allowedMethods, 'OPTIONS');
        }

        return $allowedMethods;
    }

    public function run() {
        if($this->hasRun) {
            return;
        }

        $this->hasRun = true;
        $route = $this->findRoute($this->request->requestMethod);

        for($i = 0; $i < count($this->request->urlParams); $i++) {
            $this->urlParams[
                substr(
                    $this->request->urlParams[$i]['label'],
                    1,
                    strlen($this->request->urlParams[$i]['label'])
                )
            ] = $this->request->urlParams[$i]['value'];
        }

        $this->request->urlParams = $this->urlParams;

        if(is_null($route)) {
            $allowedMethods = $this->findAllowedMethods();

            if(empty($allowedMethods)) {
                $this->defaultRequestHandler();
            } else if($this->request->requestMethod == 'OPTIONS') {
                $this->optionsHandler($allowedMethods);
            } else {
                $this->methodNotAllowedHandler($allowedMethods);
            }

            return;
        }

        $this->request->matchedRoute = $route;
        $this->callHandler($this->routes[$this->request->requestMethod][$route]);
    }
}

?>

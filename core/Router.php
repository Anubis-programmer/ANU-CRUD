<?php

class Router {
    private $request;
    public $urlParams;
    private $routes = [];
    private $supportedHttpMethods = ["GET", "POST", "PUT", "DELETE"];

    function __construct(RequestInterface $request) {
        $this->request = $request;
        $this->urlParams = [];
    }

    function __call($name, $args) {
        list($route, $method) = $args;

        if(!in_array(strtoupper($name), $this->supportedHttpMethods)) {
            $this->invalidMethodHandler();
            
            return;
        }

        $this->routes[strtolower($name)][$this->formatRoute($route)] = $method;
    }

    private function formatRoute($route) {
        $result = rtrim($route, '/');

        if($result === '') {
            return '/';
        }

        return $result;
    }

    private function invalidMethodHandler() {
        header("{$this->request->serverProtocol} 405 Method Not Allowed");
    }

    private function defaultRequestHandler() {
        $this->sendError(404, 'not_found', 'Not found');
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

    private function callHandler($method) {
        $bufferLevel = ob_get_level();
        ob_start();

        try {
            echo call_user_func_array($method, array($this->request));
        } catch(Throwable $exception) {
            while(ob_get_level() > $bufferLevel) {
                ob_end_clean();
            }

            error_log((string) $exception);
            $this->sendError(500, 'internal_error', 'Internal server error');

            return;
        }

        while(ob_get_level() > $bufferLevel) {
            ob_end_flush();
        }
    }

    function resolve() {
        $methodDictionary = $this->routes[strtolower($this->request->requestMethod)] ?? [];
        
        $formattedRoute = $this->formatRoute($this->request->requestUri);
        $formattedRouteSchema = $this->formatRoute($this->request->requestUriSchema);
        $method = null;

        if(array_key_exists($formattedRoute, $methodDictionary)) {
            $method = $methodDictionary[$formattedRoute];
        } else {
            $method = $methodDictionary[$formattedRouteSchema] ?? null;
        }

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

        if(is_null($method)) {
            $this->defaultRequestHandler();

            return;
        }

        if(!$this->request->hasValidBody()) {
            $this->sendError(400, 'invalid_body', 'The request body must be a JSON object or array');

            return;
        }

        $this->callHandler($method);
    }

    function __destruct() {
        $this->resolve();
    }
}

?>

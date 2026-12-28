<?php

include_once('RequestInterface.php');

class Request implements RequestInterface {
    public $urlParams;
    public $requestMethod;
    public $requestUri;
    public $requestUriSchema;
    public $serverProtocol;
    private $uriParams;
    private $serverValues;

    public function __construct() {
        $this->urlParams = [];
        $this->uriParams = [];
        $this->serverValues = $_SERVER;
        $this->bootstrapSelf();
    }

    private function setUriParams($uriParams) {
        foreach($uriParams as $uri) {
            $uriParts = explode('=', $uri, 2);

            if($uriParts[0] === '') {
                continue;
            }

            $this->uriParams[urldecode($uriParts[0])] = urldecode($uriParts[1] ?? '');
        }
    }

    private function setJSONResponseHeader($url) {
        if(strpos($url, '/' . BASE_URI . '/') !== false) {
            header("Access-Control-Allow-Origin: *");
            header("Content-Type: application/json; charset=UTF-8");
        }
    }

    private function bootstrapSelf() {
        $this->requestMethod = $this->getServerValue('REQUEST_METHOD', '');
        $this->serverProtocol = $this->getServerValue('SERVER_PROTOCOL', 'HTTP/1.1');
        $this->parseRequestUri($this->getServerValue('REQUEST_URI', ''));
    }

    private function parseRequestUri($uri) {
        $uriParts = explode('?', htmlspecialchars($uri), 2);
        $route = $uriParts[0];

        if(count($uriParts) > 1) {
            $this->setUriParams(explode('&amp;', $uriParts[1]));
        }

        $this->setJSONResponseHeader($route);
        $urlParts = explode('/', $route);
        $urlArray = [];
        $value = '/';
        $valueSchema = '/';

        foreach($urlParts as $url) {
            $trimmedValue = trim($url);

            if(strlen($trimmedValue) != 0 && $trimmedValue != BASE_URI) {
                array_push($urlArray, $trimmedValue);
            }
        }

        if(count($urlArray) >= 2) {
            for($i = 0; $i < count($urlArray); $i += 2) {
                $label = ':' . substr($urlArray[$i], 0, strlen($urlArray[$i]));

                if(array_key_exists($i + 1, $urlArray)) {
                    array_push($this->urlParams, [
                        'label' => $label,
                        'value' => rawurldecode($urlArray[$i + 1])
                    ]);
                }
            }
        }

        $value .= implode('/', $urlArray);
        $tick = 0;

        for($i = 0; $i < count($urlArray); $i++) {
            if($i % 2 == 0) {
                if($i > 0) {
                    $valueSchema .= '/';
                }

                $valueSchema .= $urlArray[$i];
            } else {
                if($i > 0) {
                    $valueSchema .= '/';
                }

                $valueSchema .= $this->urlParams[$tick]['label'];
                $tick++;
            }
        }

        $this->requestUri = $value;
        $this->requestUriSchema = $valueSchema;
    }

    public function getServerValue($name, $default = null) {
        return $this->serverValues[$name] ?? $default;
    }

    public function getUrlQueryParams() {
        if($this->requestMethod == 'POST' || $this->requestMethod == 'PUT') {
            return null;
        } else if($this->requestMethod == 'GET' || $this->requestMethod == 'DELETE') {
            return $this->uriParams;
        }
    }

    public function getBody() {
        if($this->requestMethod == 'GET' || $this->requestMethod == 'DELETE') {
            return null;
        } else if($this->requestMethod == 'POST' || $this->requestMethod == 'PUT') {
            $post = [];
            $body = [];
            
            if (isset($_POST) && !empty($_POST)) {
                if(isset($_POST['data']) && !empty($_POST['data'])) {
                    $post = json_decode($_POST['data'], true);
                }
            } else {
                $rawInput = file_get_contents("php://input");
                
                if($rawInput) {
                    $post = json_decode($rawInput, true);
                }
            }

            if(isset($post) && !empty($post)) {
                foreach($post as $key => $value) {
                    $body[$key] = $value;
                }
            }

            return $body;
        }
    }

    public function getFiles() {
        if (isset($_FILES) && !empty($_FILES)) {
            return $_FILES;
        }

        return null;
    }
}

?>

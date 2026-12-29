<?php

use AnuCrud\Request;
use AnuCrud\Router;

session_start();

define('BASE_PATH', dirname(__DIR__) . '/');
define('DATA_PATH', BASE_PATH . 'data/');

require_once(BASE_PATH . 'vendor/autoload.php');
require_once(BASE_PATH . 'config.php');

$router = new Router(new Request);

/**
 * $router->get('/my-end-point', function($request) {
 *     http_response_code(200);
 *
 *     return json_encode(["message" => "It works!"]);
 * });
 */

$router->run();

?>

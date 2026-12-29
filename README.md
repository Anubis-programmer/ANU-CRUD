<h1><strong><code>ANU-CRUD</code> PHP</strong> FRAMEWORK USAGE</h1>

<br>

<h3>@author: <strong>Anubis</strong></h3>
<h3>@license: <strong>MIT</strong></h3>

<br>

<h2>Framework usage:</h2>

<ul>
    <li>
        <a href="#installation">Installation and update</a>
    </li>
    <ul>
        <li>
            <a href="#moving-from-a-copy">Moving from a copied version</a>
        </li>
    </ul>
    <li>
        <a href="#layout">Folder layout and web root</a>
    </li>
    <li>
        <a href="#htaccess">The .htaccess file</a>
    </li>
    <li>
        <a href="#index">The index.php file</a>
    </li>
    <li>
        <a href="#app">The app.php file</a>
    </li>
    <ul>
        <li>
            <a href="#constants-and-imports">Defining constants and importing</a>
        </li>
        <li>
            <a href="#router-and-request">Instantiating the Router with its Request parameter</a>
        </li>
        <li>
            <a href="#router-methods">Router methods</a>
        </li>
        <li>
            <a href="#xhr-routes">Routes for XMLHttpRequests</a>
        </li>
        <ul>
            <li>
                <a href="#accessing-url-params">Accessing URL params</a>
            </li>
            <li>
                <a href="#accessing-url-query-string">Accessing params from URL query string</a>
            </li>
            <li>
                <a href="#accessing-request-body">Accessing request body</a>
            </li>
            <li>
                <a href="#accessing-server-values">Accessing server values</a>
            </li>
            <li>
                <a href="#before-hooks">Running a check before every handler</a>
            </li>
            <li>
                <a href="#error-format">Error format</a>
            </li>
            <li>
                <a href="#cors">Calls from another domain (CORS)</a>
            </li>
            <li>
                <a href="#csrf">Protection against forged requests (CSRF)</a>
            </li>
        </ul>
    </ul>
    <li>
        <a href="#tests">Running the tests</a>
    </li>
</ul>

<br>
<hr>

<h1><strong><code>ANU-CRUD</code> PHP</strong> USAGE</h1>

<br>

To use <strong><code>ANU-CRUD</code> PHP</strong> backend server application, you will always need an <strong>index.php</strong>, an <strong>app.php</strong> and a <strong>.htaccess</strong> file.
- The <strong>index.php</strong> file is responsible for the presentation.
- The <strong>app.php</strong> file handles the API calls.
- The <strong>.htaccess</strong> file contains settings in order to call end-points using a CRUD URL syntax.

<br>

<h2 id="installation">Installation and update</h2>

You need PHP 8.2 or newer, <a href="https://getcomposer.org">Composer</a> and git. The package is installed from GitHub, it is not on Packagist. Run these commands in the folder of your project (skip the first one if you already have a <strong>composer.json</strong>):

```
composer init --no-interaction --name=my-company/my-project
composer config repositories.anu-crud vcs https://github.com/Anubis-programmer/ANU-CRUD
composer require anubis-programmer/anu-crud:^4.0
```

Then copy the starter files into your project. Do this only once, because it overwrites your own files:

```
cp vendor/anubis-programmer/anu-crud/config.php .
cp -r vendor/anubis-programmer/anu-crud/public .
```

- From now on <strong>config.php</strong> and the <strong>public</strong> folder belong to your application, edit them there. Never edit the files in <strong>vendor</strong>, an update overwrites them.
- <strong>config.php</strong> must define <code>BASE_URI</code> (the prefix of the backend calls, the same as in <strong>.htaccess</strong>) and <code>CORS_ALLOWED_ORIGINS</code> (see <a href="#cors">CORS</a>). <code>CORS_ALLOW_CREDENTIALS</code> and <a href="#csrf"><code>CSRF_PROTECTION</code></a> are optional, they are off if they are missing.
- Commit <strong>composer.json</strong> and <strong>composer.lock</strong>, but not the <strong>vendor</strong> folder. On another machine <code>composer install</code> downloads the same versions.

To get a new version:

```
composer update anubis-programmer/anu-crud
```

This does not change your <strong>config.php</strong> and <strong>public</strong> folder. If the starter files changed in the new version, the <a href="CHANGELOG.md">changelog</a> tells you what to change in your copy. A new major version (i.e.: 5.0.0) can break your code, so it is only installed if you change <code>^4.0</code> in <strong>composer.json</strong>.

<h3 id="moving-from-a-copy">Moving from a copied version</h3>

These steps start from version 3.0.0. If your copy is older, first follow the <a href="CHANGELOG.md">changelog</a> up to 3.0.0.

1. Move <strong>core/config.php</strong> to <strong>config.php</strong> in the project folder.
2. Delete the files of the framework: the <strong>core</strong> folder, and its <strong>tests</strong>, <strong>vendor</strong>, <strong>composer.json</strong>, <strong>composer.lock</strong> and <strong>phpunit.xml</strong>, if you copied them. Keep everything that you wrote yourself.
3. Run the installation commands above, but <strong>do not copy the starter files</strong>.
4. In <strong>public/app.php</strong>, replace the three <code>include_once</code> lines and <code>CORE_PATH</code> with the lines in <a href="#constants-and-imports">Defining constants and importing</a>.
5. Add <code>use AnuCrud\Request;</code> and <code>use AnuCrud\Router;</code> to the top of every file that uses these classes, and <code>use AnuCrud\RequestInterface;</code> where you use the interface.
6. In <strong>public/.htaccess</strong>, change the <code>app/</code> rule to <code>RewriteRule ^app/ app.php [L]</code>.

<br>

<h2 id="layout">Folder layout and web root</h2>

```
public/        .htaccess, app.php, index.php
config.php     the settings of the framework
data/          files of your application (optional)
composer.json
composer.lock
vendor/        the framework, managed by Composer
```

- Only the <strong>public</strong> folder may be reachable from the internet. Set it as the web root (<code>DocumentRoot</code>), <strong>never the project folder</strong>: that would publish your git history, configuration and uploads.
- Put the files that the browser loads directly (i.e.: CSS, JavaScript, images) into <strong>public</strong>, and everything else outside of it.
- You can rename the <strong>public</strong> folder without changing the code, if your host requires another name (i.e.: <code>public_html</code>). Keep it directly in the project folder, next to <strong>vendor</strong>.

<strong>Example</strong> - <i>Apache virtual host</i>:

```apache
<VirtualHost *:80>
    ServerName my-domain-name.com
    DocumentRoot "/var/www/my-project/public"

    <Directory "/var/www/my-project/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

<code>AllowOverride All</code> is needed for the <strong>.htaccess</strong> file, and the <code>mod_rewrite</code> module must be enabled.

<br>

<h2 id="htaccess">The <strong>.htaccess</strong> file</h2>

- This file tells the server to run <strong>app.php</strong> for every URL that starts with <code>/app/</code>
(i.e.: `http://my-domain-name.com/app/my/endpoint/url`). The URL does not change, the framework reads the path and the query params from it.<br>
With the settings below, handle backend calls in <strong>app.php</strong> file.

    ```
    <IfModule mod_rewrite.c>
        RewriteEngine on
        RewriteBase /
        RewriteRule ^app/ app.php [L]
        RewriteRule ^$ index.php [L]
        RewriteCond %{REQUEST_FILENAME} -f [OR]
        RewriteCond %{REQUEST_FILENAME} -d
        RewriteRule ^ - [L]
        RewriteRule ^ index.php [L]
    </IfModule>
    ```

- The <code>/app/</code> prefix is case-sensitive: <code>/APP/forms</code> is not a backend call, it goes to <strong>index.php</strong>.
- By default Apache answers <code>404</code> to a URL with an encoded slash (<code>%2F</code>) in its path, before PHP runs. If your identifiers can contain <code>/</code>, set <code>AllowEncodedSlashes NoDecode</code> in the server or virtual host configuration (it does not work in <strong>.htaccess</strong>), or send the value in the URL query.

<br>

<h2 id="index">The <strong>index.php</strong> file</h2>

This file is required because calls which don't start with `/app/` and don't point to an existing file or folder will default to index.php.

- By default it prints the same HTML for every URL with status <code>200</code>, the UI routing stays in the frontend.
- Your application can set the page title, the metadata and the status for a URL here. The framework does not know which UI URLs exist, so it does not send <code>404</code> for them.

<strong>Example</strong> - <i>page title and 404 status</i> (at the top of <strong>index.php</strong>):

```php
<?php

$titles = [
    '/' => 'Home',
    '/about' => 'About us'
];

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$title = $titles[$path] ?? null;

if(is_null($title)) {
    http_response_code(404);
    $title = 'Page not found';
}

?>
```

Then print the title in the HTML: <code>&lt;title>&lt;?= htmlspecialchars($title) ?>&lt;/title></code>

<br>

<h2 id="app">The <strong>app.php</strong> file</h2>

- This file will handle all URI calls within your domain.
- When UI routing framework is used (SPA), always include the <strong>index.php</strong> file to avoid 404 when reloading the page on a UI route other than index.
- When an <strong>XMLHttpRequest</strong> is triggered, it must start with <code>/app/</code> on the UI side (you can handle <code>/app/my-endpoint</code> on the server side as <code>/my-endpoint</code>).
- When dynamic URL-parts are used (e.g.: <code>/users/:users</code>), always keep in mind that every second parameter will be handled as a dynamic part (if exists - see next point).
- <strong><code>ANU-CRUD</code> PHP</strong> framework follows the CRUD URL design best practices:
    - The URLs describe resources using "<i>HTTP nouns</i>" and the corresponding values.
    In <strong><code>ANU-CRUD</code> PHP</strong>, there are some expectations ("<i>rules</i>") considering the RESTful URLs:
        - The <strong>nouns</strong> should aIlways be <strong>lowercase</strong>, in <strong>plural</strong> form! (i.e.: <code>/posts</code>)
        - To remove space between words, use <strong>kebab-case</strong> style (underscores are usually not visible when used as hyperlinks, because they are often underlined)!
        - Paths can indicate hierarchy of subresources (i.e.: <code>friends/:friends/posts</code>) but should not use more than <strong>2 levels</strong>.
        Every second parameter (i.e.: the second and fourth) is a (dynamic) identifier relating to the previous parameter ("<i>noun</i>"), i.e.: <code>friends/:friends/posts/:posts</code>.
        It is marked within the URL schema (the first argument of the 5 supported router methods) starting the '<code>:</code>' followed by the string value of the previous parameter
        ("<i>noun</i>", i.e.: <code>posts/:posts</code> URL schema will refer to <code>posts/1234</code> API call)
        - <i>URL query</i> can be used - typically used for search and filtering  (i.e.: <code>?page=0&limit=10</code>)

    <strong>Example</strong> - <i>valid URLs</i>:

    ```php
    '/about',
    '/users/:users',
    '/albums/:albums/images',
    '/albums/:albums/images/:images',
    '/friends/:friends/posts?page=0&limit=10',
    // Etc...
    ```

<h3 id="constants-and-imports">Defining constants and importing</h3>

```php
use AnuCrud\Request;
use AnuCrud\Router;

// If we need to use the $_SESSION superglobal array:
session_start();
define('BASE_PATH', dirname(__DIR__) . '/');
// Must-have imports:
require_once(BASE_PATH . 'vendor/autoload.php');
require_once(BASE_PATH . 'config.php');
```

<h3 id="router-and-request">Instantiating the <code>Router</code> with its <code>Request</code> parameter</h3>

```php
$router = new Router(new Request);

// Register the routes here...

$router->run();
```

- Always call <code>$router->run()</code> on the <strong>last line</strong> of <strong>app.php</strong>. It handles the request, without it no handler runs and the response is empty.
- Routes registered after <code>$router->run()</code> are ignored, and calling it again does nothing.
- For access checks, use a <a href="#before-hooks"><code>before</code> hook</a>. Calling <code>exit</code> before <code>$router->run()</code> stops the request too.

<h3 id="router-methods">Router methods</h3>

- There are <strong>5 methods</strong> ("<i>HTTP verbs</i>") to support <strong>CRUD</strong> (<strong>C</strong>reate - <strong>R</strong>ead - <strong>U</strong>pdate - <strong>D</strong>elete):
    - <strong>Create</strong> can be achieved using <strong>POST</strong> HTTP method (accessible as <code>$router->post()</code>).
        - Can have <strong>request body</strong> which is an associative array, accessible via <code>$request->getBody()</code> (parsed from HTTP Request body)
        - Can have access to the uploaded files (if any) via <code>$request->getFiles()</code>
        - <strong>Example</strong> -- Creating a new entry (we don't know the <strong>ID</strong> attribute yet)
    - <strong>Read</strong> can be achieved using <strong>GET</strong> HTTP method (accessible as <code>$router->get()</code>).
        - A <strong>HEAD</strong> request runs the <strong>GET</strong> handler, but only the status and the headers are sent. <code>$request->requestMethod</code> is <code>GET</code> for it, so the access checks written for <strong>GET</strong> apply.
        - Can have <strong>URL query params</strong> which is an associative array accessible via <code>$request->getUrlQueryParams()</code> (parsed from the query part of the URL, i.e.: <code>/link?key1=val1&Key2=val2</code>)
        - <strong>Example</strong> -- Getting multiple items or data of a requested item (usually referred by an <strong>ID</strong> attribute)
    - <strong>Update</strong> can be achieved using <strong>PUT</strong> or <strong>PATCH</strong> HTTP method (accessible as <code>$router->put()</code> and <code>$router->patch()</code>).
        - Can have <strong>request body</strong> which is an associative array, accessible via <code>$request->getBody()</code> (parsed from HTTP Request body)
        - Use <strong>PUT</strong> to replace the whole entry: the client sends every field, and a missing field is cleared or gets its default value.
        - Use <strong>PATCH</strong> to change a part of the entry: the client sends only the fields to change, and the other fields keep their value.
        - The framework handles the two methods in the same way, the handler is responsible for the difference. In a <strong>PATCH</strong> handler, check the sent fields with <code>array_key_exists()</code>, because <code>isset()</code> does not find a field that is set to <code>null</code>.
        - <strong>Example</strong> -- Updating an existing entry (we refer to the entry we want to modify using an <strong>ID</strong> attribute)
    - <strong>Delete</strong> can be achieved using <strong>DELETE</strong> HTTP method (accessible as <code>$router->delete()</code>).
        - Can have <strong>URL query params</strong> which is an associative array accessible via <code>$request->getUrlQueryParams()</code> (parsed from the query part of the URL, i.e.: <code>/link?key1=val1&Key2=val2</code>)
        - <strong>Example</strong> -- Deleting an item specified by an <strong>ID</strong> attribute

<h3 id="xhr-routes">Routes for <strong>XMLHttpRequests</strong></h3>

- The <strong>URL params</strong> (those are parts of the end-point URL) can <strong>ALWAYS</strong> be accessed using the <code>$request->urlParams</code> associative array<br>
(i.e.: <code>'/images/:images'</code> can be accessed as <code>$request->urlParams['images']</code>).
- If handling <strong>POST</strong>, <strong>PUT</strong> or <strong>PATCH</strong> requests, the <strong>request body</strong> sent to server can be accessed as an associative array using <code>$request->getBody()</code>.
    - The body must be a JSON object or array. In a <strong>POST</strong> form, send the JSON in the <code>data</code> field.
    - Send the <code>Content-Type: application/json</code> header with a raw JSON body. Without it PHP can read the body as a form, and the framework answers <code>400</code>.
    - If the body is invalid, the framework answers <code>400</code> and the handler does not run. If the body is missing, <code>getBody()</code> returns an empty array.
    - If file(s) were uploaded, you can access them via <code>$request->getFiles()</code>.<br>
    Only works with <strong>POST</strong> requests.
- If handling <strong>GET</strong> or <strong>DELETE</strong> HTTP requests, the <strong>URL query params</strong> can be accessed as an associative array using <code>$request->getUrlQueryParams()</code><br>
(i.e.: if <code>/posts?page=0&limit=10</code> has been called, <code>page</code> and <code>limit</code> query params will be accessible as <code>$request->getUrlQueryParams()['page']</code> and <code>$request->getUrlQueryParams()['limit']</code> respectively).
- The <strong>URL params</strong> and the <strong>URL query params</strong> are already percent-decoded (i.e.: <code>?name=Kancs%C3%B3</code> is accessible as <code>Kancsó</code>), do not decode them again.
- The <strong>URL params</strong>, the <strong>URL query params</strong> and the <strong>request body</strong> are <strong>raw user input</strong>, the framework does not escape or check their values. Handle them where you use them:
    - in HTML: escape them with <code>htmlspecialchars()</code>
    - in SQL: use prepared statements, never put them into the query text
    - in file paths: check them first, they can contain <code>/</code> and <code>..</code>

<h4 id="accessing-url-params">Accessing <strong>URL params</strong> (supported HTTP methods: <strong>GET</strong>, <strong>POST</strong>, <strong>PUT</strong>, <strong>PATCH</strong> and <strong>DELETE</strong>)</h4>

```php
$router->get(
    "/albums/:albums/images/:images",
    function($request) {
        $albumId = $request->urlParams['albums'];
        $imageId = $request->urlParams['images'];

        $response = [
            'imageId' => $imageId,
            'albumId' => $albumId
        ];
        
        http_response_code(200);
        return json_encode($response);
    }
);
```

<h4 id="accessing-url-query-string">Accessing params from <strong>URL query string</strong> (supported HTTP methods: <strong>GET</strong> and <strong>DELETE</strong>)</h4>

```php
$router->get("/posts", function($request) { // Full URL is '/posts?page=0&limit=10'
    $queryParams = $request->getUrlQueryParams();
    $posts = [];
    $start = (int) $queryParams['page'];
    $limit = $start + (int) $queryParams['limit'];

    for($i = $start; $i < $limit; $i++) {
        array_push($posts, [
            'id' => "post-$i",
            'content' => 'Lorem ipsum dolor sit amet...'
        ]);
    }

    $response = [
        'page' => $queryParams['page'] + $queryParams['limit'],
        'posts' => $posts
    ];
    
    http_response_code(200);
    return json_encode($response);
});
```

<h4 id="accessing-request-body">Accessing <strong>request body</strong> (supported HTTP methods: <strong>POST</strong>, <strong>PUT</strong> and <strong>PATCH</strong>)</h4>

```php
$router->post('/send-message', function($request) {
    $data = $request->getBody();

    $response = [
        'author' => $data['userId'],
        'recipient' => $data['recipientId'],
        'msg' => $data['msg']
    ];

    http_response_code(200);
    return json_encode($response);
});
```

<h4 id="accessing-request-body">Accessing <strong>files</strong> (supported HTTP method: <strong>POST</strong>)</h4>

```php
$router->post('/upload-images', function($request) {
    $files = $request->getFiles();

    $response = [
        'fileName' => $files[0]['name'],
        'fileType' => $files[0]['type'],
        'fileSize' => $files[0]['size']
    ];

    http_response_code(200);
    return json_encode($response);
});
```

<h4 id="accessing-server-values">Accessing <strong>server values</strong> (supported HTTP methods: <strong>GET</strong>, <strong>POST</strong>, <strong>PUT</strong>, <strong>PATCH</strong> and <strong>DELETE</strong>)</h4>

Use <code>$request->getServerValue($name, $default = null)</code> with the original <code>$_SERVER</code> key. If the key does not exist, <code>$default</code> is returned.<br>
The values are returned unchanged, so escape them before printing them as HTML.

```php
$router->get('/client-info', function($request) {
    $response = [
        'ip' => $request->getServerValue('REMOTE_ADDR'),
        'userAgent' => $request->getServerValue('HTTP_USER_AGENT', 'unknown')
    ];

    http_response_code(200);
    return json_encode($response);
});
```

The <code>requestMethod</code>, <code>requestUri</code>, <code>requestUriSchema</code> and <code>serverProtocol</code> values are also available as properties (i.e.: <code>$request->requestMethod</code>).

<h4 id="before-hooks">Running a check <strong>before every handler</strong></h4>

Use <code>$router->before()</code> for login, permission or logging code. The hook receives the same <code>$request</code> as the handler:

```php
$router->before(function($request) {
    // Return null to continue, or a response to stop
});
```

- The hooks run in the order of registration, after the route is matched and before the request body is checked. They do not run for <code>404</code>, <code>405</code> and <code>OPTIONS</code> responses.
- If a hook returns anything other than <code>null</code> (even <code>false</code>), it is sent as the response. The remaining hooks and the handler do not run. Set the status with <code>http_response_code()</code>, otherwise it is <code>200</code>.
- If a hook throws, the response is <code>500</code> and the handler does not run.
- <code>$request->requestMethod</code> is the method (i.e.: <code>PUT</code>), <code>$request->matchedRoute</code> is the route as you registered it, without the <code>/</code> at the end (i.e.: <code>/forms/:forms</code>).
- Use <code>matchedRoute</code> in access checks, not <code>requestUriSchema</code>. The latter is made from the URL, so it is <code>/forms/:forms</code> even if the <code>/forms/new</code> route handles the request.

<strong>Example</strong> - <i>deny by default</i>: an endpoint without a rule is refused, so a forgotten rule does not leave it open.

```php
$rules = [
    'POST /login' => 'public',
    'GET /forms' => 'public',
    'PUT /forms/:forms' => 'user'
];

$router->before(function($request) use ($rules) {
    $rule = $rules["{$request->requestMethod} {$request->matchedRoute}"] ?? null;

    if($rule === 'public' || ($rule === 'user' && isset($_SESSION['userId']))) {
        return null;
    }

    http_response_code(403);
    return json_encode(['error' => ['code' => 'forbidden', 'message' => 'Forbidden']]);
});
```

<h4 id="error-format"><strong>Error format</strong></h4>

The errors sent by the framework have a JSON body in this format:

```json
{ "error": { "code": "internal_error", "message": "Internal server error" } }
```

| Status | <code>code</code> | When |
|---|---|---|
| <code>400</code> | <code>invalid_body</code> | The body of a <strong>POST</strong>, <strong>PUT</strong> or <strong>PATCH</strong> request is not a JSON object or array, or a <strong>POST</strong> form has fields but no <code>data</code> field |
| <code>403</code> | <code>origin_not_allowed</code> | The <a href="#csrf">CSRF protection</a> refused a request that was sent from another origin |
| <code>404</code> | <code>not_found</code> | No route matches the request |
| <code>405</code> | <code>method_not_allowed</code> | The route exists, but not for this HTTP method. The <code>Allow</code> header lists the registered methods, <code>OPTIONS</code>, and <code>HEAD</code> if <code>GET</code> is registered |
| <code>500</code> | <code>internal_error</code> | The handler, a hook or the code after <code>new Router(...)</code> in <strong>app.php</strong> threw an exception or a PHP <code>Error</code> |

The details of a <code>500</code> error are never sent to the client, you can find them in the PHP error log.<br>
If you set your own handler with <code>set_exception_handler()</code>, it is used for the exceptions thrown outside the handlers and the hooks.<br>
<code>json_encode()</code> returns <code>false</code> for text that is not valid UTF-8 (i.e.: <code>?a=%FF</code>), and the response is empty with status <code>200</code>. Use <code>json_encode($response, JSON_THROW_ON_ERROR)</code> to get a <code>500</code> and a log entry instead.<br>
The output of a handler is buffered until it returns, so nothing is sent from a failing handler. To stream a response, call <code>ob_end_flush()</code> at the start of the handler. After that, an exception is only logged, because the response has already started.

<h4 id="cors">Calls from <strong>another domain</strong> (CORS)</h4>

By default no CORS header is sent, so browsers only let pages from your own domain read the responses. To allow other domains, list their origins in <strong>config.php</strong>:

```php
define('CORS_ALLOWED_ORIGINS', ['https://my-frontend.com', 'http://localhost:3000']);
```

- An origin is the scheme, the host and the port (if it is not the default one), without a <code>/</code> at the end. It must match exactly, wildcards are not supported.
- The framework answers <code>OPTIONS</code> requests of known routes with <code>204</code>, no handler runs.
- The browser sends the preflight <code>OPTIONS</code> request without cookies and without the <code>Authorization</code> header. <code>before</code> hooks do not run for it. If you have an access check outside the hooks in <strong>app.php</strong>, let the <code>OPTIONS</code> requests through.

<strong>Cookies and session login from another subdomain</strong> (i.e.: the frontend is on <code>https://app.my-domain.com</code>, the backend is on <code>https://api.my-domain.com</code>):

```php
define('CORS_ALLOWED_ORIGINS', ['https://app.my-domain.com']);
define('CORS_ALLOW_CREDENTIALS', true);
```

The frontend must ask for the cookies in every call, the login included:

```js
fetch('https://api.my-domain.com/app/forms', { credentials: 'include' });
```

- List only the origins that you trust: their pages can read and change everything that the logged in user can.
- This also turns on the <a href="#csrf">CSRF protection</a>, even if <code>CSRF_PROTECTION</code> is <code>false</code>.
- If the two domains are completely different, the cookie also needs <code>SameSite=None; Secure</code> and HTTPS, and some browsers block it anyway. Use subdomains of the same domain, or one domain.

<h4 id="csrf">Protection against <strong>forged requests</strong> (CSRF)</h4>

A page of another site can send a request to your backend, and the browser may attach the cookies of the logged in user. To refuse these requests, turn on the protection in <strong>config.php</strong>. It is already on in the starter file:

```php
define('CSRF_PROTECTION', true);
```

- A <strong>POST</strong>, <strong>PUT</strong>, <strong>PATCH</strong> or <strong>DELETE</strong> request is refused with <code>403</code> if the browser sent it from another origin that is not in <code>CORS_ALLOWED_ORIGINS</code>. The hooks and the handler do not run.
- <strong>GET</strong> requests are not checked, so a <strong>GET</strong> handler must not change data.
- Only the handlers and the hooks are protected, the other code in <strong>app.php</strong> runs before the check.
- Requests without an <code>Origin</code> header are let through, because they do not come from a page in a modern browser (i.e.: <code>curl</code> or another server). This is not a login check, you still need one.
- Behind a reverse proxy, forward the original <code>Host</code> header (Apache: <code>ProxyPreserveHost On</code>), otherwise the requests of your own pages can be refused in older browsers and without HTTPS.

<strong>Example</strong> - <i>login and logout functionalities</i>:

```php
// Login via POST method:
$router->post('/login', function($request) {
    $currentTime = time();
    $currentDate = date("Y-m-d H:i:s", $currentTime);
    $expirationTime = $currentTime + (30 * 24 * 60 * 60);
    
    $response = $request->getBody();

    // Custom code here...

    // Store user ID in session
    $_SESSION['userId'] = $userId;

    // Set user ID and expiry date in cookie
    setcookie('userId', $userId, $expirationTime, '/');
    setcookie('expires', $expirationTime, $expirationTime, '/');

    // Return 200 status code (OK) and return response JSON
    http_response_code(200);
    return json_encode($response);
});
// Logout via GET method:
$router->get('/logout', function() {
    // End session and destroying user ID
    session_destroy();
    unset($_SESSION["userId"]);

    // Unset cookies
    setcookie('userId', null, -1, '/');
    setcookie('expires', null, -1, '/');

    // Redirect user to the index page
    header('Location: /');
});
```

<br>

<h2 id="tests">Running the tests</h2>

This section is for the development of the framework, in a clone of its repository. The framework itself has no dependency apart from PHP. Install the development tools once:

```
composer install
```

Then this command runs all tests:

```
composer test
```

- The unit tests (<code>tests/Unit</code>) check the URL parsing. The HTTP tests (<code>tests/Http</code>) start the built-in PHP server on a free port and send real requests to <code>tests/fixtures/app.php</code>.
- To run the tests of one issue, use its group: <code>composer test -- --group CRUD-05</code>
- The tests also run on GitHub after every push, on PHP 8.2 and 8.4.
- The <code>tests/Http/WebRootTest.php</code> file checks a copy of the project with a renamed web root.
- The <code>tests/Http/ApacheTest.php</code> file checks the <strong>.htaccess</strong> rules, because the built-in PHP server does not use them. It is skipped unless the <code>APACHE_URL</code> environment variable has the address of an Apache server (i.e.: <code>http://127.0.0.1:8080</code>). The web root of that server needs a copy of <strong>public/.htaccess</strong> and <strong>public/index.php</strong>, and an <strong>app.php</strong> that loads <code>tests/fixtures/app.php</code>. On GitHub this is set up in <code>.github/workflows/tests.yml</code>.
- The <code>tests/Http/PackageTest.php</code> file installs the package into an empty project with Composer and git, then updates it. It is skipped if you do not start the tests with <code>composer test</code>.
- The <strong>public</strong> folder and <strong>config.php</strong> of the repository are the starter files, so the repository also works as an application after <code>composer install</code>.

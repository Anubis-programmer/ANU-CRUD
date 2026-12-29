<?php

define('BASE_URI', 'app');
define('CORS_ALLOWED_ORIGINS', []);

// Set it to true if the frontend runs on another subdomain and the backend uses cookies (i.e.: session login).
// Only the origins in CORS_ALLOWED_ORIGINS can send them. It also turns on the CSRF protection below.
define('CORS_ALLOW_CREDENTIALS', false);

// Refuses the POST, PUT, PATCH and DELETE requests that a browser sends from a page of another origin,
// unless the origin is in CORS_ALLOWED_ORIGINS. GET is not protected, so a GET handler must not change data.
define('CSRF_PROTECTION', true);

?>

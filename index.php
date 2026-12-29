<?php
require_once(__DIR__.'/inc/config.php');
require_once(__DIR__.'/inc/routes.php');

$router = new AltoRouter();
$router->setBasePath(rtrim(RELATIVE_HTTP, '/'));
$router->addRoutes(ROUTES);

$match = $router->match();

if (is_array($match) && is_callable($match['target'])) {
    call_user_func_array($match['target'], $match['params']);
} else {
    require __DIR__.'/pages/404.php';
}

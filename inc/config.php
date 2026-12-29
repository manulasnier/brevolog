<?php

// L'outil n'a pas de login : il ne répond qu'au poste sur lequel il tourne
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true) || isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    http_response_code(403);
    die("Brevolog ne fonctionne qu'en local.");
}

if (!file_exists(__DIR__.'/../vendor/autoload.php')) {
    die("Merci d'installer les dépendances : composer install");
}
require_once(__DIR__.'/../vendor/autoload.php');

date_default_timezone_set('Europe/Paris');

require_once(__DIR__.'/conf.php');
require_once(__DIR__.'/tools.php');

spl_autoload_register(function ($class_name) {
    $classPath = __DIR__.'/../classes/'.$class_name.'.php';
    if (file_exists($classPath)) {
        require $classPath;
    }
});

// L'adresse de base se déduit de la requête : rien à configurer selon l'hôte ou le dossier
define('RELATIVE_HTTP', rtrim(dirname($_SERVER['SCRIPT_NAME']), '/').'/');
define('HTTP', (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === 'off' ? 'http' : 'https').'://'.$_SERVER['HTTP_HOST'].RELATIVE_HTTP);

define('COMPTES', Brevo::lireComptes(__DIR__.'/../.env.local'));

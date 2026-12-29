<?php

define('ROUTES', array(
    array('GET', '/', function() { require __DIR__.'/../pages/home.php'; }, 'home'),
    array('GET', '/contenu/', function() { require __DIR__.'/../pages/contenu.php'; }, 'contenu'),
));

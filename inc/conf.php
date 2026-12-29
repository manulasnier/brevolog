<?php

define('NOM_SOLUTION', 'Brevolog');

define('BREVO_API', 'https://api.brevo.com/v3');

// Brevo limite le journal à 5 appels par minute : les réponses sont gardées en cache
define('CACHE_DIR', __DIR__.'/../.cache');
define('CACHE_DUREE', 300); // secondes

define('QUOTA_JOUR', 300);   // emails par jour du plan gratuit de Brevo
define('PERIODE_DEFAUT', 7);  // jours affichés à l'ouverture
define('PERIODE_MAX', 90);    // limite de l'API Brevo
define('EMAILS_PAR_PAGE', 50);

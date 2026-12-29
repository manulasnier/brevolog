<?php

/**
 * Échappe une chaîne pour l'afficher dans du HTML.
 */
function e($str) : string
{
    return htmlspecialchars((string) $str, ENT_QUOTES, 'UTF-8');
}

/**
 * Retourne l'URL d'un fichier compilé, avec son nom hashé s'il en a un.
 */
function asset(string $file) : string
{
    static $manifest = null;

    if ($manifest === null) {
        $chemin = __DIR__.'/../dist/manifest.json';
        $manifest = is_readable($chemin) ? (json_decode(file_get_contents($chemin), true) ?: []) : [];
    }

    return HTTP.'dist/'.($manifest[$file] ?? $file);
}

/**
 * Retourne la date passée si elle est au format AAAA-MM-JJ, sinon null.
 */
function dateValide(mixed $date) : ?DateTimeImmutable
{
    if (!is_string($date)) return null;

    $objet = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

    return ($objet && $objet->format('Y-m-d') === $date) ? $objet : null;
}

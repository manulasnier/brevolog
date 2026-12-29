<?php
/**
 * Contenu HTML d'un email, affiché dans l'iframe du détail.
 * Le HTML vient de l'extérieur : aucun script ni formulaire, et les images distantes ne sont
 * chargées que sur demande, car elles peuvent contenir le pixel de suivi des ouvertures.
 */
$images = isset($_GET['images']);

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header("Content-Security-Policy: sandbox; default-src 'none'; style-src 'unsafe-inline'; img-src data:".($images ? ' https: http:' : '')."; frame-ancestors 'self'");

$compte = COMPTES[(int) ($_GET['compte'] ?? 0)] ?? null;
$message_id = is_string($_GET['message_id'] ?? null) ? $_GET['message_id'] : '';
$email = is_string($_GET['email'] ?? null) ? $_GET['email'] : '';

$info = "Brevo n'a pas conservé le contenu de cet email.";
$contenu = null;

if ($compte && $message_id !== '') {
    try {
        $contenu = (new Brevo($compte['cle']))->getContenu($message_id, $email);
    } catch (RuntimeException $ex) {
        $info = $ex->getMessage();
    }
}

echo $contenu ?? '<!DOCTYPE html><html lang="fr"><head><title>Contenu</title></head><body style="font-family:sans-serif;color:#6b7280"><p>'.e($info).'</p></body></html>';

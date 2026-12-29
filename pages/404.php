<?php http_response_code(404); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php include(__DIR__.'/../inc/headlinks.php'); ?>
    <title>Erreur 404 - <?= NOM_SOLUTION ?></title>
</head>
<body class="er404">
    <main id="main" class="main-content">
        <h1 class="h1">Erreur 404</h1>
        <p>La page demandée n'existe pas.</p>
        <a class="btn btn-color" href="<?= HTTP ?>">Retour à l'accueil</a>
    </main>
</body>
</html>

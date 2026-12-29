<?php
$id_compte = (int) ($_GET['compte'] ?? 0);
if (!isset(COMPTES[$id_compte])) $id_compte = array_key_first(COMPTES) ?? 0;

$filtre = is_string($_GET['statut'] ?? null) && isset(Journal::FILTRES[$_GET['statut']]) ? $_GET['statut'] : 'tous';
$recherche = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';

// Période : bornée à aujourd'hui et à la durée maximale acceptée par Brevo
$aujourdhui = new DateTimeImmutable('today');
$fin = min(dateValide($_GET['au'] ?? null) ?? $aujourdhui, $aujourdhui);
$debut = min(dateValide($_GET['du'] ?? null) ?? $fin->modify('-'.(PERIODE_DEFAUT - 1).' days'), $fin);
$debut = max($debut, $fin->modify('-'.(PERIODE_MAX - 1).' days'));
$du = $debut->format('Y-m-d');
$au = $fin->format('Y-m-d');

// Lien vers cette page en gardant les filtres en cours
$lien = fn(array $params = []) => HTTP.'?'.http_build_query(array_filter(
    array_merge(['compte' => $id_compte, 'du' => $du, 'au' => $au, 'statut' => $filtre, 'q' => $recherche], $params),
    fn($valeur) => $valeur !== ''
));

$emails = [];
$compteurs = [];
$erreur = '';
$tronque = false;
$envois = null;

if (!empty(COMPTES)) {
    $brevo = new Brevo(COMPTES[$id_compte]['cle']);

    // Une adresse complète est cherchée par Brevo lui-même, donc sans limite de volume
    $destinataire = filter_var($recherche, FILTER_VALIDATE_EMAIL) ? $recherche : '';

    try {
        $resultat = $brevo->getEvenements($du, $au, $destinataire, isset($_GET['actualiser']));

        $envois = $brevo->getEnvoisJour(isset($_GET['actualiser']));

        if (isset($_GET['actualiser'])) {
            header('Location: '.$lien());
            exit;
        }

        $tronque = $resultat['tronque'];
        $emails = Journal::rechercher(Journal::grouper($resultat['evenements']), $recherche);
    } catch (RuntimeException $ex) {
        $erreur = $ex->getMessage();
    }

    foreach (array_keys(Journal::FILTRES) as $_filtre) {
        $compteurs[$_filtre] = count(Journal::filtrer($emails, $_filtre));
    }
    $emails = Journal::filtrer($emails, $filtre);
}

$nb_pages = max(1, (int) ceil(count($emails) / EMAILS_PAR_PAGE));
$num_page = min(max(1, (int) ($_GET['page'] ?? 1)), $nb_pages);
$emails = array_slice($emails, ($num_page - 1) * EMAILS_PAR_PAGE, EMAILS_PAR_PAGE);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php include(__DIR__.'/../inc/headlinks.php'); ?>
    <title><?= NOM_SOLUTION ?></title>
</head>
<body class="page home">
    <?php include(__DIR__.'/../inc/header.php'); ?>
    <main id="main" class="main-content">
        <div class="content">
            <h1 class="sr-only">Emails envoyés</h1>

            <?php if (empty(COMPTES)) : ?>
                <div class="cols vertical">
                    <p class="legend tac">Aucun compte configuré. Ajoutez une ligne par compte dans le fichier .env.local :<br><code>BREVO_COMPTE_1=Nom du compte|clé API</code></p>
                </div>
            <?php else : ?>
                <div class="head-page cols fluid">
                    <nav class="tickets-tabs cols" aria-label="Comptes">
                        <?php foreach (COMPTES as $_id => $_compte) : ?>
                            <a href="<?= e($lien(['compte' => $_id])) ?>" class="btn <?= $_id === $id_compte ? 'btn-color2' : 'btn-grey hover-txt' ?>"<?= $_id === $id_compte ? ' aria-current="page"' : '' ?>><?= e($_compte['nom']) ?></a>
                        <?php endforeach; ?>
                    </nav>

                    <form class="periode cols" method="get" action="<?= HTTP ?>">
                        <label for="du">Du</label>
                        <input type="date" name="du" id="du" value="<?= $du ?>" max="<?= $aujourdhui->format('Y-m-d') ?>">
                        <label for="au">au</label>
                        <input type="date" name="au" id="au" value="<?= $au ?>" max="<?= $aujourdhui->format('Y-m-d') ?>">
                        <input type="hidden" name="compte" value="<?= $id_compte ?>">
                        <input type="hidden" name="statut" value="<?= $filtre ?>">
                        <input type="hidden" name="q" value="<?= e($recherche) ?>">
                        <button class="btn btn-color2 invert">Afficher</button>
                    </form>
                </div>

                <?php if ($erreur !== '') : ?>
                    <div class="msg-info error" role="alert"><p><?= e($erreur) ?></p></div>
                <?php else : ?>
                    <?php if ($tronque) : ?>
                        <div class="msg-info warning"><p>La période contient trop d'événements : seuls les plus récents sont affichés. Réduisez la période ou cherchez une adresse email complète.</p></div>
                    <?php endif; ?>

                    <div class="head-page cols fluid">
                        <nav class="tickets-tabs cols" aria-label="Statuts">
                            <?php foreach (Journal::FILTRES as $_cle => $_libelle) : ?>
                                <a href="<?= e($lien(['statut' => $_cle])) ?>" class="btn btn-sml <?= $_cle === $filtre ? 'btn-color2 invert' : 'btn-grey hover-txt' ?>"<?= $_cle === $filtre ? ' aria-current="page"' : '' ?>><?= $_libelle ?> (<?= $compteurs[$_cle] ?>)</a>
                            <?php endforeach; ?>
                        </nav>
                        <div class="cols fluid">
                            <?php if ($envois !== null) : ?>
                                <?php $taux = min(100, $envois / QUOTA_JOUR * 100); ?>
                                <div class="jauge<?= $taux >= 100 ? ' alert' : ($taux >= 80 ? ' warning' : '') ?>">
                                    <span class="legend"><strong><?= $envois ?></strong> / <?= QUOTA_JOUR ?> envois aujourd'hui</span>
                                    <div class="jauge-barre" role="meter" aria-label="Quota d'envoi du jour" aria-valuemin="0" aria-valuemax="<?= QUOTA_JOUR ?>" aria-valuenow="<?= min($envois, QUOTA_JOUR) ?>">
                                        <span style="width: <?= round($taux, 1) ?>%"></span>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <p class="legend">Données de <?= date('H:i', $brevo->date_donnees) ?></p>
                        </div>
                    </div>

                    <?php if (empty($emails)) : ?>
                        <p class="legend tac">Aucun email sur cette période avec ces critères.</p>
                    <?php else : ?>
                        <div class="table journal">
                            <ul class="table-head">
                                <li class="table-cell">Statut</li>
                                <li class="table-cell">Sujet</li>
                                <li class="table-cell">Destinataire</li>
                                <li class="table-cell">Date</li>
                                <li class="table-cell action"></li>
                            </ul>
                            <ul class="table-body">
                                <?php foreach ($emails as $_email) : ?>
                                    <li class="table-row">
                                        <div class="table-cell">
                                            <span class="flag <?= $_email->statut->classe ?> invert"><?= e($_email->statut->libelle) ?></span>
                                        </div>
                                        <div class="table-cell cell-titre">
                                            <strong class="h3"><?= e($_email->sujet ?: 'Sujet non communiqué') ?></strong>
                                            <?php if ($_email->expediteur !== '') : ?>
                                                <br><em class="smltxt"><?= e($_email->expediteur) ?></em>
                                            <?php endif; ?>
                                        </div>
                                        <div class="table-cell" data-label="Destinataire">
                                            <span class="grey"><?= e($_email->destinataire) ?></span>
                                            <?php if ($_email->statut->classe === 'alert' && $_email->statut->detail !== '') : ?>
                                                <br><em class="smltxt motif"><?= e($_email->statut->detail) ?></em>
                                            <?php endif; ?>
                                        </div>
                                        <div class="table-cell" data-label="Date"><?= $_email->date->format('d/m/Y H:i') ?></div>
                                        <div class="table-cell action">
                                            <button type="button" class="btn btn-more js-detail" data-tooltip="Voir l'email" aria-label="Voir l'email"
                                                data-contenu="<?= e(HTTP.'contenu/?'.http_build_query(['compte' => $id_compte, 'message_id' => $_email->message_id, 'email' => $_email->destinataire])) ?>"><i class="icon-eye" aria-hidden="true"></i></button>
                                            <template>
                                                <p class="mb20"><strong><?= e($_email->sujet ?: 'Sujet non communiqué') ?></strong><br><span class="greytxt">À <?= e($_email->destinataire) ?><?= $_email->expediteur !== '' ? ', de '.e($_email->expediteur) : '' ?></span></p>
                                                <ul class="suivi mb20">
                                                    <?php foreach ($_email->evenements as $_ev) : ?>
                                                        <li>
                                                            <span class="greytxt"><?= $_ev->date->format('d/m/Y H:i:s') ?></span>
                                                            <span class="flag <?= $_ev->classe ?> invert"><?= e($_ev->libelle) ?></span>
                                                            <?php if ($_ev->detail !== '') : ?><span class="suivi-detail smltxt"><?= e($_ev->detail) ?></span><?php endif; ?>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            </template>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>

                        <?php if ($nb_pages > 1) : ?>
                            <nav aria-label="Pagination">
                                <ul class="pagination">
                                    <?php foreach (range(1, $nb_pages) as $_num) : ?>
                                        <?php // Première, dernière et pages voisines ?>
                                        <?php if ($_num !== 1 && $_num !== $nb_pages && abs($_num - $num_page) > 2) continue; ?>
                                        <li<?= $_num === $num_page ? ' class="active"' : '' ?>><a href="<?= e($lien(['page' => $_num])) ?>"<?= $_num === $num_page ? ' aria-current="page"' : '' ?>><?= $_num ?></a></li>
                                    <?php endforeach; ?>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>
        </div><!-- .content -->
    </main>

    <div id="detail" class="popup popup-wide" aria-labelledby="detail-titre">
        <h2 class="popup-heading" id="detail-titre"><span>Détail de l'email</span></h2>
        <div class="popup-content">
            <div class="js-detail-infos"></div>
            <div class="cols mb20">
                <h3 class="h3">Contenu</h3>
                <button type="button" class="btn btn-sml btn-color2 invert js-images">Afficher les images</button>
            </div>
            <iframe class="apercu" title="Contenu de l'email" sandbox=""></iframe>
        </div>
        <button type="button" class="close-popup" aria-label="Fermer"><i class="icon-close" aria-hidden="true"></i></button>
    </div>

    <?php include(__DIR__.'/../inc/footer.php'); ?>
    <?php include(__DIR__.'/../inc/footlinks.php'); ?>
</body>
</html>

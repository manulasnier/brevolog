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
    <div class="page-cols">
        <main id="main" class="main-content">
            <div class="content">
                <h1 class="sr-only">Emails envoyés</h1>

                <?php if (empty(COMPTES)) : ?>
                    <div class="cols vertical">
                        <p class="legend tac">Aucun compte configuré. Ajoutez une ligne par compte dans le fichier .env.local :<br><code>BREVO_COMPTE_1=Nom du compte|clé API</code></p>
                    </div>
                <?php else : ?>
                    <div class="head-page cols fluid">
                        <?php if ($erreur === '') : ?>
                            <nav class="tickets-tabs cols" aria-label="Statuts">
                                <?php foreach (Journal::FILTRES as $_cle => $_libelle) : ?>
                                    <a href="<?= e($lien(['statut' => $_cle])) ?>" class="btn btn-sml <?= $_cle === $filtre ? 'btn-color2 invert' : 'btn-grey hover-txt' ?>"<?= $_cle === $filtre ? ' aria-current="page"' : '' ?>><?= $_libelle ?> (<?= $compteurs[$_cle] ?>)</a>
                                <?php endforeach; ?>
                            </nav>
                        <?php endif; ?>

                        <form class="periode cols" method="get" action="<?= HTTP ?>" role="search">
                            <div class="recherche js-searchbar">
                                <i class="icon-search" aria-hidden="true"></i>
                                <input type="search" name="q" value="<?= e($recherche) ?>" placeholder="Sujet, destinataire..." aria-label="Rechercher un email">
                            </div>
                            <label for="du">Du</label>
                            <input type="date" name="du" id="du" value="<?= $du ?>" max="<?= $aujourdhui->format('Y-m-d') ?>">
                            <label for="au">au</label>
                            <input type="date" name="au" id="au" value="<?= $au ?>" max="<?= $aujourdhui->format('Y-m-d') ?>">
                            <input type="hidden" name="compte" value="<?= $id_compte ?>">
                            <input type="hidden" name="statut" value="<?= $filtre ?>">
                            <button class="btn btn-color2 invert">Afficher</button>
                        </form>
                    </div>

                    <?php if ($erreur !== '') : ?>
                        <div class="msg-info error" role="alert"><p><?= e($erreur) ?></p></div>
                    <?php else : ?>
                        <?php if ($tronque) : ?>
                            <div class="msg-info warning"><p>La période contient trop d'événements : seuls les plus récents sont affichés. Réduisez la période ou cherchez une adresse email complète.</p></div>
                        <?php endif; ?>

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
                                        <?php
                                        $_nb = count($_email->destinataires);
                                        $_adresse = $_email->destinataires[0]->adresse;
                                        ?>
                                        <li class="table-row js-ligne">
                                            <div class="table-cell">
                                                <span class="flag <?= $_email->statut->classe ?> invert"><?= e($_email->statut->libelle) ?><?= $_nb > 1 && $_email->nb_echecs > 0 ? ' ('.$_email->nb_echecs.'/'.$_nb.')' : '' ?></span>
                                            </div>
                                            <div class="table-cell cell-titre">
                                                <strong class="h3"><?= e($_email->sujet ?: 'Sujet non communiqué') ?></strong>
                                                <?php if ($_email->expediteur !== '') : ?>
                                                    <br><em class="smltxt"><?= e($_email->expediteur) ?></em>
                                                <?php endif; ?>
                                            </div>
                                            <div class="table-cell" data-label="Destinataire">
                                                <span class="grey"><?= e($_adresse) ?></span>
                                                <?php if ($_nb > 1) : ?>
                                                    <br><em class="smltxt">et <?= $_nb - 1 ?> autre<?= $_nb > 2 ? 's' : '' ?></em>
                                                <?php endif; ?>
                                                <?php if ($_email->statut->classe === 'alert' && $_email->statut->detail !== '') : ?>
                                                    <br><em class="smltxt motif"><?= e($_email->statut->detail) ?></em>
                                                <?php endif; ?>
                                            </div>
                                            <div class="table-cell" data-label="Date"><?= $_email->date->format('d/m/Y H:i') ?></div>
                                            <div class="table-cell action">
                                                <button type="button" class="btn btn-more js-detail" aria-label="Voir l'email" aria-expanded="false" aria-controls="detail"
                                                    data-contenu="<?= e(HTTP.'contenu/?'.http_build_query(['compte' => $id_compte, 'message_id' => $_email->message_id, 'email' => $_adresse])) ?>"><i class="icon-eye" aria-hidden="true"></i></button>
                                                <template>
                                                    <p class="mb20"><strong><?= e($_email->sujet ?: 'Sujet non communiqué') ?></strong><br><span class="greytxt">À <?= $_nb > 1 ? $_nb.' destinataires' : e($_adresse) ?><?= $_email->expediteur !== '' ? ', de '.e($_email->expediteur) : '' ?></span></p>
                                                    <?php foreach ($_email->destinataires as $_dest) : ?>
                                                        <?php if ($_nb > 1) : ?>
                                                            <details class="suivi-dest"<?= $_dest->statut->classe === 'alert' ? ' open' : '' ?>>
                                                                <summary><?= e($_dest->adresse) ?> <span class="flag <?= $_dest->statut->classe ?> invert"><?= e($_dest->statut->libelle) ?></span></summary>
                                                        <?php endif; ?>
                                                        <ul class="suivi mb20">
                                                            <?php foreach ($_dest->evenements as $_ev) : ?>
                                                                <li>
                                                                    <span class="greytxt"><?= $_ev->date->format('d/m/Y H:i:s') ?></span>
                                                                    <span class="flag <?= $_ev->classe ?> invert"><?= e($_ev->libelle) ?></span>
                                                                    <?php if ($_ev->detail !== '') : ?><span class="suivi-detail smltxt"><?= e($_ev->detail) ?></span><?php endif; ?>
                                                                </li>
                                                            <?php endforeach; ?>
                                                        </ul>
                                                        <?php if ($_nb > 1) : ?>
                                                            </details>
                                                        <?php endif; ?>
                                                    <?php endforeach; ?>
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

        <?php if (count(COMPTES) > 1) : ?>
            <nav class="comptes" aria-label="Comptes">
                <?php foreach (COMPTES as $_id => $_compte) : ?>
                    <a href="<?= e($lien(['compte' => $_id])) ?>" class="btn <?= $_id === $id_compte ? 'btn-color2' : 'btn-grey hover-txt' ?>"<?= $_id === $id_compte ? ' aria-current="page"' : '' ?>><?= e($_compte['nom']) ?></a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
    </div>

    <aside id="detail" class="detail" aria-labelledby="detail-titre" tabindex="-1">
        <div class="detail-head">
            <h2 class="h2" id="detail-titre">Détail de l'email</h2>
            <button type="button" class="js-detail-fermer" aria-label="Fermer"><i class="icon-close" aria-hidden="true"></i></button>
        </div>
        <div class="detail-content">
            <div class="js-detail-infos"></div>
            <h3 class="h3 mb20">Contenu</h3>
            <iframe class="apercu" title="Contenu de l'email" sandbox=""></iframe>
        </div>
    </aside>

    <?php include(__DIR__.'/../inc/footer.php'); ?>
    <?php include(__DIR__.'/../inc/footlinks.php'); ?>
</body>
</html>

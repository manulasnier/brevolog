<a href="#main" class="sr-only">Accéder au contenu</a>
<header class="main-header">
    <a class="header-logo" href="<?= HTTP ?>" title="Accueil">
        <span class="brand">
            <img src="<?= asset('logo-ml.svg') ?>" alt="">
            <span class="brand-txt"><?= NOM_SOLUTION ?></span>
        </span>
    </a>

    <?php if (!empty(COMPTES)) : ?>
        <form class="header-search js-searchbar" method="get" action="<?= HTTP ?>" role="search">
            <i class="icon-search" aria-hidden="true"></i>
            <input type="search" name="q" value="<?= e($recherche) ?>" placeholder="Sujet, destinataire..." aria-label="Rechercher un email">
            <?php foreach (['compte' => $id_compte, 'du' => $du, 'au' => $au, 'statut' => $filtre] as $_nom => $_valeur) : ?>
                <input type="hidden" name="<?= $_nom ?>" value="<?= e($_valeur) ?>">
            <?php endforeach; ?>
        </form>

        <div class="header-nav cols">
            <a class="btn btn-color" href="<?= e($lien(['actualiser' => 1])) ?>">
                <i class="icon-rotate" aria-hidden="true"></i><span class="hide-tablet">Actualiser</span>
            </a>
        </div>
    <?php endif; ?>
</header>

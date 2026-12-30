<a href="#main" class="sr-only">Accéder au contenu</a>
<header class="main-header">
    <a class="header-logo" href="<?= HTTP ?>" title="Accueil">
        <span class="brand">
            <img src="<?= asset('logo-ml.svg') ?>" alt="">
            <span class="brand-txt"><?= NOM_SOLUTION ?></span>
        </span>
    </a>

    <?php if (!empty(COMPTES)) : ?>
        <div class="header-infos">
            <p class="header-compte"><?= e(COMPTES[$id_compte]['nom']) ?></p>

            <div class="header-quota">
                <?php if ($envois !== null) : ?>
                    <?php $taux = min(100, $envois / QUOTA_JOUR * 100); ?>
                    <div class="jauge<?= $taux >= 100 ? ' alert' : ($taux >= 80 ? ' warning' : '') ?>" title="Envois du jour">
                        <span class="legend"><strong><?= $envois ?></strong> / <?= QUOTA_JOUR ?></span>
                        <div class="jauge-barre" role="meter" aria-label="Quota d'envoi du jour" aria-valuemin="0" aria-valuemax="<?= QUOTA_JOUR ?>" aria-valuenow="<?= min($envois, QUOTA_JOUR) ?>">
                            <span style="width: <?= round($taux, 1) ?>%"></span>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if ($erreur === '') : ?>
                    <p class="header-heure">Mise à jour à <?= date('H:i', $brevo->date_donnees) ?></p>
                <?php endif; ?>
            </div>

            <a class="btn btn-color header-actualiser" href="<?= e($lien(['actualiser' => 1])) ?>" title="Actualiser" aria-label="Actualiser">
                <i class="icon-rotate" aria-hidden="true"></i>
            </a>
        </div>
    <?php endif; ?>
</header>

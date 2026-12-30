<?php

/**
 * Transforme les événements Brevo en liste d'emails : une ligne par envoi, avec le suivi de chaque destinataire.
 */
class Journal
{
    /**
     * Événements connus : libellé, classe d'état et poids.
     * L'événement le plus lourd donne le statut de l'email.
     */
    private const EVENEMENTS = [
        'requests'      => ['Envoyé', 'warning', 1],
        'deferred'      => ['Différé', 'warning', 2],
        'softBounces'   => ['Rejet temporaire', 'alert', 3],
        'delivered'     => ['Délivré', 'success', 4],
        'loadedByProxy' => ['Chargé par proxy', 'success', 5],
        'opened'        => ['Ouvert', 'success', 6],
        'clicks'        => ['Cliqué', 'success', 7],
        'unsubscribed'  => ['Désinscrit', 'success', 8],
        'hardBounces'   => ['Rejeté', 'alert', 9],
        'invalid'       => ['Adresse invalide', 'alert', 9],
        'blocked'       => ['Bloqué', 'alert', 9],
        'error'         => ['Erreur', 'alert', 9],
        'spam'          => ['Signalé spam', 'alert', 10],
    ];

    /** Variantes de nommage ramenées aux clés ci-dessus */
    private const ALIAS = [
        'request' => 'requests', 'sent' => 'requests', 'click' => 'clicks', 'clicked' => 'clicks', 'open' => 'opened',
        'softBounce' => 'softBounces', 'hardBounce' => 'hardBounces', 'bounces' => 'hardBounces',
    ];

    public const FILTRES = [
        'tous'  => 'Tous',
        'echec' => 'En échec',
    ];

    /**
     * @return array<int, object> envois, du plus récent au plus ancien
     */
    public static function grouper(array $evenements) : array
    {
        $emails = [];

        foreach ($evenements as $ev) {
            $adresse = $ev['email'] ?? '';
            $cle_adresse = mb_strtolower($adresse);
            $message_id = $ev['messageId'] ?? '';
            // Sans identifiant de message, rien ne permet de rapprocher deux destinataires
            $cle = $message_id !== '' ? $message_id : '|'.$cle_adresse;
            $nom = self::ALIAS[$ev['event'] ?? ''] ?? ($ev['event'] ?? '');
            [$libelle, $classe, $poids] = self::EVENEMENTS[$nom] ?? [$nom, 'warning', 0];

            $emails[$cle] ??= (object) [
                'message_id' => $message_id,
                'sujet' => '',
                'expediteur' => '',
                'destinataires' => [],
            ];

            $email = $emails[$cle];
            if ($email->sujet === '') $email->sujet = $ev['subject'] ?? '';
            if ($email->expediteur === '') $email->expediteur = $ev['from'] ?? '';

            $email->destinataires[$cle_adresse] ??= (object) ['adresse' => $adresse, 'evenements' => []];
            $email->destinataires[$cle_adresse]->evenements[] = (object) [
                'date' => (new DateTimeImmutable($ev['date'] ?? 'now'))->setTimezone(new DateTimeZone(date_default_timezone_get())),
                'libelle' => $libelle,
                'classe' => $classe,
                'poids' => $poids,
                'detail' => $ev['reason'] ?? $ev['link'] ?? '',
            ];
        }

        foreach ($emails as $email) {
            foreach ($email->destinataires as $dest) {
                // À la même seconde, l'ordre logique (envoyé, délivré, ouvert) départage
                usort($dest->evenements, fn($a, $b) => [$a->date, $a->poids] <=> [$b->date, $b->poids]);

                $dest->statut = array_reduce($dest->evenements, fn($max, $ev) => (!$max || $ev->poids >= $max->poids) ? $ev : $max);
            }

            // Les échecs d'abord, puis par adresse
            usort($email->destinataires, fn($a, $b) =>
                [$a->statut->classe !== 'alert', $a->adresse] <=> [$b->statut->classe !== 'alert', $b->adresse]
            );

            $email->date = min(array_map(fn($dest) => $dest->evenements[0]->date, $email->destinataires));
            $email->nb_echecs = count(array_filter($email->destinataires, fn($dest) => $dest->statut->classe === 'alert'));

            // Statut de l'envoi : un échec s'il y en a un, sinon le destinataire le moins avancé
            $email->statut = $email->nb_echecs > 0
                ? $email->destinataires[0]->statut
                : array_reduce($email->destinataires, fn($min, $dest) => (!$min || $dest->statut->poids < $min->poids) ? $dest->statut : $min);
        }

        usort($emails, fn($a, $b) => $b->date <=> $a->date);

        return $emails;
    }

    /**
     * Garde les emails dont le sujet, un destinataire ou l'expéditeur contient le texte.
     */
    public static function rechercher(array $emails, string $texte) : array
    {
        if ($texte === '') return $emails;

        return array_values(array_filter($emails, fn($email) =>
            mb_stripos($email->sujet.' '.implode(' ', array_column($email->destinataires, 'adresse')).' '.$email->expediteur, $texte) !== false
        ));
    }

    /**
     * Garde les emails correspondant à une clé de FILTRES.
     */
    public static function filtrer(array $emails, string $filtre) : array
    {
        return array_values(array_filter($emails, fn($email) => match ($filtre) {
            'echec' => $email->statut->classe === 'alert',
            default => true,
        }));
    }
}

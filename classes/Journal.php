<?php

/**
 * Transforme les événements Brevo en liste d'emails : une ligne par message et par destinataire.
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
        'tous'    => 'Tous',
        'delivre' => 'Délivrés',
        'ouvert'  => 'Ouverts',
        'attente' => 'En attente',
        'echec'   => 'En échec',
    ];

    /**
     * @return array<int, object> emails, du plus récent au plus ancien
     */
    public static function grouper(array $evenements) : array
    {
        $emails = [];

        foreach ($evenements as $ev) {
            $destinataire = $ev['email'] ?? '';
            $cle = ($ev['messageId'] ?? '').'|'.mb_strtolower($destinataire);
            $nom = self::ALIAS[$ev['event'] ?? ''] ?? ($ev['event'] ?? '');
            [$libelle, $classe, $poids] = self::EVENEMENTS[$nom] ?? [$nom, 'warning', 0];

            $emails[$cle] ??= (object) [
                'message_id' => $ev['messageId'] ?? '',
                'destinataire' => $destinataire,
                'sujet' => '',
                'expediteur' => '',
                'evenements' => [],
            ];

            $email = $emails[$cle];
            if ($email->sujet === '') $email->sujet = $ev['subject'] ?? '';
            if ($email->expediteur === '') $email->expediteur = $ev['from'] ?? '';

            $email->evenements[] = (object) [
                'date' => (new DateTimeImmutable($ev['date'] ?? 'now'))->setTimezone(new DateTimeZone(date_default_timezone_get())),
                'libelle' => $libelle,
                'classe' => $classe,
                'poids' => $poids,
                'detail' => $ev['reason'] ?? $ev['link'] ?? '',
            ];
        }

        foreach ($emails as $email) {
            // À la même seconde, l'ordre logique (envoyé, délivré, ouvert) départage
            usort($email->evenements, fn($a, $b) => [$a->date, $a->poids] <=> [$b->date, $b->poids]);

            $email->date = $email->evenements[0]->date;
            $email->statut = array_reduce($email->evenements, fn($max, $ev) => (!$max || $ev->poids >= $max->poids) ? $ev : $max);
        }

        usort($emails, fn($a, $b) => $b->date <=> $a->date);

        return $emails;
    }

    /**
     * Garde les emails dont le sujet, le destinataire ou l'expéditeur contient le texte.
     */
    public static function rechercher(array $emails, string $texte) : array
    {
        if ($texte === '') return $emails;

        return array_values(array_filter($emails, fn($email) =>
            mb_stripos($email->sujet.' '.$email->destinataire.' '.$email->expediteur, $texte) !== false
        ));
    }

    /**
     * Garde les emails correspondant à une clé de FILTRES.
     */
    public static function filtrer(array $emails, string $filtre) : array
    {
        return array_values(array_filter($emails, fn($email) => match ($filtre) {
            'delivre' => $email->statut->classe === 'success',
            'ouvert' => $email->statut->classe === 'success' && $email->statut->poids >= self::EVENEMENTS['opened'][2],
            'attente' => $email->statut->classe === 'warning',
            'echec' => $email->statut->classe === 'alert',
            default => true,
        }));
    }
}

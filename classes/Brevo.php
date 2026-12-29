<?php

/**
 * Accès en lecture à l'API Brevo pour un compte.
 * Les erreurs remontent en RuntimeException, avec un message affichable.
 */
class Brevo
{
    private const LIMITE = 2500; // événements par appel
    private const APPELS_MAX = 3; // sur les 5 autorisés par minute

    /** Heure des données retournées par le dernier appel (timestamp) */
    public int $date_donnees = 0;

    public function __construct(private string $cle)
    {
    }

    /**
     * Lit les comptes déclarés dans .env.local : BREVO_COMPTE_1=Nom|clé
     *
     * @return array<int, array{nom: string, cle: string}> comptes indexés par leur numéro
     */
    public static function lireComptes(string $fichier) : array
    {
        $comptes = [];
        $lignes = is_readable($fichier) ? file($fichier, FILE_IGNORE_NEW_LINES) : [];

        foreach ($lignes as $ligne) {
            if (!preg_match('/^\s*BREVO_COMPTE_(\d+)\s*=\s*(.+)\|([^|]+)$/', $ligne, $m)) continue;

            $comptes[(int) $m[1]] = ['nom' => trim($m[2]), 'cle' => trim($m[3])];
        }

        ksort($comptes);

        return $comptes;
    }

    /**
     * Événements d'envoi d'une période, du plus récent au plus ancien.
     *
     * @param string $email limite la recherche à un destinataire
     * @param bool $actualiser ignore le cache
     * @return array{evenements: array, tronque: bool}
     */
    public function getEvenements(string $debut, string $fin, string $email = '', bool $actualiser = false) : array
    {
        $params = ['startDate' => $debut, 'endDate' => $fin, 'limit' => self::LIMITE, 'sort' => 'desc'];
        if ($email !== '') $params['email'] = $email;

        $fichier = CACHE_DIR.'/'.hash('sha256', $this->cle.json_encode($params)).'.json';

        if (!$actualiser && ($cache = $this->lireCache($fichier))) {
            $this->date_donnees = filemtime($fichier);
            return $cache;
        }

        $evenements = [];
        for ($appel = 0; $appel < self::APPELS_MAX; $appel++) {
            if ($appel > 0) usleep(600000); // 2 appels par seconde au maximum

            $page = $this->appeler('/smtp/statistics/events', $params + ['offset' => $appel * self::LIMITE])['events'] ?? [];
            array_push($evenements, ...$page);

            if (count($page) < self::LIMITE) break;
        }

        $resultat = ['evenements' => $evenements, 'tronque' => $appel === self::APPELS_MAX];
        $this->ecrireCache($fichier, $resultat);
        $this->date_donnees = time();

        return $resultat;
    }

    /**
     * Nombre d'emails envoyés aujourd'hui, ou null si Brevo ne répond pas.
     * Compté à partir des statistiques : le quota restant n'est donné que par /account,
     * qu'une clé API aux droits restreints ne peut pas lire.
     */
    public function getEnvoisJour(bool $actualiser = false) : ?int
    {
        $jour = date('Y-m-d');
        $fichier = CACHE_DIR.'/'.hash('sha256', $this->cle.'quota'.$jour).'.json';

        $stats = $actualiser ? null : $this->lireCache($fichier);

        if ($stats === null) {
            try {
                $stats = $this->appeler('/smtp/statistics/aggregatedReport', ['startDate' => $jour, 'endDate' => $jour]);
            } catch (RuntimeException) {
                return null; // la jauge est secondaire : elle ne doit pas bloquer le journal
            }
            $this->ecrireCache($fichier, $stats);
        }

        return (int) ($stats['requests'] ?? 0);
    }

    /**
     * Contenu HTML d'un email envoyé, ou null si Brevo ne l'a pas conservé.
     */
    public function getContenu(string $message_id, string $email) : ?string
    {
        $liste = $this->appeler('/smtp/emails', ['messageId' => $message_id])['transactionalEmails'] ?? [];

        // Un même message peut avoir plusieurs destinataires
        foreach ($liste as $mail) {
            if (strcasecmp($mail['email'] ?? '', $email) !== 0 || empty($mail['uuid'])) continue;

            $body = $this->appeler('/smtp/emails/'.rawurlencode($mail['uuid']))['body'] ?? '';

            return $body !== '' ? $body : null;
        }

        return null;
    }

    /**
     * Appel GET. Une ressource absente (404) retourne un tableau vide.
     */
    private function appeler(string $chemin, array $params = []) : array
    {
        $ch = curl_init(BREVO_API.$chemin.($params ? '?'.http_build_query($params) : ''));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => ['accept: application/json', 'api-key: '.$this->cle],
        ]);
        $reponse = curl_exec($ch);

        if ($reponse === false) {
            throw new RuntimeException('Brevo est injoignable : '.curl_error($ch));
        }

        $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $donnees = json_decode($reponse, true);

        if ($code === 404) return [];

        if ($code === 429) {
            throw new RuntimeException("Brevo limite le nombre d'appels par minute. Réessayez dans une minute.");
        }

        if ($code === 401) {
            throw new RuntimeException('Brevo refuse la connexion. Vérifiez la clé API et les adresses IP autorisées du compte. '.($donnees['message'] ?? ''));
        }

        if ($code < 200 || $code >= 300) {
            throw new RuntimeException('Erreur Brevo '.$code.' : '.($donnees['message'] ?? 'réponse inattendue'));
        }

        // Brevo peut répondre 204 ou un corps vide quand il n'y a aucun résultat
        return is_array($donnees) ? $donnees : [];
    }

    private function lireCache(string $fichier) : ?array
    {
        if (!is_file($fichier) || filemtime($fichier) < time() - CACHE_DUREE) return null;

        $donnees = json_decode(file_get_contents($fichier), true);
        if (!is_array($donnees)) return null;

        return $donnees;
    }

    /**
     * Écrit le cache et supprime les fichiers périmés, qui contiennent des adresses email.
     */
    private function ecrireCache(string $fichier, array $donnees) : void
    {
        if (!is_dir(CACHE_DIR) && !@mkdir(CACHE_DIR, 0700, true)) return;

        foreach (glob(CACHE_DIR.'/*.json') as $ancien) {
            if (filemtime($ancien) < time() - CACHE_DUREE) @unlink($ancien);
        }

        @file_put_contents($fichier, json_encode($donnees), LOCK_EX);
    }
}

# Instructions IA — Brevolog

Outil local de consultation des logs d'envoi d'emails Brevo, multi-comptes. Dépôt **public** sous GPL v3.
Parti du kit Goldokit 1.0.32, réduit au nécessaire : ni base de données, ni admin, ni session, ni déploiement.
L'interface reprend celle du projet `support` (mêmes LESS, même police d'icônes).

## Dépôt public

- Aucune clé, donnée client, adresse personnelle ou chemin de poste dans un fichier versionné
- Les clés vont dans `.env.local` (ignoré par git) ; `.env` n'est qu'un modèle
- Ne pas réimporter en bloc des fichiers de Goldokit : tout n'y est pas publiable (configuration, polices sous licence)

## Fichiers

| Fichier | Rôle |
|---|---|
| `inc/config.php` | Refus des accès non locaux, calcul de `HTTP`, chargement des comptes |
| `inc/conf.php` | Constantes : URL de l'API, cache, période, pagination |
| `classes/Brevo.php` | Lecture des comptes, appels à l'API, cache, messages d'erreur |
| `classes/Journal.php` | Regroupe les événements par envoi (`messageId`) puis par destinataire, calcule les statuts, filtre |
| `pages/home.php` | Liste et panneau latéral de détail |
| `pages/contenu.php` | HTML d'un email, isolé par CSP et iframe `sandbox` |
| `_src/` | Sources LESS et JS, compilées dans `dist/` |

## API Brevo

- `GET /smtp/statistics/events` : le journal. 5 appels par minute, 90 jours au plus. D'où le cache, et les filtres de statut appliqués en local
- `GET /smtp/emails?messageId=` donne l'`uuid`, puis `GET /smtp/emails/{uuid}` donne le contenu
- `GET /smtp/statistics/aggregatedReport` : envois du jour pour la jauge, face à `QUOTA_JOUR`. `/account` n'est pas utilisé : une clé aux droits restreints y reçoit une erreur 403
- L'outil est en lecture seule : n'ajouter aucun appel qui modifie un compte

## Règles

- PHP natif, jQuery, LESS (Boatless) ; `const` et `let` en JS, sans préfixe `$`
- Indentation de 4 espaces, code et commentaires en français, pas d'emoji
- Dans `_src/` : `pnpm dev` ou `pnpm watch` en développement. Ne jamais éditer `dist/`
- Échapper toute donnée venant de Brevo avec `e()`
- Commits en français, format Conventional Commits : voir [copilot-instructions.md](../.github/copilot-instructions.md)

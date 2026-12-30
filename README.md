# Brevolog

Outil local pour consulter les logs d'envoi d'emails de [Brevo](https://www.brevo.com), avec un ou plusieurs comptes.

Chaque ligne correspond à un envoi : son statut, son sujet, ses destinataires et sa date. Avec plusieurs destinataires, le statut affiché est celui d'un échec s'il y en a un, sinon celui du destinataire le moins avancé. Le détail montre, pour chaque destinataire, toutes les étapes (envoyé, délivré, ouvert, cliqué, rejeté...) et le contenu de l'email quand Brevo l'a conservé.

## Installation

Il faut PHP 8.3 ou plus, Apache avec `mod_rewrite`, Composer, Node et pnpm.

```bash
composer install
cd _src && pnpm i && pnpm build
```

Copier ensuite `.env` en `.env.local` et y déclarer un compte par ligne :

```
BREVO_COMPTE_1=Mon site|xkeysib-...
BREVO_COMPTE_2=Autre client|xkeysib-...
```

La clé API se crée dans Brevo, rubrique SMTP et API. Si le compte limite les adresses IP autorisées, ajouter celle du poste.

## Sécurité

Il n'y a pas de login : l'outil refuse toute requête qui ne vient pas du poste lui-même. Ne pas l'installer sur un serveur.

Les clés restent dans `.env.local`, qui n'est ni versionné ni servi par Apache. Les réponses de Brevo sont gardées cinq minutes dans `.cache/`, protégé de la même façon.

Le contenu des emails s'affiche sans script. Les images distantes se chargent à l'ouverture du détail, ce qui peut être compté par Brevo comme une ouverture de l'email.

## Limites

- La jauge compare les envois du jour aux 300 emails quotidiens du plan gratuit. Pour un autre plafond, modifier `QUOTA_JOUR` dans `inc/conf.php`.
- Brevo accepte 5 lectures du journal par minute, sur 90 jours au plus.
- Au-delà de 7 500 événements sur une période, seuls les plus récents sont affichés. Chercher une adresse email complète interroge Brevo sur ce seul destinataire : les autres destinataires du même envoi n'apparaissent alors pas.

## Licence

[GPL v3](LICENSE)

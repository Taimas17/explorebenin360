# Validation locale de Vue et Laravel

Utiliser une copie de développement sans secrets ni connexion à une base de production. Le script utilise les comptes de démonstration du seeder. Garder les ports de test sur la boucle locale.

## Installation

Prévoir PHP 8.4 avec SQLite, Composer 2, Bash et Node 22.12 ou plus récent. Depuis la racine du dépôt, lancer les commandes suivantes.

```bash
(cd explorebenin360-backend && APP_ENV=testing composer install)
(cd explorebenin360-frontend && npm ci && npx playwright install chromium)
bash integration/serve.sh
```

Le script crée ou réutilise le fichier ignoré `explorebenin360-backend/database/integration.sqlite`. Il applique les migrations et initialise les comptes lorsque la table des utilisateurs est vide. Les exécutions successives conservent les réservations et créent un nouveau voyageur. Les courriels sont enregistrés localement dans les journaux. La clé de chiffrement temporaire change à chaque lancement. Conserver les journaux et la base hors de Git.

Dans un second terminal, depuis la racine, lancer les tests.

```bash
cd explorebenin360-frontend
npx playwright test -c playwright.integration.ts
```

Playwright démarre Vite sur le port 5175. Laisser le port libre. Le proxy transmet les requêtes à Laravel sur le port 8000. Pour utiliser un Chromium déjà installé, définir CHROMIUM_PATH. Arrêter le premier terminal avec Ctrl+C après les essais.

## Ce qui est vérifié

- Un voyageur crée son compte, ouvre son profil, se déconnecte puis se reconnecte. Il réserve une offre publiée et retrouve la réservation confirmée dans son espace.
- Laravel reçoit deux fois le même événement signé. Le second envoi doit être reconnu comme déjà traité.
- Les espaces prestataire et administrateur affichent les indicateurs fournis par Laravel. Les montants prestataires sont regroupés par devise.
- Le serveur local du port 8091 simule l’initialisation et la demande de remboursement Paystack. Le navigateur intercepte la redirection externe et le test signe la notification. Aucun débit ni envoi de courriel externe. Les services tiers HTTPS sont bloqués dans le navigateur de test.

Les tests de `e2e/` utilisent des réponses simulées pour les erreurs réseau et les cas d’interface. Le dossier `integration/` du frontend utilise la véritable API. Le workflow GitHub exécute ces deux suites, PHPUnit, Vitest et la compilation sans déployer le site.

## Suite avant mise en ligne

1. Rejouer les parcours sur le moteur SQL cible et vérifier la concurrence sur les disponibilités. Tester les dates bloquées, les annulations et les remboursements.
2. Utiliser des clés Paystack de test sur une préproduction HTTPS. Vérifier montant, devise, signature, événements tardifs et rapprochement des transactions.
3. Vérifier la réception des courriels et l’envoi de médias Cloudinary. Remplacer les contenus touristiques de démonstration par des contenus validés.
4. Mesurer les performances mobiles et tester la restauration d’une sauvegarde avant la décision de mise en ligne.

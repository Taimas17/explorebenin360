# Favoris et changement de compte

Les favoris concernent les destinations, les hébergements, les articles et les guides.
Le bouton expose son état avec `role="switch"` et `aria-checked`. Si une écriture échoue, il reprend sa valeur précédente.

## Persistance

- Avant connexion, le navigateur conserve les identifiants dans `eb360:favorites:guest`.
- À la connexion, les ajouts en attente sont attribués au premier compte dans `eb360:favorites:guest:pending:<id>`. Chaque ajout confirmé est retiré de cette file. Une interruption permet une reprise à la prochaine connexion du même compte.
- Les favoris du compte sont conservés sur le serveur. La déconnexion réinitialise le cache en mémoire. L’ancienne clé partagée `eb360:favorites` est ignorée car le propriétaire de son contenu est inconnu. Les anciens favoris exclusivement locaux doivent donc être ajoutés à nouveau.

## API authentifiée

Les routes ont le préfixe `/api/v1`. La réponse de `GET /favorites` contient les identifiants par type dans `data`. Avec `?include=items`, le serveur ajoute les fiches publiées dans `items`. Chaque fiche contient les champs nécessaires au rendu et, le cas échéant, le slug du lien public.

Les requêtes `POST /favorites` et `POST /favorites/remove` reçoivent les champs `type` et `id`. Les types sont `destination`, `hebergement`, `article` et `guide`.

Le scénario Chromium « guest favorites » couvre le passage invité vers voyageur, le rechargement, la déconnexion, le changement de compte et le retrait du favori.

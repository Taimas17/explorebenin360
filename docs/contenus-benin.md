# Premiers contenus éditoriaux

Le lot contient huit lieux de mémoire à Abomey, Savè, Dassa-Zoumè, Kétou et Ouidah. Trois articles traitent des palais royaux d’Abomey, du paysage culturel du Koutammakou et des milieux naturels du complexe W-Arly-Pendjari.

## Importer les brouillons

Depuis le dossier Laravel, après les migrations, utiliser la commande dédiée.

```bash
php artisan db:seed --class=BeninEditorialSeeder
```

Elle crée uniquement les fiches manquantes en brouillon. Une fiche existante, même supprimée logiquement, conserve son état et ses modifications. Le contenu est dans [benin.php](../explorebenin360-backend/database/content/benin.php). Le script d’intégration importe ce lot dans sa base SQLite de test. Le seeder de démonstration général crée des comptes et du contenu fictifs, à réserver aux tests.

## Sources et relecture

- Les [sites de la Route de l’Esclave](https://whc.unesco.org/fr/listesindicatives/6512/) figurent dans un dossier soumis par le Bénin sur sa liste indicative. Ce statut ne vaut pas inscription au patrimoine mondial. Les coordonnées du tableau ont été converties en degrés décimaux. Elles désignent des repères géographiques, parfois un ensemble de lieux. Vérifier les entrées avec les responsables locaux.
- Les trois articles s’appuient sur les fiches du Centre du patrimoine mondial pour [Abomey](https://whc.unesco.org/fr/list/323/), [Koutammakou](https://whc.unesco.org/fr/list/1140/) et [W-Arly-Pendjari](https://whc.unesco.org/fr/list/749/).
- Dans l’administration, filtrer les destinations et les articles sur les brouillons. Faire relire les textes et les noms locaux, confirmer la signature éditoriale et les conditions de visite, puis associer des photos autorisées. Les tarifs et horaires restent vides. Aucune prestation commerciale ni aucun avis n’est créé.

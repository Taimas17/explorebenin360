# Réservations et paiements

## Règles métier du sprint 2

- Les dates de début et de fin sont incluses. Sans date de fin, le séjour compte pour un jour. Le tarif vient de l’offre publiée. Le total est le tarif multiplié par le nombre de personnes et de jours.
- Une option en attente dure 30 minutes. Chaque tentative de réservation libère les anciennes options de cette offre. Lancer aussi le planificateur Laravel chaque minute avec `php artisan schedule:run`. Une réservation autorisée par le prestataire reste bloquée jusqu’au paiement ou à l’annulation.
- La capacité se calcule pour chaque journée. Le même compte ne peut pas réserver deux fois la même offre sur les mêmes dates actives. Le calendrier refuse de bloquer une journée déjà réservée.
- Le taux de commission est enregistré lors de la demande, par défaut à 12 %. Le prestataire voit les montants par devise. Un remboursement intégral confirmé annule la commission.
- Le propriétaire peut annuler avant confirmation. Après paiement, seul un administrateur peut demander le remboursement intégral. Vérifier la politique commerciale avant de le faire. Les remboursements partiels ne sont pas pris en charge.

## Essais locaux

Suivre [la procédure d’intégration](integration.md). Le démarrage vérifie aussi que deux processus en concurrence pour une place ne créent qu’une réservation. L’offre éphémère est supprimée en fin de test. Le scénario navigateur simule le retour du prestataire de paiement, vérifie le reçu PDF et demande un remboursement depuis l’espace administrateur. La passerelle de test utilise exclusivement le port local 8091.

## Paystack en préproduction

1. Utiliser une base distincte, HTTPS, une file de tâches active et un serveur de messagerie de test. Ne jamais exposer les comptes du seeder de démonstration.
2. Garder `PAYSTACK_TEST_MODE=true`. Définir la clé secrète de test dans le gestionnaire de secrets du serveur. Utiliser `PAYSTACK_BASE_URL=https://api.paystack.co` et renseigner `PAYSTACK_CALLBACK_URL` avec l’URL publique du frontend suivie de `/checkout/callback`. La clé secrète reste côté Laravel.
3. Déclarer l’URL HTTPS du backend suivie de `/api/v1/payments/paystack/webhook` dans le tableau de bord de test. Seul un événement signé avec la bonne référence, la devise et le montant attendus permet de confirmer le paiement. Le retour dans le navigateur ne suffit pas.
4. Vérifier l’éligibilité du marchand. La [documentation Paystack](https://paystack.com/docs/api/) indique la Côte d’Ivoire pour le XOF. Le montant transmis vaut 100 fois le montant entier en XOF. Aucune conversion automatique de devise.
5. Lancer `php artisan queue:work --tries=3` pour les courriels asynchrones. Vérifier la réception du message, le reçu et les journaux des tâches échouées. Les essais locaux écrivent les e-mails dans le journal Laravel.
6. Comparer les transactions de test au tableau de bord Paystack. Vérifier l’échec, le succès, le doublon et le remboursement. Aucun passage en mode réel avant validation.

## Incidents

- Un paiement tardif sur option expirée ou annulée porte le statut `late_payment`. L’administrateur peut demander un remboursement sans réactiver la réservation.
- `refund_pending` indique une demande en cours. Attendre l’événement signé `refund.processed`. Les places et la commission sont libérées après confirmation.
- `refund_review` signale une erreur ou une réponse incertaine. Faire le rapprochement dans Paystack avant toute autre opération. Aucun nouvel ordre automatique. Le traitement accepte un événement signé tardif pour clôturer le remboursement.
- Les liens PDF nécessitent une session autorisée et un paiement confirmé. Les reçus déjà envoyés restent des justificatifs du paiement initial.

# Gérer les commandes

Ouvrez **Commandes** et cliquez sur un numéro de commande. Ce numéro figure aussi sur l’onglet. Si la boutique utilise plusieurs domaines, le badge du domaine reprend la couleur du point affiché dans la liste.

![Détails de la commande avec acompte et solde à payer](./assets/order-details.png)

La commande n° 2112 montre le montant déjà versé et le solde à payer. Les actions, documents et liens de paiement disponibles dépendent de vos droits et des services connectés à la boutique.

## Modifier une commande

1. Cliquez sur le badge coloré du statut de la commande et choisissez le nouveau statut. Le statut du paiement se règle séparément.
2. Dans la fiche du client, cliquez sur **Modifier**. Pour retrouver un client ayant déjà passé commande, saisissez au moins trois caractères de son nom, de son numéro de téléphone ou de son adresse e-mail. Si une autre personne reçoit le colis, indiquez son nom et son numéro de téléphone.
3. Vérifiez le transporteur, l’adresse, le numéro de suivi, les frais de livraison et la personne qui les règle. Les frais s’ajoutent au total uniquement si le client les paie avec sa commande. Ils en sont exclus si le vendeur les prend en charge ou si le client paie directement le transporteur.
4. Vérifiez les stocks, ajustez les quantités, ajoutez ou retirez des articles. Les **Informations complémentaires** permettent de préciser l’étage, par exemple. Pour préparer une note, saisissez le texte et cliquez sur **Ajouter**.
5. Cliquez sur **Appliquer** dans chaque fenêtre, vérifiez le total, puis cliquez sur **Enregistrer** en haut de la page. Jusque-là, les modifications restent dans le formulaire. Enregistrez la commande avant de l’imprimer ou de saisir un paiement, une expédition ou une quantité réelle.

L’historique indique la date et l’auteur de chaque modification, les anciens et nouveaux statuts, les notes et les motifs des corrections manuelles.

## Changer la devise de la commande

1. Dans **Informations de paiement**, cliquez sur **Modifier** et choisissez la devise de la commande. La liste inclut les devises activées dans la boutique et la devise actuelle de la commande. Si une option est grisée, vérifiez le [taux de change direct](./developers/currencies.md).
2. Vérifiez le total, la somme versée et le solde. Au taux de 1 UAH = 0,025 USD, une commande de 3 350 UAH vaut 83,75 USD. L’acompte de 2 000 UAH représente 50 USD. Il reste donc 33,75 USD à régler.
3. Cliquez sur **Appliquer**, vérifiez les prix et les frais de livraison, puis cliquez sur **Enregistrer**. Si le taux ou la devise a changé entre-temps, rechargez la page et vérifiez à nouveau les montants.

Le journal des paiements conserve l’acompte en UAH. L’historique de la commande indique le taux appliqué. Le changement de devise retire l’ancien lien de paiement de la commande. Demandez un nouveau lien au prestataire de paiement avant de l’envoyer au client.

Indiquez un motif distinct pour chaque correction manuelle du total ou du statut du paiement. Un changement de statut seul ne crée aucun encaissement. Utilisez **Enregistrer un paiement** pour saisir la somme reçue si le mode de paiement le permet.

## Répéter une commande

1. Cliquez sur **Répéter** dans la fiche ou sur **Renouveler la commande** dans le menu `•••` de la liste. Vérifiez le numéro de la commande d’origine et cliquez sur **Ouvrir le brouillon**.
2. Vérifiez les coordonnées, les articles, les quantités, le mode de paiement et l’adresse de livraison. Le brouillon conserve la devise et les prix d’origine, même si les prix du catalogue ont changé. Vous pouvez ajouter ou retirer des articles. Les frais de livraison, numéros de suivi, paiements, liens de paiement, notes et historique restent associés à la commande d’origine.
3. Cliquez sur **Enregistrer** pour attribuer à la copie son propre numéro, le statut « Nouvelle » et le statut de paiement initial. Annuler ou fermer le brouillon ne crée aucune commande. Un nouvel envoi du même formulaire renvoie la copie existante.

Dans l’historique de la commande d’origine, cliquez sur le numéro à côté de **Copie créée** pour ouvrir la copie. Dans celle-ci, le numéro à côté de **Copie de la commande** renvoie à l’original.

## Prix de la boutique

Sans sPricing, sCommerce affiche le prix de base ou le prix promotionnel du produit. Avec sPricing, le prix peut dépendre du type de prix personnalisé attribué au client ou de sa remise liée au cumul des achats.

La même règle s’applique dans le catalogue, sur la fiche produit, dans le panier et lors du passage de commande. Un invité bénéficie du prix promotionnel s’il est actif. Seul l’utilisateur auquel un prix personnalisé est attribué peut en bénéficier.

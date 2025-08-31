# PayPlug Extended

## Description
Extension pour PayPlug permettant de configurer des montants minimum séparés pour les paiements Oney 3x et 4x.

## Fonctionnalités
- Configuration de montant minimum spécifique pour Oney 3x
- Configuration de montant minimum spécifique pour Oney 4x
- Interface d'administration simple
- Compatible avec les mises à jour de PayPlug (ne modifie pas le module original)

## Installation

1. **Vérifier les prérequis**
   - Le module PayPlug doit être installé et configuré
   - PrestaShop 1.7+

2. **Installer le module**
   - Aller dans `Modules > Gestionnaire de modules`
   - Chercher "PayPlug Extended"
   - Cliquer sur "Installer"

3. **Configuration**
   - Aller dans `Modules > Gestionnaire de modules`
   - Chercher "PayPlug Extended"
   - Cliquer sur "Configurer"
   - Définir les montants minimum pour 3x et 4x
   - Sauvegarder

## Utilisation

Une fois configuré, le module filtrera automatiquement les options de paiement Oney selon les montants définis :

- Si le montant du panier < montant 3x configuré → Oney 3x ne s'affiche pas
- Si le montant du panier < montant 4x configuré → Oney 4x ne s'affiche pas

## Configuration par défaut
- Montant minimum Oney 3x : 100€
- Montant minimum Oney 4x : 150€

## Avantages
- **Préserve les mises à jour** : N'affecte pas le module PayPlug original
- **Configuration flexible** : Montants séparés pour 3x et 4x
- **Installation simple** : Module standard PrestaShop
- **Compatible** : Fonctionne avec toutes les versions de PayPlug

## Support
Pour toute question ou problème, contactez votre développeur ou SJ4WEB.

## Version
1.0.0 - Version initiale
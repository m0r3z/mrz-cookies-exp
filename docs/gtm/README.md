# Conteneur GTM type pour MRZ Cookies Exp

Deux variantes à importer dans le conteneur Google Tag Manager du client, selon le réglage « Consent Mode » du plugin.

| Fichier | Réglage du plugin | Balises Google sur un refus |
|---|---|---|
| `mrzco-gtm-basic.json` | Base (par défaut) | ne partent pas |
| `mrzco-gtm-advanced.json` | Avancé (clients Google Ads) | partent sans cookie (pings pour la modélisation) |

Dans les deux variantes, le pixel Meta ne part **que** sur le déclencheur « Consentement publicité » : il ne lit pas le Consent Mode.

## Ce que le plugin envoie au dataLayer

- Avant GTM, à chaque page : `consent default` (tout refusé), puis `consent update` si le visiteur a déjà choisi, et `{mrzco_mode, mrzco_analytics, mrzco_ads}`.
- À chaque choix du visiteur : `consent update`, puis l'événement `mrzco_update` avec `mrzco_analytics` et `mrzco_ads`.

## Contenu

**Variables**
- `DLV - mrzco_analytics`, `DLV - mrzco_ads`, `DLV - mrzco_mode` (variables de couche de données).
- `Const - GA4 Measurement ID`, `Const - Google Ads ID`, `Const - Meta Pixel ID` : les ID du client, à remplacer.

**Déclencheurs** (événement personnalisé `gtm.js` ou `mrzco_update`)
- `Consentement audience` : `DLV - mrzco_analytics` vaut `true`.
- `Consentement publicité` : `DLV - mrzco_ads` vaut `true`.

**Balises**

| Balise | Base | Avancé |
|---|---|---|
| Google tag - GA4 | Consentement audience + consentement `analytics_storage` | All Pages |
| Google tag - Google Ads | Consentement publicité + consentement `ad_storage` | All Pages |
| Conversion Linker | Consentement publicité + consentement `ad_storage` | All Pages |
| Meta Pixel - base | Consentement publicité + consentement `ad_storage` | idem |

Les balises Google, le Conversion Linker et le pixel partent une fois par page.

## Importer chez un client

1. GTM > Administration > Importer un conteneur, choisir la variante.
2. Espace de travail existant, option **Fusionner**, puis **Renommer les éléments en conflit**.
3. Remplacer les trois constantes par les ID du client. Supprimer les balises inutiles (pas de Google Ads, pas de Meta).
4. Retirer du conteneur toute autre balise GA4, Google Ads ou Meta qui ne passerait pas par ces déclencheurs.
5. Ajouter les conversions Google Ads du client (balises « Suivi des conversions Google Ads ») : en mode de base, sur un déclencheur qui exige aussi `DLV - mrzco_ads` à `true` ; en mode avancé, sur le déclencheur de la conversion seul.
6. Mode aperçu (Tag Assistant), puis recette du §11 du cahier des charges, puis publication.

## Maintenance

Les deux fichiers doivent rester alignés sur les noms du plugin (`mrzco_update`, `mrzco_analytics`, `mrzco_ads`, `mrzco_mode`). Toute modification se reporte dans les deux variantes.

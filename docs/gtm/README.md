# Google Tag Manager avec MRZ Cookies Exp

Le plugin pose lui-même le Consent Mode de Google (tout refusé par défaut, puis le choix du visiteur) **avant** de charger GTM. Les balises Google lisent ce signal toutes seules : dans la plupart des cas, il n'y a rien de spécial à faire dans GTM.

## Le cas courant : GA4 seul, mode avancé (réglage par défaut)

Rien à importer.

1. Dans le plugin : saisir l'ID du conteneur GTM, cocher Google Analytics 4, laisser le Consent Mode en **avancé**.
2. Dans GTM : **une seule balise** « Balise Google » avec l'ID `G-…` du client, sur le déclencheur « Initialization - All Pages » (ou « All Pages »). Aucune condition de consentement à ajouter.
3. Retirer toute autre balise GA4 du conteneur, et tout autre code GA4 du site (la détection du plugin, dans ses réglages, les signale).
4. Publier le conteneur, puis vider le cache du site.

Sans accord, la balise envoie des signaux sans cookie (Google s'en sert pour modéliser l'audience). Avec l'accord, elle dépose ses cookies normalement, sans rechargement de la page.

## Google Ads (mode avancé)

Même principe, toujours sans import :

- une « Balise Google » avec l'ID `AW-…` sur « Initialization - All Pages » ;
- une balise « Conversion Linker » sur « All Pages » ;
- les balises « Suivi des conversions Google Ads » du client, chacune sur le déclencheur de sa conversion.

## Le pixel Meta, et toute balise qui n'est pas de Google

Le pixel Meta ne lit pas le Consent Mode : il doit attendre l'accord « publicité ». C'est le seul cas où les éléments du plugin servent dans GTM :

- une variable de couche de données `mrzco_ads` (nom conseillé : `DLV - mrzco_ads`) ;
- un déclencheur « Événement personnalisé », nom d'événement `^(gtm\.js|mrzco_update)$` en expression régulière, avec la condition `DLV - mrzco_ads` égal à `true` (nom conseillé : « Consentement publicité ») ;
- la balise du pixel sur ce déclencheur, et nulle part ailleurs.

Le plus simple est d'importer `mrzco-gtm-advanced.json` (voir plus bas) et de supprimer ce qui ne sert pas. Pour une balise d'audience qui n'est pas de Google, même chose avec `mrzco_analytics` et le déclencheur « Consentement audience ».

## Le mode de base (rare)

Seulement si le client ne veut aucun signal envoyé à Google avant l'accord : régler le plugin en **base** et importer `mrzco-gtm-basic.json`. Toutes les balises y attendent l'accord de leur finalité.

## Importer un conteneur type

| Fichier | Réglage du plugin | Contenu |
|---|---|---|
| `mrzco-gtm-advanced.json` | Avancé (par défaut) | Balises Google sur All Pages, pixel Meta sur « Consentement publicité » |
| `mrzco-gtm-basic.json` | Base | Toutes les balises sur les déclencheurs de consentement |

1. GTM > Administration > Importer un conteneur, choisir le fichier.
2. Espace de travail existant, option **Fusionner**, puis **Renommer les éléments en conflit**.
3. Remplacer les constantes `Const - GA4 Measurement ID`, `Const - Google Ads ID` et `Const - Meta Pixel ID` par les ID du client. **Une constante laissée à `G-XXXXXXXXXX` ne remonte aucune donnée.**
4. Supprimer les balises, variables et déclencheurs qui ne servent pas sur ce site.
5. Retirer toute autre balise GA4, Google Ads ou Meta qui ferait doublon.
6. Mode aperçu, puis publication.

## Ce que le plugin envoie au dataLayer

- Avant GTM, à chaque page : `consent default` (tout refusé), puis `consent update` si le visiteur a déjà choisi, et `{mrzco_mode, mrzco_analytics, mrzco_ads}`.
- À chaque choix du visiteur : `consent update`, puis l'événement `mrzco_update` avec `mrzco_analytics` et `mrzco_ads`.

## Maintenance

Les deux fichiers JSON doivent rester alignés sur les noms du plugin (`mrzco_update`, `mrzco_analytics`, `mrzco_ads`, `mrzco_mode`). Toute modification se reporte dans les deux variantes.

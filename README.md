# [BM] JSON-LD für OXID eShop

[![OXID eShop](https://img.shields.io/badge/OXID-6.x%20%7C%207.x-blue.svg)](https://www.oxid-esales.com)
[![PHP](https://img.shields.io/badge/PHP-%E2%89%A5%207.4-777bb4.svg)](https://www.php.net)
[![Schema.org](https://img.shields.io/badge/schema.org-JSON--LD-orange.svg)](https://schema.org)

Automatische **schema.org JSON-LD**-Auszeichnung für den OXID eShop – für bessere
Google Rich Results und mehr Sichtbarkeit in der Suche.

Die komplette Schema-Logik liegt in PHP (Artikel- bzw. `ViewConfig`-Methode),
**nicht** im Template. Dadurch ist sie sauber wartbar, testbar und sowohl in
**Smarty** als auch in **Twig** nutzbar.

---

## Features

- **Product-Schema** je Detailseite mit
  - Name, SKU/MPN, Bild, kanonischer URL (force_sid wird entfernt)
  - bereinigter Beschreibung – HTML, `<style>`-Blöcke und OXID-/Smarty-Tags
    (`[{$oxcmp_utils->generateCmsLink(...)}]` etc.) werden auf reinen Text reduziert
  - Preis & Verfügbarkeit (`Offer` bzw. `AggregateOffer` bei Varianten)
  - Bewertungen (`aggregateRating`) und Einzelrezensionen (`review`)
- **Organization + OnlineStore-Schema** (einmal pro Seite) mit
  - `sameAs` (Social-Profile aus den Theme-Einstellungen)
  - `logo`, `contactPoint` (E-Mail/Telefon), `vatID`
  - **`hasShippingService` – dynamisch aus den OXID-Lieferregeln** (`oxdelivery`):
    je Gewichtsstaffel eine `ShippingRateSettings` mit `eligibleQuantity` (kg),
    Frei-ab-Schwelle und Liefergebiet (Länder aus `oxobject2delivery`)
- **Twig-sicher**: reines PHP-Stripping auf dem Rohtext, unabhängig vom Template-Engine
- **Self-contained**: bindet sich per `metadata.php` `blocks` in den Footer ein –
  kein Theme-Edit nötig

---

## Installation

### Per Composer (empfohlen)

```bash
composer require bmnnit/oxid-bmjsonld
```

Falls das Repository (noch) nicht über Packagist läuft, in der `composer.json`
des Shops als VCS-Repository eintragen:

```json
{
    "repositories": [
        { "type": "vcs", "url": "git@github.com:bmnnit/oxid_bmJsonLd.git" }
    ]
}
```

### Manuell

Den Modul-Ordner nach `source/modules/bmnnit/bmJsonLd/` kopieren und in der
`composer.json` des Shops das PSR-4-Autoloading ergänzen:

```json
"autoload": {
    "psr-4": {
        "Bmnnit\\bmJsonLd\\": "./source/modules/bmnnit/bmJsonLd"
    }
}
```

Danach:

```bash
composer dump-autoload
```

### Aktivieren

```bash
vendor/bin/oe-console oe:module:install-configuration source/modules/bmnnit/bmJsonLd
vendor/bin/oe-console oe:module:activate bmjsonld
```

Anschließend den Cache leeren (`source/tmp/` ohne `.htaccess`).

---

## Verwendung

Nach der Aktivierung wird das JSON-LD automatisch über den `footer_main`-Block
in jede Seite eingebunden – es ist nichts weiter zu tun.

Die Methoden sind außerdem direkt im Template aufrufbar:

**Smarty**

```smarty
[{assign var="product" value=$oView->getProduct()}]
<script type="application/ld+json">[{$product->getJsonLd()}]</script>

<script type="application/ld+json">[{$oViewConf->getShopJsonLd()}]</script>
```

**Twig**

```twig
<script type="application/ld+json">{{ oView.product.getJsonLd()|raw }}</script>
<script type="application/ld+json">{{ oViewConf.getShopJsonLd()|raw }}</script>
```

> Hinweis: Verkettete Methodenaufrufe (`$oView->getProduct()->getJsonLd()`)
> kann die OXID-Smarty-Version nicht parsen – Produkt zuerst per `assign` einer
> Variablen zuweisen.

---

## Konfiguration

| Was | Quelle |
|-----|--------|
| `name`, `url` | Shop-Stammdaten / `getHomeLink()` |
| `logo` | Theme-Parameter `sLogoFile` |
| `contactPoint` | Shop-Stammdaten `oxinfoemail`, `oxtelefon` |
| `vatID` | Shop-Stammdaten `oxvatnumber` |
| `sameAs` | Theme-Einstellungen `sFacebookUrl`, `sInstagramUrl`, `sYouTubeUrl`, `sPinterestUrl`, `sTwitterUrl` |
| `hasShippingService` | aktive `oxdelivery`-Regeln + zugeordnete Länder (`oxobject2delivery`) |

Alle Felder werden nur ausgegeben, wenn ein Wert vorhanden ist – es entstehen
keine leeren Properties.

Die Social-Profile (`sameAs`) pflegst du im Admin unter
*Erweiterungen → Themes → [dein Theme] → Einstellungen*.

---

## Beispiel-Ausgabe

**Product (Auszug)**

```json
{
  "@context": "https://schema.org/",
  "@type": "Product",
  "sku": "16000",
  "name": "Bio-Blütenpollen",
  "description": "Bio-zertifiziert (Bio-Zertifikat ansehen) Hohe Qualität …",
  "url": "https://shop.example/Bienenprodukte/Bio-Bluetenpollen/",
  "brand": { "@type": "Brand", "name": "Mein Shop" },
  "offers": {
    "@type": "AggregateOffer",
    "priceCurrency": "EUR",
    "lowPrice": "8.90",
    "highPrice": "24.90",
    "offerCount": "4",
    "offers": [ … ]
  },
  "aggregateRating": { "@type": "AggregateRating", "ratingValue": "5", "reviewCount": "124" }
}
```

**Organization + OnlineStore (Auszug)**

```json
{
  "@context": "https://schema.org",
  "@type": ["Organization", "OnlineStore"],
  "name": "Mein Shop",
  "url": "https://shop.example/",
  "sameAs": ["https://www.facebook.com/…", "https://www.instagram.com/…"],
  "logo": "https://shop.example/out/theme/img/logo.png",
  "contactPoint": {
    "@type": "ContactPoint",
    "contactType": "Customer Service",
    "email": "info@shop.example",
    "telephone": "+49 …"
  },
  "hasShippingService": [
    {
      "@type": "ShippingRateSettings",
      "name": "Versand nach D bis 1kg",
      "shippingDestination": { "@type": "DefinedRegion", "addressCountry": "DE" },
      "shippingRate": { "@type": "MonetaryAmount", "value": "3.85", "currency": "EUR" },
      "eligibleQuantity": { "@type": "QuantitativeValue", "maxValue": 1, "unitCode": "KGM" }
    }
  ]
}
```

---

## Hinweise

- `getLongDescription()` liefert den Rohtext – die Smarty-Tags werden in PHP
  entfernt. Sollte der Beschreibungs-*Inhalt* später auf Twig-Syntax (`{{ … }}`)
  migriert werden, ist die Strip-Regex in `Article::bmGetPlainText()` entsprechend
  zu erweitern.
- Die Versandstaffeln werden als einzelne `ShippingRateSettings` ausgegeben, da
  schema.org pro Service nur eine Rate kennt; die Gewichtsbereiche stecken in
  `eligibleQuantity`.

---

## Validierung

- [Google Rich Results Test](https://search.google.com/test/rich-results)
- [Schema Markup Validator](https://validator.schema.org/)

---

## Lizenz

Proprietär – © Johannes Baumann / [bmnnit](https://www.bmnnit.com). Siehe [LICENSE](LICENSE).

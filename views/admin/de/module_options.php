<?php

$sLangName = 'Deutsch';

$aLang = [
    'charset' => 'UTF-8',

    'SHOP_MODULE_GROUP_bmjsonld' => 'JSON-LD / SEO',

    'SHOP_MODULE_bmJsonLdBrand'      => 'Marke (brand)',
    'HELP_SHOP_MODULE_bmJsonLdBrand' => 'Überschreibt den Markennamen für Produkt- und Organization-Schema. Leer lassen → es wird der Shop-Name verwendet.',

    'SHOP_MODULE_bmJsonLdLegalName'      => 'Firmierung (legalName)',
    'HELP_SHOP_MODULE_bmJsonLdLegalName' => 'Überschreibt die Firmierung. Leer lassen → es wird die Firma aus den Shop-Stammdaten (oxcompany) verwendet.',

    'SHOP_MODULE_bmJsonLdFounder'      => 'Gründer (founder)',
    'HELP_SHOP_MODULE_bmJsonLdFounder' => 'Überschreibt den Gründernamen. Leer lassen → es werden Vor-/Nachname aus den Shop-Stammdaten verwendet.',

    'SHOP_MODULE_bmJsonLdSameAs'      => 'Weitere sameAs-URLs',
    'HELP_SHOP_MODULE_bmJsonLdSameAs' => 'Zusätzliche Profil-/Referenz-URLs (z. B. Wikipedia), je Zeile eine. Werden zu den Social-Profilen aus den Theme-Einstellungen hinzugefügt.',

    'SHOP_MODULE_bmJsonLdShipping'      => 'Versandkosten ausgeben (hasShippingService)',
    'HELP_SHOP_MODULE_bmJsonLdShipping' => 'Wenn aktiv, werden die Versandkosten aus den OXID-Lieferregeln im OnlineStore-Schema ausgegeben. Standard: aus.',

    'SHOP_MODULE_bmJsonLdCertifications'      => 'Zertifikate (hasCertification, JSON)',
    'HELP_SHOP_MODULE_bmJsonLdCertifications' => 'JSON-Array von schema.org Certification-Objekten (z. B. Bio, HACCP). Leer lassen → es werden keine Zertifikate ausgegeben.',
];

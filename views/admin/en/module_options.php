<?php

$sLangName = 'English';

$aLang = [
    'charset' => 'UTF-8',

    'SHOP_MODULE_GROUP_bmjsonld' => 'JSON-LD / SEO',

    'SHOP_MODULE_bmJsonLdBrand'      => 'Brand',
    'HELP_SHOP_MODULE_bmJsonLdBrand' => 'Overrides the brand name for the Product and Organization schema. Leave empty → the shop name is used.',

    'SHOP_MODULE_bmJsonLdLegalName'      => 'Legal name (legalName)',
    'HELP_SHOP_MODULE_bmJsonLdLegalName' => 'Overrides the legal company name. Leave empty → the company from the shop master data (oxcompany) is used.',

    'SHOP_MODULE_bmJsonLdFounder'      => 'Founder',
    'HELP_SHOP_MODULE_bmJsonLdFounder' => 'Overrides the founder name. Leave empty → first/last name from the shop master data is used.',

    'SHOP_MODULE_bmJsonLdSameAs'      => 'Additional sameAs URLs',
    'HELP_SHOP_MODULE_bmJsonLdSameAs' => 'Extra profile/reference URLs (e.g. Wikipedia), one per line. Added to the social profiles from the theme settings.',

    'SHOP_MODULE_bmJsonLdShipping'      => 'Output shipping rates (hasShippingService)',
    'HELP_SHOP_MODULE_bmJsonLdShipping' => 'If enabled, shipping costs from the OXID delivery rules are output in the OnlineStore schema. Default: off.',

    'SHOP_MODULE_bmJsonLdCertifications'      => 'Certifications (hasCertification, JSON)',
    'HELP_SHOP_MODULE_bmJsonLdCertifications' => 'JSON array of schema.org Certification objects (e.g. organic, HACCP). Leave empty → no certifications are output.',
];

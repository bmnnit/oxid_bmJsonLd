<?php

/**
 * Module metadata for [BM] JSON-LD.
 *
 * @author Johannes Baumann <info@bmnnit.com>
 * @copyright  Johannes Baumann <info@bmnnit.com>
 */

$sMetadataVersion = '2.0';

define("BMJSONLD_PLUGIN_VERSION", "1.0.0");

/**
 * Module information
 */
$aModule = array(
        'id'            => 'bmjsonld',
        'title'         => '[BM] JSON-LD',
        'description'   => 'Automatische schema.org JSON-LD Auszeichnung für bessere Google Rich Results & SEO: Produkt-Schema (Preis, Verfügbarkeit, Varianten, Bewertungen) sowie Organization/OnlineStore mit dynamischen Versandkosten direkt aus den OXID-Lieferregeln. Gekapselt als Artikel- und ViewConfig-Methode – in Smarty und Twig nutzbar, ohne Logik im Template.',
        'version'       => BMJSONLD_PLUGIN_VERSION,
        'author'        => 'Johannes Baumann',
        'email'         => 'info@bmnnit.com',
        'url'           => 'https://www.bmnnit.com',
        'extend'        => [
            \OxidEsales\Eshop\Application\Model\Article::class => \Bmnnit\bmJsonLd\Application\Model\Article::class,
            \OxidEsales\Eshop\Core\ViewConfig::class => \Bmnnit\bmJsonLd\Core\ViewConfig::class,
        ],
        'blocks'        => [
            // OXID 6 / Smarty-Theme
            [
                'template' => 'layout/footer.tpl',
                'block'    => 'footer_main',
                'file'     => 'Application/views/blocks/bmjsonld_footer.tpl',
            ],
            // OXID 7 / Twig-Theme
            [
                'template' => 'layout/footer.html.twig',
                'block'    => 'footer_main',
                'file'     => 'Application/views/blocks/bmjsonld_footer.html.twig',
            ],
        ],
        'settings'      => [
            // Marke fürs Product- und Organization-Schema. Leer => Shop-Name.
            ['group' => 'bmjsonld', 'name' => 'bmJsonLdBrand', 'type' => 'str', 'value' => ''],
            // Firmierung. Leer => oxshops.oxcompany (Stammdaten).
            ['group' => 'bmjsonld', 'name' => 'bmJsonLdLegalName', 'type' => 'str', 'value' => ''],
            // Gründer. Leer => oxshops Vor-/Nachname (Stammdaten).
            ['group' => 'bmjsonld', 'name' => 'bmJsonLdFounder', 'type' => 'str', 'value' => ''],
            // Zusätzliche sameAs-URLs (z.B. Wikipedia), je Zeile eine URL.
            ['group' => 'bmjsonld', 'name' => 'bmJsonLdSameAs', 'type' => 'arr', 'value' => []],
            // hasShippingService aus den oxdelivery-Regeln ausgeben.
            ['group' => 'bmjsonld', 'name' => 'bmJsonLdShipping', 'type' => 'bool', 'value' => false],
            // hasCertification als JSON-Array (Bio/HACCP etc.), vom Shop zu pflegen.
            ['group' => 'bmjsonld', 'name' => 'bmJsonLdCertifications', 'type' => 'str', 'value' => ''],
        ],
);

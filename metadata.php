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
);

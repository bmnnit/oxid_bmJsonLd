<?php

namespace Bmnnit\bmJsonLd\Application\Model;

use OxidEsales\Eshop\Core\Registry;
use Bmnnit\bmJsonLd\Core\SettingsTrait;

/**
 * Erweitert den Artikel um die Erzeugung von schema.org Product JSON-LD.
 *
 * Die komplette Logik lag bisher im Smarty-Template
 * (views/aspermuehle/tpl/widget/footer/json-ld.tpl). Hier gekapselt ist sie
 * sowohl in Smarty ( [{$oProduct->getJsonLd()}] ) als auch in Twig
 * ( {{ product.getJsonLd()|raw }} ) nutzbar.
 *
 * @author Johannes Baumann <info@bmnnit.com>
 * @copyright  Johannes Baumann <info@bmnnit.com>
 */
class Article extends Article_parent
{
    use SettingsTrait;

    /**
     * Liefert das fertige JSON-LD (schema.org/Product) als JSON-String.
     * Das umschließende <script type="application/ld+json"> setzt das Template.
     *
     * @return string
     */
    public function getJsonLd()
    {
        $config = Registry::getConfig();
        $currency = $config->getActShopCurrencyObject()->name;
        $shop = $config->getActiveShop();

        $data = [
            '@context'    => 'https://schema.org/',
            '@type'       => 'Product',
            'sku'         => $this->oxarticles__oxartnum->value,
            'image'       => $this->getMasterZoomPictureUrl(1),
            'name'        => $this->oxarticles__oxtitle->value,
            'description' => $this->bmGetPlainText((string) $this->getLongDescription()),
            'mpn'         => $this->oxarticles__oxartnum->value,
            'url'         => $this->bmStripForceSid($this->getLink()),
            'brand'       => [
                '@type' => 'Brand',
                'name'  => $this->bmGetBrandName($shop),
            ],
        ];

        $data['offers'] = $this->bmGetOffers($currency);

        if (($rating = $this->bmGetAggregateRating()) !== null) {
            $data['aggregateRating'] = $rating;
        }

        if (($reviews = $this->bmGetReviews()) !== null) {
            $data['review'] = $reviews;
        }

        return json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    /**
     * Baut den offers-Block: AggregateOffer bei Varianten, sonst einzelnes Offer.
     *
     * @param string $currency
     *
     * @return array
     */
    protected function bmGetOffers($currency)
    {
        $variants = $this->getVariants();

        if ($variants && count($variants)) {
            $prices = [];
            $offers = [];
            $availabilities = [];
            foreach ($variants as $variant) {
                $price = $this->bmFormatPrice($variant->oxarticles__oxprice->value);
                $prices[] = (float) $price;
                $availability = $this->bmGetAvailability($variant);
                $availabilities[] = $availability;
                $offers[] = [
                    '@type'         => 'Offer',
                    'name'          => $variant->oxarticles__oxvarselect->value,
                    'price'         => $price,
                    'priceCurrency' => $currency,
                    'itemCondition' => 'https://schema.org/NewCondition',
                    'availability'  => $availability,
                ];
            }

            // itemCondition/availability auch auf AggregateOffer-Ebene (erbt von
            // Offer) – damit Google die Verfügbarkeit zuverlässig anzeigt.
            return [
                '@type'         => 'AggregateOffer',
                'priceCurrency' => $currency,
                'highPrice'     => (string) max($prices),
                'lowPrice'      => (string) min($prices),
                'offerCount'    => (string) count($prices),
                'itemCondition' => 'https://schema.org/NewCondition',
                'availability'  => $this->bmBestAvailability($availabilities),
                'offers'        => $offers,
            ];
        }

        return [
            '@type'         => 'Offer',
            'name'          => $this->oxarticles__oxvarselect->value,
            'price'         => $this->bmFormatPrice($this->oxarticles__oxprice->value),
            'priceCurrency' => $currency,
            'itemCondition' => 'https://schema.org/NewCondition',
            'availability'  => $this->bmGetAvailability($this),
        ];
    }

    /**
     * Ermittelt den schema.org-Verfügbarkeitsstatus eines Artikels.
     *
     * @param \OxidEsales\Eshop\Application\Model\Article $article
     *
     * @return string
     */
    protected function bmGetAvailability($article)
    {
        if ($article->getStockStatus() == -1) {
            return $article->getDeliveryDate()
                ? 'https://schema.org/PreOrder'
                : 'https://schema.org/OutOfStock';
        }

        return 'https://schema.org/InStock';
    }

    /**
     * Markenname: Modul-Setting bmJsonLdBrand, sonst Shop-Name.
     *
     * @param object $shop
     *
     * @return string
     */
    protected function bmGetBrandName($shop)
    {
        $brand = $this->bmSettingString('bmJsonLdBrand');

        return $brand !== '' ? $brand : (string) $shop->oxshops__oxname->value;
    }

    /**
     * Beste Verfügbarkeit aus mehreren Varianten: InStock > PreOrder > OutOfStock.
     *
     * @param array $availabilities
     *
     * @return string
     */
    protected function bmBestAvailability(array $availabilities)
    {
        if (in_array('https://schema.org/InStock', $availabilities, true)) {
            return 'https://schema.org/InStock';
        }
        if (in_array('https://schema.org/PreOrder', $availabilities, true)) {
            return 'https://schema.org/PreOrder';
        }

        return 'https://schema.org/OutOfStock';
    }

    /**
     * Liefert den aggregateRating-Block oder null, wenn keine Bewertungen vorhanden.
     * Bildet das Verhalten der Detail-View inkl. bmChildRating-Fallback auf den
     * Vaterartikel nach.
     *
     * @return array|null
     */
    protected function bmGetAggregateRating()
    {
        $blShowVariantsReviews = (bool) Registry::getConfig()->getConfigParam('blShowVariantReviews');

        $count = (int) $this->getArticleRatingCount($blShowVariantsReviews);
        $value = round($this->getArticleRatingAverage($blShowVariantsReviews), 1);

        if ($count === 0 && ($parent = $this->getParentArticle())) {
            $count = (int) $parent->getArticleRatingCount(true);
            $value = round($parent->getArticleRatingAverage(true), 1);
        }

        if ($count <= 0) {
            return null;
        }

        return [
            '@type'       => 'AggregateRating',
            'ratingValue' => (string) $value,
            'reviewCount' => (string) $count,
        ];
    }

    /**
     * Liefert die review-Liste oder null, wenn keine Reviews vorhanden/aktiv sind.
     *
     * @return array|null
     */
    protected function bmGetReviews()
    {
        if (!Registry::getConfig()->getConfigParam('bl_perfLoadReviews')) {
            return null;
        }

        $reviews = $this->getReviews();
        if (!$reviews || !count($reviews)) {
            return null;
        }

        $result = [];
        foreach ($reviews as $review) {
            $name = isset($review->oxuser__oxfname) ? (string) $review->oxuser__oxfname->value : '';
            if ($name === '') {
                $name = 'Gast';
            }

            $created = isset($review->oxreviews__oxcreate) ? (string) $review->oxreviews__oxcreate->value : '';
            $rating = isset($review->oxreviews__oxrating) ? (string) $review->oxreviews__oxrating->value : '';

            $result[] = [
                '@type'         => 'Review',
                'author'        => [
                    '@type' => 'Person',
                    'name'  => $name,
                ],
                'datePublished' => $created ? date('Y-m-d', strtotime($created)) : '',
                'reviewBody'    => $this->bmGetPlainText((string) $review->oxreviews__oxtext->value),
                'name'          => $name,
                'reviewRating'  => [
                    '@type'       => 'Rating',
                    'bestRating'  => '5',
                    'ratingValue' => $rating !== '' ? $rating : '1',
                    'worstRating' => '1',
                ],
            ];
        }

        return $result;
    }

    /**
     * Entfernt HTML und Zeilenumbrüche – Pendant zu strip_tags|replace im Template.
     * Das JSON-Escaping übernimmt json_encode().
     *
     * @param string $text
     *
     * @return string
     */
    protected function bmGetPlainText($text)
    {
        $text = (string) $text;

        // <style>/<script>-Blöcke inkl. Inhalt entfernen, sonst bliebe CSS/JS als Text.
        $text = preg_replace('#<(style|script)\b[^>]*>.*?</\1>#is', ' ', $text);

        // Template-Tags auf ihren sichtbaren Linktext reduzieren – sowohl Smarty
        // ( [{$oxcmp_utils->generateCmsLink('id','Titel')}] ) als auch Twig
        // ( {{ seoCmsLink('id','Titel') }} ), da migrierte Beschreibungen beides
        // enthalten können. Der zweite quotierte Parameter ist der Titel; Tags
        // ohne zweiten Parameter werden komplett entfernt. Reines PHP.
        $text = preg_replace_callback('/\[\{.*?\}\]|\{\{.*?\}\}/s', function ($matches) {
            if (preg_match_all('/([\'"])(.*?)\1/s', $matches[0], $args) && count($args[2]) >= 2) {
                return $args[2][1];
            }
            return '';
        }, $text);

        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace(["\r", "\n"], ['', ' '], $text);
        $text = trim(preg_replace('/\s+/', ' ', $text));

        return $text;
    }

    /**
     * Entfernt einen force_sid-Parameter aus einer URL – Pendant zum
     * regex_replace der früheren Microdata-Auszeichnung.
     *
     * @param string $url
     *
     * @return string
     */
    protected function bmStripForceSid($url)
    {
        return preg_replace('/[?&]force_sid=[a-f0-9]+/', '', (string) $url);
    }

    /**
     * Normalisiert einen Preis-Feldwert auf Punkt als Dezimaltrenner.
     *
     * @param string $value
     *
     * @return string
     */
    protected function bmFormatPrice($value)
    {
        return str_replace(',', '.', (string) $value);
    }
}

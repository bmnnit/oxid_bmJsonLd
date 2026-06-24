<?php

namespace Bmnnit\bmJsonLd\Core;

use OxidEsales\Eshop\Core\Registry;
use OxidEsales\Eshop\Core\DatabaseProvider;

/**
 * Erweitert ViewConfig um ein shop-globales OnlineStore-JSON-LD inkl.
 * Versandservices. $oViewConf ist in jedem Smarty- und Twig-Template
 * verfügbar, daher hier statt im Controller gekapselt.
 *
 * Die Versanddaten werden dynamisch aus den aktiven oxdelivery-Regeln
 * gelesen. Jede Regel (Gewichtsstaffel bzw. Frei-ab-Schwelle) wird zu einer
 * eigenen ShippingRateSettings, die über die zugeordneten Länder
 * (oxobject2delivery) ihr Liefergebiet bekommt.
 *
 * @author Johannes Baumann <info@bmnnit.com>
 * @copyright  Johannes Baumann <info@bmnnit.com>
 */
class ViewConfig extends ViewConfig_parent
{
    use SettingsTrait;

    /** Obergrenze, ab der OXPARAMEND als "unbegrenzt" gilt. */
    const BM_OPEN_RANGE = 9999999999;

    /**
     * Liefert das OnlineStore-JSON-LD (schema.org) als JSON-String.
     * Das umschließende <script> setzt das Template.
     *
     * @return string
     */
    public function getShopJsonLd()
    {
        $config = Registry::getConfig();
        $shop = $config->getActiveShop();

        $data = [
            '@context' => 'https://schema.org',
            '@type'    => ['Organization', 'OnlineStore'],
            'name'     => $shop->oxshops__oxname->value,
        ];

        // Firmierung: Setting-Override, sonst Stammdaten (oxcompany).
        $legalName = $this->bmSettingString('bmJsonLdLegalName');
        if ($legalName === '') {
            $legalName = trim((string) $shop->oxshops__oxcompany->value);
        }
        if ($legalName !== '') {
            $data['legalName'] = $legalName;
        }

        $data['url'] = $this->getHomeLink();

        // Marke: Setting-Override, sonst Shop-Name.
        $brand = $this->bmSettingString('bmJsonLdBrand');
        if ($brand === '') {
            $brand = (string) $shop->oxshops__oxname->value;
        }
        if ($brand !== '') {
            $data['brand'] = ['@type' => 'Brand', 'name' => $brand];
        }

        // Gründer: Setting-Override, sonst Stammdaten (Vor-/Nachname).
        $founder = $this->bmSettingString('bmJsonLdFounder');
        if ($founder === '') {
            $founder = trim(preg_replace('/\s+/', ' ', $shop->oxshops__oxfname->value . ' ' . $shop->oxshops__oxlname->value));
        }
        if ($founder !== '') {
            $data['founder'] = ['@type' => 'Person', 'name' => $founder];
        }

        // sameAs: Theme-Social-Profile + zusätzliche URLs aus dem Setting.
        $sameAs = array_merge($this->bmGetSocialProfiles(), $this->bmGetExtraSameAs());
        if ($sameAs) {
            $data['sameAs'] = array_values(array_unique($sameAs));
        }

        $logo = $this->bmGetLogoUrl();
        if ($logo !== '') {
            $data['logo'] = $logo;
        }

        $contactPoint = $this->bmGetContactPoint($shop);
        if ($contactPoint) {
            $data['contactPoint'] = $contactPoint;
        }

        $vatId = trim((string) $shop->oxshops__oxvatnumber->value);
        if ($vatId !== '') {
            $data['vatID'] = $vatId;
        }

        $certifications = $this->bmGetCertifications();
        if ($certifications) {
            $data['hasCertification'] = $certifications;
        }

        // Versandservices nur auf Wunsch (Setting), Default aus.
        if ($this->bmSettingBool('bmJsonLdShipping')) {
            $services = $this->bmGetShippingServices();
            if ($services) {
                $data['hasShippingService'] = $services;
            }
        }

        return json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    /**
     * Baut die hasShippingService-Liste: eine ShippingRateSettings je aktiver
     * Lieferkosten-Regel, in OXSORT-Reihenfolge.
     *
     * @return array
     */
    protected function bmGetShippingServices()
    {
        $currency = $this->bmGetCurrencyName();

        $db = DatabaseProvider::getDb(DatabaseProvider::FETCH_MODE_ASSOC);
        $rows = $db->getAll(
            "SELECT d.OXID, d.OXTITLE, d.OXADDSUM, d.OXDELTYPE, d.OXPARAM, d.OXPARAMEND, d.OXSORT, c.OXISOALPHA2
               FROM oxdelivery d
               INNER JOIN oxobject2delivery o2d ON o2d.OXDELIVERYID = d.OXID AND o2d.OXTYPE = 'oxcountry'
               INNER JOIN oxcountry c ON c.OXID = o2d.OXOBJECTID AND c.OXACTIVE = 1
              WHERE d.OXACTIVE = 1
              ORDER BY d.OXSORT"
        );

        if (!$rows) {
            return [];
        }

        // Regeln einsammeln und Länder je Regel aggregieren (Reihenfolge = OXSORT).
        $deliveries = [];
        foreach ($rows as $row) {
            $id = $row['OXID'];
            if (!isset($deliveries[$id])) {
                $deliveries[$id] = [
                    'title'     => trim($row['OXTITLE']),
                    'addsum'    => (float) $row['OXADDSUM'],
                    'type'      => $row['OXDELTYPE'],
                    'from'      => (float) $row['OXPARAM'],
                    'to'        => (float) $row['OXPARAMEND'],
                    'countries' => [],
                ];
            }
            $deliveries[$id]['countries'][$row['OXISOALPHA2']] = true;
        }

        $services = [];
        foreach ($deliveries as $delivery) {
            $services[] = $this->bmBuildShippingRate($delivery, $currency);
        }

        return $services;
    }

    /**
     * Erzeugt eine ShippingRateSettings aus einer einzelnen Lieferkosten-Regel.
     *
     * @param array  $delivery
     * @param string $currency
     *
     * @return array
     */
    protected function bmBuildShippingRate(array $delivery, $currency)
    {
        $iso = array_keys($delivery['countries']);
        sort($iso);

        $entry = [
            '@type'               => 'ShippingRateSettings',
            'name'                => $delivery['title'],
            'shippingDestination' => [
                '@type'          => 'DefinedRegion',
                'addressCountry' => count($iso) === 1 ? $iso[0] : $iso,
            ],
        ];

        // Frei-ab-Schwelle: preisbasierte Regel ohne Aufschlag.
        if ($delivery['type'] === 'p' && $delivery['addsum'] == 0.0) {
            $entry['shippingRate'] = $this->bmMoney(0, $currency);
            $entry['freeShippingThreshold'] = [
                '@type'         => 'DeliveryChargeSpecification',
                'price'         => number_format($delivery['from'], 2, '.', ''),
                'priceCurrency' => $currency,
            ];

            return $entry;
        }

        $entry['shippingRate'] = $this->bmMoney($delivery['addsum'], $currency);

        // Gewichtsstaffel -> eligibleQuantity in Kilogramm (KGM).
        if ($delivery['type'] === 'w') {
            $quantity = ['@type' => 'QuantitativeValue'];
            if ($delivery['from'] > 0) {
                $quantity['minValue'] = $this->bmNumber($delivery['from']);
            }
            if ($delivery['to'] > 0 && $delivery['to'] < self::BM_OPEN_RANGE) {
                $quantity['maxValue'] = $this->bmNumber($delivery['to']);
            }
            $quantity['unitCode'] = 'KGM';

            $entry['eligibleQuantity'] = $quantity;
        }

        return $entry;
    }

    /**
     * MonetaryAmount-Knoten mit zwei Nachkommastellen.
     *
     * @param float|int $value
     * @param string    $currency
     *
     * @return array
     */
    protected function bmMoney($value, $currency)
    {
        return [
            '@type'    => 'MonetaryAmount',
            'value'    => number_format((float) $value, 2, '.', ''),
            'currency' => $currency,
        ];
    }

    /**
     * Liefert ganze Zahlen als int, sonst als float (für saubere kg-Werte).
     *
     * @param float $value
     *
     * @return int|float
     */
    protected function bmNumber($value)
    {
        return ($value == (int) $value) ? (int) $value : (float) $value;
    }

    /**
     * Aktiver Währungsname, Fallback EUR.
     *
     * @return string
     */
    protected function bmGetCurrencyName()
    {
        $currencyObj = Registry::getConfig()->getActShopCurrencyObject();

        return ($currencyObj && !empty($currencyObj->name)) ? $currencyObj->name : 'EUR';
    }

    /**
     * sameAs: gesetzte Social-Profil-URLs aus den Theme-Einstellungen.
     * getViewThemeParam liefert den für das aktive Theme aufgelösten Wert.
     *
     * @return array
     */
    protected function bmGetSocialProfiles()
    {
        $params = ['sFacebookUrl', 'sInstagramUrl', 'sYouTubeUrl', 'sPinterestUrl', 'sTwitterUrl'];

        $profiles = [];
        foreach ($params as $param) {
            $url = trim((string) $this->getViewThemeParam($param));
            if ($url !== '') {
                $profiles[] = $url;
            }
        }

        return $profiles;
    }

    /**
     * Zusätzliche sameAs-URLs aus dem Modul-Setting (z.B. Wikipedia).
     *
     * @return array
     */
    protected function bmGetExtraSameAs()
    {
        $urls = [];
        foreach ($this->bmSettingArray('bmJsonLdSameAs') as $url) {
            $url = trim((string) $url);
            if ($url !== '') {
                $urls[] = $url;
            }
        }

        return $urls;
    }

    /**
     * hasCertification aus dem Modul-Setting (JSON-Array von Certification-
     * Objekten). Wird unverändert ins Schema durchgereicht; leer => keine.
     *
     * @return array
     */
    protected function bmGetCertifications()
    {
        $json = trim($this->bmSettingString('bmJsonLdCertifications'));
        if ($json === '') {
            return [];
        }

        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return [];
        }

        // Einzelnes Objekt in ein Array verpacken.
        return isset($decoded[0]) ? $decoded : [$decoded];
    }

    /**
     * Absolute Logo-URL aus dem Theme-Parameter sLogoFile.
     *
     * @return string
     */
    protected function bmGetLogoUrl()
    {
        $logoFile = $this->getViewThemeParam('sLogoFile');
        if (!$logoFile) {
            return '';
        }

        return (string) $this->getImageUrl($logoFile);
    }

    /**
     * ContactPoint aus den Shop-Stammdaten (E-Mail/Telefon).
     *
     * @param object $shop
     *
     * @return array|null
     */
    protected function bmGetContactPoint($shop)
    {
        $email = trim((string) $shop->oxshops__oxinfoemail->value);
        $phone = trim((string) $shop->oxshops__oxtelefon->value);

        if ($email === '' && $phone === '') {
            return null;
        }

        $contact = [
            '@type'       => 'ContactPoint',
            'contactType' => 'Customer Service',
        ];
        if ($email !== '') {
            $contact['email'] = $email;
        }
        if ($phone !== '') {
            $contact['telephone'] = $phone;
        }

        return $contact;
    }
}

<?php

namespace Bmnnit\bmJsonLd\Core;

use OxidEsales\Eshop\Core\Registry;

/**
 * Liest Modul-Einstellungen cross-version: OXID 7 über den
 * ModuleSettingService, OXID 6 als Fallback über getConfigParam.
 *
 * @author Johannes Baumann <info@bmnnit.com>
 * @copyright  Johannes Baumann <info@bmnnit.com>
 */
trait SettingsTrait
{
    /** Modul-ID für den Setting-Service. */
    protected $bmModuleId = 'bmjsonld';

    /**
     * @param string $name
     * @param string $default
     *
     * @return string
     */
    protected function bmSettingString($name, $default = '')
    {
        $service = $this->bmSettingService();
        if ($service) {
            try {
                $value = (string) $service->getString($name, $this->bmModuleId);
                return $value !== '' ? $value : $default;
            } catch (\Throwable $e) {
                return $default;
            }
        }

        $value = Registry::getConfig()->getConfigParam($name);

        return ($value === null || $value === '') ? $default : (string) $value;
    }

    /**
     * @param string $name
     * @param bool   $default
     *
     * @return bool
     */
    protected function bmSettingBool($name, $default = false)
    {
        $service = $this->bmSettingService();
        if ($service) {
            try {
                return $service->getBoolean($name, $this->bmModuleId);
            } catch (\Throwable $e) {
                return $default;
            }
        }

        $value = Registry::getConfig()->getConfigParam($name);

        return $value === null ? $default : (bool) $value;
    }

    /**
     * @param string $name
     *
     * @return array
     */
    protected function bmSettingArray($name)
    {
        $service = $this->bmSettingService();
        if ($service) {
            try {
                return $service->getCollection($name, $this->bmModuleId);
            } catch (\Throwable $e) {
                return [];
            }
        }

        $value = Registry::getConfig()->getConfigParam($name);

        return is_array($value) ? $value : [];
    }

    /**
     * Liefert den OXID-7-ModuleSettingService oder null (OXID 6).
     *
     * @return object|null
     */
    private function bmSettingService()
    {
        $interface = '\OxidEsales\EshopCommunity\Internal\Framework\Module\Setting\ModuleSettingServiceInterface';
        if (!interface_exists($interface)) {
            return null;
        }

        try {
            return \OxidEsales\EshopCommunity\Internal\Container\ContainerFactory::getInstance()
                ->getContainer()
                ->get($interface);
        } catch (\Throwable $e) {
            return null;
        }
    }
}

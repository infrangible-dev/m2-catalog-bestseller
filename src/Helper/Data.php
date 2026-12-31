<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogBestseller\Helper;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Stores;

/**
 * Settings of the bestsellers.
 */
class Data
{
    private const CONFIG_PATH = 'infrangible_catalogbestseller/';

    private const DEFAULT_DAYS = 90;

    private const DEFAULT_MINIMUM_QUANTITY = 2;

    private const DEFAULT_PRODUCT_COUNT = 4;

    /**
     * @param Stores $storeHelper
     * @param Variables $variables
     */
    public function __construct(protected Stores $storeHelper, protected Variables $variables)
    {
    }

    /**
     * Tells whether the products are collected and shown in the store.
     *
     * @param int|null $storeId null for the current store
     *
     * @return bool
     */
    public function isEnabled(?int $storeId = null): bool
    {
        return $this->storeHelper->getStoreConfigFlag(self::CONFIG_PATH . 'general/enabled', false, $storeId);
    }

    /**
     * Returns the age of the orders in days.
     *
     * @param int $storeId
     *
     * @return int
     */
    public function getDays(int $storeId): int
    {
        return $this->getNumber('general/days', self::DEFAULT_DAYS, $storeId);
    }

    /**
     * Returns the quantity that must have been sold.
     *
     * @param int $storeId
     *
     * @return int
     */
    public function getMinimumQuantity(int $storeId): int
    {
        return $this->getNumber('general/minimum_quantity', self::DEFAULT_MINIMUM_QUANTITY, $storeId);
    }

    /**
     * Tells whether the bestsellers are shown on the category pages of the current store.
     *
     * @return bool
     */
    public function isShownInCategories(): bool
    {
        return $this->isEnabled() &&
            $this->storeHelper->getStoreConfigFlag(self::CONFIG_PATH . 'category_page/enabled');
    }

    /**
     * Returns the highest number of products on the category pages of the current store.
     *
     * @return int
     */
    public function getProductCount(): int
    {
        return $this->getNumber('category_page/product_count', self::DEFAULT_PRODUCT_COUNT);
    }

    /**
     * Returns a setting as positive number, or the default without a valid one.
     *
     * @param string $field
     * @param int $defaultValue
     * @param int|null $storeId
     *
     * @return int
     */
    private function getNumber(string $field, int $defaultValue, ?int $storeId = null): int
    {
        $value = trim(
            $this->variables->stringValueOrDefault(
                $this->storeHelper->getStoreConfig(self::CONFIG_PATH . $field, '', false, $storeId)
            )
        );

        return ctype_digit($value) && (int)$value > 0 ? (int)$value : $defaultValue;
    }
}

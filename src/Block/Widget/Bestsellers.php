<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogBestseller\Block\Widget;

use Infrangible\CatalogBestseller\Block\Products;
use Magento\Widget\Block\BlockInterface;

/**
 * The widget with the bestsellers of a category or the whole shop.
 */
class Bestsellers extends Products implements BlockInterface
{
    private const DEFAULT_PRODUCT_COUNT = 4;

    /**
     * Returns the number of products of the widget.
     *
     * @return int
     */
    protected function getProductCount(): int
    {
        if (! $this->bestsellerHelper->isEnabled()) {
            return 0;
        }

        $count = $this->getData('product_count');

        return is_numeric($count) && (int)$count > 0 ? (int)$count : self::DEFAULT_PRODUCT_COUNT;
    }

    /**
     * Returns the ID of the category of the widget, or of the current one.
     *
     * @return int 0 for the whole shop
     */
    protected function getCategoryId(): int
    {
        // the widget saves the category like "category/12"
        $category = str_replace('category/', '', $this->variables->stringValueOrDefault($this->getData('category')));

        return is_numeric($category) ? (int)$category : parent::getCategoryId();
    }

    /**
     * Returns the heading of the list.
     *
     * @return string
     */
    public function getTitle(): string
    {
        $title = trim($this->variables->stringValueOrDefault($this->getData('title')));

        return $title === '' ? parent::getTitle() : $title;
    }
}

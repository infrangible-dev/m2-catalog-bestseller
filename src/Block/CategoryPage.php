<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogBestseller\Block;

/**
 * The bestsellers of a category on its page.
 */
class CategoryPage extends Products
{
    /**
     * Returns the number of products of the settings, or 0 if the list is disabled or not on the first page.
     *
     * @return int
     */
    protected function getProductCount(): int
    {
        $page = $this->getRequest()->getParam('p');

        if (is_numeric($page) && (int)$page > 1) {
            return 0;
        }

        return $this->bestsellerHelper->isShownInCategories() ? $this->bestsellerHelper->getProductCount() : 0;
    }
}

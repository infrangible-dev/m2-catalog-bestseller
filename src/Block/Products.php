<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogBestseller\Block;

use FeWeDev\Base\Variables;
use Infrangible\CatalogBestseller\Helper\Data;
use Infrangible\CatalogBestseller\Model\ResourceModel\Bestseller;
use Infrangible\CatalogProductListBlock\Block\Products as ProductListBlock;
use Infrangible\CatalogProductListBlock\Model\ProductLoader;
use Infrangible\CatalogProductListBlock\Model\ProductRenderer;
use Infrangible\Core\Helper\Registry;
use Infrangible\Core\Helper\Stores;
use Magento\Catalog\Model\Category;
use Magento\Framework\View\Element\Template;

/**
 * List of the bestsellers.
 */
abstract class Products extends ProductListBlock
{
    /**
     * @param Template\Context $context
     * @param ProductLoader $productLoader
     * @param ProductRenderer $productRenderer
     * @param Data $bestsellerHelper
     * @param Bestseller $bestsellerResource
     * @param Stores $storeHelper
     * @param Registry $registryHelper
     * @param Variables $variables
     * @param array $data
     *
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Template\Context $context,
        ProductLoader $productLoader,
        ProductRenderer $productRenderer,
        protected Data $bestsellerHelper,
        protected Bestseller $bestsellerResource,
        protected Stores $storeHelper,
        protected Registry $registryHelper,
        protected Variables $variables,
        array $data = []
    ) {
        parent::__construct($context, $productLoader, $productRenderer, $data);
    }

    /**
     * Returns the ID of the category whose bestsellers are shown.
     *
     * @return int 0 for the whole shop
     */
    protected function getCategoryId(): int
    {
        $category = $this->registryHelper->registry('current_category');

        return $category instanceof Category ? $this->variables->intValue($category->getId()) : 0;
    }

    /**
     * Returns the IDs of the products, the most frequently sold ones first.
     *
     * @param int $limit
     *
     * @return int[]
     */
    protected function getProductIds(int $limit): array
    {
        return $this->bestsellerResource->getProductIds(
            $this->storeHelper->getStoreId(),
            $this->getCategoryId(),
            $limit
        );
    }

    /**
     * Returns the heading of the list.
     *
     * @return string
     */
    public function getTitle(): string
    {
        return __('Bestsellers')->render();
    }
}

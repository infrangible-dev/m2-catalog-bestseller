<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogBestseller\Model\ResourceModel;

use Exception;
use FeWeDev\Base\Variables;
use Magento\Catalog\Model\Indexer\Category\Product\TableMaintainer;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Sales\Model\Order;

/**
 * Counts the sold products and stores the result per store.
 */
class Bestseller
{
    private const TABLE = 'infrangible_catalog_bestseller';

    private const SECONDS_PER_DAY = 86400;

    private const ROWS_PER_INSERT = 1000;

    /** Orders that were not paid or not delivered. */
    private const IGNORED_STATES = [Order::STATE_CANCELED, Order::STATE_PENDING_PAYMENT];

    /** The sold quantity without the canceled and refunded one. */
    private const QUANTITY = 'SUM(item.qty_ordered - item.qty_canceled - item.qty_refunded)';

    /**
     * @param ResourceConnection $resourceConnection
     * @param TableMaintainer $tableMaintainer
     * @param Variables $variables
     */
    public function __construct(
        protected ResourceConnection $resourceConnection,
        protected TableMaintainer $tableMaintainer,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the sold quantities of the products.
     *
     * Items of configurable products and bundles count as the product that was added to the cart.
     *
     * @param int $storeId
     * @param int $days age of the orders
     * @param int $minimumQuantity
     *
     * @return array
     * @phpstan-return array<int, float> quantity by product ID
     */
    public function getQuantities(int $storeId, int $days, int $minimumQuantity): array
    {
        $connection = $this->resourceConnection->getConnection('sales');

        $select = $connection->select();

        $select->from(
            ['sales_order' => $this->resourceConnection->getTableName('sales_order', 'sales')],
            []
        );
        $select->join(
            ['item' => $this->resourceConnection->getTableName('sales_order_item', 'sales')],
            'item.order_id = sales_order.entity_id AND item.parent_item_id IS NULL',
            ['product_id', 'quantity' => self::QUANTITY]
        );
        $select->where('sales_order.store_id = ?', $storeId);
        $select->where('sales_order.created_at >= ?', gmdate('Y-m-d H:i:s', time() - $days * self::SECONDS_PER_DAY));
        $select->where('sales_order.state NOT IN (?)', self::IGNORED_STATES);
        $select->where('item.product_id IS NOT NULL');
        $select->group('item.product_id');
        $select->having(self::QUANTITY . ' >= ?', $minimumQuantity);

        $quantities = [];

        foreach ($connection->fetchPairs($select) as $productId => $quantity) {
            $quantities[ $this->variables->intValue($productId) ] = is_numeric($quantity) ? (float)$quantity : 0.0;
        }

        return $quantities;
    }

    /**
     * Replaces the products of a store. Until the end, customers see the previous ones.
     *
     * @param int $storeId
     * @param array $quantities
     *
     * @phpstan-param array<int, float> $quantities quantity by product ID
     *
     * @return void
     * @throws Exception
     */
    public function replaceQuantities(int $storeId, array $quantities): void
    {
        $connection = $this->getConnection();

        $connection->beginTransaction();

        try {
            $connection->delete($this->getTable(), ['store_id = ?' => $storeId]);

            foreach (array_chunk($quantities, self::ROWS_PER_INSERT, true) as $chunk) {
                $connection->insertMultiple(
                    $this->getTable(),
                    array_map(
                        static fn (int $productId, float $quantity): array => [
                            'store_id'   => $storeId,
                            'product_id' => $productId,
                            'quantity'   => $quantity
                        ],
                        array_keys($chunk),
                        $chunk
                    )
                );
            }

            $connection->commit();
        } catch (Exception $exception) {
            $connection->rollBack();

            throw $exception;
        }
    }

    /**
     * Returns the IDs of the bestsellers, the most frequently sold ones first.
     *
     * @param int $storeId
     * @param int $categoryId 0 for the whole shop; includes the products of the subcategories of anchor categories
     * @param int $limit
     *
     * @return int[]
     */
    public function getProductIds(int $storeId, int $categoryId, int $limit): array
    {
        $connection = $this->getConnection();

        $select = $connection->select();

        $select->from(['bestseller' => $this->getTable()], ['product_id']);

        if ($categoryId > 0) {
            $select->join(
                ['category_product' => $this->tableMaintainer->getMainTable($storeId)],
                'category_product.product_id = bestseller.product_id',
                []
            );
            $select->where('category_product.category_id = ?', $categoryId);
            $select->where('category_product.store_id = ?', $storeId);
        }

        $select->where('bestseller.store_id = ?', $storeId);
        $select->order(['bestseller.quantity DESC', 'bestseller.product_id DESC']);
        $select->limit($limit);

        return array_map($this->variables->intValue(...), array_values($connection->fetchCol($select)));
    }

    /**
     * Returns the table of the products.
     *
     * @return string
     */
    private function getTable(): string
    {
        return $this->resourceConnection->getTableName(self::TABLE);
    }

    /**
     * Returns the connection of the products.
     *
     * @return AdapterInterface
     */
    private function getConnection(): AdapterInterface
    {
        return $this->resourceConnection->getConnection();
    }
}

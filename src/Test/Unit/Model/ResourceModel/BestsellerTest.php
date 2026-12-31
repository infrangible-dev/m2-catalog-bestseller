<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogBestseller\Test\Unit\Model\ResourceModel;

use Exception;
use FeWeDev\Base\Variables;
use Infrangible\CatalogBestseller\Model\ResourceModel\Bestseller;
use Magento\Catalog\Model\Indexer\Category\Product\TableMaintainer;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Tests storing the bestsellers.
 */
class BestsellerTest extends TestCase
{
    /**
     * All products are written in several steps within one transaction.
     *
     * @return void
     * @throws Exception
     */
    public function testReplaceQuantities(): void
    {
        $writtenRows = [];

        $connection = $this->createMock(AdapterInterface::class);
        $connection->expects($this->once())->method('beginTransaction');
        $connection->expects($this->once())->method('commit');
        $connection->expects($this->never())->method('rollBack');
        $connection->method('insertMultiple')->willReturnCallback(
            static function (string $table, array $rows) use (&$writtenRows): int {
                $writtenRows[] = $rows;

                return count($rows);
            }
        );

        $this->createResource($connection)->replaceQuantities(3, array_fill(5, 1001, 2.5));

        $this->assertSame([1000, 1], array_map('count', $writtenRows));
        $this->assertSame(['store_id' => 3, 'product_id' => 5, 'quantity' => 2.5], $writtenRows[ 0 ][ 0 ]);
        $this->assertSame(['store_id' => 3, 'product_id' => 1005, 'quantity' => 2.5], $writtenRows[ 1 ][ 0 ]);
    }

    /**
     * An error keeps the previous products.
     *
     * @return void
     * @throws Exception
     */
    public function testError(): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $connection->expects($this->never())->method('commit');
        $connection->expects($this->once())->method('rollBack');
        $connection->method('delete')->willThrowException(new RuntimeException('Lost connection'));

        $this->expectException(RuntimeException::class);

        $this->createResource($connection)->replaceQuantities(1, []);
    }

    /**
     * Creates the resource model.
     *
     * @param AdapterInterface $connection
     *
     * @return Bestseller
     */
    private function createResource(AdapterInterface $connection): Bestseller
    {
        $resourceConnection = $this->createStub(ResourceConnection::class);
        $resourceConnection->method('getConnection')->willReturn($connection);
        $resourceConnection->method('getTableName')->willReturnArgument(0);

        return new Bestseller($resourceConnection, $this->createStub(TableMaintainer::class), new Variables());
    }
}

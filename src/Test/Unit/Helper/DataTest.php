<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogBestseller\Test\Unit\Helper;

use FeWeDev\Base\Variables;
use Infrangible\CatalogBestseller\Helper\Data;
use Infrangible\Core\Helper\Stores;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests reading the settings.
 */
class DataTest extends TestCase
{
    /**
     * Invalid numbers are replaced with the defaults.
     *
     * @param string|null $value
     * @param int $days
     * @param int $minimumQuantity
     * @param int $productCount
     *
     * @dataProvider getNumbers
     * @return void
     */
    #[DataProvider('getNumbers')]
    public function testNumbers(?string $value, int $days, int $minimumQuantity, int $productCount): void
    {
        $storeHelper = $this->createStub(Stores::class);
        $storeHelper->method('getStoreConfig')->willReturn($value);

        $helper = new Data($storeHelper, new Variables());

        $this->assertSame($days, $helper->getDays(1));
        $this->assertSame($minimumQuantity, $helper->getMinimumQuantity(1));
        $this->assertSame($productCount, $helper->getProductCount());
    }

    /**
     * Returns the values of the settings with the expected numbers.
     *
     * @return array<string, array{string|null, int, int, int}>
     */
    public static function getNumbers(): array
    {
        return [
            'number'   => ['7', 7, 7, 7],
            'spaces'   => [' 7 ', 7, 7, 7],
            'zero'     => ['0', 90, 2, 4],
            'negative' => ['-7', 90, 2, 4],
            'text'     => ['seven', 90, 2, 4],
            'missing'  => [null, 90, 2, 4]
        ];
    }

    /**
     * The products are only shown if the module and the list are enabled.
     *
     * @param bool $isEnabled
     * @param bool $isAreaEnabled
     * @param bool $expected
     *
     * @dataProvider getFlags
     * @return void
     */
    #[DataProvider('getFlags')]
    public function testIsShown(bool $isEnabled, bool $isAreaEnabled, bool $expected): void
    {
        $storeHelper = $this->createStub(Stores::class);
        $storeHelper->method('getStoreConfigFlag')->willReturnCallback(
            static fn (string $path): bool => match ($path) {
                'infrangible_catalogbestseller/general/enabled' => $isEnabled,
                'infrangible_catalogbestseller/category_page/enabled' => $isAreaEnabled,
                default => false
            }
        );

        $this->assertSame($expected, (new Data($storeHelper, new Variables()))->isShownInCategories());
    }

    /**
     * Returns the flags of the module and the list with the expected result.
     *
     * @return array<string, array{bool, bool, bool}>
     */
    public static function getFlags(): array
    {
        return [
            'both'        => [true, true, true],
            'only module' => [true, false, false],
            'only area'   => [false, true, false],
            'none'        => [false, false, false]
        ];
    }
}

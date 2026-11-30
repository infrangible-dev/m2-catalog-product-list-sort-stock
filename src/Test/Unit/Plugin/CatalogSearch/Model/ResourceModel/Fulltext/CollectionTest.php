<?php /** @noinspection PhpDeprecationInspection Magento 2.4.6 has no replacement; Magento uses it itself */

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductListSortStock\Test\Unit\Plugin\CatalogSearch\Model\ResourceModel\Fulltext;

use Infrangible\CatalogProductListSortStock\Helper\Data;
use Infrangible\CatalogProductListSortStock\Plugin\CatalogSearch\Model\ResourceModel\Fulltext\Collection;
use Magento\CatalogInventory\Api\StockConfigurationInterface;
use Magento\CatalogSearch\Model\ResourceModel\Fulltext\Collection as Subject;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\InventoryCatalogApi\Model\SortableBySaleabilityInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Tests when the sort order by stock is added to the product lists.
 */
class CollectionTest extends TestCase
{
    /**
     * Returns the plugin with the setting of the module, "Display Out of Stock Products" and the search engine.
     *
     * @param bool $enabled
     * @param bool $showOutOfStock
     * @param bool $sortableBySaleability
     *
     * @return Collection
     */
    private function createPlugin(
        bool $enabled,
        bool $showOutOfStock = true,
        bool $sortableBySaleability = true
    ): Collection {
        $scopeConfig = $this->createStub(ScopeConfigInterface::class);
        $scopeConfig->method('isSetFlag')->willReturnCallback(
            fn(string $path): bool => $path === Data::XML_PATH_ENABLED && $enabled
        );

        $stockConfiguration = $this->createStub(StockConfigurationInterface::class);
        $stockConfiguration->method('isShowOutOfStock')->willReturn($showOutOfStock);

        $sortableBySaleabilityProvider = $this->createStub(SortableBySaleabilityInterface::class);
        $sortableBySaleabilityProvider->method('isSortableBySaleability')->willReturn($sortableBySaleability);

        return new Collection(new Data($scopeConfig), $stockConfiguration, $sortableBySaleabilityProvider);
    }

    /**
     * Returns a collection that keeps its flags and expects the given number of sort orders by stock.
     *
     * @param int $expectedSortOrders
     *
     * @return Subject&MockObject
     */
    private function createSubject(int $expectedSortOrders): Subject
    {
        /** @var array<string, mixed> $flags */
        $flags = [];

        $subject = $this->createMock(Subject::class);
        $subject->method('getFlag')->willReturnCallback(
            function (string $flag) use (&$flags): mixed {
                return $flags[ $flag ] ?? null;
            }
        );
        $subject->method('setFlag')->willReturnCallback(
            function (string $flag, mixed $value) use (&$flags, $subject): Subject {
                $flags[ $flag ] = $value;

                return $subject;
            }
        );
        $subject->expects($this->exactly($expectedSortOrders))->method('setOrder')->with(
            SortableBySaleabilityInterface::IS_OUT_OF_STOCK,
            Subject::SORT_ORDER_ASC
        );

        return $subject;
    }

    /**
     * If enabled, out of stock products are sorted to the end once, before the sort order of the customer.
     */
    public function testAddsTheSortOrderByStockOnce(): void
    {
        $plugin = $this->createPlugin(true);
        $subject = $this->createSubject(1);

        $plugin->beforeSetOrder($subject, 'position');
        $plugin->beforeSetOrder($subject, 'price');

        $this->assertTrue($subject->getFlag(Collection::FLAG_SORTED_BY_STOCK));
    }

    /**
     * The sort order by stock itself does not add it again.
     */
    public function testIgnoresTheSortOrderByStock(): void
    {
        $subject = $this->createSubject(0);

        $this->createPlugin(true)->beforeSetOrder($subject, SortableBySaleabilityInterface::IS_OUT_OF_STOCK);

        $this->assertNull($subject->getFlag(Collection::FLAG_SORTED_BY_STOCK));
    }

    /**
     * Returns the settings in which out of stock products are not sorted to the end.
     *
     * @return array<string, array{bool, bool, bool}>
     */
    public static function unsortedSettings(): array
    {
        return [
            'module disabled'                  => [false, true, true],
            'out of stock products not shown'  => [true, false, true],
            'search index without stock field' => [true, true, false]
        ];
    }

    /**
     * The sort order by stock is only added if the module is enabled, out of stock products are shown and the search
     * index has the field "is_out_of_stock".
     *
     * @dataProvider unsortedSettings
     *
     * @param bool $enabled
     * @param bool $showOutOfStock
     * @param bool $sortableBySaleability
     */
    #[DataProvider('unsortedSettings')]
    public function testDoesNotSortWithoutTheSettings(
        bool $enabled,
        bool $showOutOfStock,
        bool $sortableBySaleability
    ): void {
        $plugin = $this->createPlugin($enabled, $showOutOfStock, $sortableBySaleability);

        $this->assertFalse($plugin->isSortedByStock());

        $plugin->beforeSetOrder($this->createSubject(0), 'position');
    }
}

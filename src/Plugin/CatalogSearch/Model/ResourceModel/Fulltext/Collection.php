<?php /** @noinspection PhpDeprecationInspection Magento 2.4.6 has no replacement; Magento uses it itself */

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductListSortStock\Plugin\CatalogSearch\Model\ResourceModel\Fulltext;

use Infrangible\CatalogProductListSortStock\Helper\Data;
use Magento\CatalogInventory\Api\StockConfigurationInterface;
use Magento\CatalogSearch\Model\ResourceModel\Fulltext\Collection as Subject;
use Magento\InventoryCatalogApi\Model\SortableBySaleabilityInterface;

/**
 * Sorts out of stock products to the end of the product lists, before the sort order chosen by the customer.
 *
 * The search engine sorts and pages the product lists, so the sort order by the field "is_out_of_stock", which the
 * inventory modules of Magento add to the search index, is added before the first sort order of the collection.
 * Magento itself does this only in the search results and in categories with the automatic sorting "Move out of stock
 * to bottom" of Adobe Commerce.
 */
class Collection
{
    /** The flag of the collection that is set as soon as the sort order by stock was added. */
    public const FLAG_SORTED_BY_STOCK = 'infrangible_sorted_by_stock';

    /**
     * @param Data $helper
     * @param StockConfigurationInterface $stockConfiguration
     * @param SortableBySaleabilityInterface $sortableBySaleability
     */
    public function __construct(
        protected Data $helper,
        protected StockConfigurationInterface $stockConfiguration,
        protected SortableBySaleabilityInterface $sortableBySaleability
    ) {
    }

    /**
     * Adds the sort order by stock before the first sort order of the collection.
     *
     * @param Subject $subject
     * @param mixed $attribute
     *
     * @return void
     */
    public function beforeSetOrder(Subject $subject, mixed $attribute): void
    {
        if ($attribute === SortableBySaleabilityInterface::IS_OUT_OF_STOCK
            || $subject->getFlag(self::FLAG_SORTED_BY_STOCK)
            || ! $this->isSortedByStock()) {

            return;
        }

        $subject->setFlag(self::FLAG_SORTED_BY_STOCK, true);
        $subject->setOrder(SortableBySaleabilityInterface::IS_OUT_OF_STOCK, Subject::SORT_ORDER_ASC);
    }

    /**
     * Checks whether out of stock products are sorted to the end in the current store.
     *
     * Out of stock products are only in the product lists if "Display Out of Stock Products" is enabled, and the
     * search index only has the field "is_out_of_stock" with the inventory modules for the search engine.
     *
     * @return bool
     */
    public function isSortedByStock(): bool
    {
        return $this->helper->isEnabled()
            && $this->stockConfiguration->isShowOutOfStock()
            && $this->sortableBySaleability->isSortableBySaleability();
    }
}

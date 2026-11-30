<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductListSortStock\Test\Unit\Helper;

use Infrangible\CatalogProductListSortStock\Helper\Data;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\TestCase;

/**
 * Tests the setting of the module.
 */
class DataTest extends TestCase
{
    /**
     * The setting is read for the given store.
     */
    public function testReadsTheSettingOfTheStore(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->expects($this->exactly(2))->method('isSetFlag')->willReturnCallback(
            fn(string $path, string $scope, int|string|null $storeId): bool => $path === Data::XML_PATH_ENABLED
                && $scope === ScopeInterface::SCOPE_STORE
                && $storeId === 2
        );

        $helper = new Data($scopeConfig);

        $this->assertTrue($helper->isEnabled(2));
        $this->assertFalse($helper->isEnabled(3));
    }
}

<?php

declare(strict_types=1);

namespace Yireo\CatalogUtils\Test\Integration\Repository;

use Magento\Framework\Api\Search\SearchCriteria;
use Magento\Framework\App\ObjectManager;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;
use Yireo\CatalogUtils\Repository\CommonSearchCriteria;
use Yireo\CatalogUtils\Repository\CommonSearchCriteriaBuilder;

class CommonSearchCriteriaBuilderTest extends TestCase
{
    public function testCreateReturnsCommonSearchCriteria(): void
    {
        $searchCriteria = $this->getBuilder()->create();

        $this->assertInstanceOf(CommonSearchCriteria::class, $searchCriteria);
        $this->assertInstanceOf(SearchCriteria::class, $searchCriteria);
    }

    public function testAddWebsiteIdFilterForAdminStoreReturnsFalse(): void
    {
        $storeManager = ObjectManager::getInstance()->get(StoreManagerInterface::class);
        $originalStoreId = $storeManager->getStore()->getId();
        $storeManager->setCurrentStore('admin');

        try {
            $builder = $this->getBuilder();
            $this->assertFalse($builder->addWebsiteIdFilter());
            $this->assertSame([], $builder->create()->getFilterGroups());
        } finally {
            $storeManager->setCurrentStore($originalStoreId);
        }
    }

    private function getBuilder(): CommonSearchCriteriaBuilder
    {
        return ObjectManager::getInstance()->create(CommonSearchCriteriaBuilder::class);
    }
}

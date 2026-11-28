<?php

declare(strict_types=1);

namespace Yireo\CatalogUtils\Test\Integration\Repository;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Type;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Product as ProductResource;
use Magento\Framework\Api\Filter;
use Magento\Framework\Api\ObjectFactory;
use Magento\Framework\Api\Search\FilterGroupBuilder;
use Magento\Framework\Api\Search\SearchCriteria;
use Magento\Framework\Api\SortOrderBuilder;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Exception\NotFoundException;
use Magento\Framework\Exception\StateException;
use Magento\Framework\Registry;
use Magento\Store\Api\StoreRepositoryInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;
use Yireo\CatalogUtils\Repository\ProductRepository;
use Yireo\CatalogUtils\Repository\ProductSearchCriteria;
use Yireo\CatalogUtils\Repository\ProductSearchCriteriaBuilder;

class ProductRepositoryTest extends TestCase
{
    /**
     * @magentoDataFixture Magento/Catalog/_files/product_simple.php
     * @throws CouldNotSaveException
     * @throws InputException
     * @throws StateException
     * @throws NotFoundException
     */
    public function testFetchingSingleProductAndSavingIt()
    {
        $repository = $this->getProductRepository();
        $product = $repository->getFirstProductInListing($repository->getSearchCriteriaBuilder());
        $productId = $product->getId();
        $productSku = $product->getSku();
        $this->assertTrue($productId > 0);
        $this->assertNotEmpty($productSku);

        $product->setPrice(42);
        $repository->save($product);
        $product = $repository->getById($productId);
        $this->assertEquals($productSku, $product->getSku());
    }

    public function testGetSearchCriteriaBuilderReturnsNewInstances(): void
    {
        $repository = $this->getProductRepository();
        $firstBuilder = $repository->getSearchCriteriaBuilder();
        $secondBuilder = $repository->getSearchCriteriaBuilder();

        $this->assertInstanceOf(ProductSearchCriteriaBuilder::class, $firstBuilder);
        $this->assertNotSame($firstBuilder, $secondBuilder);
    }

    /**
     * @magentoDataFixture Magento/Catalog/_files/product_simple.php
     */
    public function testGetBySku(): void
    {
        $product = $this->getProductRepository()->getBySku('simple');
        $this->assertSame('simple', $product->getSku());
        $this->assertTrue($product->getId() > 0);
    }

    /**
     * @magentoDbIsolation enabled
     */
    public function testCreateSaveAndDeleteNewProduct(): void
    {
        $repository = $this->getProductRepository();
        $product = $repository->createNewProduct(['data' => [
            'sku' => 'catalogutils-new',
            'name' => 'CatalogUtils New Product',
            'type_id' => Type::TYPE_SIMPLE,
            'attribute_set_id' => 4,
            'price' => 10,
            'visibility' => Visibility::VISIBILITY_BOTH,
            'status' => Status::STATUS_ENABLED,
            'website_ids' => [1],
        ]]);
        $this->assertSame('catalogutils-new', $product->getSku());
        $this->assertEmpty($product->getId());

        $repository->save($product);

        $savedProduct = $repository->getBySku('catalogutils-new');
        $this->assertTrue($savedProduct->getId() > 0);
        $this->assertSame('CatalogUtils New Product', $savedProduct->getName());

        $registry = ObjectManager::getInstance()->get(Registry::class);
        $registry->unregister('isSecureArea');
        $registry->register('isSecureArea', true);
        try {
            $this->assertTrue($repository->deleteById('catalogutils-new'));
        } finally {
            $registry->unregister('isSecureArea');
        }

        $this->expectException(NoSuchEntityException::class);
        $repository->get('catalogutils-new', false, null, true);
    }

    /**
     * @magentoDataFixture Magento/Catalog/_files/product_simple.php
     */
    public function testGetFirstProductInListingThrowsExceptionWithoutResults(): void
    {
        $repository = $this->getProductRepository();
        $searchCriteriaBuilder = $repository->getSearchCriteriaBuilder();
        $searchCriteriaBuilder->addFilter(new Filter([
            Filter::KEY_FIELD => 'sku',
            Filter::KEY_CONDITION_TYPE => 'eq',
            Filter::KEY_VALUE => 'does-not-exist',
        ]));

        $this->expectException(NotFoundException::class);
        $repository->getFirstProductInListing($searchCriteriaBuilder);
    }

    public function testRepositoryIsResolvableAndImplementsInterface(): void
    {
        $this->assertInstanceOf(ProductRepositoryInterface::class, $this->getProductRepository());
    }

    /**
     * @magentoDbIsolation disabled
     * @magentoDataFixture Magento/Catalog/_files/products_with_websites_and_stores.php
     */
    public function testGetWithStoreIdReturnsStoreSpecificData(): void
    {
        $storeId = (int)ObjectManager::getInstance()->get(StoreRepositoryInterface::class)->get('default')->getId();
        $repository = $this->getProductRepository();
        $product = $repository->get('simple-1', false, $storeId, true);
        $this->assertInstanceOf(Product::class, $product);
        $product->setStoreId($storeId)->setName('CatalogUtils Store Name');
        ObjectManager::getInstance()->get(ProductResource::class)->saveAttribute($product, 'name');

        $this->assertSame('CatalogUtils Store Name', $repository->get('simple-1', false, $storeId, true)->getName());
        $this->assertSame('Simple Product', $repository->get('simple-1', false, 0, true)->getName());
    }

    /**
     * @magentoDataFixture Magento/Catalog/_files/product_simple.php
     */
    public function testGetByIdWithForceReload(): void
    {
        $repository = $this->getProductRepository();
        $productId = (int)$repository->getBySku('simple')->getId();
        $originalName = $repository->getById($productId)->getName();

        $repository->getById($productId)->setName('Unsaved name');
        $this->assertSame('Unsaved name', $repository->getById($productId)->getName());
        $this->assertSame($originalName, $repository->getById($productId, false, null, true)->getName());
    }

    /**
     * @magentoDataFixture Magento/Catalog/_files/multiple_products.php
     */
    public function testGetFirstProductInListingWithStatusFilterAndSort(): void
    {
        $repository = $this->getProductRepository();
        $builder = $repository->getSearchCriteriaBuilder();
        $builder->addFilter(new Filter([
            Filter::KEY_FIELD => 'sku',
            Filter::KEY_CONDITION_TYPE => 'in',
            Filter::KEY_VALUE => ['simple1', 'simple2', 'simple3'],
        ]));
        $builder->addStatusFilter(Status::STATUS_ENABLED);
        $builder->addSortByPrimaryKey();

        $this->assertSame('simple2', $repository->getFirstProductInListing($builder)->getSku());
    }

    /**
     * @magentoDataFixture Magento/Catalog/_files/multiple_products.php
     */
    public function testGetFirstProductInListingRequestsFirstPage(): void
    {
        $objectManager = ObjectManager::getInstance();
        $builder = new class(
            $objectManager->get(ObjectFactory::class),
            $objectManager->create(FilterGroupBuilder::class),
            $objectManager->create(SortOrderBuilder::class),
            $objectManager->get(StoreManagerInterface::class)
        ) extends ProductSearchCriteriaBuilder {
            public ?SearchCriteria $createdSearchCriteria = null;

            public function create()
            {
                $this->createdSearchCriteria = parent::create();
                return $this->createdSearchCriteria;
            }
        };

        $this->getProductRepository()->getFirstProductInListing($builder);

        $this->assertInstanceOf(ProductSearchCriteria::class, $builder->createdSearchCriteria);
        $this->assertSame(1, $builder->createdSearchCriteria->getCurrentPage());
        $this->assertSame(1, $builder->createdSearchCriteria->getPageSize());
    }

    /**
     * @return ProductRepository
     */
    private function getProductRepository(): ProductRepository
    {
        return ObjectManager::getInstance()->get(ProductRepository::class);
    }
}

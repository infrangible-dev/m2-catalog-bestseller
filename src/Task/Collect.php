<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogBestseller\Task;

use Exception;
use FeWeDev\Base\Variables;
use Infrangible\CatalogBestseller\Helper\Data;
use Infrangible\CatalogBestseller\Model\ResourceModel\Bestseller;
use Infrangible\Core\Helper\Registry;
use Infrangible\Core\Helper\Stores;
use Infrangible\SimpleMail\Model\MailFactory;
use Infrangible\Task\Helper\Data as TaskHelper;
use Infrangible\Task\Model\ResourceModel\RunFactory as RunResourceFactory;
use Infrangible\Task\Model\RunFactory;
use Infrangible\Task\Task\Base;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Store\Model\Store;
use Psr\Log\LoggerInterface;

/**
 * Collects the best-selling products.
 *
 * Runs for all stores (admin store) or for the store of the run. In test mode, it only counts the products.
 */
class Collect extends Base
{
    /** @var bool */
    private bool $emptyRun = true;

    /**
     * @param File $file
     * @param Registry $registryHelper
     * @param TaskHelper $helper
     * @param LoggerInterface $logging
     * @param DirectoryList $directoryList
     * @param RunFactory $runFactory
     * @param RunResourceFactory $runResourceFactory
     * @param MailFactory $mailFactory
     * @param Variables $variables
     * @param Stores $storeHelper
     * @param Data $bestsellerHelper
     * @param Bestseller $bestsellerResource
     */
    public function __construct(
        File $file,
        Registry $registryHelper,
        TaskHelper $helper,
        LoggerInterface $logging,
        DirectoryList $directoryList,
        RunFactory $runFactory,
        RunResourceFactory $runResourceFactory,
        MailFactory $mailFactory,
        protected Variables $variables,
        protected Stores $storeHelper,
        protected Data $bestsellerHelper,
        protected Bestseller $bestsellerResource
    ) {
        parent::__construct(
            $file,
            $registryHelper,
            $helper,
            $logging,
            $directoryList,
            $runFactory,
            $runResourceFactory,
            $mailFactory
        );
    }

    /**
     * Resets the result of a previous run.
     *
     * @return void
     */
    protected function prepare(): void
    {
        $this->emptyRun = true;
    }

    /**
     * Collects the products of the stores.
     *
     * @return bool false if the products of a store could not be collected
     * @throws NoSuchEntityException
     */
    protected function runTask(): bool
    {
        $result = true;

        foreach ($this->getStoreIds() as $storeId) {
            $result = $this->processStore($storeId) && $result;
        }

        return $result;
    }

    /**
     * Does nothing after the run.
     *
     * @param bool $success
     *
     * @return void
     */
    protected function dismantle(bool $success): void // phpcs:ignore Magento2.CodeAnalysis.EmptyBlock
    {
        // every store is finished on its own, there is nothing to clean up
    }

    /**
     * Tells whether no products were sold.
     *
     * @return bool
     */
    public function isEmptyRun(): bool
    {
        return $this->emptyRun;
    }

    /**
     * Returns the IDs of the stores of the run.
     *
     * @return int[]
     * @throws NoSuchEntityException
     */
    private function getStoreIds(): array
    {
        if ($this->getStoreCode() !== 'admin') {
            return [$this->variables->intValue($this->storeHelper->getStore($this->getStoreCode())->getId())];
        }

        return array_map(
            fn (Store $store): int => $this->variables->intValue($store->getId()),
            array_values($this->storeHelper->getStores())
        );
    }

    /**
     * Collects the products of a store.
     *
     * @param int $storeId
     *
     * @return bool
     */
    private function processStore(int $storeId): bool
    {
        if (! $this->bestsellerHelper->isEnabled($storeId)) {
            $this->logging->debug(sprintf('Bestsellers are disabled in the store with ID: %d', $storeId));

            return true;
        }

        try {
            $quantities = $this->bestsellerResource->getQuantities(
                $storeId,
                $this->bestsellerHelper->getDays($storeId),
                $this->bestsellerHelper->getMinimumQuantity($storeId)
            );

            $count = count($quantities);

            if (! $this->isTest()) {
                $this->bestsellerResource->replaceQuantities($storeId, $quantities);
            }
        } catch (Exception $exception) {
            $this->logging->error(
                sprintf(
                    'Could not collect the products of the store with ID: %d because: %s',
                    $storeId,
                    $exception->getMessage()
                )
            );

            return false;
        }

        if ($count > 0) {
            $this->emptyRun = false;
        }

        $this->logging->info(sprintf('Found %d sold product(s) in the store with ID: %d', $count, $storeId));

        return true;
    }
}

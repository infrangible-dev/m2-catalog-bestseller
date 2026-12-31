<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogBestseller\Task\Cron;

use Infrangible\Task\Cron\Base;
use Infrangible\CatalogBestseller\Traits\Task;

/**
 * The cron job task_catalog_bestseller, which collects the best-selling products.
 */
class Collect extends Base
{
    use Task;
}

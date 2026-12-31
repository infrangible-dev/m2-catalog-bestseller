<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogBestseller\Console\Command;

use Infrangible\Task\Console\Command\Task;

/**
 * The command task:catalog_bestseller, which collects the best-selling products.
 */
class Collect extends Task
{
    use \Infrangible\CatalogBestseller\Traits\Task;

    /**
     * Returns the class of the script that runs the task.
     *
     * @return string
     */
    protected function getClassName(): string
    {
        return Script\Collect::class;
    }

    /**
     * Returns the description of the command.
     *
     * @return string
     */
    protected function getCommandDescription(): string
    {
        return 'Collect the best-selling products';
    }
}

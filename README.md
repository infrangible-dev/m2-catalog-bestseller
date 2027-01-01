# Infrangible Catalog Bestseller

Shows the best-selling products: the ones of a category on its page, and as a widget the ones of any category or the
whole shop. The products come from the orders of the shop, so nobody has to maintain them.

## How it works

- **Every night**, the module adds up the sold quantities of each product for each store view and stores them, so the
  pages do not have to search the orders.
- **Which orders count:** the ones of the set number of days. Canceled orders and orders that wait for their payment do
  not count, and canceled and refunded pieces are subtracted.
- **Which products are shown:** only products that are enabled, visible in the catalog and can be bought.
- **Categories:** anchor categories also show the bestsellers of their subcategories.
- **Configurable products and bundles** count as the product that was added to the cart, not as their variants. Grouped
  products count as the single products in the order.

On category pages, the list is above the products, only on the first page of the category.

## Widget

The widget **Bestsellers** can be added to CMS pages and blocks or under Content > Widgets, with a title, a category and
the number of products. Without a category, it uses the one of the page, and the whole shop on other pages.

## Configuration

Stores > Configuration > Infrangible Solutions > Bestsellers, per store view. The module is disabled by default.

| Setting                             | Default |
|-------------------------------------|---------|
| General > Enabled                   | No      |
| General > Orders of the Last (Days) | 90      |
| General > Minimum Quantity          | 2       |
| Category Page > Enabled             | Yes     |
| Category Page > Number of Products  | 4       |

## Running

The cron job `task_catalog_bestseller` runs every night at 2:55 in the time zone of the default configuration. The time
can be changed under Stores > Configuration > Tasks > Bestsellers. Infrangible Solutions > Tasks > Runs lists every run
with its log.

To collect the products right away:

```bash
bin/magento task:catalog_bestseller --console
```

With `--test`, the products are only counted. `--store_code=<code>` limits a run to one store view.

Pages in the full page cache show the new products as soon as Magento renews the page.

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer

The list on the storefront is made for Luma and themes based on it.

For the Hyvä theme:
[Infrangible Catalog Product List Block Hyvä](https://www.infrangible.dev/modules/catalog-product-list-block-hyva).

## Installation

```bash
composer require infrangible/m2-catalog-bestseller
bin/magento module:enable Infrangible_CatalogBestseller
bin/magento setup:upgrade
```

In production mode, also run `bin/magento setup:di:compile` and `bin/magento setup:static-content:deploy`.

## License

Infrangible Catalog Bestseller is licensed under the MIT License - see the LICENSE file for details.

# Clay & Current (concept WordPress site)

![CI](https://github.com/Taje-P-A-Thomas/clay-current-wordpress/actions/workflows/ci.yml/badge.svg)

A full WordPress block theme for **Clay & Current**, a small Kingston pottery studio's online shop: WooCommerce runs behind a fully custom design, with glaze variations that keep their own stock and Jamaican delivery zones. It is a concept shop: the business, people, prices and reviews are fictional, nothing is charged, and every page says so.

**Live site:** https://claycurrent.42web.io

Built by Taje Thomas.

## Features

- A filterable catalogue: category, colour, price, in stock and on sale, with sorting
- Product pages where each glaze is a WooCommerce variation with its own price, stock, photo and SKU
- A slide-out bag that adds, updates and removes items without leaving the page (WooCommerce Store API)
- Delivery zones by parish: Kingston & St Andrew and the rest of Jamaica, free delivery over J$15,000, and collection from the studio
- Checkout with bank transfer and pay on delivery, both marked as concept
- If WooCommerce is switched off, the theme's own catalogue, bag and checkout take over, so the shop never breaks
- Prices shown as J$ with no cents, the parish list in the address form, a newsletter list and product structured data

## Stack

WordPress block theme (full site editing) · PHP 7.4+ · JavaScript (vanilla) · CSS · MySQL · schema.org structured data · WooCommerce and the Store API · InfinityFree hosting

## What's custom and what's stock

- **Custom (in this repo):** the whole `clay-current/` block theme (templates, parts, patterns, styles, `theme.json`, scripts and every PHP file in `inc/`), and `mu-plugins/clay-current-enhancements.php` (contrast fixes for section labels, the newsletter text and the footer note, and hidden footer social icons).
- **Stock (not in this repo's custom code):** WordPress itself, WooCommerce (installed on the host), and `ipsum/`, the WordPress team's Ipsum theme (version 1.0), installed alongside as the shared base theme. Ipsum is not checked by PHPCS.

## Folder layout

```
clay-current/                      the Clay & Current block theme
  functions.php              loads the code in inc/
  inc/
    store.php                the shop: loads the parts below and picks the engine
    store/                   catalogue.php, product.php
    store-woo.php            the engine when WooCommerce is active
    store-own.php            the theme's own engine when it isn't
    store-own/               delivery-and-bag.php, checkout.php
    core.php                 loads the shared core below
    core/                    shared core (nearly the same in all five showcase themes)
      setup.php              builds the demo site on activation
      settings.php           Business details screen (hours, contact, currency)
      fields.php             custom fields on posts
      blocks.php             dynamic blocks
      inbox.php, forms.php   working forms: dashboard inbox, REST endpoint, spam traps
      media.php, icons.php, helpers.php, seo.php
    content.php              the demo content built on activation
  templates/, parts/         block templates and template parts
  patterns/                  block patterns (page layouts)
  styles/, theme.json        colours, type and spacing
  assets/                    CSS, JavaScript, fonts and photos
ipsum/                       stock Ipsum theme (shared base, not custom)
mu-plugins/
  clay-current-enhancements.php   site enhancements (loads on its own)
tests/                       PHP tests (php tests/run.php)
phpcs.xml.dist               PHPCS rules
composer.json, composer.lock PHPCS and the WordPress standard
```

## Install

1. Copy `clay-current/` and `ipsum/` into `wp-content/themes/`. Install and activate WooCommerce first if you want it to run the shop (the theme works without it).
2. Activate **Clay & Current** under Appearance > Themes. On activation it builds the whole demo site (pages, menu, sample content and photos).
3. Copy `mu-plugins/clay-current-enhancements.php` into `wp-content/mu-plugins/`; it loads on its own.
4. Change opening hours, contact details and currency under **Business details** in the dashboard.

## Checks

```bash
composer install         # PHP_CodeSniffer with the WordPress coding standard
vendor/bin/phpcs         # WordPress-Extra rules on the custom code (see phpcs.xml.dist)
vendor/bin/phpcbf        # fixes formatting automatically
php tests/run.php        # the tests in tests/
```

GitHub Actions runs a PHP syntax check (PHP 7.4 and 8.3), PHPCS and the tests on every push to main and every pull request (the CI badge above). The tests check that every PHP file stops at once when it is opened directly (block patterns, which only hold page layout, are left out) and that every file the theme loads by path exists.

## Licence

GPL-2.0-or-later (GNU General Public License v2 or later). Copyright (c) 2026 Tajé Pierre André Thomas for his own code; see [LICENSE](LICENSE). Third-party files keep their own licences.

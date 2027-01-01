# Clay & Current (concept WordPress site)

![CI](https://github.com/Taje-P-A-Thomas/clay-current-wordpress/actions/workflows/ci.yml/badge.svg)

A full WordPress block theme for **Clay & Current**, a small Kingston pottery studio's online shop: WooCommerce runs behind a fully custom design, with glaze variations that keep their own stock and Jamaican delivery zones. It is a concept shop: the business, people, prices and reviews are fictional, nothing is charged, and every page says so.

**Live site:** https://claycurrent.42web.io

Designed and Developed by Tajé Pierre André Thomas.

## Screenshots

From the live site, January 2027.

| | |
| --- | --- |
| ![Home: handmade ceramics for the everyday table](docs/screenshots/home.jpg)<br>Home: handmade ceramics for the everyday table | ![Product page with glaze choices](docs/screenshots/product.jpg)<br>Product page with glaze choices |
| ![Custom orders with the check-your-status panel](docs/screenshots/status-check.jpg)<br>Custom orders with the check-your-status panel | |

## Features

- A filterable catalogue: category, colour, price, in stock and on sale, with sorting
- Product pages where each glaze is a WooCommerce variation with its own price, stock, photo and SKU
- A slide-out bag that adds, updates and removes items without leaving the page (WooCommerce Store API)
- Delivery zones by parish: Kingston & St Andrew and the rest of Jamaica, free delivery over J$15,000, and collection from the studio
- Checkout with bank transfer and pay on delivery, both marked as concept
- If WooCommerce is switched off, the theme's own catalogue, bag and checkout take over, so the shop never breaks
- Prices shown as J$ with no cents, the parish list in the address form, a newsletter list and product structured data
- PayPal sandbox test checkout (no real money): a "PayPal (test sandbox)" payment method in the Checkout block
- A status check: every booking, order or message gets a reference (for example CLAY-128) in its thank-you message and email, and visitors enter it with their email under the contact form to see where it stands
- An "at a glance" dashboard widget: for every list, how many are waiting, how many came in this week and in all
- Colours that mean the same thing everywhere: one main action colour for buttons, green for confirmed or done, amber for waiting, grey for closed, and red only for errors (all at WCAG AA contrast)

## Stack

WordPress block theme (full site editing) · PHP 7.4+ · JavaScript (vanilla) · CSS · MySQL · schema.org structured data · WooCommerce and the Store API · InfinityFree hosting

## What's custom and what's stock

- **Custom (in this repo):** the whole `clay-current/` block theme (templates, parts, patterns, styles, `theme.json`, scripts and every PHP file in `inc/`), and `mu-plugins/clay-current-enhancements.php` (contrast fixes for section labels, the newsletter text and the footer note, and hidden footer social icons).
- **PayPal test checkout (in this repo):** `paypal-sandbox-checkout/`, a plugin that adds PayPal sandbox test payments (no real money); see [PayPal test checkout (sandbox)](#paypal-test-checkout-sandbox).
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
      status-check.php       references and the visitor status check (POST /wp-json/<prefix>/v1/check)
      dashboard.php          the "at a glance" dashboard widget
      media.php, icons.php, helpers.php, seo.php
    content.php              the demo content built on activation
  templates/, parts/         block templates and template parts
  patterns/                  block patterns (page layouts)
  styles/, theme.json        colours, type and spacing
  assets/                    CSS, JavaScript, fonts and photos
ipsum/                       stock Ipsum theme (shared base, not custom)
mu-plugins/
  clay-current-enhancements.php   site enhancements (loads on its own)
paypal-sandbox-checkout/     PayPal test checkout plugin (sandbox only, no real money)
tests/                       PHP tests (php tests/run.php)
phpcs.xml.dist               PHPCS rules
composer.json, composer.lock PHPCS and the WordPress standard
```

## Install

1. Copy `clay-current/` and `ipsum/` into `wp-content/themes/`. Install and activate WooCommerce first if you want it to run the shop (the theme works without it).
2. Activate **Clay & Current** under Appearance > Themes. On activation it builds the whole demo site (pages, menu, sample content and photos).
3. Copy `mu-plugins/clay-current-enhancements.php` into `wp-content/mu-plugins/`; it loads on its own.
4. Change opening hours, contact details and currency under **Business details** in the dashboard.
5. Optional: install `paypal-sandbox-checkout/` for PayPal test payments, as described under [PayPal test checkout (sandbox)](#paypal-test-checkout-sandbox).

## PayPal test checkout (sandbox)

`paypal-sandbox-checkout/` is a small plugin that adds **PayPal sandbox test payments**: no real money moves, it only ever talks to PayPal's sandbox, and every payment box says "Test only: PayPal sandbox, no real money. Pay with a PayPal sandbox buyer account." The same plugin runs on all of Taje's WordPress concept sites, and this repo's copy holds only the parts this site uses.

**What visitors see on this site**

- **Shop (WooCommerce, Checkout block):** "PayPal (test sandbox)" is listed in the Checkout block next to bank transfer and pay on delivery. The order is placed as pending, and the next page shows the PayPal test buttons for the order total.

Amounts are always worked out on the server from the site's own records (never taken from the browser). Prices in J$ are charged in US$ at a fixed demo rate, US$1 = J$155, and both amounts are shown. PayPal must report the payment as completed, in US$, for exactly that amount and reference before anything is marked paid, and each PayPal payment can be used only once. If the host can't reach PayPal, the visitor is told so and nothing is marked paid.

**Taje's steps**

1. **Install the plugin.** Zip the `paypal-sandbox-checkout/` folder (or use the ready-made `paypal-sandbox-checkout.zip`), then in WordPress go to **Plugins > Add New Plugin > Upload Plugin**, choose the zip, click **Install Now** and **Activate**. Until the keys are saved it does nothing visible: the site works exactly as before.
2. **Get sandbox keys.** On developer.paypal.com open **Apps & Credentials**, switch to **Sandbox**, and open (or create) an app. Copy its **Client ID** and **Secret**.
3. **Save them.** In WordPress go to **Settings > PayPal test checkout**, paste both and click **Save keys**. The secret is never shown again (the box just says it is saved). Click **Check connection**: "Connected" means this host can reach PayPal; "PayPal couldn't be reached from this host" means the host blocks calls out to PayPal, and the buttons would not work there.
4. **Turn on the payment method.** Go to **WooCommerce > Settings > Payments** and switch on **PayPal (test sandbox)**.
5. **Test it** with a sandbox buyer (personal) account from **Testing Tools > Sandbox Accounts** on developer.paypal.com. Paid test payments are listed at the bottom of **Settings > PayPal test checkout**.

**Not covered:** the theme's own fallback checkout (used only if WooCommerce is switched off) stays as it is, without PayPal.

## Checks

```bash
composer install         # PHP_CodeSniffer with the WordPress coding standard
vendor/bin/phpcs         # WordPress-Extra rules on the custom code (see phpcs.xml.dist)
vendor/bin/phpcbf        # fixes formatting automatically
php tests/run.php        # the tests in tests/
```

GitHub Actions runs a PHP syntax check (PHP 7.4 and 8.3), PHPCS and the tests on every push to main and every pull request (the CI badge above). The tests check that every PHP file stops at once when it is opened directly (block patterns, which only hold page layout, are left out) and that every file the theme loads by path exists. A further test checks the PayPal test checkout's money format, its J$ to US$ demo conversion and its check of PayPal's answer (completed, US$, exact amount, same reference).

## Licence

GPL-2.0-or-later (GNU General Public License v2 or later). Copyright (c) 2026 Tajé Pierre André Thomas for his own code; see [LICENSE](LICENSE). Third-party files keep their own licences.

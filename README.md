# Solenne Ardeva (concept WordPress site)

![CI](https://github.com/Taje-P-A-Thomas/solenne-wordpress/actions/workflows/ci.yml/badge.svg)

Custom WordPress code for **Solenne Ardeva**, a personal-brand site that brings a home kitchen, beauty bookings, a youth charity, events and a shop together in one place. It is a concept site: the business, people and details are made up, and it runs on sample data.

**Live site:** https://solenneardeva.42web.io

Designed and Developed by Tajé Pierre André Thomas.

## Screenshots

From the live site, January 2027.

| | |
| --- | --- |
| ![Home: today's menu, order from the kitchen and book Solenne](docs/screenshots/home.jpg)<br>Home: today's menu, order from the kitchen and book Solenne | ![Order from the kitchen with a running total](docs/screenshots/order.jpg)<br>Order from the kitchen with a running total |

## Features

- Kitchen menu with a live order total, ordering and an order-status page (order numbers track from "received" to "delivered")
- Booking requests for makeup, lashes, shoots, consultations, catering, cooking classes and speaking, with the earliest date set to tomorrow and Sundays refused
- Both inboxes managed in the WordPress dashboard, with a status for every order and booking
- Honeypot field and nonce on every form; every input sanitised
- Shop with concept products: a charity wristband, a kitchen apron and a spice rub trio
- Events calendar with the coming season's classes, a charity fun day and a business brunch
- Pages load only the scripts they need, and the hero photo is preloaded
- Shop prices shown in J$ without cents
- Search description, social preview tags and a "Concept site" note on every page
- PayPal sandbox test checkout (no real money): a "PayPal (test sandbox)" payment method in the shop and "Pay now with PayPal (test)" on kitchen orders
- A dashboard widget, "at a glance": kitchen orders and booking requests, with what is waiting in amber, what is done in green and what is closed in grey
- Colours with a clear meaning: gold buttons keep purple text on hover too (white on dark gold was 3.4:1), order and booking confirmations tick in green, reference numbers and prices in the AA gold ink, and upcoming tracking steps in a readable grey

## Stack

WordPress · PHP 7.4+ · JavaScript (vanilla, inline) · CSS · MySQL · WooCommerce and The Events Calendar (installed on the host) · InfinityFree hosting

## What's custom and what's stock

- **Custom (in this repo):** `solenne-hub/solenne-hub.php`, the Solenne Hub plugin (ordering, order tracking, booking requests and their dashboard screens, shortcodes `[sa_menu_order]`, `[sa_order_status]`, `[sa_booking]` and `[sa_intro_video]`), and `mu-plugins/solenne-enhancements.php` with `solenne-assets/` (the shop clean-up and concept products, the events, J$ prices, script trimming, search description and the "Built by Taje Thomas" footer credit). Its one-time changes run once on the next page load and are logged in options.
- **Custom theme (in this repo):** `themes/solenne-atelier/`, the Solenne Atelier theme the site runs (see [Theme](#theme) below).
- **PayPal test checkout (in this repo):** `paypal-sandbox-checkout/`, a plugin that adds PayPal sandbox test payments (no real money); see [PayPal test checkout (sandbox)](#paypal-test-checkout-sandbox).
- **Stock (not in this repo):** WordPress itself, WooCommerce, The Events Calendar and the other plugins installed on the host.

## Folder layout

```
solenne-hub/
  solenne-hub.php            Solenne Hub plugin (orders, bookings, shortcodes)
  includes/dashboard.php     its dashboard screens
  includes/assets.php        its inline scripts and styles
mu-plugins/
  solenne-at-a-glance.php        the dashboard widget
  solenne-enhancements.php   site enhancements (loads on its own)
  solenne-assets/            product photos used by the enhancements
themes/
  solenne-atelier/           Solenne Atelier theme 1.0.3 (its own README, tests and zip script)
paypal-sandbox-checkout/     PayPal test checkout plugin (sandbox only, no real money)
tests/                       PHP tests for the site code (php tests/run.php)
phpcs.xml.dist               PHPCS rules (site code and theme)
composer.json, composer.lock PHPCS and the WordPress standard
```

## Theme

The site runs its own classic theme, **Solenne Atelier** (slug `solenne-atelier`, version 1.0.3), in [`themes/solenne-atelier/`](themes/solenne-atelier/). It was made for **Solenne Ardeva, a concept personal-brand site (home kitchen, beauty bookings, events and charity)**: an editorial purple-and-gold palette with Fraunces display headings and Jost for body text, reusing the brand colours from the site's brand plugin with safe fallbacks so the theme also stands alone. It is built to carry the site's own plugin and page-builder content, so it fires every standard WordPress hook, renders page content full width and supports WooCommerce.

- **What's custom:** all of it. Every template, the stylesheet and the menu script were written for this site; there is no parent theme or theme framework. Only the Google Fonts it loads come from outside.
- **Build the upload zip:** `cd themes/solenne-atelier && npm run build:zip` (or `bash themes/solenne-atelier/scripts/build-zip.sh`) writes `themes/solenne-atelier/dist/solenne-atelier.zip` from the last commit, holding the theme files only (no checks, tests or tools).
- **Install it:** in WordPress go to **Appearance → Themes → Add New Theme → Upload Theme**, choose the zip and click **Install Now**; on the live site choose **Replace active with uploaded**. Menus, widgets, settings and content stay as they are.
- **More:** the theme's own [README](themes/solenne-atelier/README.md) lists its features, files and menu locations.

## Install

1. Copy `solenne-hub/` into `wp-content/plugins/` and activate **Solenne Hub** under Plugins.
2. Copy `mu-plugins/solenne-enhancements.php` and `mu-plugins/solenne-assets/` into `wp-content/mu-plugins/` (and `mu-plugins/solenne-at-a-glance.php`, the dashboard widget). WordPress loads it automatically; its one-time changes run on the next page load.
3. Add the shortcodes to pages: `[sa_menu_order]` on the order page, `[sa_order_status]` on a page with the slug `order-status`, and `[sa_booking]` on the booking page.
4. Build and upload the theme as described under [Theme](#theme).
5. Optional: install `paypal-sandbox-checkout/` for PayPal test payments, as described under [PayPal test checkout (sandbox)](#paypal-test-checkout-sandbox).

## PayPal test checkout (sandbox)

`paypal-sandbox-checkout/` is a small plugin that adds **PayPal sandbox test payments**: no real money moves, it only ever talks to PayPal's sandbox, and every payment box says "Test only: PayPal sandbox, no real money. Pay with a PayPal sandbox buyer account." The same plugin runs on all of Taje's WordPress concept sites, and this repo's copy holds only the parts this site uses.

**What visitors see on this site**

- **Shop (WooCommerce):** "PayPal (test sandbox)" is offered at checkout. The order is placed as pending, and the next page shows the PayPal test buttons for the order total.
- **Solenne's Kitchen:** the "Order placed!" card offers "Or pay now with PayPal (test)" for the order total, instead of paying on delivery. A paid order says "paid online (test)".

Amounts are always worked out on the server from the site's own records (never taken from the browser). Prices in J$ are charged in US$ at a fixed demo rate, US$1 = J$155, and both amounts are shown. PayPal must report the payment as completed, in US$, for exactly that amount and reference before anything is marked paid, and each PayPal payment can be used only once. If the host can't reach PayPal, the visitor is told so and nothing is marked paid.

**Taje's steps**

1. **Install the plugin.** Zip the `paypal-sandbox-checkout/` folder (or use the ready-made `paypal-sandbox-checkout.zip`), then in WordPress go to **Plugins > Add New Plugin > Upload Plugin**, choose the zip, click **Install Now** and **Activate**. Until the keys are saved it does nothing visible: the site works exactly as before.
2. **Get sandbox keys.** On developer.paypal.com open **Apps & Credentials**, switch to **Sandbox**, and open (or create) an app. Copy its **Client ID** and **Secret**.
3. **Save them.** In WordPress go to **Settings > PayPal test checkout**, paste both and click **Save keys**. The secret is never shown again (the box just says it is saved). Click **Check connection**: "Connected" means this host can reach PayPal; "PayPal couldn't be reached from this host" means the host blocks calls out to PayPal, and the buttons would not work there.
4. **Turn on the payment method.** Go to **WooCommerce > Settings > Payments** and switch on **PayPal (test sandbox)**.
5. **Test it** with a sandbox buyer (personal) account from **Testing Tools > Sandbox Accounts** on developer.paypal.com. Paid test payments are listed at the bottom of **Settings > PayPal test checkout**.

**Not covered by this plugin:** GiveWP donations and Event Tickets. Both are third-party plugins on the host with their own PayPal options and their own test (sandbox) mode, set up in their own settings; this plugin adds nothing to them.

## Checks

```bash
composer install         # PHP_CodeSniffer with the WordPress coding standard
vendor/bin/phpcs         # WordPress-Extra rules on the site code and the theme (see phpcs.xml.dist)
vendor/bin/phpcbf        # fixes formatting automatically
composer test            # the site code's tests (tests/) and the theme's (themes/solenne-atelier/tests/)
cd themes/solenne-atelier && npm ci && npm run lint && npm run format:check   # ESLint and Prettier on the theme's JavaScript and CSS
```

GitHub Actions runs a PHP syntax check (PHP 7.4 and 8.3), a JSON check, PHPCS, the site code's and the theme's tests, ESLint and Prettier on the theme, and a build of the theme's upload zip on every push to main and every pull request (the CI badge above). The tests check that every PHP file stops at once when it is opened directly (the theme's files included), and that every file loaded by path exists. The theme's tests also check that the version in style.css matches functions.php and every file loaded or linked by path exists, and that every menu location and widget area the templates use is registered. A further test checks the PayPal test checkout's money format, its J$ to US$ demo conversion and its check of PayPal's answer (completed, US$, exact amount, same reference).

## Licence

GPL-2.0-or-later (GNU General Public License v2 or later). Copyright (c) 2026 Tajé Pierre André Thomas for his own code; see [LICENSE](LICENSE). Third-party files keep their own licences.

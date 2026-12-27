# Solenne Ardeva (concept WordPress site)

![CI](https://github.com/Taje-P-A-Thomas/solenne-wordpress/actions/workflows/ci.yml/badge.svg)

Custom WordPress code for **Solenne Ardeva**, a personal-brand site that brings a home kitchen, beauty bookings, a youth charity, events and a shop together in one place. It is a concept site: the business, people and details are made up, and it runs on sample data.

**Live site:** https://solenneardeva.42web.io

Built by Taje Thomas.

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

## Stack

WordPress · PHP 7.4+ · JavaScript (vanilla, inline) · CSS · MySQL · WooCommerce and The Events Calendar (installed on the host) · InfinityFree hosting

## What's custom and what's stock

- **Custom (in this repo):** `solenne-hub/solenne-hub.php`, the Solenne Hub plugin (ordering, order tracking, booking requests and their dashboard screens, shortcodes `[sa_menu_order]`, `[sa_order_status]`, `[sa_booking]` and `[sa_intro_video]`), and `mu-plugins/solenne-enhancements.php` with `solenne-assets/` (the shop clean-up and concept products, the events, J$ prices, script trimming, search description and the "Built by Taje Thomas" footer credit). Its one-time changes run once on the next page load and are logged in options.
- **Stock (not in this repo):** WordPress itself, the site's theme, WooCommerce, The Events Calendar and the other plugins installed on the host.

## Folder layout

```
solenne-hub/
  solenne-hub.php            Solenne Hub plugin (orders, bookings, shortcodes)
  includes/dashboard.php     its dashboard screens
  includes/assets.php        its inline scripts and styles
mu-plugins/
  solenne-enhancements.php   site enhancements (loads on its own)
  solenne-assets/            product photos used by the enhancements
tests/                       PHP tests (php tests/run.php)
phpcs.xml.dist               PHPCS rules
composer.json, composer.lock PHPCS and the WordPress standard
```

## Install

1. Copy `solenne-hub/` into `wp-content/plugins/` and activate **Solenne Hub** under Plugins.
2. Copy `mu-plugins/solenne-enhancements.php` and `mu-plugins/solenne-assets/` into `wp-content/mu-plugins/`. WordPress loads it automatically; its one-time changes run on the next page load.
3. Add the shortcodes to pages: `[sa_menu_order]` on the order page, `[sa_order_status]` on a page with the slug `order-status`, and `[sa_booking]` on the booking page.

## Checks

```bash
composer install         # PHP_CodeSniffer with the WordPress coding standard
vendor/bin/phpcs         # WordPress-Extra rules on the custom code (see phpcs.xml.dist)
vendor/bin/phpcbf        # fixes formatting automatically
php tests/run.php        # the tests in tests/
```

GitHub Actions runs a PHP syntax check (PHP 7.4 and 8.3), PHPCS and the tests on every push to main and every pull request (the CI badge above). The tests check that every PHP file stops at once when it is opened directly, and that every file loaded by path exists.

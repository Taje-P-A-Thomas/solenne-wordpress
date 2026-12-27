# Solenne Atelier (WordPress theme)

![CI](https://github.com/Taje-P-A-Thomas/solenne-wordpress/actions/workflows/ci.yml/badge.svg)

A custom classic WordPress theme for **Solenne Ardeva, a concept personal-brand site (home kitchen, beauty bookings, events and charity)**: an editorial purple-and-gold palette with Fraunces display headings and Jost for body text, reusing the brand colours from the site's brand plugin with safe fallbacks so the theme also stands alone. It is built to carry the site's own plugin and page-builder content, so it fires every standard WordPress hook, renders page content full width and supports WooCommerce.

**Live site:** https://solenneardeva.42web.io. This theme lives in `themes/solenne-atelier/` of the site's repo, next to the site's own plugin code (see the [site README](../../README.md)). Theme slug `solenne-atelier`, version 1.0.2.

Built by Taje Thomas.

## Features

- Header with the site name, a primary menu with dropdowns, a mobile menu button, and a Cart link when WooCommerce is active
- Full-width front page and pages, so GenerateBlocks and other page-builder sections run edge to edge; a posts loop when the front page shows posts
- Blog index, single posts with comments, archives, search results and a 404 page in the theme's style
- Footer with the site tagline, three widget areas (Footer 1 to 3) and a footer menu
- WooCommerce support (product zoom, lightbox and slider) with the shop wrapped in the theme's own container
- Custom logo, featured images, wide and full alignment, responsive embeds, block styles, translation-ready strings and HTML5 markup
- Fraunces and Jost from Google Fonts, and the stylesheet also loaded in the block editor so the editor looks like the site
- Works alongside WooCommerce, The Events Calendar, GiveWP, GenerateBlocks and the block editor

## Stack

WordPress 6.0+ classic theme · PHP 7.4+ · CSS (custom properties) · vanilla JavaScript (no build step) · WooCommerce and GenerateBlocks (on the site)

## Folder layout

```
style.css                 theme header (name, version, requirements) and all the styles
functions.php             theme supports, menus, widget areas, styles and scripts, WooCommerce wrappers
header.php, footer.php    site header and footer
front-page.php            full-width front page
index.php                 blog index, archives and search results
page.php, single.php      pages and single posts
comments.php              comment list and form
404.php                   page not found
woocommerce.php           shop pages
template-parts/content.php  one post card in a list
assets/navigation.js      mobile menu
tests/                    PHP tests (php tests/run.php)
scripts/build-zip.sh      builds the upload zip
```

## Install

1. Build the zip from this folder (`themes/solenne-atelier/`): `npm run build:zip` (or `bash scripts/build-zip.sh`), which writes `dist/solenne-atelier.zip` from the last commit without the checks and tests.
2. In WordPress go to **Appearance → Themes → Add New Theme → Upload Theme**, choose the zip and click **Install Now**, then **Activate**. On the live site, upload it over the old version and let WordPress replace it.
3. Under **Appearance → Menus**, assign menus to **Primary Menu** and **Footer Menu**, and add widgets to Footer 1 to 3 if you want them.

Needs WordPress 6.0 or newer and PHP 7.4 or newer.

## Checks

```bash
# at the root of the site repo
composer install && vendor/bin/phpcs   # WordPress coding standard (WordPress-Extra) on the site code and this theme
# in this folder (themes/solenne-atelier/)
npm ci && npm run lint                 # ESLint on assets/
npm run format:check                   # Prettier (WordPress style) on the CSS and JavaScript
php tests/run.php                      # the tests in tests/
```

The site repo's GitHub Actions workflow runs all of these, plus a PHP syntax check on PHP 7.4 and 8.3, a JSON check and a build of the upload zip, on every push to main and every pull request (the CI badge above). The root `phpcs.xml.dist` keeps this theme's own rules for its folder: the `solenne-atelier` text domain and the `solenne_atelier` prefix. The tests check that every PHP file stops when opened directly, that the version in style.css matches functions.php and every file loaded or linked by path exists, and that every menu location and widget area the templates use is registered.

## Licence

GPL-2.0-or-later (GNU General Public License v2 or later). Copyright (c) 2026 Tajé Pierre André Thomas for his own code; see [LICENSE](LICENSE). Third-party files keep their own licences.

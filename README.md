# Solenne

![CI](https://github.com/Taje-P-A-Thomas/solenne-wordpress/actions/workflows/ci.yml/badge.svg)

WordPress plugin code for the Solenne site.

## Contents

- `solenne-hub/` - the Solenne Hub plugin

## Install

Copy the `solenne-hub` folder into `wp-content/plugins/`, then activate **Solenne Hub** under Plugins in WordPress.

## Site enhancements (mu-plugin)

`mu-plugins/solenne-enhancements.php` (with `solenne-assets/`) replaces the leftover placeholder shop product with three concept products (Big Hearts Youth Wristband, Solenne's Kitchen Apron, Island Spice Rub Trio), renames the shop page, stops shop, donation, events and slider scripts loading on pages that do not use them, preloads the hero photo, and adds a search description plus a "Concept site" note. It also adds four upcoming events (cooking classes, a family fun day and a business brunch), shows J$ prices without cents and puts a "Built by Taje Thomas" credit in the footer. Copy both into `wp-content/mu-plugins/`; its one-time changes run on the next page load.

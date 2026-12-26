# PWL Content Exporter
Contributors: primeweblabs  
Tags: export, csv, custom post types, taxonomy, media  
Requires at least: 6.0  
Tested up to: 7.2  
Requires PHP: 8.0  
Stable tag: 1.0.0  
License: GPLv2 or later  
License URI: https://www.gnu.org/licenses/gpl-2.0.html  

Export WordPress posts, pages, custom post types, taxonomies, media, and custom fields to CSV with filter preservation.

## Description

**A WordPress CSV Export Plugin for Posts, CPTs, Taxonomies & Media**

[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B%20(Tested%207.2)-21759B?logo=wordpress&logoColor=white)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![Latest Release](https://img.shields.io/github/v/release/primeweblabs/pwl-content-exporter?label=Release)](https://github.com/primeweblabs/pwl-content-exporter/releases/latest)

**A lightweight WordPress plugin to export Posts, Pages, Custom Post Types, Categories, Tags, Custom Taxonomies, Media Library items, and Custom Meta Fields to UTF-8 CSV—with one-click admin buttons and active filter preservation.**

Developed by **[Prime Web Labs](https://primeweblabs.com)** · [Download Latest Release](https://github.com/primeweblabs/pwl-content-exporter/releases/latest)

[Supported Content](#supported-content-types--fields) · [Features](#key-features) · [Screenshots](#screenshots) · [Security & Performance](#security--performance) · [Installation](#installation-on-wordpress) · [Developer Reference](#developer-reference) · [FAQs](#troubleshooting--faqs)

Whether you need a **WordPress CSV export plugin**, a **WordPress custom post type exporter**, or a **WordPress Media Library CSV export tool**, **PWL Content Exporter** integrates natively into your existing WordPress admin screens without adding frontend bloat or complex configuration wizards.

### Why Choose PWL Content Exporter?
- **One-Click Native Export Buttons:** Adds **Export (CSV)** buttons directly next to *Add New* on Posts, Pages, Custom Post Types, Taxonomies, and Media Library (`upload.php` List & Grid views).
- **Preserves Active Admin Filters:** Export only what you've filtered—search queries (`s`), post status, dates (`m`), authors, MIME types, and taxonomy filters carry straight into your CSV.
- **Granular Field & Meta Controls:** Choose exact core columns plus `none`, `public`, or `all` custom meta keys, with **Force Include** and **Exclude** lists.
- **Excel & Google Sheets Ready:** Streams UTF-8 BOM-encoded CSV files with formula-injection neutralization and memory-safe batched queries.

## Supported Content Types & Fields

PWL Content Exporter automatically discovers UI-visible WordPress content types (while cleanly excluding internal WordPress `wp_*` blocks/templates and ACF `acf-*` configuration post types):

- **WordPress Posts & Pages**
- **Custom Post Types** (WooCommerce, Portfolio, Services, Events, and any custom CPT)
- **Media Library (`upload.php`)** (both List and Grid views)
- **Categories & Tags**
- **Custom Taxonomies**

### Exportable Fields
- **Posts & CPTs:** `ID`, `post_title`, `post_name`, `post_status`, `post_type`, `post_date`, `post_modified`, `post_author`, `post_parent`, `menu_order`, `post_excerpt`, `post_content`, `permalink`, `featured_image_url`, `taxonomies`, plus custom meta fields.
- **Media Library:** `ID`, `title`, `filename`, `file_url`, `mime_type`, `alt_text`, `caption`, `description`, `uploaded_date`, `author`, `parent_post_id`, `filesize`, `dimensions`, plus attachment meta.
- **Taxonomies:** `term_id`, `name`, `slug`, `taxonomy`, `description`, `parent`, `count`, `term_link`, plus term meta.

## Key Features

- **Universal Admin Export Buttons:** Automatically places an **Export ... (CSV)** button on enabled Post Type, Taxonomy, and Media Library screens.
- **Global Settings (`Tools → PWL Content Exporter`):**
  - Enable or disable specific Post Types, Taxonomies, and Media Library exports.
  - Toggle individual core fields per entity group with **Select All / Deselect All** controls.
  - Configure custom meta export mode (`none`, `public` excluding `_` private keys, or `all`) plus **Force Include** and **Exclude** key lists.
  - **Quick Export:** Trigger a full CSV download for any enabled Post Type, Taxonomy, or Media Library directly from the Tools screen.
- **Zero Frontend Impact:** Runs exclusively in the WordPress admin—never loads assets or runs queries on the public front end.

## Screenshots

### 1. List Table Export Button
Native **Export (CSV)** button integrated alongside *Add New* with active filter preservation.

![List Table Export (CSV) Button in WordPress Admin](docs/screenshots/list-export-button.png)

### 2. Global Field & Meta Settings
Granular field checkboxes and meta inclusion/exclusion rules under **Tools → PWL Content Exporter**.

![PWL Content Exporter Global Field and Meta Settings](docs/screenshots/settings-fields.png)

### 3. Quick Export Panel
One-click export buttons for Posts, Custom Post Types, Taxonomies, and Media Library.

![PWL Content Exporter Quick Export Panel](docs/screenshots/quick-export.png)

## Security & Performance

- **Nonce & Capability Checks:** Every export request verifies `wp_nonce_url` / `check_admin_referer` and entity-specific capabilities (`edit_posts`, `upload_files`, `manage_terms`, `manage_options`).
- **Batched Database Queries:** Processes exports in batches (`200` items per batch) to prevent PHP memory exhaustion on large sites.
- **CSV Formula Injection Protection:** Neutralizes cells starting with `=`, `+`, `-`, `@`, `\t`, or `\r` for safe opening in Excel and Google Sheets.
- **Clean Uninstall:** Removing the plugin runs `uninstall.php` to delete `pwl_ce_settings`.

## Requirements

- **WordPress:** 6.0 or higher (Tested up to 7.2)
- **PHP:** 8.0 or higher
- **License:** GPLv2 or later

## Installation on WordPress

1. Download the latest release `.zip` from [GitHub Releases](https://github.com/primeweblabs/pwl-content-exporter/releases/latest) and upload it via **Plugins → Add New → Upload Plugin** (or extract `pwl-content-exporter` into `/wp-content/plugins/`).
2. Activate **PWL Content Exporter** through the **Plugins** screen in WordPress.
3. Navigate to **Tools → PWL Content Exporter** (or click **Export Settings** on the Plugins list) to configure enabled content types, fields, and meta key rules.

## Developer Reference

Customize which post types or taxonomies appear in Settings and Export screens using WordPress filters:

```php
add_filter( 'pwl_ce_discoverable_post_types', function ( $post_types ) {
    return $post_types;
} );

add_filter( 'pwl_ce_discoverable_taxonomies', function ( $taxonomies ) {
    return $taxonomies;
} );
```

## Troubleshooting & FAQs

### Why don't internal ACF or WordPress block post types appear in Settings?
- **Behavior:** PWL Content Exporter intentionally excludes internal WordPress system types (`wp_*`, `attachment`, `custom_css`, `customize_changeset`, `oembed_cache`, `user_request`) and ACF configuration types (`acf-*`) so your Settings and Quick Export screens stay clean.
- **Solution:** If you explicitly need to include an excluded type, use the `pwl_ce_discoverable_post_types` or `pwl_ce_discoverable_taxonomies` filter.

### Why are special characters or leading symbols formatted with a leading apostrophe in CSV?
- **Root Cause:** To protect against spreadsheet formula injection (CSV injection), values starting with `=`, `+`, `-`, `@`, tab, or carriage return are neutralized before streaming.
- **Solution:** This is an intentional security safeguard for Excel and Google Sheets.

### Why is an Export button missing on a specific Post Type, Taxonomy, or Media screen?
- **Root Cause:** Either the content type is disabled under **Tools → PWL Content Exporter**, or the current user lacks the required capability (`edit_posts`, `upload_files`, `manage_terms`).
- **Solution:** Verify the content type isn't checked under **Disabled Post Types / Taxonomies** (or enable **Media Library Export Button**) and confirm the user's role permissions.

## Repository & Support

- **Support Email:** [help@primeweblabs.com](mailto:help@primeweblabs.com)
- **GitHub Repository:** https://github.com/primeweblabs/pwl-content-exporter
- **Download Latest Release:** https://github.com/primeweblabs/pwl-content-exporter/releases/latest
- **Website:** https://primeweblabs.com

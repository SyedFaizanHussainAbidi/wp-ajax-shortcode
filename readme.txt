=== WP AJAX Shortcode ===
Contributors: syedfaizanhussainabidi
Tags: ajax, filter, load more, shortcode, rest api
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

[ajax_posts] shortcode: filter posts by category or any public taxonomy, search, and load more without page reloads.

== Description ==

Lightweight post grid with term filter buttons, live search and a "Load more" button. The first page is rendered on the server; later pages come from a validated, read-only REST endpoint (/wp-json/wpas/v1/posts). No jQuery, no settings page, nothing stored in the database.

== Installation ==

1. Upload the plugin folder to /wp-content/plugins/ and activate it.
2. Add [ajax_posts] to any page.

== Frequently Asked Questions ==

= Which post types can be listed? =

Public, viewable post types (not attachments). Use the wpas_allowed_post_types filter to narrow the list.

== Changelog ==

= 1.0.0 =
* First release.

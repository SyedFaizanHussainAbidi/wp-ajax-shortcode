# WP AJAX Shortcode

A lightweight WordPress plugin that adds an `[ajax_posts]` shortcode: a post grid with **category filter buttons, live search and "Load more"**, powered by a **validated, read-only REST endpoint** and vanilla JavaScript.

![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777bb4) ![WordPress 6.5+](https://img.shields.io/badge/WordPress-6.5%2B-21759b) ![License GPL-2.0](https://img.shields.io/badge/license-GPL--2.0-blue)

## Overview

"Can the blog filter by category without reloading the page?" is one of the most common client requests on WordPress projects. Many tutorials answer it with `admin-ajax.php`, a handler that trusts `$_POST` values, and JavaScript that injects returned HTML with `innerHTML`. That works, but it is easy to get wrong: unlimited `posts_per_page`, drafts or private post types leaking through, missing nonces, and XSS through titles.

This plugin is a compact, readable reference implementation that does it safely and is small enough to learn from or copy into a theme.

## Problem it solves

- Filter and paginate posts without page reloads, with one shortcode.
- One set of validation rules (`Query_Args`) used by both the first server-rendered page and every AJAX request.
- Works for any public post type and taxonomy, e.g. a "Projects" CPT with "Project Types".
- Progressive enhancement: the first page is plain HTML, so it works without JavaScript and is indexable.

## Market research (December 2026)

| What already exists | Strength | Gap this repo fills |
|---|---|---|
| [Post Grid Master](https://wordpress.org/plugins/ajax-filter-posts/), [AJAX Post Search and Filter](https://wordpress.org/plugins/ajax-post-search-and-filter/) | Visual builders, many layouts | Large codebases, hard to learn from or reuse inside a custom theme |
| [Load More Ajax](https://wordpress.org/plugins/load-more-ajax/), Quick Ajax Post Loader | Pagination UI | Mostly jQuery + `admin-ajax.php` with HTML responses |
| Tutorials and gists | Short | Often skip validation, limits, nonces and output escaping |

The angle here: a developer-focused, security-documented reference with REST, JSON data (no HTML from the server), and tests.

## Key features

- `[ajax_posts]` shortcode with term filter buttons, debounced search and "Load more".
- REST route `GET /wp-json/wpas/v1/posts` with a typed argument schema (`minimum`, `maximum`, `enum`, `maxLength`).
- Allowlists: public, viewable post types only (no attachments); public taxonomies attached to the post type only.
- Hard limits: max 24 per page, max page 100, search max 100 characters.
- Only published, non-password-protected posts are returned, even if another plugin filters the query.
- JSON response with plain text only; the browser builds cards with `textContent`.
- `wp_rest` nonce sent as `X-WP-Nonce`, with one automatic retry when a cached page holds an expired nonce.
- `AbortController` cancels outdated requests when users click quickly.
- Accessibility: labelled search field, `aria-pressed` filter buttons, `aria-live` result count, `aria-busy` while loading, visible focus styles, reduced-motion support.
- Assets load only on pages that use the shortcode; script uses the WordPress 6.3+ `defer` strategy.
- 46 smoke tests and GitHub Actions CI on PHP 8.1 to 8.5.

## Technology stack

- PHP 8.1+ (strict types, namespaced classes)
- WordPress 6.5+ REST API (tested up to 7.1)
- Vanilla JavaScript (ES5-compatible syntax, `fetch`, `URLSearchParams`, `AbortController`)
- CSS Grid
- WordPress Coding Standards 3 + PHPCompatibilityWP, GitHub Actions

## Folder structure

```
wp-ajax-shortcode/
├── assets/
│   ├── css/ajax-posts.css            # Grid, buttons, focus styles
│   └── js/ajax-posts.js              # Filters, search, load more
├── includes/
│   ├── class-query-args.php          # Validation + WP_Query args (shared rules)
│   ├── class-post-formatter.php      # Post -> plain data, and escaped card HTML
│   ├── class-rest-controller.php     # REST route + shared query runner
│   ├── class-assets.php              # Register/enqueue, nonce, i18n strings
│   └── class-shortcode.php           # [ajax_posts] markup
├── tests/smoke-test.php              # Runs without WordPress
├── .github/workflows/ci.yml
├── phpcs.xml.dist
├── uninstall.php
├── readme.txt
└── wp-ajax-shortcode.php             # Plugin header and bootstrap
```

**How the files connect:** the shortcode calls `Rest_Controller::fetch()` to render page 1 on the server, and prints the safe query settings in a `data-wpas` attribute. `ajax-posts.js` reads that attribute and calls the REST route for filters, search and later pages. Both paths go through `Query_Args::build()`, so the limits are the same. `Post_Formatter` builds the card in PHP; the JavaScript `card()` function builds the same markup with DOM methods.

## Installation

```bash
cd wp-content/plugins
git clone https://github.com/SyedFaizanHussainAbidi/wp-ajax-shortcode.git
```

Or download the ZIP (Code > Download ZIP) and upload it in **Plugins > Add New > Upload Plugin**. Activate **WP AJAX Shortcode**.

## Usage examples

```
[ajax_posts]
[ajax_posts per_page="9" terms="news,tutorials"]
[ajax_posts post_type="project" taxonomy="project_type" orderby="title" order="ASC"]
[ajax_posts search="no" filters="no" per_page="12"]
```

| Attribute | Default | Notes |
|---|---|---|
| `post_type` | `post` | Any public post type except attachments |
| `taxonomy` | `category` | Must be public and attached to the post type |
| `terms` | all (max 20) | Comma-separated slugs to show as filter buttons |
| `per_page` | `6` | 1 to 24 |
| `orderby` | `date` | `date`, `title`, `menu_order`, `modified` |
| `order` | `DESC` | `ASC` or `DESC` |
| `search` | `yes` | `no` hides the search box |
| `filters` | `yes` | `no` hides the filter buttons |

Calling the endpoint directly:

```bash
curl "https://example.com/wp-json/wpas/v1/posts?post_type=post&taxonomy=category&term=news&page=2&per_page=6"
```

Developer filters:

```php
// Only allow posts and projects.
add_filter( 'wpas_allowed_post_types', fn() => array( 'post', 'project' ) );

// Require login (e.g. intranet).
add_filter( 'wpas_rest_permission', fn() => is_user_logged_in() );

// Exclude a category everywhere.
add_filter( 'wpas_query_args', function ( $args ) {
	$args['category__not_in'] = array( 12 );
	return $args;
} );
```

## Screenshots

Not included yet. The output is a responsive card grid with pill-shaped filter buttons above it and a "Load more" button below.

## Testing

```bash
php tests/smoke-test.php               # 46 checks, no WordPress needed
phpcs --standard=phpcs.xml.dist        # WPCS 3 + PHP 8.1+ compatibility
```

Manual test: add `[ajax_posts]` to a page, click each filter, type in the search box, click "Load more" until it disappears, and check the browser Network tab for `wpas/v1/posts` requests with `X-WP-Nonce`.

## Security considerations

Checks performed for this release:

- **Input validation:** every parameter is typed in the REST schema and validated again in `Query_Args` (allowlisted post types, taxonomies, `orderby`, `order`; clamped numbers; sanitized slugs and search).
- **Data exposure:** only `publish` status and non-password posts; `post_status`, `has_password` and `post_type` are enforced again after the `wpas_query_args` filter so another plugin cannot widen them.
- **Permissions:** the endpoint is public by design because it returns only content any visitor can already see. `permission_callback` is set explicitly (and filterable). The "invalid post type" message in the shortcode is shown only to users with `edit_posts`.
- **Nonce / CSRF:** the endpoint is read-only (GET), so there is no state change to forge. The `wp_rest` nonce is still sent so WordPress keeps logged-in users authenticated.
- **XSS:** the REST response contains plain text (tags stripped); the JavaScript uses `textContent` and checks URLs are http(s); the server-side cards use `esc_html`, `esc_attr` and `esc_url`.
- **Errors:** visitors see a generic message; server details are not shown.
- **Static checks:** `php -l`, WPCS 3 and PHPCompatibilityWP (PHP 8.1+) with 0 errors and 0 warnings; `node --check` for the script; 46 smoke tests.

Limitations: there is no built-in rate limiting (use your host's WAF or a caching layer; responses send `Cache-Control: public, max-age=60`). Tests use stubbed WordPress functions and were not run on a live WordPress install. No plugin can be called completely secure; please report issues through GitHub.

## Compatibility

- PHP 8.1 to 8.5 (CI runs on each)
- WordPress 6.5 to 7.1
- Works in Classic Editor, block editor (Shortcode block), Elementor (Shortcode widget)

## Future improvements

- A block version with editor controls.
- Optional URL sync (`?term=news`) so filtered views can be shared.
- Multiple taxonomies at once.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

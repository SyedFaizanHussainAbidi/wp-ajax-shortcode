<?php
/**
 * Smoke tests for WP AJAX Shortcode.
 *
 * Runs without WordPress: core functions are stubbed below so the checks
 * focus on the plugin's own rules (allowlists, clamping, nonce wiring,
 * capability-gated messages, escaping, REST argument schema).
 *
 * Run: php tests/smoke-test.php
 *
 * @package WPAS
 */

// phpcs:ignoreFile -- Test harness with stubs, not plugin code.

declare( strict_types=1 );

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['t_hooks']   = array();
$GLOBALS['t_routes']  = array();
$GLOBALS['t_caps']    = array();
$GLOBALS['t_queries'] = array();
$GLOBALS['t_enq']     = array();
$GLOBALS['t_reg']     = array();
$GLOBALS['t_local']   = array();
$GLOBALS['t_posts']   = array();
$GLOBALS['t_fails']   = 0;
$GLOBALS['t_passes']  = 0;

// ---- WordPress stubs -----------------------------------------------------
final class WP_Post { public $ID; public $post_title; public $post_content = ''; public $excerpt; public $thumb = 0; public $url;
	public function __construct( array $a ) { foreach ( $a as $k => $v ) { $this->$k = $v; } } }
final class WP_Error { public function __construct( public $code = '', public $message = '', public $data = array() ) {} }
final class WP_REST_Response { public array $headers = array(); public function __construct( public $data = null ) {} public function header( $k, $v ) { $this->headers[ $k ] = $v; } }
final class WP_REST_Request { public function __construct( private array $p ) {} public function get_param( $k ) { return $this->p[ $k ] ?? null; } }
final class WP_Query { public $posts; public $found_posts; public $max_num_pages;
	public function __construct( $args ) { $GLOBALS['t_queries'][] = $args; $this->posts = $GLOBALS['t_posts']; $this->found_posts = 13; $this->max_num_pages = 3; } }
function plugin_dir_path( $f ) { return dirname( $f ) . '/'; }
function plugin_dir_url( $f ) { return 'https://example.test/wp-content/plugins/wp-ajax-shortcode/'; }
function add_action( $h, $cb, $p = 10, $a = 1 ) { $GLOBALS['t_hooks'][ $h ][] = $cb; return true; }
function add_filter( $h, $cb, $p = 10, $a = 1 ) { $GLOBALS['t_hooks'][ $h ][] = $cb; return true; }
function apply_filters( $h, $v, ...$args ) { foreach ( $GLOBALS['t_hooks'][ $h ] ?? array() as $cb ) { $v = $cb( $v, ...$args ); } return $v; }
function add_shortcode( $t, $cb ) { $GLOBALS['t_hooks'][ 'sc_' . $t ][] = $cb; }
function shortcode_atts( $pairs, $atts, $n = '' ) { $o = array(); foreach ( $pairs as $k => $v ) { $o[ $k ] = $atts[ $k ] ?? $v; } return $o; }
function __( $t, $d = null ) { return $t; }
function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_html__( $t, $d = null ) { return esc_html( $t ); }
function esc_attr( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $u ) { return preg_match( '#^https?://#', (string) $u ) ? htmlspecialchars( (string) $u, ENT_QUOTES, 'UTF-8' ) : ''; }
function esc_url_raw( $u ) { return preg_match( '#^https?://#', (string) $u ) ? (string) $u : ''; }
function sanitize_key( $k ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) ); }
function sanitize_title( $t ) { return trim( preg_replace( '/[^a-z0-9_-]+/', '-', strtolower( strip_tags( (string) $t ) ) ), '-' ); }
function sanitize_text_field( $t ) { return trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $t ) ) ); }
function wp_strip_all_tags( $t ) { return trim( strip_tags( preg_replace( '#<(script|style)[^>]*>.*?</\1>#is', '', (string) $t ) ) ); }
function wp_trim_words( $t, $n ) { $w = preg_split( '/\s+/', trim( $t ) ); return count( $w ) > $n ? implode( ' ', array_slice( $w, 0, $n ) ) . '…' : $t; }
function absint( $n ) { return abs( (int) $n ); }
function wp_json_encode( $d ) { return json_encode( $d ); }
function get_post_types( $a ) { return array( 'post' => 'post', 'page' => 'page', 'attachment' => 'attachment', 'project' => 'project' ); }
function is_post_type_viewable( $t ) { return in_array( $t, array( 'post', 'page', 'attachment', 'project' ), true ); }
function taxonomy_exists( $t ) { return in_array( $t, array( 'category', 'post_tag', 'internal_tax' ), true ); }
function get_taxonomy( $t ) { return (object) array( 'public' => 'internal_tax' !== $t, 'labels' => (object) array( 'name' => 'Categories' ) ); }
function is_object_in_taxonomy( $pt, $t ) { return 'post' === $pt; }
function get_terms( $a ) { return array( (object) array( 'slug' => 'news', 'name' => 'News <b>&</b>' ), (object) array( 'slug' => 'x"onclick', 'name' => 'X' ) ); }
function current_user_can( $c ) { return in_array( $c, $GLOBALS['t_caps'], true ); }
function register_rest_route( $ns, $r, $a ) { $GLOBALS['t_routes'][ $ns . $r ] = $a; }
function rest_ensure_response( $d ) { return new WP_REST_Response( $d ); }
function rest_authorization_required_code() { return 401; }
function rest_url( $p ) { return 'https://example.test/wp-json/' . $p; }
function wp_create_nonce( $a ) { $GLOBALS['t_nonce_action'] = $a; return 'abc123'; }
function wp_register_style( $h, ...$a ) { $GLOBALS['t_reg'][ $h ]['style'] = $a; }
function wp_register_script( $h, ...$a ) { $GLOBALS['t_reg'][ $h ]['script'] = $a; }
function wp_script_is( $h, $s ) { return isset( $GLOBALS['t_reg'][ $h ]['script'] ); }
function wp_localize_script( $h, $n, $d ) { $GLOBALS['t_local'][ $n ] = $d; }
function wp_enqueue_style( $h ) { $GLOBALS['t_enq'][] = 'style:' . $h; }
function wp_enqueue_script( $h ) { $GLOBALS['t_enq'][] = 'script:' . $h; }
function get_post() { return null; }
function is_singular() { return false; }
function has_shortcode( $c, $t ) { return str_contains( $c, '[' . $t ); }
function get_post_thumbnail_id( $p ) { return $p->thumb; }
function wp_get_attachment_image_url( $id, $s ) { return 5 === $id ? 'https://example.test/img.jpg' : false; }
function get_post_meta( $id, $k, $s ) { return 'Alt "quoted"'; }
function get_the_title( $p ) { return $p->post_title; }
function get_permalink( $p ) { return $p->url; }
function get_the_excerpt( $p ) { return $p->excerpt; }
function get_the_date( $f, $p ) { return 'c' === $f ? '2026-12-01T10:00:00+05:00' : 'December 1, 2026'; }

// ---- Helpers -------------------------------------------------------------
function ok( bool $c, string $l ): void { if ( $c ) { $GLOBALS['t_passes']++; echo "  ok  $l\n"; return; } $GLOBALS['t_fails']++; echo "  FAIL $l\n"; }
function run_hook( string $h, ...$a ) { foreach ( $GLOBALS['t_hooks'][ $h ] ?? array() as $cb ) { $cb( ...$a ); } }
function sc( array $atts ): string { return $GLOBALS['t_hooks']['sc_ajax_posts'][0]( $atts ); }

require dirname( __DIR__ ) . '/wp-ajax-shortcode.php';

use WPAS\Query_Args;
use WPAS\Rest_Controller;

echo "Query rules\n";
$a = Query_Args::build( array( 'post_type' => 'post', 'per_page' => 9999, 'page' => -5, 'orderby' => 'rand', 'order' => 'sideways', 'search' => '<script>x</script> hello' ) );
ok( 24 === $a['posts_per_page'], 'per_page clamped to 24' );
ok( 1 === $a['paged'], 'negative page becomes 1' );
ok( 'date' === $a['orderby'] && 'DESC' === $a['order'], 'orderby/order allowlisted' );
ok( 'publish' === $a['post_status'] && false === $a['has_password'], 'only published, non-password posts' );
ok( 'hello' === $a['s'], 'search stripped of tags' );
ok( 100 === mb_strlen( Query_Args::search( str_repeat( 'a', 500 ) ) ), 'search capped at 100 chars' );
ok( null === Query_Args::build( array( 'post_type' => 'attachment' ) ), 'attachments refused' );
ok( null === Query_Args::build( array( 'post_type' => 'shop_order' ) ), 'non-public post type refused' );
ok( null === Query_Args::build( array( 'post_type' => 'post', 'taxonomy' => 'internal_tax', 'term' => 'x' ) ), 'non-public taxonomy refused' );
ok( null === Query_Args::build( array( 'post_type' => 'page', 'taxonomy' => 'category', 'term' => 'news' ) ), 'taxonomy not attached to post type refused' );
$a = Query_Args::build( array( 'post_type' => 'post', 'taxonomy' => 'category', 'term' => 'News Today!' ) );
ok( 'news-today' === $a['tax_query'][0]['terms'] && 'slug' === $a['tax_query'][0]['field'], 'term slug sanitized' );
add_filter( 'wpas_query_args', fn( $q ) => array_merge( $q, array( 'post_status' => 'any', 'has_password' => null, 'post_type' => 'shop_order' ) ) );
$a = Query_Args::build( array( 'post_type' => 'post' ) );
ok( 'publish' === $a['post_status'] && false === $a['has_password'] && 'post' === $a['post_type'], 'filter cannot widen status or post type' );
$GLOBALS['t_hooks']['wpas_query_args'] = array();
add_filter( 'wpas_allowed_post_types', fn( $t ) => array_merge( $t, array( 'secret_type' ) ) );
ok( ! Query_Args::is_allowed_post_type( 'secret_type' ), 'non-viewable type added by filter is dropped' );
$GLOBALS['t_hooks']['wpas_allowed_post_types'] = array();

echo "REST route\n";
run_hook( 'rest_api_init' );
$route = $GLOBALS['t_routes']['wpas/v1/posts'] ?? null;
ok( null !== $route && 'GET' === $route['methods'], 'GET route registered' );
ok( is_callable( $route['permission_callback'] ), 'permission_callback set' );
ok( true === ( $route['permission_callback'] )( new WP_REST_Request( array() ) ), 'public read allowed by default' );
add_filter( 'wpas_rest_permission', fn() => false );
$deny = ( $route['permission_callback'] )( new WP_REST_Request( array() ) );
ok( $deny instanceof WP_Error && 401 === $deny->data['status'], 'filter can require auth (401)' );
$GLOBALS['t_hooks']['wpas_rest_permission'] = array();
ok( 24 === $route['args']['per_page']['maximum'] && 100 === $route['args']['page']['maximum'], 'schema limits page and per_page' );
ok( array( 'ASC', 'DESC' ) === $route['args']['order']['enum'], 'order enum' );
ok( false === ( $route['args']['post_type']['validate_callback'] )( 'attachment' ), 'schema rejects attachment' );
ok( 'sanitize_text_field' === $route['args']['search']['sanitize_callback'], 'search sanitized by schema' );

$GLOBALS['t_posts'] = array(
	new WP_Post( array( 'ID' => 1, 'post_title' => 'Hello <script>alert(1)</script> &amp; bye', 'excerpt' => '<img src=x onerror=alert(1)>Short text', 'url' => 'https://example.test/hello', 'thumb' => 5 ) ),
	new WP_Post( array( 'ID' => 2, 'post_title' => 'Two', 'excerpt' => 'x', 'url' => 'javascript:alert(1)', 'thumb' => 0 ) ),
);
$res = Rest_Controller::handle( new WP_REST_Request( array( 'post_type' => 'post', 'page' => 2, 'per_page' => 6 ) ) );
ok( $res instanceof WP_REST_Response && 2 === count( $res->data['items'] ) && 3 === $res->data['total_pages'], 'handler returns items and paging' );
$i0 = $res->data['items'][0];
ok( str_contains( $i0['title'], '& bye' ) && ! str_contains( $i0['title'], '<' ) && ! str_contains( $i0['title'], 'alert' ), 'title is plain text' );
ok( 'Short text' === $i0['excerpt'], 'excerpt is plain text' );
ok( '' === $res->data['items'][1]['url'], 'javascript: permalink dropped' );
ok( 'public, max-age=60' === $res->headers['Cache-Control'], 'cache header set' );
$err = Rest_Controller::handle( new WP_REST_Request( array( 'post_type' => 'post', 'taxonomy' => 'internal_tax', 'term' => 'a' ) ) );
ok( $err instanceof WP_Error && 400 === $err->data['status'], 'invalid filter returns 400' );

echo "Assets and nonce\n";
run_hook( 'wp_enqueue_scripts' );
ok( 'wp_rest' === $GLOBALS['t_nonce_action'] && 'abc123' === $GLOBALS['t_local']['wpasSettings']['nonce'], 'wp_rest nonce passed to script' );
ok( 'https://example.test/wp-json/wpas/v1/posts' === $GLOBALS['t_local']['wpasSettings']['endpoint'], 'endpoint URL localized' );
ok( 'defer' === $GLOBALS['t_reg']['wpas-ajax-posts']['script'][3]['strategy'], 'script deferred' );
ok( array() === $GLOBALS['t_enq'], 'nothing enqueued on pages without the shortcode' );

echo "Shortcode\n";
$GLOBALS['t_caps'] = array();
ok( '' === sc( array( 'post_type' => 'shop_order' ) ), 'invalid post type: nothing for visitors' );
$GLOBALS['t_caps'] = array( 'edit_posts' );
ok( str_contains( sc( array( 'post_type' => 'shop_order' ) ), 'wpas-error' ), 'invalid post type: message for editors' );
$html = sc( array( 'per_page' => '3', 'orderby' => 'title' ) );
ok( in_array( 'script:wpas-ajax-posts', $GLOBALS['t_enq'], true ), 'script enqueued by shortcode' );
ok( ! str_contains( $html, '<script>' ) && ! str_contains( $html, 'onerror' ), 'card HTML has no injected markup' );
ok( str_contains( $html, '&amp; bye</a>' ), 'title escaped in card' );
ok( str_contains( $html, 'alt="Alt &quot;quoted&quot;"' ), 'image alt escaped' );
ok( str_contains( $html, 'data-term="x&quot;onclick"' ) && str_contains( $html, 'News &lt;b&gt;&amp;&lt;/b&gt;' ), 'term slug and name escaped' );
ok( str_contains( $html, 'role="status" aria-live="polite"' ) && str_contains( $html, 'aria-pressed="true"' ), 'live region and pressed state' );
ok( str_contains( $html, '<label class="wpas-label" for="wpas-' ), 'search input has a label' );
preg_match( '/data-wpas="([^"]+)"/', $html, $m );
$cfg = json_decode( html_entity_decode( $m[1] ), true );
ok( 3 === $cfg['per_page'] && 'title' === $cfg['orderby'] && 'category' === $cfg['taxonomy'], 'config passed to JS' );
ok( str_contains( $html, 'data-total-pages="3">' ), 'load more visible when more pages' );
$html2 = sc( array( 'post_type' => 'page', 'search' => 'no' ) );
ok( ! str_contains( $html2, 'wpas-filters' ) && ! str_contains( $html2, 'type="search"' ), 'no filters for unattached taxonomy, search off' );
ok( str_contains( $html2, 'id="wpas-' ) && ! str_contains( $html2, 'id="wpas-1"' ), 'unique ids per instance' );

echo "JavaScript safety\n";
$js = (string) file_get_contents( dirname( __DIR__ ) . '/assets/js/ajax-posts.js' );
ok( ! str_contains( $js, 'innerHTML' ) && ! str_contains( $js, 'insertAdjacentHTML' ) && ! preg_match( '/\beval\s*\(/', $js ), 'no innerHTML / eval in JS' );
ok( str_contains( $js, "'X-WP-Nonce'" ), 'JS sends X-WP-Nonce' );

printf( "\n%d passed, %d failed\n", $GLOBALS['t_passes'], $GLOBALS['t_fails'] );
exit( $GLOBALS['t_fails'] > 0 ? 1 : 0 );

<?php
/**
 * Read-only REST endpoint: GET /wp-json/wpas/v1/posts
 *
 * Why REST and not admin-ajax.php: REST routes declare their arguments with
 * types and validation, return proper HTTP status codes, can be cached by
 * proxies for GET requests, and do not load the admin.
 *
 * @package WPAS
 */

declare( strict_types=1 );

namespace WPAS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * REST route and the shared query runner.
 */
final class Rest_Controller {

	public const NAMESPACE = 'wpas/v1';
	public const ROUTE     = '/posts';

	/**
	 * Hook the route.
	 */
	public static function init(): void {
		add_action( 'rest_api_init', array( self::class, 'register' ) );
	}

	/**
	 * Register the route with typed, validated arguments.
	 */
	public static function register(): void {
		register_rest_route(
			self::NAMESPACE,
			self::ROUTE,
			array(
				'methods'             => 'GET',
				'callback'            => array( self::class, 'handle' ),
				'permission_callback' => array( self::class, 'permission' ),
				'args'                => self::args(),
			)
		);
	}

	/**
	 * Argument schema.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function args(): array {
		return array(
			'post_type' => array(
				'type'              => 'string',
				'default'           => 'post',
				'sanitize_callback' => 'sanitize_key',
				'validate_callback' => static fn( $value ) => Query_Args::is_allowed_post_type( sanitize_key( (string) $value ) ),
			),
			'taxonomy'  => array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_key',
			),
			'term'      => array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_title',
			),
			'search'    => array(
				'type'              => 'string',
				'default'           => '',
				'maxLength'         => Query_Args::MAX_SEARCH,
				'sanitize_callback' => 'sanitize_text_field',
			),
			'page'      => array(
				'type'    => 'integer',
				'default' => 1,
				'minimum' => 1,
				'maximum' => Query_Args::MAX_PAGE,
			),
			'per_page'  => array(
				'type'    => 'integer',
				'default' => 6,
				'minimum' => 1,
				'maximum' => Query_Args::MAX_PER_PAGE,
			),
			'orderby'   => array(
				'type'    => 'string',
				'default' => 'date',
				'enum'    => Query_Args::ORDERBY,
			),
			'order'     => array(
				'type'    => 'string',
				'default' => 'DESC',
				'enum'    => array( 'ASC', 'DESC' ),
			),
		);
	}

	/**
	 * Public read access: the endpoint only ever returns published,
	 * non-password-protected posts of public post types, which anyone can
	 * already see on the site. No capability is needed for that.
	 *
	 * Logged-in users must send the wp_rest nonce (X-WP-Nonce); WordPress core
	 * checks it and, without it, treats the request as logged out.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return bool|\WP_Error
	 */
	public static function permission( $request ) {
		/**
		 * Filter access to the endpoint (e.g. to require login on intranets).
		 *
		 * @param bool             $allowed Default true.
		 * @param \WP_REST_Request $request Request.
		 */
		$allowed = (bool) apply_filters( 'wpas_rest_permission', true, $request );

		if ( ! $allowed ) {
			return new \WP_Error( 'wpas_forbidden', __( 'You are not allowed to list these posts.', 'wp-ajax-shortcode' ), array( 'status' => rest_authorization_required_code() ) );
		}

		return true;
	}

	/**
	 * Handle a request.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function handle( $request ) {
		$raw = array();
		foreach ( array_keys( self::args() ) as $key ) {
			$raw[ $key ] = $request->get_param( $key );
		}

		$result = self::fetch( $raw );

		if ( null === $result ) {
			return new \WP_Error( 'wpas_invalid_query', __( 'Invalid filter.', 'wp-ajax-shortcode' ), array( 'status' => 400 ) );
		}

		$response = rest_ensure_response( $result );
		$response->header( 'Cache-Control', 'public, max-age=60' );

		return $response;
	}

	/**
	 * Run the query. Shared by the REST route and the shortcode's first page.
	 *
	 * @param array<string, mixed> $raw Raw values.
	 * @return array{items: array<int, array<string, mixed>>, page: int, total: int, total_pages: int}|null
	 */
	public static function fetch( array $raw ): ?array {
		$args = Query_Args::build( $raw );

		if ( null === $args ) {
			return null;
		}

		$query = new \WP_Query( $args );
		$items = array();

		foreach ( $query->posts as $post ) {
			if ( $post instanceof \WP_Post ) {
				$items[] = Post_Formatter::to_array( $post );
			}
		}

		return array(
			'items'       => $items,
			'page'        => (int) $args['paged'],
			'total'       => (int) $query->found_posts,
			'total_pages' => (int) $query->max_num_pages,
		);
	}
}

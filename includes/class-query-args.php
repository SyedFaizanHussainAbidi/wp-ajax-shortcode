<?php
/**
 * Turns untrusted request values into safe WP_Query arguments.
 *
 * Used by both the shortcode (first page, server side) and the REST
 * endpoint (every later request), so the rules are identical.
 *
 * @package WPAS
 */

declare( strict_types=1 );

namespace WPAS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Query argument builder and validators.
 */
final class Query_Args {

	public const MAX_PER_PAGE = 24;
	public const MAX_PAGE     = 100;
	public const MAX_SEARCH   = 100;

	/**
	 * Allowed orderby values.
	 *
	 * @var array<int, string>
	 */
	public const ORDERBY = array( 'date', 'title', 'menu_order', 'modified' );

	/**
	 * Post types that may be listed: public, viewable, and not attachments.
	 *
	 * @return array<int, string>
	 */
	public static function allowed_post_types(): array {
		$types = array_values( array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) ) );

		/**
		 * Filter the post types the shortcode and endpoint may list.
		 * Only public, viewable types are kept even if a filter adds others.
		 *
		 * @param array<int, string> $types Post type names.
		 */
		$types = (array) apply_filters( 'wpas_allowed_post_types', $types );

		return array_values( array_filter( $types, static fn( $type ) => is_string( $type ) && is_post_type_viewable( $type ) ) );
	}

	/**
	 * Whether a post type may be listed.
	 *
	 * @param mixed $type Post type.
	 */
	public static function is_allowed_post_type( $type ): bool {
		return is_string( $type ) && in_array( $type, self::allowed_post_types(), true );
	}

	/**
	 * Whether a taxonomy is public and attached to the post type.
	 *
	 * @param mixed  $taxonomy  Taxonomy name.
	 * @param string $post_type Post type.
	 */
	public static function is_allowed_taxonomy( $taxonomy, string $post_type ): bool {
		if ( ! is_string( $taxonomy ) || '' === $taxonomy || ! taxonomy_exists( $taxonomy ) ) {
			return false;
		}

		$tax = get_taxonomy( $taxonomy );

		return $tax && ! empty( $tax->public ) && is_object_in_taxonomy( $post_type, $taxonomy );
	}

	/**
	 * Clamp an integer into a range.
	 *
	 * @param mixed $value Value.
	 * @param int   $min   Minimum.
	 * @param int   $max   Maximum.
	 */
	public static function clamp( $value, int $min, int $max ): int {
		$value = is_numeric( $value ) ? (int) $value : $min;
		return max( $min, min( $max, $value ) );
	}

	/**
	 * Clean a search string.
	 *
	 * @param mixed $value Raw search.
	 */
	public static function search( $value ): string {
		$value = sanitize_text_field( is_scalar( $value ) ? (string) $value : '' );
		return mb_substr( $value, 0, self::MAX_SEARCH );
	}

	/**
	 * Build WP_Query args. Returns null when the request is not allowed.
	 *
	 * @param array<string, mixed> $raw Raw values: post_type, taxonomy, term, search, page, per_page, orderby, order.
	 * @return array<string, mixed>|null
	 */
	public static function build( array $raw ): ?array {
		$post_type = sanitize_key( (string) ( $raw['post_type'] ?? 'post' ) );

		if ( ! self::is_allowed_post_type( $post_type ) ) {
			return null;
		}

		$orderby = sanitize_key( (string) ( $raw['orderby'] ?? 'date' ) );
		$order   = strtoupper( (string) ( $raw['order'] ?? 'DESC' ) );

		$args = array(
			'post_type'              => $post_type,
			'post_status'            => 'publish',
			'has_password'           => false,
			'ignore_sticky_posts'    => true,
			'no_found_rows'          => false,
			'update_post_term_cache' => false,
			'posts_per_page'         => self::clamp( $raw['per_page'] ?? 6, 1, self::MAX_PER_PAGE ),
			'paged'                  => self::clamp( $raw['page'] ?? 1, 1, self::MAX_PAGE ),
			'orderby'                => in_array( $orderby, self::ORDERBY, true ) ? $orderby : 'date',
			'order'                  => 'ASC' === $order ? 'ASC' : 'DESC',
		);

		$search = self::search( $raw['search'] ?? '' );
		if ( '' !== $search ) {
			$args['s'] = $search;
		}

		$taxonomy = sanitize_key( (string) ( $raw['taxonomy'] ?? '' ) );
		$term     = sanitize_title( (string) ( $raw['term'] ?? '' ) );

		if ( '' !== $term ) {
			if ( ! self::is_allowed_taxonomy( $taxonomy, $post_type ) ) {
				return null;
			}
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- One indexed term filter.
			$args['tax_query'] = array(
				array(
					'taxonomy' => $taxonomy,
					'field'    => 'slug',
					'terms'    => $term,
				),
			);
		}

		/**
		 * Filter the final WP_Query arguments. post_status and has_password are
		 * enforced again after the filter.
		 *
		 * @param array<string, mixed> $args WP_Query args.
		 * @param array<string, mixed> $raw  Raw request values.
		 */
		$args = (array) apply_filters( 'wpas_query_args', $args, $raw );

		$args['post_status']  = 'publish';
		$args['has_password'] = false;
		$args['post_type']    = $post_type;

		return $args;
	}
}

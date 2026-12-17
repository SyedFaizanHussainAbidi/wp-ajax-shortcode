<?php
/**
 * [ajax_posts] shortcode.
 *
 * The first page is rendered on the server (works without JavaScript and is
 * visible to search engines). The script then handles filters, search and
 * "Load more" through the REST endpoint.
 *
 * @package WPAS
 */

declare( strict_types=1 );

namespace WPAS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shortcode renderer.
 */
final class Shortcode {

	public const TAG       = 'ajax_posts';
	public const MAX_TERMS = 20;

	/**
	 * Instance counter for unique element ids.
	 *
	 * @var int
	 */
	private static int $instance = 0;

	/**
	 * Register the shortcode.
	 */
	public static function init(): void {
		add_shortcode( self::TAG, array( self::class, 'render' ) );
	}

	/**
	 * Render the shortcode.
	 *
	 * @param array<string, string>|string $atts Attributes.
	 */
	public static function render( $atts ): string {
		$atts = shortcode_atts(
			array(
				'post_type' => 'post',
				'taxonomy'  => 'category',
				'terms'     => '',
				'per_page'  => '6',
				'orderby'   => 'date',
				'order'     => 'DESC',
				'search'    => 'yes',
				'filters'   => 'yes',
			),
			is_array( $atts ) ? $atts : array(),
			self::TAG
		);

		$post_type = sanitize_key( $atts['post_type'] );
		$taxonomy  = sanitize_key( $atts['taxonomy'] );
		$filters   = 'no' !== strtolower( $atts['filters'] ) && Query_Args::is_allowed_taxonomy( $taxonomy, $post_type );

		$query = array(
			'post_type' => $post_type,
			'taxonomy'  => $filters ? $taxonomy : '',
			'per_page'  => Query_Args::clamp( $atts['per_page'], 1, Query_Args::MAX_PER_PAGE ),
			'orderby'   => in_array( $atts['orderby'], Query_Args::ORDERBY, true ) ? $atts['orderby'] : 'date',
			'order'     => 'ASC' === strtoupper( $atts['order'] ) ? 'ASC' : 'DESC',
		);

		$result = Rest_Controller::fetch( $query + array( 'page' => 1 ) );

		if ( null === $result ) {
			// Only people who can edit content see why nothing rendered.
			if ( current_user_can( 'edit_posts' ) ) {
				return '<p class="wpas-error">' . esc_html__( '[ajax_posts]: this post type cannot be listed.', 'wp-ajax-shortcode' ) . '</p>';
			}
			return '';
		}

		Assets::enqueue();

		++self::$instance;
		$id = 'wpas-' . self::$instance;

		$html  = sprintf( '<div class="wpas" id="%1$s" data-wpas="%2$s">', esc_attr( $id ), esc_attr( (string) wp_json_encode( $query ) ) );
		$html .= self::controls( $id, $atts, $filters ? $taxonomy : '' );
		$html .= sprintf( '<p class="wpas-status" role="status" aria-live="polite">%s</p>', self::status_text( $result['total'] ) );
		$html .= '<ul class="wpas-grid">';
		foreach ( $result['items'] as $item ) {
			$html .= Post_Formatter::card_html( $item );
		}
		$html .= '</ul>';
		$html .= sprintf(
			'<button type="button" class="wpas-more" data-page="1" data-total-pages="%1$d"%2$s>%3$s</button>',
			(int) $result['total_pages'],
			$result['total_pages'] > 1 ? '' : ' hidden',
			esc_html__( 'Load more', 'wp-ajax-shortcode' )
		);
		$html .= '</div>';

		return $html;
	}

	/**
	 * Status text for the live region.
	 *
	 * @param int $total Posts found.
	 */
	private static function status_text( int $total ): string {
		if ( 0 === $total ) {
			return esc_html__( 'No posts found.', 'wp-ajax-shortcode' );
		}
		/* translators: %d: number of posts found. */
		return esc_html( sprintf( __( '%d posts found.', 'wp-ajax-shortcode' ), $total ) );
	}

	/**
	 * Search box and filter buttons.
	 *
	 * @param string                $id       Instance id.
	 * @param array<string, string> $atts     Attributes.
	 * @param string                $taxonomy Taxonomy for filters, or empty.
	 */
	private static function controls( string $id, array $atts, string $taxonomy ): string {
		$html = '';

		if ( 'no' !== strtolower( $atts['search'] ) ) {
			$html .= sprintf(
				'<div class="wpas-search"><label class="wpas-label" for="%1$s-search">%2$s</label><input type="search" id="%1$s-search" class="wpas-search__input" maxlength="%3$d" autocomplete="off"></div>',
				esc_attr( $id ),
				esc_html__( 'Search posts', 'wp-ajax-shortcode' ),
				Query_Args::MAX_SEARCH
			);
		}

		if ( '' !== $taxonomy ) {
			$args = array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => true,
				'number'     => self::MAX_TERMS,
			);

			$slugs = array_filter( array_map( 'sanitize_title', explode( ',', $atts['terms'] ) ) );
			if ( $slugs ) {
				$args['slug'] = array_values( $slugs );
			}

			$terms = get_terms( $args );
			$tax   = get_taxonomy( $taxonomy );

			if ( is_array( $terms ) && $terms ) {
				$buttons = sprintf( '<button type="button" class="wpas-filter" data-term="" aria-pressed="true">%s</button>', esc_html__( 'All', 'wp-ajax-shortcode' ) );
				foreach ( $terms as $term ) {
					$buttons .= sprintf(
						'<button type="button" class="wpas-filter" data-term="%1$s" aria-pressed="false">%2$s</button>',
						esc_attr( $term->slug ),
						esc_html( $term->name )
					);
				}

				$html .= sprintf(
					'<div class="wpas-filters" role="group" aria-label="%1$s">%2$s</div>',
					/* translators: %s: taxonomy name, e.g. Categories. */
					esc_attr( sprintf( __( 'Filter by %s', 'wp-ajax-shortcode' ), $tax ? $tax->labels->name : $taxonomy ) ),
					$buttons
				);
			}
		}

		return '' === $html ? '' : '<div class="wpas-controls">' . $html . '</div>';
	}
}

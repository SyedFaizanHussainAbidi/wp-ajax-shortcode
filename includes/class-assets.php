<?php
/**
 * Registers the script and style. They are enqueued only on pages that use
 * the shortcode.
 *
 * @package WPAS
 */

declare( strict_types=1 );

namespace WPAS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Asset registration.
 */
final class Assets {

	public const HANDLE = 'wpas-ajax-posts';

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_action( 'wp_enqueue_scripts', array( self::class, 'register' ) );
	}

	/**
	 * Register assets, and enqueue the stylesheet early when the current
	 * post contains the shortcode (avoids a flash of unstyled content).
	 */
	public static function register(): void {
		wp_register_style( self::HANDLE, WPAS_URL . 'assets/css/ajax-posts.css', array(), WPAS_VERSION );

		wp_register_script(
			self::HANDLE,
			WPAS_URL . 'assets/js/ajax-posts.js',
			array(),
			WPAS_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		wp_localize_script(
			self::HANDLE,
			'wpasSettings',
			array(
				'endpoint' => esc_url_raw( rest_url( Rest_Controller::NAMESPACE . Rest_Controller::ROUTE ) ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				'i18n'     => array(
					'loading'  => __( 'Loading…', 'wp-ajax-shortcode' ),
					'none'     => __( 'No posts found.', 'wp-ajax-shortcode' ),
					'error'    => __( 'Could not load posts. Please try again.', 'wp-ajax-shortcode' ),
					/* translators: %d: number of posts found. */
					'found'    => __( '%d posts found.', 'wp-ajax-shortcode' ),
					'loadMore' => __( 'Load more', 'wp-ajax-shortcode' ),
				),
			)
		);

		$post = get_post();
		if ( is_singular() && $post && has_shortcode( (string) $post->post_content, Shortcode::TAG ) ) {
			wp_enqueue_style( self::HANDLE );
		}
	}

	/**
	 * Enqueue both assets (called from the shortcode).
	 */
	public static function enqueue(): void {
		// Page builders can render shortcodes before wp_enqueue_scripts runs.
		if ( ! wp_script_is( self::HANDLE, 'registered' ) ) {
			self::register();
		}
		wp_enqueue_style( self::HANDLE );
		wp_enqueue_script( self::HANDLE );
	}
}

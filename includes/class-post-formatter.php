<?php
/**
 * Converts posts to plain data (no HTML) for the REST response, and to
 * escaped HTML for the first, server-rendered page.
 *
 * @package WPAS
 */

declare( strict_types=1 );

namespace WPAS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Post data and card markup.
 */
final class Post_Formatter {

	/**
	 * Plain data for one post. Text fields contain no HTML; the browser
	 * inserts them with textContent.
	 *
	 * @param \WP_Post $post Post.
	 * @return array<string, mixed>
	 */
	public static function to_array( \WP_Post $post ): array {
		$thumb_id = (int) get_post_thumbnail_id( $post );
		$image    = null;

		if ( $thumb_id ) {
			$src = wp_get_attachment_image_url( $thumb_id, 'medium_large' );
			if ( $src ) {
				$image = array(
					'src' => esc_url_raw( $src ),
					'alt' => wp_strip_all_tags( (string) get_post_meta( $thumb_id, '_wp_attachment_image_alt', true ) ),
				);
			}
		}

		return array(
			'id'       => (int) $post->ID,
			'title'    => html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' ),
			'url'      => esc_url_raw( (string) get_permalink( $post ) ),
			'excerpt'  => html_entity_decode( wp_trim_words( wp_strip_all_tags( get_the_excerpt( $post ) ), 25 ), ENT_QUOTES, 'UTF-8' ),
			'date'     => get_the_date( '', $post ),
			'date_iso' => get_the_date( 'c', $post ),
			'image'    => $image,
		);
	}

	/**
	 * Escaped card HTML. Must match the markup built in assets/js/ajax-posts.js.
	 *
	 * @param array<string, mixed> $item Data from to_array().
	 */
	public static function card_html( array $item ): string {
		$image = '';
		if ( is_array( $item['image'] ) ) {
			$image = sprintf(
				'<img class="wpas-card__image" src="%1$s" alt="%2$s" loading="lazy" decoding="async">',
				esc_url( $item['image']['src'] ),
				esc_attr( $item['image']['alt'] )
			);
		}

		return sprintf(
			'<li class="wpas-card">%1$s<h3 class="wpas-card__title"><a href="%2$s">%3$s</a></h3><time class="wpas-card__date" datetime="%4$s">%5$s</time><p class="wpas-card__excerpt">%6$s</p></li>',
			$image,
			esc_url( $item['url'] ),
			esc_html( $item['title'] ),
			esc_attr( $item['date_iso'] ),
			esc_html( $item['date'] ),
			esc_html( $item['excerpt'] )
		);
	}
}

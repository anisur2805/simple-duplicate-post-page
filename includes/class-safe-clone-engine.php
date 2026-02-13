<?php
/**
 * Safe Clone Engine.
 *
 * @package SimpleDuplicatePostPage
 */

namespace SimpleDuplicatePostPage;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Safe_Clone_Engine
 */
class Safe_Clone_Engine {

	/**
	 * Regenerate Elementor CSS.
	 *
	 * @param int $post_id Post ID.
	 *
	 * @return void
	 */
	public static function regenerate_elementor_css( $post_id ) {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return;
		}

		// Ensure Elementor data is present.
		$elementor_data = get_post_meta( $post_id, '_elementor_data', true );
		if ( empty( $elementor_data ) ) {
			return;
		}

		// Force regeneration of CSS file.
		try {
			$post_css = new \Elementor\Core\Files\CSS\Post( $post_id );
			$post_css->update();
		} catch ( \Exception $e ) {
			// Log error if needed, but fail silently for user.
			error_log( 'Simple Duplicate Post & Page: Elementor CSS regeneration failed for post ' . $post_id . '. Error: ' . $e->getMessage() );
		}
	}

	/**
	 * Flush Divi Cache.
	 *
	 * @param int $post_id Post ID.
	 *
	 * @return void
	 */
	public static function flush_divi_cache( $post_id ) {
		if ( ! function_exists( 'et_core_clear_static_css_cache' ) && ! function_exists( 'et_core_page_resource_remove_static_resources' ) ) {
			return;
		}

		// Check if Divi builder is used.
		$is_divi = get_post_meta( $post_id, '_et_pb_use_builder', true );
		if ( 'on' !== $is_divi ) {
			return;
		}

		// Clear static CSS file for this post.
		if ( class_exists( 'ET_Builder_Element' ) && method_exists( 'ET_Builder_Element', 'clean_internal_modules_styles' ) ) {
			\ET_Builder_Element::clean_internal_modules_styles( $post_id );
		}

		// Clear Divi static cache.
		if ( function_exists( 'et_core_page_resource_remove_static_resources' ) ) {
			et_core_page_resource_remove_static_resources( $post_id );
		}
        
        // As a fallback, clear global cache if specific post clearing is tricky.
        if ( function_exists( 'et_core_clear_static_css_cache' ) ) {
             et_core_clear_static_css_cache();
        }
	}
}

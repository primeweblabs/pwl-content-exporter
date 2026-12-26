<?php
/**
 * Admin Export Buttons Injector
 *
 * Adds Export buttons to all Post Types (edit.php), Taxonomies (edit-tags.php),
 * and Media Library (upload.php), and loads assets for Tools -> PWL Content Exporter.
 *
 * @package PWL_Content_Exporter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PWL_CE_Buttons {

	/**
	 * Register admin asset hooks.
	 */
	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
	}

	/**
	 * Build a nonce-protected export URL for a given entity.
	 *
	 * @param string $entity_group 'post_type', 'media', or 'taxonomy'.
	 * @param string $entity_slug  Post type slug, 'attachment', or taxonomy slug.
	 * @param array  $extra_args   Optional active filter query parameters.
	 * @return string
	 */
	public static function get_export_url( $entity_group, $entity_slug, $extra_args = array() ) {
		$args = array_merge(
			array(
				'action'       => 'pwl_ce',
				'entity_group' => $entity_group,
				'entity_slug'  => $entity_slug,
			),
			$extra_args
		);

		return wp_nonce_url( add_query_arg( $args, admin_url( 'admin-post.php' ) ), 'pwl_ce' );
	}

	/**
	 * Enqueue admin CSS/JS on list tables and the Tools settings page.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 */
	public static function enqueue_admin_assets( $hook_suffix ) {
		$is_settings_page = ( 'tools_page_pwl-content-exporter' === $hook_suffix );
		$is_list_screen   = in_array( $hook_suffix, array( 'edit.php', 'upload.php', 'edit-tags.php' ), true );

		if ( ! $is_settings_page && ! $is_list_screen ) {
			return;
		}

		wp_enqueue_style(
			'pwl-content-exporter-admin',
			PWL_CE_URL . 'assets/css/admin-ce.css',
			array(),
			PWL_CE_VERSION
		);

		wp_enqueue_script(
			'pwl-content-exporter-admin',
			PWL_CE_URL . 'assets/js/admin-ce.js',
			array(),
			PWL_CE_VERSION,
			true
		);

		if ( $is_list_screen ) {
			$export_config = self::resolve_current_screen_export( $hook_suffix );
			if ( $export_config ) {
				wp_localize_script( 'pwl-content-exporter-admin', 'pwlCe', $export_config );
			}
		}
	}

	/**
	 * Resolve export button URL and label for the current admin list screen.
	 *
	 * @param string $hook_suffix Current admin hook suffix.
	 * @return array<string, string>|null
	 */
	private static function resolve_current_screen_export( $hook_suffix ) {
		$screen   = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$settings = PWL_CE_Settings::get_settings();

		if ( 'edit.php' === $hook_suffix && $screen && ! empty( $screen->post_type ) ) {
			$post_type    = $screen->post_type;
			$discoverable = PWL_CE_Settings::get_discoverable_post_types();

			if ( ! isset( $discoverable[ $post_type ] ) ) {
				return null;
			}
			$pt_obj = $discoverable[ $post_type ];
			if ( in_array( $post_type, $settings['disabled_post_types'], true ) ) {
				return null;
			}

			$cap = ! empty( $pt_obj->cap->edit_posts ) ? $pt_obj->cap->edit_posts : 'edit_posts';
			if ( ! current_user_can( $cap ) && ! current_user_can( 'manage_options' ) ) {
				return null;
			}

			$filters = self::collect_active_post_filters( $post_type );
			return array(
				'url'   => self::get_export_url( 'post_type', $post_type, $filters ),
				'label' => sprintf(
					/* translators: %s: Post type label */
					__( 'Export %s (CSV)', 'pwl-content-exporter' ),
					$pt_obj->labels->name
				),
			);
		}

		if ( 'upload.php' === $hook_suffix ) {
			if ( empty( $settings['enable_media'] ) ) {
				return null;
			}
			if ( ! current_user_can( 'upload_files' ) && ! current_user_can( 'manage_options' ) ) {
				return null;
			}

			$filters = array();
			// phpcs:disable WordPress.Security.NonceVerification.Recommended
			foreach ( array( 's', 'post_mime_type', 'm' ) as $param ) {
				if ( ! empty( $_GET[ $param ] ) ) {
					$filters[ $param ] = sanitize_text_field( wp_unslash( $_GET[ $param ] ) );
				}
			}
			// phpcs:enable WordPress.Security.NonceVerification.Recommended

			return array(
				'url'   => self::get_export_url( 'media', 'attachment', $filters ),
				'label' => __( 'Export Media (CSV)', 'pwl-content-exporter' ),
			);
		}

		if ( 'edit-tags.php' === $hook_suffix && $screen && ! empty( $screen->taxonomy ) ) {
			$taxonomy = $screen->taxonomy;
			$tx_obj   = get_taxonomy( $taxonomy );

			if ( ! $tx_obj || ! $tx_obj->show_ui ) {
				return null;
			}
			if ( in_array( $taxonomy, $settings['disabled_taxonomies'], true ) ) {
				return null;
			}

			$cap = ! empty( $tx_obj->cap->manage_terms ) ? $tx_obj->cap->manage_terms : 'manage_categories';
			if ( ! current_user_can( $cap ) && ! current_user_can( 'manage_options' ) ) {
				return null;
			}

			$filters = array();
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( ! empty( $_GET['s'] ) ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$filters['s'] = sanitize_text_field( wp_unslash( $_GET['s'] ) );
			}

			return array(
				'url'   => self::get_export_url( 'taxonomy', $taxonomy, $filters ),
				'label' => sprintf(
					/* translators: %s: Taxonomy label */
					__( 'Export %s (CSV)', 'pwl-content-exporter' ),
					$tx_obj->labels->name
				),
			);
		}

		return null;
	}

	/**
	 * Collect active list-table filter parameters for edit.php exports.
	 *
	 * @param string $post_type Post type slug.
	 * @return array<string, string>
	 */
	private static function collect_active_post_filters( $post_type ) {
		$filters = array();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		foreach ( array( 's', 'post_status', 'm', 'author' ) as $param ) {
			if ( ! empty( $_GET[ $param ] ) ) {
				$filters[ $param ] = sanitize_text_field( wp_unslash( $_GET[ $param ] ) );
			}
		}

		$taxonomies = get_object_taxonomies( $post_type, 'objects' );
		foreach ( $taxonomies as $tx_slug => $tx_obj ) {
			$qv = ! empty( $tx_obj->query_var ) ? $tx_obj->query_var : $tx_slug;
			if ( ! empty( $_GET[ $qv ] ) ) {
				$val = sanitize_text_field( wp_unslash( $_GET[ $qv ] ) );
				if ( '0' !== $val && '' !== $val ) {
					$filters[ $qv ] = $val;
				}
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		return $filters;
	}
}

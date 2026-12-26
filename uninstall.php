<?php
/**
 * Uninstall handler for PWL Content Exporter.
 *
 * Removes plugin settings from wp_options when deleted via WordPress Admin.
 *
 * @package PWL_Content_Exporter
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'pwl_ce_settings' );
delete_site_transient( 'pwl_ce_github_release' );

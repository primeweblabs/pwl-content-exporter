<?php
/**
 * Global Export Settings Page (Tools -> PWL Content Exporter)
 *
 * Controls enabled post types/taxonomies and included/excluded
 * fields for Posts/CPTs, Media, and Taxonomies.
 *
 * @package PWL_Content_Exporter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PWL_CE_Settings {

	/**
	 * Register admin menu and settings hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_tools_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
	}

	/**
	 * Register the Tools -> PWL Content Exporter submenu page.
	 */
	public static function register_tools_page() {
		add_management_page(
			__( 'PWL Content Exporter', 'pwl-content-exporter' ),
			__( 'PWL Content Exporter', 'pwl-content-exporter' ),
			'manage_options',
			'pwl-content-exporter',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/**
	 * Register WordPress settings option and sanitizer.
	 */
	public static function register_settings() {
		register_setting(
			'pwl_ce_group',
			PWL_CE_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => self::get_defaults(),
			)
		);
	}

	/**
	 * Available core/computed fields for Posts & Custom Post Types.
	 *
	 * @return array<string, string>
	 */
	public static function get_available_post_fields() {
		return array(
			'ID'                 => __( 'ID', 'pwl-content-exporter' ),
			'post_title'         => __( 'Title (post_title)', 'pwl-content-exporter' ),
			'post_name'          => __( 'Slug (post_name)', 'pwl-content-exporter' ),
			'post_status'        => __( 'Status (post_status)', 'pwl-content-exporter' ),
			'post_type'          => __( 'Post Type (post_type)', 'pwl-content-exporter' ),
			'post_date'          => __( 'Published Date (post_date)', 'pwl-content-exporter' ),
			'post_modified'      => __( 'Modified Date (post_modified)', 'pwl-content-exporter' ),
			'post_author'        => __( 'Author (ID & Name)', 'pwl-content-exporter' ),
			'post_parent'        => __( 'Parent ID (post_parent)', 'pwl-content-exporter' ),
			'menu_order'         => __( 'Menu Order (menu_order)', 'pwl-content-exporter' ),
			'post_excerpt'       => __( 'Excerpt (post_excerpt)', 'pwl-content-exporter' ),
			'post_content'       => __( 'Content (post_content)', 'pwl-content-exporter' ),
			'permalink'          => __( 'Permalink URL', 'pwl-content-exporter' ),
			'featured_image_url' => __( 'Featured Image URL', 'pwl-content-exporter' ),
			'taxonomies'         => __( 'Assigned Taxonomy Terms', 'pwl-content-exporter' ),
		);
	}

	/**
	 * Available fields for Media (attachment).
	 *
	 * @return array<string, string>
	 */
	public static function get_available_media_fields() {
		return array(
			'ID'             => __( 'ID', 'pwl-content-exporter' ),
			'title'          => __( 'Title', 'pwl-content-exporter' ),
			'filename'       => __( 'Filename', 'pwl-content-exporter' ),
			'file_url'       => __( 'File URL', 'pwl-content-exporter' ),
			'mime_type'      => __( 'MIME Type', 'pwl-content-exporter' ),
			'alt_text'       => __( 'Alt Text', 'pwl-content-exporter' ),
			'caption'        => __( 'Caption', 'pwl-content-exporter' ),
			'description'    => __( 'Description', 'pwl-content-exporter' ),
			'uploaded_date'  => __( 'Uploaded Date', 'pwl-content-exporter' ),
			'author'         => __( 'Uploaded By (Author)', 'pwl-content-exporter' ),
			'parent_post_id' => __( 'Attached To Post ID', 'pwl-content-exporter' ),
			'filesize'       => __( 'File Size (Bytes)', 'pwl-content-exporter' ),
			'dimensions'     => __( 'Dimensions (Width x Height)', 'pwl-content-exporter' ),
		);
	}

	/**
	 * Available fields for Taxonomies.
	 *
	 * @return array<string, string>
	 */
	public static function get_available_taxonomy_fields() {
		return array(
			'term_id'     => __( 'Term ID (term_id)', 'pwl-content-exporter' ),
			'name'        => __( 'Name', 'pwl-content-exporter' ),
			'slug'        => __( 'Slug', 'pwl-content-exporter' ),
			'taxonomy'    => __( 'Taxonomy', 'pwl-content-exporter' ),
			'description' => __( 'Description', 'pwl-content-exporter' ),
			'parent'      => __( 'Parent Term (ID & Slug)', 'pwl-content-exporter' ),
			'count'       => __( 'Assigned Count', 'pwl-content-exporter' ),
			'term_link'   => __( 'Term Archive URL', 'pwl-content-exporter' ),
		);
	}

	/**
	 * Discover all UI-visible Post Types (excluding attachments, WordPress internal types, and ACF config types).
	 *
	 * @return array<string, WP_Post_Type>
	 */
	public static function get_discoverable_post_types() {
		$post_types = get_post_types( array( 'show_ui' => true ), 'objects' );
		$excluded   = array( 'attachment', 'custom_css', 'customize_changeset', 'oembed_cache', 'user_request' );

		foreach ( array_keys( $post_types ) as $slug ) {
			if (
				in_array( $slug, $excluded, true )
				|| 0 === strpos( $slug, 'wp_' )
				|| 0 === strpos( $slug, 'acf-' )
			) {
				unset( $post_types[ $slug ] );
			}
		}

		/**
		 * Filters the post types available for export in PWL Content Exporter.
		 *
		 * @param array<string, WP_Post_Type> $post_types Discoverable post type objects keyed by slug.
		 */
		return apply_filters( 'pwl_ce_discoverable_post_types', $post_types );
	}

	/**
	 * Discover all UI-visible Taxonomies.
	 *
	 * @return array<string, WP_Taxonomy>
	 */
	public static function get_discoverable_taxonomies() {
		$taxonomies = get_taxonomies( array( 'show_ui' => true ), 'objects' );

		foreach ( array_keys( $taxonomies ) as $slug ) {
			if ( 0 === strpos( $slug, 'wp_' ) || 0 === strpos( $slug, 'acf-' ) ) {
				unset( $taxonomies[ $slug ] );
			}
		}

		/**
		 * Filters the taxonomies available for export in PWL Content Exporter.
		 *
		 * @param array<string, WP_Taxonomy> $taxonomies Discoverable taxonomy objects keyed by slug.
		 */
		return apply_filters( 'pwl_ce_discoverable_taxonomies', $taxonomies );
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'enable_media'          => 1,
			'disabled_post_types'   => array(),
			'disabled_taxonomies'   => array(),
			'post_fields'           => array_keys( self::get_available_post_fields() ),
			'post_meta_mode'        => 'public', // none | public | all
			'post_meta_include'     => '',
			'post_meta_exclude'     => '',
			'media_fields'          => array_keys( self::get_available_media_fields() ),
			'media_meta_mode'       => 'none',
			'media_meta_include'    => '',
			'media_meta_exclude'    => '',
			'taxonomy_fields'       => array_keys( self::get_available_taxonomy_fields() ),
			'taxonomy_meta_mode'    => 'public',
			'taxonomy_meta_include' => '',
			'taxonomy_meta_exclude' => '',
		);
	}

	/**
	 * Get merged settings with defaults.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$saved    = get_option( PWL_CE_OPTION, null );
		$defaults = self::get_defaults();

		if ( ! is_array( $saved ) ) {
			return $defaults;
		}

		return wp_parse_args( $saved, $defaults );
	}

	/**
	 * Parse a comma/newline-separated list of meta keys into an array.
	 *
	 * @param string $raw Raw text input.
	 * @return array<int, string>
	 */
	public static function parse_key_list( $raw ) {
		if ( ! is_string( $raw ) || '' === trim( $raw ) ) {
			return array();
		}

		$parts = preg_split( '/[\r\n,]+/', $raw );
		$keys  = array();
		if ( is_array( $parts ) ) {
			foreach ( $parts as $part ) {
				$clean = sanitize_key( trim( $part ) );
				if ( '' !== $clean ) {
					$keys[] = $clean;
				}
			}
		}

		return array_values( array_unique( $keys ) );
	}

	/**
	 * Sanitize settings on save.
	 *
	 * @param array $input Raw submitted settings.
	 * @return array
	 */
	public static function sanitize_settings( $input ) {
		if ( ! is_array( $input ) ) {
			return self::get_defaults();
		}

		$clean = array();

		$clean['enable_media'] = ! empty( $input['enable_media'] ) ? 1 : 0;

		$valid_pts = array_keys( self::get_discoverable_post_types() );
		$raw_dis_pt = isset( $input['disabled_post_types'] ) && is_array( $input['disabled_post_types'] ) ? $input['disabled_post_types'] : array();
		$clean['disabled_post_types'] = array_values( array_intersect( array_map( 'sanitize_key', $raw_dis_pt ), $valid_pts ) );

		$valid_txs = array_keys( self::get_discoverable_taxonomies() );
		$raw_dis_tx = isset( $input['disabled_taxonomies'] ) && is_array( $input['disabled_taxonomies'] ) ? $input['disabled_taxonomies'] : array();
		$clean['disabled_taxonomies'] = array_values( array_intersect( array_map( 'sanitize_key', $raw_dis_tx ), $valid_txs ) );

		// Fields allowlists.
		$valid_post_fields = array_keys( self::get_available_post_fields() );
		$raw_post_fields   = isset( $input['post_fields'] ) && is_array( $input['post_fields'] ) ? $input['post_fields'] : array();
		$clean['post_fields'] = array_values( array_intersect( array_map( 'sanitize_text_field', $raw_post_fields ), $valid_post_fields ) );

		$valid_media_fields = array_keys( self::get_available_media_fields() );
		$raw_media_fields   = isset( $input['media_fields'] ) && is_array( $input['media_fields'] ) ? $input['media_fields'] : array();
		$clean['media_fields'] = array_values( array_intersect( array_map( 'sanitize_text_field', $raw_media_fields ), $valid_media_fields ) );

		$valid_tax_fields = array_keys( self::get_available_taxonomy_fields() );
		$raw_tax_fields   = isset( $input['taxonomy_fields'] ) && is_array( $input['taxonomy_fields'] ) ? $input['taxonomy_fields'] : array();
		$clean['taxonomy_fields'] = array_values( array_intersect( array_map( 'sanitize_text_field', $raw_tax_fields ), $valid_tax_fields ) );

		// Meta modes & key lists.
		$valid_modes = array( 'none', 'public', 'all' );
		foreach ( array( 'post', 'media', 'taxonomy' ) as $prefix ) {
			$mode_key = $prefix . '_meta_mode';
			$inc_key  = $prefix . '_meta_include';
			$exc_key  = $prefix . '_meta_exclude';

			$mode_val = isset( $input[ $mode_key ] ) ? sanitize_key( $input[ $mode_key ] ) : 'public';
			$clean[ $mode_key ] = in_array( $mode_val, $valid_modes, true ) ? $mode_val : 'public';

			$clean[ $inc_key ] = isset( $input[ $inc_key ] ) ? sanitize_textarea_field( wp_unslash( $input[ $inc_key ] ) ) : '';
			$clean[ $exc_key ] = isset( $input[ $exc_key ] ) ? sanitize_textarea_field( wp_unslash( $input[ $exc_key ] ) ) : '';
		}

		return $clean;
	}

	/**
	 * Render checkbox group helper for a field set.
	 *
	 * @param string               $option_key Option subkey.
	 * @param array<string,string> $available  Key => Label map.
	 * @param array<int,string>    $selected   Selected keys.
	 */
	private static function render_field_checkboxes( $option_key, $available, $selected ) {
		?>
		<div class="pwl-ce-field-actions">
			<button type="button" class="button button-small pwl-ce-select-all" data-target="<?php echo esc_attr( $option_key ); ?>">
				<?php esc_html_e( 'Select All', 'pwl-content-exporter' ); ?>
			</button>
			<button type="button" class="button button-small pwl-ce-deselect-all" data-target="<?php echo esc_attr( $option_key ); ?>">
				<?php esc_html_e( 'Deselect All', 'pwl-content-exporter' ); ?>
			</button>
		</div>
		<div class="pwl-ce-checkbox-grid" data-group="<?php echo esc_attr( $option_key ); ?>">
			<?php foreach ( $available as $key => $label ) : ?>
				<label class="pwl-ce-checkbox-item">
					<input
						type="checkbox"
						name="<?php echo esc_attr( PWL_CE_OPTION . '[' . $option_key . '][]' ); ?>"
						value="<?php echo esc_attr( $key ); ?>"
						<?php checked( in_array( $key, $selected, true ) ); ?>
					/>
					<span><?php echo esc_html( $label ); ?></span>
				</label>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Render Meta field controls for a given entity group.
	 *
	 * @param string $prefix   Entity prefix ('post', 'media', or 'taxonomy').
	 * @param array  $settings Current settings.
	 */
	private static function render_meta_controls( $prefix, $settings ) {
		$mode_key = $prefix . '_meta_mode';
		$inc_key  = $prefix . '_meta_include';
		$exc_key  = $prefix . '_meta_exclude';
		?>
		<div class="pwl-ce-meta-box">
			<p>
				<label for="pwl-<?php echo esc_attr( $mode_key ); ?>"><strong><?php esc_html_e( 'Custom / Meta Fields:', 'pwl-content-exporter' ); ?></strong></label><br />
				<select id="pwl-<?php echo esc_attr( $mode_key ); ?>" name="<?php echo esc_attr( PWL_CE_OPTION . '[' . $mode_key . ']' ); ?>">
					<option value="none" <?php selected( $settings[ $mode_key ], 'none' ); ?>><?php esc_html_e( 'Exclude all meta fields', 'pwl-content-exporter' ); ?></option>
					<option value="public" <?php selected( $settings[ $mode_key ], 'public' ); ?>><?php esc_html_e( 'Include public meta fields (excludes keys starting with _)', 'pwl-content-exporter' ); ?></option>
					<option value="all" <?php selected( $settings[ $mode_key ], 'all' ); ?>><?php esc_html_e( 'Include all meta fields (including _ private keys)', 'pwl-content-exporter' ); ?></option>
				</select>
			</p>
			<div class="pwl-ce-meta-lists">
				<div>
					<label for="pwl-<?php echo esc_attr( $inc_key ); ?>">
						<strong><?php esc_html_e( 'Force Include Meta Keys (optional)', 'pwl-content-exporter' ); ?></strong>
					</label>
					<textarea
						id="pwl-<?php echo esc_attr( $inc_key ); ?>"
						name="<?php echo esc_attr( PWL_CE_OPTION . '[' . $inc_key . ']' ); ?>"
						rows="3"
						class="large-text code"
						placeholder="<?php esc_attr_e( 'e.g. _thumbnail_id, custom_field_key (comma or newline separated)', 'pwl-content-exporter' ); ?>"
					><?php echo esc_textarea( $settings[ $inc_key ] ); ?></textarea>
					<p class="description"><?php esc_html_e( 'If set, only these meta keys are exported; otherwise the mode selected above applies.', 'pwl-content-exporter' ); ?></p>
				</div>
				<div>
					<label for="pwl-<?php echo esc_attr( $exc_key ); ?>">
						<strong><?php esc_html_e( 'Exclude Meta Keys (optional)', 'pwl-content-exporter' ); ?></strong>
					</label>
					<textarea
						id="pwl-<?php echo esc_attr( $exc_key ); ?>"
						name="<?php echo esc_attr( PWL_CE_OPTION . '[' . $exc_key . ']' ); ?>"
						rows="3"
						class="large-text code"
						placeholder="<?php esc_attr_e( 'e.g. _edit_lock, _edit_last, rank_math_internal_links_processed', 'pwl-content-exporter' ); ?>"
					><?php echo esc_textarea( $settings[ $exc_key ] ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Meta keys listed here will always be excluded from exports.', 'pwl-content-exporter' ); ?></p>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the Tools -> PWL Content Exporter settings page.
	 */
	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings   = self::get_settings();
		$post_types = self::get_discoverable_post_types();
		$taxonomies = self::get_discoverable_taxonomies();
		?>
		<div class="wrap pwl-ce-settings-wrap">
			<h1><?php esc_html_e( 'PWL Content Exporter — Global Export Settings', 'pwl-content-exporter' ); ?></h1>
			<p class="description">
				<?php esc_html_e( 'Configure which fields are included or excluded when exporting Posts, Custom Post Types, Taxonomies, and Media Library items.', 'pwl-content-exporter' ); ?>
			</p>

			<form method="post" action="options.php">
				<?php settings_fields( 'pwl_ce_group' ); ?>

				<div class="pwl-ce-card">
					<h2><?php esc_html_e( 'General & Scope Settings', 'pwl-content-exporter' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Media Library Export Button', 'pwl-content-exporter' ); ?></th>
							<td>
								<label>
									<input
										type="checkbox"
										name="<?php echo esc_attr( PWL_CE_OPTION . '[enable_media]' ); ?>"
										value="1"
										<?php checked( ! empty( $settings['enable_media'] ) ); ?>
									/>
									<?php esc_html_e( 'Show Export button on Media Library (upload.php)', 'pwl-content-exporter' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Exclude Post Types from Export Button', 'pwl-content-exporter' ); ?></th>
							<td>
								<div class="pwl-ce-checkbox-grid">
									<?php foreach ( $post_types as $pt_slug => $pt_obj ) : ?>
										<label class="pwl-ce-checkbox-item">
											<input
												type="checkbox"
												name="<?php echo esc_attr( PWL_CE_OPTION . '[disabled_post_types][]' ); ?>"
												value="<?php echo esc_attr( $pt_slug ); ?>"
												<?php checked( in_array( $pt_slug, $settings['disabled_post_types'], true ) ); ?>
											/>
											<span><?php echo esc_html( $pt_obj->labels->name . ' (' . $pt_slug . ')' ); ?></span>
										</label>
									<?php endforeach; ?>
								</div>
								<p class="description"><?php esc_html_e( 'All Post Types & CPTs have Export enabled by default. Check any you want to exclude.', 'pwl-content-exporter' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Exclude Taxonomies from Export Button', 'pwl-content-exporter' ); ?></th>
							<td>
								<div class="pwl-ce-checkbox-grid">
									<?php foreach ( $taxonomies as $tx_slug => $tx_obj ) : ?>
										<label class="pwl-ce-checkbox-item">
											<input
												type="checkbox"
												name="<?php echo esc_attr( PWL_CE_OPTION . '[disabled_taxonomies][]' ); ?>"
												value="<?php echo esc_attr( $tx_slug ); ?>"
												<?php checked( in_array( $tx_slug, $settings['disabled_taxonomies'], true ) ); ?>
											/>
											<span><?php echo esc_html( $tx_obj->labels->name . ' (' . $tx_slug . ')' ); ?></span>
										</label>
									<?php endforeach; ?>
								</div>
								<p class="description"><?php esc_html_e( 'All Taxonomies have Export enabled by default. Check any you want to exclude.', 'pwl-content-exporter' ); ?></p>
							</td>
						</tr>
					</table>
				</div>

				<div class="pwl-ce-card">
					<h2><?php esc_html_e( 'Posts & Custom Post Types — Included Fields', 'pwl-content-exporter' ); ?></h2>
					<?php self::render_field_checkboxes( 'post_fields', self::get_available_post_fields(), $settings['post_fields'] ); ?>
					<?php self::render_meta_controls( 'post', $settings ); ?>
				</div>

				<div class="pwl-ce-card">
					<h2><?php esc_html_e( 'Media Library (Attachments) — Included Fields', 'pwl-content-exporter' ); ?></h2>
					<?php self::render_field_checkboxes( 'media_fields', self::get_available_media_fields(), $settings['media_fields'] ); ?>
					<?php self::render_meta_controls( 'media', $settings ); ?>
				</div>

				<div class="pwl-ce-card">
					<h2><?php esc_html_e( 'Taxonomies — Included Fields', 'pwl-content-exporter' ); ?></h2>
					<?php self::render_field_checkboxes( 'taxonomy_fields', self::get_available_taxonomy_fields(), $settings['taxonomy_fields'] ); ?>
					<?php self::render_meta_controls( 'taxonomy', $settings ); ?>
				</div>

				<?php submit_button( __( 'Save Export Settings', 'pwl-content-exporter' ) ); ?>
			</form>

			<div class="pwl-ce-card">
				<h2><?php esc_html_e( 'Quick Export', 'pwl-content-exporter' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Export any Post Type, Media Library, or Taxonomy directly using your saved field settings above:', 'pwl-content-exporter' ); ?></p>
				<div class="pwl-ce-quick-links">
					<?php
					foreach ( $post_types as $pt_slug => $pt_obj ) :
						if ( in_array( $pt_slug, $settings['disabled_post_types'], true ) ) {
							continue;
						}
						$url = PWL_CE_Buttons::get_export_url( 'post_type', $pt_slug );
						?>
						<a href="<?php echo esc_url( $url ); ?>" class="button button-secondary">
							<?php
							echo esc_html(
								sprintf(
									/* translators: %s: Post type plural label. */
									__( 'Export %s', 'pwl-content-exporter' ),
									$pt_obj->labels->name
								)
							);
							?>
						</a>
					<?php endforeach; ?>

					<?php if ( ! empty( $settings['enable_media'] ) ) : ?>
						<a href="<?php echo esc_url( PWL_CE_Buttons::get_export_url( 'media', 'attachment' ) ); ?>" class="button button-secondary">
							<?php esc_html_e( 'Export Media Library', 'pwl-content-exporter' ); ?>
						</a>
					<?php endif; ?>

					<?php
					foreach ( $taxonomies as $tx_slug => $tx_obj ) :
						if ( in_array( $tx_slug, $settings['disabled_taxonomies'], true ) ) {
							continue;
						}
						$url = PWL_CE_Buttons::get_export_url( 'taxonomy', $tx_slug );
						?>
						<a href="<?php echo esc_url( $url ); ?>" class="button button-secondary">
							<?php
							echo esc_html(
								sprintf(
									/* translators: %s: Taxonomy plural label. */
									__( 'Export %s (Taxonomy)', 'pwl-content-exporter' ),
									$tx_obj->labels->name
								)
							);
							?>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<?php
	}
}

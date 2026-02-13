<?php
/**
 * Admin settings page.
 *
 * @package SimpleDuplicatePostPage
 */

namespace SimpleDuplicatePostPage;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Admin_Settings
 */
class Admin_Settings {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
	}

	/**
	 * Enqueue scripts and styles.
	 *
	 * @return void
	 */
	public function enqueue_scripts() {
		$screen = get_current_screen();
		if ( ! $screen || 'toplevel_page_simple-duplicate-settings' !== $screen->id ) {
			return;
		}

		// Select2 CSS.
		wp_enqueue_style( 'select2', SDPP_ASSETS_URL . '/css/select2.min.css', array(), '4.1.0-rc.0' );
		wp_enqueue_script( 'select2', SDPP_ASSETS_URL . '/js/select2.min.js', array( 'jquery' ), '4.1.0-rc.0', true );

		// Initialize Select2.
		wp_add_inline_script(
			'select2',
			'jQuery(document).ready(function($) {
				$(".sdpp-select2").select2({
					width: "60%"
				});
			});'
		);
	}

	/**
	 * Add top-level admin menu.
	 *
	 * @return void
	 */
	public function add_menu() {
		add_menu_page(
			__( 'Simple Duplicate', 'simple-duplicate-post-page' ),
			__( 'Simple Duplicate', 'simple-duplicate-post-page' ),
			'manage_options',
			'simple-duplicate-settings',
			array( $this, 'render_page' ),
			'dashicons-admin-page'
		);
	}

	/**
	 * Register settings.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'sdpp_settings_group',
			Plugin::OPTION_NAME,
			array( $this, 'sanitize_settings' )
		);

		add_settings_section(
			'sdpp_general',
			__( 'General', 'simple-duplicate-post-page' ),
			'__return_false',
			'simple-duplicate-settings'
		);

		add_settings_field(
			'sdpp_status',
			__( 'Default clone status', 'simple-duplicate-post-page' ),
			array( $this, 'field_status' ),
			'simple-duplicate-settings',
			'sdpp_general'
		);

		add_settings_field(
			'sdpp_title_prefix',
			__( 'Title prefix', 'simple-duplicate-post-page' ),
			array( $this, 'field_title_prefix' ),
			'simple-duplicate-settings',
			'sdpp_general'
		);

		add_settings_field(
			'sdpp_title_suffix',
			__( 'Title suffix', 'simple-duplicate-post-page' ),
			array( $this, 'field_title_suffix' ),
			'simple-duplicate-settings',
			'sdpp_general'
		);

		add_settings_field(
			'sdpp_redirect',
			__( 'Redirect after clone', 'simple-duplicate-post-page' ),
			array( $this, 'field_redirect' ),
			'simple-duplicate-settings',
			'sdpp_general'
		);

		add_settings_section(
			'sdpp_access',
			__( 'Access Control', 'simple-duplicate-post-page' ),
			'__return_false',
			'simple-duplicate-settings'
		);

		add_settings_field(
			'sdpp_roles',
			__( 'Allowed user roles', 'simple-duplicate-post-page' ),
			array( $this, 'field_roles' ),
			'simple-duplicate-settings',
			'sdpp_access'
		);

		add_settings_field(
			'sdpp_post_types',
			__( 'Post types', 'simple-duplicate-post-page' ),
			array( $this, 'field_post_types' ),
			'simple-duplicate-settings',
			'sdpp_access'
		);
	}

	/**
	 * Sanitize settings.
	 *
	 * @param array $input Raw input.
	 *
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		$output = array();

		$output['status']       = isset( $input['status'] ) ? sanitize_text_field( $input['status'] ) : 'draft';
		$output['title_prefix'] = isset( $input['title_prefix'] ) ? sanitize_text_field( $input['title_prefix'] ) : '';
		$output['title_suffix'] = isset( $input['title_suffix'] ) ? sanitize_text_field( $input['title_suffix'] ) : '';
		$output['redirect']     = ! empty( $input['redirect'] ) ? 1 : 0;

		$output['roles'] = array();
		if ( ! empty( $input['roles'] ) && is_array( $input['roles'] ) ) {
			foreach ( $input['roles'] as $role ) {
				$output['roles'][] = sanitize_text_field( $role );
			}
		}

		$output['post_types'] = array();
		if ( ! empty( $input['post_types'] ) && is_array( $input['post_types'] ) ) {
			foreach ( $input['post_types'] as $post_type ) {
				$output['post_types'][] = sanitize_text_field( $post_type );
			}
		}

		return $output;
	}

	/**
	 * Get settings.
	 *
	 * @return array
	 */
	protected function get_settings() {
		$defaults = array(
			'status'       => 'draft',
			'title_prefix' => 'Copy of ',
			'title_suffix' => ' - Draft',
			'redirect'     => 1,
			'roles'        => array(),
			'post_types'   => array( 'post', 'page' ),
		);

		return wp_parse_args( get_option( Plugin::OPTION_NAME, array() ), $defaults );
	}

	/**
	 * Render settings page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Simple Duplicate Post & Page', 'simple-duplicate-post-page' ); ?></h1>
			<form method="post" action="options.php">
				<?php
				settings_fields( 'sdpp_settings_group' );
				do_settings_sections( 'simple-duplicate-settings' );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Field: status.
	 *
	 * @return void
	 */
	public function field_status() {
		$settings = $this->get_settings();
		$status   = isset( $settings['status'] ) ? $settings['status'] : 'draft';

		$options = array(
			'same'     => __( 'Same as original', 'simple-duplicate-post-page' ),
			'draft'    => __( 'Draft', 'simple-duplicate-post-page' ),
			'pending'  => __( 'Pending', 'simple-duplicate-post-page' ),
			'publish'  => __( 'Published', 'simple-duplicate-post-page' ),
			'private'  => __( 'Private', 'simple-duplicate-post-page' ),
		);
		?>
		<select name="<?php echo esc_attr( Plugin::OPTION_NAME ); ?>[status]">
			<?php foreach ( $options as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $status, $value ); ?>>
					<?php echo esc_html( $label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * Field: title prefix.
	 *
	 * @return void
	 */
	public function field_title_prefix() {
		$settings     = $this->get_settings();
		$title_prefix = isset( $settings['title_prefix'] ) ? $settings['title_prefix'] : 'Copy of ';
		?>
		<input type="text"
			name="<?php echo esc_attr( Plugin::OPTION_NAME ); ?>[title_prefix]"
			value="<?php echo esc_attr( $title_prefix ); ?>"
			class="regular-text"
		/>
		<p class="description">
			<?php esc_html_e( 'Text added before the cloned title to help you quickly see it is a duplicate, e.g. "Copy of".', 'simple-duplicate-post-page' ); ?>
		</p>
		<?php
	}

	/**
	 * Field: title suffix.
	 *
	 * @return void
	 */
	public function field_title_suffix() {
		$settings     = $this->get_settings();
		$title_suffix = isset( $settings['title_suffix'] ) ? $settings['title_suffix'] : '- Draft';
		?>
		<input type="text"
			name="<?php echo esc_attr( Plugin::OPTION_NAME ); ?>[title_suffix]"
			value="<?php echo esc_attr( $title_suffix ); ?>"
			class="regular-text"
		/>
		<p class="description">
			<?php esc_html_e( 'Text added after the cloned title to help you quickly see it is a duplicate, e.g. "- Draft".', 'simple-duplicate-post-page' ); ?>
		</p>
		<?php
	}

	/**
	 * Field: redirect after clone.
	 *
	 * @return void
	 */
	public function field_redirect() {
		$settings = $this->get_settings();
		$redirect = ! empty( $settings['redirect'] );
		?>
		<label>
			<input type="checkbox"
				name="<?php echo esc_attr( Plugin::OPTION_NAME ); ?>[redirect]"
				value="1" <?php checked( $redirect, true ); ?>
			/>
			<?php esc_html_e( 'Redirect to edit screen of new clone after duplication.', 'simple-duplicate-post-page' ); ?>
		</label>
		<?php
	}

	/**
	 * Field: allowed user roles.
	 *
	 * @return void
	 */
	public function field_roles() {
		$settings = $this->get_settings();
		$roles    = isset( $settings['roles'] ) ? (array) $settings['roles'] : array();

		global $wp_roles;
		if ( ! isset( $wp_roles ) ) {
			$wp_roles = wp_roles();
		}

		?>
		<select name="<?php echo esc_attr( Plugin::OPTION_NAME ); ?>[roles][]" multiple size="5" style="width: 100%; max-width: 400px;" class="sdpp-select2">
			<?php foreach ( $wp_roles->roles as $role_key => $role_data ) : ?>
				<option value="<?php echo esc_attr( $role_key ); ?>" <?php selected( in_array( $role_key, $roles, true ), true ); ?>>
					<?php echo esc_html( $role_data['name'] ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<p class="description">
			<?php esc_html_e( 'If empty, all users with edit capabilities can duplicate.', 'simple-duplicate-post-page' ); ?>
		</p>
		<?php
	}

	/**
	 * Field: post types.
	 *
	 * @return void
	 */
	public function field_post_types() {
		$settings   = $this->get_settings();
		$post_types = isset( $settings['post_types'] ) ? (array) $settings['post_types'] : array( 'post', 'page' );

		$public_types = get_post_types(
			array(
				'public' => true,
			),
			'objects'
		);

		?>
		<select name="<?php echo esc_attr( Plugin::OPTION_NAME ); ?>[post_types][]" multiple size="5" style="width: 100%; max-width: 400px;" class="sdpp-select2">
			<?php foreach ( $public_types as $type => $obj ) : ?>
				<option value="<?php echo esc_attr( $type ); ?>" <?php selected( in_array( $type, $post_types, true ), true ); ?>>
					<?php echo esc_html( $obj->labels->name ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<p class="description">
			<?php esc_html_e( 'Select which post types should show the Duplicate action.', 'simple-duplicate-post-page' ); ?>
		</p>
		<?php
	}
}

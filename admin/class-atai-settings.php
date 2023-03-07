<?php
/**
 * The options handling functionality of the plugin.
 *
 * @link       https://alttext.ai
 * @since      1.0.0
 *
 * @package    ATAI
 * @subpackage ATAI/admin
 */

/**
 * Options page functionality of the plugin.
 *
 * Renders the Options page, sanitizes, stores and fetches the options.
 *
 * @package    ATAI
 * @subpackage ATAI/admin
 * @author     AltText.ai <info@alttext.ai>
 */
class ATAI_Settings {
  /**
	 * The account information returned by the API.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      array/boolean    $account    The account information.
	 */
	private $account;

  /**
   * Load account information from API.
   *
   * @since 1.0.0
   * @access private
   */
  private function load_account() {
    $api_key = ATAI_Utility::get_api_key();
    $this->account = array(
      'plan'          => '',
      'expires_at'    => '',
      'usage'         => '',
      'quota'         => '',
      'available'     => '',
    );

    if ( empty( $api_key ) ) {
      return;
    }

    $api = new ATAI_API( $api_key );
    $this->account = $api->get_account();
  }

  /**
   * Register the settings pages for the plugin.
   *
   * @since    1.0.0
	 * @access   public
   */
	public function register_settings_pages() {
    // Main page
		add_menu_page(
			__( 'AltText.ai WordPress Settings', 'alttext-ai' ),
			__( 'AltText.ai', 'alttext-ai' ),
			'manage_options',
      'atai',
			array( $this, 'render_settings_page' ),
      'dashicons-format-image',
		);

    add_submenu_page(
      'atai',
      __( 'AltText.ai WordPress Settings', 'alttext-ai' ),
      __( 'Settings', 'alttext-ai' ),
      'manage_options',
      'atai',
    );

    // Bulk Generate Page
    if ( ATAI_Utility::get_api_key() ) {
      add_submenu_page(
        'atai',
        __( 'Bulk Generate', 'alttext-ai' ),
        __( 'Bulk Generate', 'alttext-ai' ),
        'manage_options',
        'atai-bulk-generate',
        array( $this, 'render_bulk_generate_page' ),
      );
    }
	}

  /**
   * Render the settings page.
   *
   * @since    1.0.0
	 * @access   public
   */
  public function render_settings_page() {
    $this->load_account();
    require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/partials/settings.php';
  }

  /**
   * Render the bulk generate page.
   *
   * @since    1.0.0
	 * @access   public
   */
  public function render_bulk_generate_page() {
    $this->load_account();
    require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/partials/bulk-generate.php';
  }

  /**
   * Register setting group.
   *
   * @since    1.0.0
	 * @access   public
   */
  public function register_settings() {
    register_setting(
			'atai-settings',
			'atai_api_key'
		);

    register_setting(
			'atai-settings',
			'atai_error_logs'
		);
  }

  /**
   * Add or delete API key.
   *
   * @since 1.0.0
   * @access public
   */
  public function save_api_key( $api_key, $old_api_key ) {
    $delete = is_null( $api_key );

    if ( $delete ) {
      delete_option( 'atai_api_key' );
    }

    if ( empty( $api_key ) ) {
      return $api_key;
    }

    $api = new ATAI_API( $api_key );

    if ( ! $api->get_account() ) {
      add_settings_error( 'invalid-api-key', '', esc_html__( 'Your API key is not valid.', 'alttext-ai' ) );
      return false;
    }

    // Register webhook
    if ( get_option( 'atai_public', 'yes' ) === 'yes' ) {
      $api->send_webhook_url();
    }

    // Add custom success message
    $message = __( 'API Key saved. Pro tip: Add alt text to all your existing images with our <a href="%s">Bulk Generate</a> feature!', 'alttext-ai' );
    $message = sprintf( $message, admin_url( 'admin.php?page=atai-bulk-generate' ) );
    add_settings_error( 'atai_api_key_updated', '', $message, 'updated' );

    return $api_key;
  }

  /**
   * Clear error logs on load
   *
   * @since 1.0.0
   * @access public
   */
  public function clear_error_logs() {
    if ( ! isset( $_GET['atai_action'] ) || ( $_GET['atai_action'] !== 'clear-error-logs' ) ) {
      return;
    }

    delete_option( 'atai_error_logs' );
    wp_safe_redirect( add_query_arg( 'atai_action', false ) );
  }

  /**
   * Update enable option
   *
   * @since 1.0.0
   * @access public
   */
  public function update_enable_option() {
    check_ajax_referer( 'atai_enabled', 'security' );
    $state = sanitize_key( $_REQUEST['state'] ) ?? 'yes';

    if ( ! in_array( $state, ['yes', 'no'] ) ) {
      wp_send_json( array(
        'status'    => 'error',
        'message'   => __( 'Invalid state provided.', 'alttext-ai' ),
      ) );
    }

    update_option( 'atai_enabled',  $state );

    wp_send_json( array(
      'status'    => 'success',
      'message'   => __( 'Successfully updated.', 'alttext-ai' ),
    ) );
  }

  /**
   * Update toggle-based option
   *
   * @since 1.0.6
   * @access public
   */
  public function update_toggle_option() {
    check_ajax_referer( 'atai_update_toggle', 'security' );

    $option = sanitize_key( $_REQUEST['option'] );
    $state = sanitize_key( $_REQUEST['state'] ) ?? 'yes';

    update_option( 'atai_' . $option,  $state );

    if ( $option === 'public' ) {
      // Register or delete webhook, based on the state
      $api = new ATAI_API( ATAI_Utility::get_api_key() );
      $api->send_webhook_url( $state === 'yes' ? 'register' : 'delete' );
    }

    wp_send_json( array(
      'status'    => 'success',
      'message'   => __( 'Successfully updated.', 'alttext-ai' ),
    ) );
  }
}

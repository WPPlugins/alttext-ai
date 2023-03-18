<?php
/**
 * The plugin bootstrap file
 *
 * This file is read by WordPress to generate the plugin information in the plugin
 * admin area. This file also includes all of the dependencies used by the plugin,
 * registers the activation and deactivation functions, and defines a function
 * that starts the plugin.
 *
 * @link              https://alttext.ai
 * @since             1.0.0
 * @package           Atai
 *
 * @wordpress-plugin
 * Plugin Name:       AltText.ai
 * Plugin URI:        https://alttext.ai/product
 * Description:       Automatically generate image alt text with AltText.ai.
 * Version:           1.0.17
 * Author:            AltText.ai
 * Author URI:        https://alttext.ai
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       alttext-ai
 * Domain Path:       /languages
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Currently plugin version.
 * Start at version 1.0.0 and use SemVer - https://semver.org
 * Rename this for your plugin and update it as you release new versions.
 */
define( 'ATAI_VERSION', '1.0.17' );

/**
 * The code that runs during plugin activation.
 * This action is documented in includes/class-atai-activator.php
 */
function activate_atai() {
	require_once plugin_dir_path( __FILE__ ) . 'includes/class-atai-activator.php';
	ATAI_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 * This action is documented in includes/class-atai-deactivator.php
 */
function deactivate_atai() {
	require_once plugin_dir_path( __FILE__ ) . 'includes/class-atai-deactivator.php';
	ATAI_Deactivator::deactivate();
}

// register_activation_hook( __FILE__, 'activate_atai' );
// register_deactivation_hook( __FILE__, 'deactivate_atai' );

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
require plugin_dir_path( __FILE__ ) . 'includes/class-atai.php';

/**
 * Begins execution of the plugin.
 *
 * Since everything within the plugin is registered via hooks,
 * then kicking off the plugin from this point in the file does
 * not affect the page life cycle.
 *
 * @since    1.0.0
 */
function run_atai() {
	$plugin = new ATAI();
	$plugin->run();
}

run_atai();

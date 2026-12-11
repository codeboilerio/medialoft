<?php
/**
 * Plugin Name:       Medialoft – Media Library Folders
 * Plugin URI:        https://codeboiler.io/wordpress/medialoft/
 * Description:       Folders for the media library: a folder tree in the Media Library and the block editor's media window, nested folders, drag and drop, bulk move and counts. Files never move on disk and URLs never change.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Codeboiler
 * Author URI:        https://codeboiler.io
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       medialoft
 *
 * @package Medialoft
 */

defined( 'ABSPATH' ) || exit;

define( 'MEDIALOFT_VERSION', '0.1.0' );
define( 'MEDIALOFT_FILE', __FILE__ );
define( 'MEDIALOFT_DIR', plugin_dir_path( __FILE__ ) );
define( 'MEDIALOFT_URL', plugin_dir_url( __FILE__ ) );

require_once MEDIALOFT_DIR . 'includes/class-folders.php';
require_once MEDIALOFT_DIR . 'includes/class-rest.php';
require_once MEDIALOFT_DIR . 'includes/class-media.php';
require_once MEDIALOFT_DIR . 'includes/class-admin.php';
require_once MEDIALOFT_DIR . 'includes/class-settings.php';

add_action( 'init', array( '\Medialoft\Folders', 'register' ), 5 );
add_action( 'rest_api_init', array( '\Medialoft\Rest', 'routes' ) );
add_action(
	'plugins_loaded',
	static function () {
		\Medialoft\Media::init();
		\Medialoft\Admin::init();
		\Medialoft\Settings::init();
	}
);

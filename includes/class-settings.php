<?php
/**
 * Settings → Medialoft, on the Codeboiler UI kit (scoped to this screen only).
 *
 * @package Medialoft
 */

namespace Medialoft;

defined( 'ABSPATH' ) || exit;

/**
 * Settings.
 */
class Settings {

	const OPTION = 'medialoft_settings';
	const PAGE   = 'medialoft';

	/**
	 * Screen hook suffix.
	 *
	 * @var string
	 */
	private static $hook = '';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( MEDIALOFT_FILE ), array( __CLASS__, 'links' ) );
	}

	/**
	 * Defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'modal'          => 1,
			'upload_current' => 1,
			'delete_data'    => 0,
		);
	}

	/**
	 * One setting.
	 *
	 * @param string $key Key.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() );
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Register the option.
	 */
	public static function register() {
		register_setting(
			'medialoft',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Sanitize.
	 *
	 * @param mixed $in Input.
	 * @return array
	 */
	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$out = array();
		foreach ( array_keys( self::defaults() ) as $k ) {
			$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}
		return $out;
	}

	/**
	 * Menu item under Settings.
	 */
	public static function menu() {
		self::$hook = (string) add_options_page( __( 'Medialoft', 'medialoft' ), __( 'Medialoft', 'medialoft' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
	}

	/**
	 * Kit on this screen only.
	 *
	 * @param string $hook Hook.
	 */
	public static function assets( $hook ) {
		if ( '' === self::$hook || $hook !== self::$hook ) {
			return;
		}
		wp_enqueue_style( 'codeboiler-ui', MEDIALOFT_URL . 'assets/codeboiler-ui/codeboiler-ui.css', array(), MEDIALOFT_VERSION );
		wp_enqueue_style( 'medialoft-settings', MEDIALOFT_URL . 'assets/admin/settings.css', array( 'codeboiler-ui' ), MEDIALOFT_VERSION );
	}

	/**
	 * Plugins screen links.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Settings', 'medialoft' ) . '</a>' );
		if ( ! defined( 'MEDIALOFT_PRO_VERSION' ) ) {
			$links[] = '<a href="https://codeboiler.io/wordpress/medialoft/" target="_blank" rel="noopener">' . esc_html__( 'Medialoft Pro', 'medialoft' ) . '</a>';
		}
		return $links;
	}

	/**
	 * A switch row.
	 *
	 * @param string $key   Key.
	 * @param string $title Title.
	 * @param string $hint  Hint.
	 */
	private static function toggle( $key, $title, $hint ) {
		printf(
			'<label class="cb-switch"><input type="hidden" name="%1$s[%2$s]" value="0"><input type="checkbox" role="switch" name="%1$s[%2$s]" value="1"%3$s><span>%4$s<small>%5$s</small></span></label>',
			esc_attr( self::OPTION ),
			esc_attr( $key ),
			checked( (bool) self::get( $key ), true, false ),
			esc_html( $title ),
			esc_html( $hint )
		);
	}

	/**
	 * The screen.
	 */
	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$totals  = Folders::totals( 'attachment' );
		$folders = count( Folders::all( 'attachment' ) );

		echo '<div class="wrap medialoft-settings"><h1 class="screen-reader-text">' . esc_html__( 'Medialoft', 'medialoft' ) . '</h1>';
		settings_errors();
		echo '<div class="cb" data-theme="light"><div class="cb-content cb-content--narrow">';

		echo '<header class="medialoft-settings__head"><h2 class="cb-h2">' . esc_html__( 'Medialoft', 'medialoft' ) . '</h2>';
		echo '<p class="cb-muted">' . esc_html__( 'Folders for your media library. Folders are labels: files never move on disk and their addresses never change.', 'medialoft' ) . '</p></header>';

		echo '<div class="medialoft-stats">';
		$stats = array(
			array( $folders, __( 'Folders', 'medialoft' ) ),
			array( $totals['all'], __( 'Files', 'medialoft' ) ),
			array( $totals['none'], __( 'Not in a folder', 'medialoft' ) ),
		);
		foreach ( $stats as $s ) {
			echo '<div class="cb-card cb-card--flat"><p class="cb-num medialoft-stats__n">' . esc_html( number_format_i18n( $s[0] ) ) . '</p><p class="cb-sm cb-muted">' . esc_html( $s[1] ) . '</p></div>';
		}
		echo '</div>';
		echo '<p><a class="cb-btn cb-btn--secondary" href="' . esc_url( admin_url( 'upload.php' ) ) . '">' . esc_html__( 'Open the Media Library', 'medialoft' ) . '</a></p>';

		echo '<form method="post" action="options.php" class="cb-form">';
		settings_fields( 'medialoft' );

		echo '<div class="cb-form-sec"><div class="cb-form-sec__head"><h3 class="cb-h3">' . esc_html__( 'Folder tree', 'medialoft' ) . '</h3><p>' . esc_html__( 'Where folders show and what new uploads do.', 'medialoft' ) . '</p></div><div class="cb-form-sec__body">';
		self::toggle( 'modal', __( 'Show folders in the media window', 'medialoft' ), __( 'The window that opens from the block editor, the classic editor and "Set featured image".', 'medialoft' ) );
		self::toggle( 'upload_current', __( 'Upload into the open folder', 'medialoft' ), __( 'Files you upload while a folder is open go into that folder.', 'medialoft' ) );
		echo '</div></div>';

		echo '<div class="cb-form-sec cb-form-sec--danger"><div class="cb-form-sec__head"><h3 class="cb-h3">' . esc_html__( 'When you delete the plugin', 'medialoft' ) . '</h3><p>' . esc_html__( 'Your files are never touched either way.', 'medialoft' ) . '</p></div><div class="cb-form-sec__body">';
		self::toggle( 'delete_data', __( 'Delete folders and settings', 'medialoft' ), __( 'Off: folders stay, so they come back if you install Medialoft again.', 'medialoft' ) );
		echo '</div></div>';

		echo '<div class="medialoft-settings__save"><button type="submit" class="cb-btn">' . esc_html__( 'Save changes', 'medialoft' ) . '</button></div>';
		echo '</form>';

		if ( ! defined( 'MEDIALOFT_PRO_VERSION' ) ) {
			echo '<aside class="cb-card cb-card--sunken medialoft-pro"><h3 class="cb-h3">' . esc_html__( 'Medialoft Pro', 'medialoft' ) . '</h3>';
			echo '<p class="cb-sm cb-muted">' . esc_html__( 'Folders for posts, pages, products and other content types, folders per user, folder colours, sorting and search, import from other folder plugins, and download a folder as a zip.', 'medialoft' ) . '</p>';
			echo '<p><a class="cb-btn cb-btn--ghost cb-btn--sm" href="https://codeboiler.io/wordpress/medialoft/" target="_blank" rel="noopener">' . esc_html__( 'See Medialoft Pro', 'medialoft' ) . '</a></p></aside>';
		}
		echo '<p class="cb-sm cb-muted">' . esc_html__( 'Help:', 'medialoft' ) . ' <a href="mailto:support@codeboiler.io">support@codeboiler.io</a></p>';
		echo '</div></div></div>';
	}
}

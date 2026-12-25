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
		// A stored empty string would cast to array( '' ); only a real array counts.
		$raw = get_option( self::OPTION, array() );
		$all = wp_parse_args( is_array( $raw ) ? $raw : array(), self::defaults() );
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
	 * Page header, as on every Codeboiler screen. Medialoft Pro uses it too.
	 *
	 * @param string $eyebrow Product name.
	 * @param string $title   Title.
	 * @param string $desc    One line.
	 * @param string $action  Main action (HTML), optional.
	 */
	public static function header( $eyebrow, $title, $desc, $action = '' ) {
		echo '<header class="cb-pagehead medialoft-head"><div><span class="cb-eyebrow">' . esc_html( $eyebrow ) . '</span><h1 class="cb-h1">' . esc_html( $title ) . '</h1><p>' . esc_html( $desc ) . '</p></div>';
		if ( '' !== $action ) {
			echo '<div class="cb-row">' . wp_kses_post( $action ) . '</div>';
		}
		echo '</header>';
	}

	/**
	 * Support line at the foot of our screens.
	 */
	public static function support() {
		echo '<p class="cb-muted medialoft-support">' . esc_html__( 'Questions or a problem?', 'medialoft' ) . ' <a href="mailto:support@codeboiler.io">' . esc_html__( 'Email Codeboiler support', 'medialoft' ) . '</a></p>';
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

		// WordPress moves admin notices to just after .wp-header-end, above our .cb box.
		echo '<div class="wrap medialoft-settings"><hr class="wp-header-end">';
		echo '<div class="cb" data-theme="light"><div class="cb-stack medialoft-page">';

		self::header(
			__( 'Medialoft', 'medialoft' ),
			__( 'Settings', 'medialoft' ),
			__( 'Folders for your media library. Folders are labels: files never move on disk and their addresses never change.', 'medialoft' ),
			'<a class="cb-btn cb-btn--secondary" href="' . esc_url( admin_url( 'upload.php' ) ) . '">' . esc_html__( 'Open the Media Library', 'medialoft' ) . '</a>'
		);

		echo '<div class="cb-stats">';
		$stats = array(
			array( __( 'Folders', 'medialoft' ), $folders ),
			array( __( 'Files', 'medialoft' ), $totals['all'] ),
			array( __( 'Not in a folder', 'medialoft' ), $totals['none'] ),
		);
		foreach ( $stats as $st ) {
			echo '<div class="cb-stat"><span class="cb-stat__label">' . esc_html( $st[0] ) . '</span><span class="cb-stat__value cb-num">' . esc_html( number_format_i18n( (int) $st[1] ) ) . '</span></div>';
		}
		echo '</div>';

		echo '<form method="post" action="options.php" class="cb-form cb-stack">';
		settings_fields( 'medialoft' );

		echo '<section class="cb-form-sec" aria-labelledby="medialoft-tree-h"><div class="cb-form-sec__head"><h2 class="cb-h3" id="medialoft-tree-h">' . esc_html__( 'Folder tree', 'medialoft' ) . '</h2><p>' . esc_html__( 'Where folders show and what new uploads do.', 'medialoft' ) . '</p></div><div class="cb-form-sec__body cb-stack">';
		self::toggle( 'modal', __( 'Show folders in the media window', 'medialoft' ), __( 'The window that opens from the block editor, the classic editor and "Set featured image".', 'medialoft' ) );
		self::toggle( 'upload_current', __( 'Upload into the open folder', 'medialoft' ), __( 'Files you upload while a folder is open go into that folder.', 'medialoft' ) );
		echo '</div></section>';

		echo '<section class="cb-form-sec cb-form-sec--danger" aria-labelledby="medialoft-delete-h"><div class="cb-form-sec__head"><h2 class="cb-h3" id="medialoft-delete-h">' . esc_html__( 'When you delete the plugin', 'medialoft' ) . '</h2><p>' . esc_html__( 'Your files are never touched either way.', 'medialoft' ) . '</p></div><div class="cb-form-sec__body cb-stack">';
		self::toggle( 'delete_data', __( 'Delete folders and settings', 'medialoft' ), __( 'Off: folders stay, so they come back if you install Medialoft again.', 'medialoft' ) );
		echo '</div></section>';

		echo '<div class="cb-row medialoft-save"><button type="submit" class="cb-btn">' . esc_html__( 'Save changes', 'medialoft' ) . '</button></div>';
		echo '</form>';

		if ( ! defined( 'MEDIALOFT_PRO_VERSION' ) ) {
			echo '<aside class="cb-card cb-card--sunken medialoft-pro" aria-labelledby="medialoft-pro-h"><h2 class="cb-h3" id="medialoft-pro-h">' . esc_html__( 'Medialoft Pro', 'medialoft' ) . '</h2>';
			echo '<p class="cb-sm cb-muted">' . esc_html__( 'A separate add-on is planned, with folders for posts, pages, products and other content types, folders per user, folder colours, sorting and search, import from other folder plugins, and download a folder as a zip. Everything here stays free.', 'medialoft' ) . '</p></aside>';
		}
		self::support();
		echo '</div></div></div>';
	}
}

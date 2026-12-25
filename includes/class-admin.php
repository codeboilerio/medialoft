<?php
/**
 * Loads the folder tree: in the Media Library (grid and list), in every media window (block editor, classic editor,
 * featured image) and on Media → Add New.
 *
 * @package Medialoft
 */

namespace Medialoft;

defined( 'ABSPATH' ) || exit;

/**
 * Admin assets.
 */
class Admin {

	/**
	 * Whether the config was printed.
	 *
	 * @var bool
	 */
	private static $printed = false;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'screens' ) );
		add_action( 'wp_enqueue_media', array( __CLASS__, 'media_window' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
	}

	/**
	 * The list screen's context (post type), when the current screen is a list screen with folders.
	 *
	 * @return string Empty when none.
	 */
	public static function list_context() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return '';
		}
		if ( 'upload' === $screen->base ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display mode only.
			$mode = isset( $_GET['mode'] ) ? sanitize_key( wp_unslash( $_GET['mode'] ) ) : get_user_option( 'media_library_mode', get_current_user_id() );
			return 'list' === $mode ? 'attachment' : '';
		}
		$type = apply_filters( 'medialoft_list_screen_context', '', $screen );
		return ( is_string( $type ) && Folders::context( $type ) ) ? $type : '';
	}

	/**
	 * Body class for list screens, so the page can make room for the tree.
	 *
	 * @param string $classes Classes.
	 * @return string
	 */
	public static function body_class( $classes ) {
		if ( self::list_context() ) {
			$classes .= ' medialoft-list';
		}
		return $classes;
	}

	/**
	 * Media Library list view, Media → Add New, and list screens an add-on turns on.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function screens( $hook ) {
		$context = self::list_context();
		if ( $context ) {
			self::enqueue( $context, 'list' );
		} elseif ( 'media-new.php' === $hook ) {
			self::enqueue( 'attachment', 'upload' );
		}
	}

	/**
	 * Every media window and the grid view (which is a media window itself).
	 */
	public static function media_window() {
		if ( ! current_user_can( 'upload_files' ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$grid   = $screen && 'upload' === $screen->base;
		if ( ! $grid && ! Settings::get( 'modal' ) ) {
			return;
		}
		self::enqueue( 'attachment', 'media' );
	}

	/**
	 * Enqueue the tree.
	 *
	 * @param string $context Post type.
	 * @param string $mode    list, media or upload.
	 */
	public static function enqueue( $context, $mode ) {
		$deps = array( 'wp-api-fetch', 'wp-i18n' );
		if ( 'media' === $mode ) {
			$deps[] = 'media-views';
		}
		wp_enqueue_style( 'codeboiler-ui', MEDIALOFT_URL . 'assets/codeboiler-ui/codeboiler-ui.css', array(), MEDIALOFT_VERSION );
		wp_enqueue_style( 'medialoft', MEDIALOFT_URL . 'assets/admin/medialoft.css', array( 'codeboiler-ui' ), MEDIALOFT_VERSION );
		wp_enqueue_script( 'medialoft', MEDIALOFT_URL . 'assets/admin/medialoft.js', $deps, MEDIALOFT_VERSION, true );
		wp_set_script_translations( 'medialoft', 'medialoft' );

		$c      = Folders::context( $context );
		$config = array(
			'mode'       => $mode,
			'context'    => $context,
			'label'      => $c ? $c['label'] : '',
			'canManage'  => $c && current_user_can( (string) apply_filters( 'medialoft_manage_capability', $c['capability'], $context ) ),
			'current'    => 'list' === $mode ? self::current_for_list() : null,
			'listUrl'    => 'list' === $mode ? remove_query_arg( array( 'medialoft_folder', 'paged', 'medialoft_moved' ) ) : '',
			'uploadTo'   => (bool) Settings::get( 'upload_current' ),
			'gridInList' => 'attachment' === $context,
		);
		// A page can open several media windows; the config is printed once.
		if ( ! self::$printed ) {
			self::$printed = true;
			wp_add_inline_script( 'medialoft', 'window.medialoftConfig = ' . wp_json_encode( apply_filters( 'medialoft_config', $config ) ) . ';', 'before' );
		}
		do_action( 'medialoft_enqueue', $context, $mode );
	}

	/**
	 * The folder the list screen shows: "all" (null), -1 or an id.
	 *
	 * @return int|null
	 */
	private static function current_for_list() {
		$f = Media::list_filter();
		return null === $f ? null : (int) $f;
	}
}

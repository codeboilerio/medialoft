<?php
/**
 * Media library glue: folder filters on the grid and list queries, uploads into the open folder, a "Folder" field
 * in the attachment details, and "Move to folder" bulk actions on the list screen.
 *
 * @package Medialoft
 */

namespace Medialoft;

defined( 'ABSPATH' ) || exit;

/**
 * Media.
 */
class Media {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'ajax_query_attachments_args', array( __CLASS__, 'grid_query' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'list_query' ) );
		add_action( 'add_attachment', array( __CLASS__, 'on_upload' ) );
		add_filter( 'attachment_fields_to_edit', array( __CLASS__, 'field' ), 10, 2 );
		add_filter( 'attachment_fields_to_save', array( __CLASS__, 'save_field' ), 10, 2 );
		add_filter( 'bulk_actions-upload', array( __CLASS__, 'bulk_actions' ) );
		add_filter( 'handle_bulk_actions-upload', array( __CLASS__, 'handle_bulk' ), 10, 3 );
		add_action( 'admin_notices', array( __CLASS__, 'bulk_notice' ) );
		add_action( 'post-plupload-upload-ui', array( __CLASS__, 'upload_select' ) );
	}

	/**
	 * Grid view and media window: the folder comes in as a query prop. Core drops unknown props before this filter,
	 * so read it from the request (read-only filtering; core's own query-attachments handler checks upload_files).
	 *
	 * @param array $query WP_Query args.
	 * @return array
	 */
	public static function grid_query( $query ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- read-only filter; value is parsed to an int below.
		$raw    = isset( $_REQUEST['query']['medialoft_folder'] ) ? wp_unslash( $_REQUEST['query']['medialoft_folder'] ) : null;
		$folder = Folders::parse_filter( is_scalar( $raw ) ? sanitize_text_field( (string) $raw ) : null );
		if ( null === $folder ) {
			return $query;
		}
		$query['tax_query']   = isset( $query['tax_query'] ) && is_array( $query['tax_query'] ) ? $query['tax_query'] : array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- folder filter is a taxonomy query by design.
		$query['tax_query'][] = Folders::tax_query( $folder, 'attachment' );
		return $query;
	}

	/**
	 * The folder filter on a list screen (?medialoft_folder=…).
	 *
	 * @return int|null
	 */
	public static function list_filter() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter.
		return isset( $_GET['medialoft_folder'] ) ? Folders::parse_filter( sanitize_text_field( wp_unslash( $_GET['medialoft_folder'] ) ) ) : null;
	}

	/**
	 * List screens (Media list view, and post lists an add-on turns on).
	 *
	 * @param \WP_Query $q Query.
	 */
	public static function list_query( $q ) {
		if ( ! is_admin() || ! $q->is_main_query() || wp_doing_ajax() ) {
			return;
		}
		$folder = self::list_filter();
		if ( null === $folder ) {
			return;
		}
		$type = $q->get( 'post_type' );
		$type = is_string( $type ) && '' !== $type ? $type : 'post';
		if ( ! Folders::context( $type ) ) {
			return;
		}
		$tax   = $q->get( 'tax_query' );
		$tax   = is_array( $tax ) ? $tax : array(); // WP_Query's default is '', which (array) would turn into array( '' ).
		$tax[] = Folders::tax_query( $folder, $type );
		$q->set( 'tax_query', $tax );
	}

	/**
	 * Uploads go into the folder that is open in the tree. The upload request already passed core's nonce and
	 * upload_files checks (async-upload.php and the upload-attachment ajax action).
	 *
	 * @param int $id Attachment id.
	 */
	public static function on_upload( $id ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended -- core verified the upload nonce before creating the attachment.
		if ( ! isset( $_REQUEST['medialoft_folder'] ) || ! Settings::get( 'upload_current' ) || ! current_user_can( 'upload_files' ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended -- as above.
		$folder = absint( wp_unslash( $_REQUEST['medialoft_folder'] ) );
		if ( $folder && Folders::exists( $folder, 'attachment' ) ) {
			wp_set_object_terms( (int) $id, array( $folder ), Folders::TAXONOMY, false );
		}
	}

	/**
	 * "Folder" select in the attachment details (media window, grid details, edit media screen).
	 *
	 * @param array    $fields Fields.
	 * @param \WP_Post $post   Attachment.
	 * @return array
	 */
	public static function field( $fields, $post ) {
		if ( ! current_user_can( 'upload_files' ) ) {
			return $fields;
		}
		$current = Folders::folder_of( $post->ID );
		$name    = 'attachments[' . (int) $post->ID . '][medialoft_folder_id]';
		$html    = '<select name="' . esc_attr( $name ) . '" id="' . esc_attr( 'attachments-' . $post->ID . '-medialoft_folder_id' ) . '">';
		$html   .= '<option value="0">' . esc_html__( 'Uncategorised', 'medialoft' ) . '</option>';
		foreach ( Folders::options( 'attachment' ) as $id => $label ) {
			$html .= '<option value="' . (int) $id . '"' . selected( $current, $id, false ) . '>' . esc_html( $label ) . '</option>';
		}
		$html .= '</select>';

		$fields['medialoft_folder_id'] = array(
			'label' => __( 'Folder', 'medialoft' ),
			'input' => 'html',
			'html'  => $html,
		);
		return $fields;
	}

	/**
	 * Save the details field. The key is not the taxonomy name on purpose: core
	 * would treat a field named after an attachment taxonomy as term names.
	 * Core checks the nonce and edit_post before calling this filter.
	 *
	 * @param array $post       Post data.
	 * @param array $attachment Submitted fields.
	 * @return array
	 */
	public static function save_field( $post, $attachment ) {
		if ( isset( $attachment['medialoft_folder_id'] ) && current_user_can( 'edit_post', $post['ID'] ) ) {
			$folder = absint( $attachment['medialoft_folder_id'] );
			if ( Folders::folder_of( $post['ID'] ) !== $folder ) {
				Folders::assign( array( (int) $post['ID'] ), $folder, 'attachment' );
			}
		}
		return $post;
	}

	/**
	 * "Move to folder" group in the list screen's bulk actions.
	 *
	 * @param array $actions Actions.
	 * @return array
	 */
	public static function bulk_actions( $actions ) {
		if ( ! current_user_can( 'upload_files' ) ) {
			return $actions;
		}
		$group = array( 'medialoft_move_0' => __( 'Uncategorised', 'medialoft' ) );
		foreach ( Folders::options( 'attachment' ) as $id => $label ) {
			$group[ 'medialoft_move_' . $id ] = $label;
		}
		$actions[ __( 'Move to folder', 'medialoft' ) ] = $group;
		return $actions;
	}

	/**
	 * Run a "Move to folder" bulk action. Core checks the bulk-media nonce first.
	 *
	 * @param string $redirect Redirect URL.
	 * @param string $action   Action.
	 * @param int[]  $ids      Attachment ids.
	 * @return string
	 */
	public static function handle_bulk( $redirect, $action, $ids ) {
		if ( 0 !== strpos( $action, 'medialoft_move_' ) ) {
			return $redirect;
		}
		$folder = absint( substr( $action, strlen( 'medialoft_move_' ) ) );
		$n      = Folders::assign( array_map( 'absint', (array) $ids ), $folder, 'attachment' );
		return add_query_arg( 'medialoft_moved', is_wp_error( $n ) ? 0 : (int) $n, $redirect );
	}

	/**
	 * Result of a bulk move.
	 */
	public static function bulk_notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		if ( ! isset( $_GET['medialoft_moved'] ) || 'upload' !== get_current_screen()->base ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$n = absint( $_GET['medialoft_moved'] );
		/* translators: %s: number of files. */
		$text = sprintf( _n( '%s file moved.', '%s files moved.', $n, 'medialoft' ), number_format_i18n( $n ) );
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $text ) . '</p></div>';
	}

	/**
	 * Folder choice on Media → Add New.
	 */
	public static function upload_select() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'media' !== $screen->base || ! Settings::get( 'upload_current' ) ) {
			return;
		}
		echo '<p class="medialoft-upload-to"><label for="medialoft-upload-folder">' . esc_html__( 'Upload into folder', 'medialoft' ) . '</label> ';
		echo '<select id="medialoft-upload-folder"><option value="0">' . esc_html__( 'Uncategorised', 'medialoft' ) . '</option>';
		foreach ( Folders::options( 'attachment' ) as $id => $label ) {
			echo '<option value="' . (int) $id . '">' . esc_html( $label ) . '</option>';
		}
		echo '</select></p>';
	}
}

<?php
/**
 * REST API for the folder tree: namespace medialoft/v1. Every route needs a logged-in user with the context's
 * capability (upload_files for media) and a REST nonce.
 *
 * @package Medialoft
 */

namespace Medialoft;

defined( 'ABSPATH' ) || exit;

/**
 * Routes.
 */
class Rest {

	const NS = 'medialoft/v1';

	/**
	 * Register routes.
	 */
	public static function routes() {
		$context = array(
			'type'              => 'string',
			'default'           => 'attachment',
			'sanitize_callback' => 'sanitize_key',
		);
		register_rest_route(
			self::NS,
			'/folders',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'tree' ),
					'permission_callback' => array( __CLASS__, 'can' ),
					'args'                => array( 'context' => $context ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'create' ),
					'permission_callback' => array( __CLASS__, 'can_manage' ),
					'args'                => array(
						'context' => $context,
						'name'    => array(
							'type'     => 'string',
							'required' => true,
						),
						'parent'  => array(
							'type'    => 'integer',
							'default' => 0,
						),
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/folders/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'update' ),
					'permission_callback' => array( __CLASS__, 'can_manage' ),
					'args'                => array(
						'context' => $context,
						'name'    => array( 'type' => 'string' ),
						'parent'  => array( 'type' => 'integer' ),
					),
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'delete' ),
					'permission_callback' => array( __CLASS__, 'can_manage' ),
					'args'                => array( 'context' => $context ),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/move',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'move' ),
				'permission_callback' => array( __CLASS__, 'can' ),
				'args'                => array(
					'context' => $context,
					'ids'     => array(
						'type'     => 'array',
						'items'    => array( 'type' => 'integer' ),
						'required' => true,
					),
					'folder'  => array(
						'type'     => 'integer',
						'required' => true,
					),
				),
			)
		);
	}

	/**
	 * May the user see and use folders in this context?
	 *
	 * @param \WP_REST_Request $r Request.
	 * @return bool|\WP_Error
	 */
	public static function can( $r ) {
		$c = Folders::context( (string) $r['context'] );
		if ( ! $c ) {
			return new \WP_Error( 'medialoft_context', __( 'Folders are not turned on for that content type.', 'medialoft' ), array( 'status' => 404 ) );
		}
		return current_user_can( $c['capability'] );
	}

	/**
	 * May the user create, rename, move or delete folders?
	 *
	 * @param \WP_REST_Request $r Request.
	 * @return bool|\WP_Error
	 */
	public static function can_manage( $r ) {
		$ok = self::can( $r );
		if ( true !== $ok ) {
			return $ok;
		}
		$c = Folders::context( (string) $r['context'] );
		return current_user_can( (string) apply_filters( 'medialoft_manage_capability', $c['capability'], (string) $r['context'] ) );
	}

	/**
	 * The tree with counts.
	 *
	 * @param \WP_REST_Request $r Request.
	 * @return \WP_REST_Response
	 */
	public static function tree( $r ) {
		$type = (string) $r['context'];
		return rest_ensure_response(
			array(
				'folders' => Folders::all( $type ),
				'totals'  => Folders::totals( $type ),
			)
		);
	}

	/**
	 * Create.
	 *
	 * @param \WP_REST_Request $r Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function create( $r ) {
		$row = Folders::create( (string) $r['name'], (int) $r['parent'], (string) $r['context'] );
		return is_wp_error( $row ) ? $row : new \WP_REST_Response( $row, 201 );
	}

	/**
	 * Rename or move.
	 *
	 * @param \WP_REST_Request $r Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function update( $r ) {
		$changes = array();
		if ( null !== $r['name'] ) {
			$changes['name'] = (string) $r['name'];
		}
		if ( null !== $r['parent'] ) {
			$changes['parent'] = (int) $r['parent'];
		}
		$row = Folders::update( (int) $r['id'], $changes, (string) $r['context'] );
		return is_wp_error( $row ) ? $row : rest_ensure_response( $row );
	}

	/**
	 * Delete.
	 *
	 * @param \WP_REST_Request $r Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function delete( $r ) {
		$ok = Folders::delete( (int) $r['id'], (string) $r['context'] );
		return is_wp_error( $ok ) ? $ok : rest_ensure_response( array( 'deleted' => true ) );
	}

	/**
	 * Move items into a folder (folder 0 or -1: into no folder).
	 *
	 * @param \WP_REST_Request $r Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function move( $r ) {
		$n = Folders::assign( (array) $r['ids'], max( 0, (int) $r['folder'] ), (string) $r['context'] );
		return is_wp_error( $n ) ? $n : rest_ensure_response( array( 'moved' => $n ) );
	}
}

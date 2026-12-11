<?php
/**
 * Folders: one hierarchical taxonomy per context (the media library is the free context). A file sits in one folder
 * or in none ("Uncategorised"). Folders are terms: files never move on disk and URLs never change.
 *
 * @package Medialoft
 */

namespace Medialoft;

defined( 'ABSPATH' ) || exit;

/**
 * Folder store.
 */
class Folders {

	const TAXONOMY = 'medialoft_folder';

	/** Query value for "files in no folder". */
	const NONE = -1;

	/**
	 * Contexts: post type => settings. The free plugin has one, the media library. Add-ons may add more through the
	 * `medialoft_contexts` filter; each needs its own taxonomy name (32 characters at most).
	 *
	 * @return array<string, array{taxonomy: string, label: string, capability: string}>
	 */
	public static function contexts() {
		$contexts = array(
			'attachment' => array(
				'taxonomy'   => self::TAXONOMY,
				'label'      => __( 'Media', 'medialoft' ),
				'capability' => 'upload_files',
			),
		);
		$contexts = apply_filters( 'medialoft_contexts', $contexts );
		$out      = array();
		foreach ( (array) $contexts as $post_type => $c ) {
			if ( ! is_array( $c ) || empty( $c['taxonomy'] ) || strlen( $c['taxonomy'] ) > 32 ) {
				continue;
			}
			$out[ sanitize_key( $post_type ) ] = array(
				'taxonomy'   => sanitize_key( $c['taxonomy'] ),
				'label'      => isset( $c['label'] ) ? (string) $c['label'] : $post_type,
				'capability' => isset( $c['capability'] ) ? (string) $c['capability'] : 'edit_posts',
			);
		}
		return $out;
	}

	/**
	 * One context, or null.
	 *
	 * @param string $post_type Post type.
	 * @return array|null
	 */
	public static function context( $post_type ) {
		$all = self::contexts();
		return isset( $all[ $post_type ] ) ? $all[ $post_type ] : null;
	}

	/**
	 * Register a taxonomy for each context. Not public, no core UI: the folder tree is the UI.
	 */
	public static function register() {
		foreach ( self::contexts() as $post_type => $c ) {
			register_taxonomy(
				$c['taxonomy'],
				$post_type,
				array(
					'hierarchical'          => true,
					'public'                => false,
					'publicly_queryable'    => false,
					'show_ui'               => false,
					'show_in_menu'          => false,
					'show_in_nav_menus'     => false,
					'show_in_rest'          => false,
					'show_admin_column'     => false,
					'rewrite'               => false,
					'query_var'             => false,
					'update_count_callback' => array( __CLASS__, 'update_count' ),
					'labels'                => array(
						'name'          => __( 'Folders', 'medialoft' ),
						'singular_name' => __( 'Folder', 'medialoft' ),
					),
					'capabilities'          => array(
						'manage_terms' => $c['capability'],
						'edit_terms'   => $c['capability'],
						'delete_terms' => $c['capability'],
						'assign_terms' => $c['capability'],
					),
				)
			);
		}
	}

	/**
	 * Term counts: every object in the folder except trashed ones and auto-drafts (attachments are "inherit").
	 *
	 * @param int[]        $tt_ids   Term taxonomy ids.
	 * @param \WP_Taxonomy $taxonomy Taxonomy.
	 */
	public static function update_count( $tt_ids, $taxonomy ) {
		global $wpdb;
		foreach ( (array) $tt_ids as $tt_id ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- counting relationships, the same way core's own count callbacks do.
			$count = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->posts} p ON p.ID = tr.object_id WHERE tr.term_taxonomy_id = %d AND p.post_status NOT IN ('trash', 'auto-draft')",
					$tt_id
				)
			);
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- core's own count callbacks write the count this way.
			$wpdb->update( $wpdb->term_taxonomy, array( 'count' => $count ), array( 'term_taxonomy_id' => $tt_id ) );
		}
		clean_term_cache( array_map( 'intval', (array) $tt_ids ), $taxonomy->name, false );
	}

	/**
	 * Statuses counted for a context.
	 *
	 * @param string $post_type Post type.
	 * @return string[]
	 */
	public static function statuses( $post_type ) {
		if ( 'attachment' === $post_type ) {
			return array( 'inherit', 'private' );
		}
		return array( 'publish', 'future', 'draft', 'pending', 'private' );
	}

	/**
	 * Folder rows for the tree, in the order the tree shows them (by name).
	 *
	 * @param string $post_type Context.
	 * @return array[] Each: id, name, parent, count, color.
	 */
	public static function all( $post_type = 'attachment' ) {
		$c = self::context( $post_type );
		if ( ! $c ) {
			return array();
		}
		$args  = apply_filters(
			'medialoft_folder_query_args',
			array(
				'taxonomy'   => $c['taxonomy'],
				'hide_empty' => false,
				'orderby'    => 'name',
				'order'      => 'ASC',
			),
			$post_type
		);
		$terms = get_terms( $args );
		if ( is_wp_error( $terms ) ) {
			return array();
		}
		$rows = array();
		foreach ( $terms as $t ) {
			$rows[] = self::row( $t, $post_type );
		}
		return $rows;
	}

	/**
	 * One folder as the tree sees it.
	 *
	 * @param \WP_Term $t         Term.
	 * @param string   $post_type Context.
	 * @return array
	 */
	public static function row( $t, $post_type ) {
		return apply_filters(
			'medialoft_folder_data',
			array(
				'id'     => (int) $t->term_id,
				'name'   => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ),
				'parent' => (int) $t->parent,
				'count'  => (int) $t->count,
				'color'  => '',
			),
			$t,
			$post_type
		);
	}

	/**
	 * Total items and items in no folder.
	 *
	 * @param string $post_type Context.
	 * @return array{all: int, none: int}
	 */
	public static function totals( $post_type = 'attachment' ) {
		global $wpdb;
		$c = self::context( $post_type );
		if ( ! $c ) {
			return array(
				'all'  => 0,
				'none' => 0,
			);
		}
		$statuses = self::statuses( $post_type );
		$in       = implode( ', ', array_fill( 0, count( $statuses ), '%s' ) );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- placeholders built above; core has no API for "objects with no term".
		$all  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s AND post_status IN ($in)", array_merge( array( $post_type ), $statuses ) ) );
		$none = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->posts} p WHERE p.post_type = %s AND p.post_status IN ($in) AND NOT EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id WHERE tr.object_id = p.ID AND tt.taxonomy = %s)",
				array_merge( array( $post_type ), $statuses, array( $c['taxonomy'] ) )
			)
		);
		// phpcs:enable
		return array(
			'all'  => $all,
			'none' => $none,
		);
	}

	/**
	 * Whether a folder exists in a context and the current user may use it.
	 *
	 * @param int    $id        Term id.
	 * @param string $post_type Context.
	 * @return bool
	 */
	public static function exists( $id, $post_type = 'attachment' ) {
		$c = self::context( $post_type );
		if ( ! $c || $id <= 0 ) {
			return false;
		}
		$t = get_term( (int) $id, $c['taxonomy'] );
		if ( ! $t || is_wp_error( $t ) ) {
			return false;
		}
		return (bool) apply_filters( 'medialoft_user_can_use_folder', true, $t, $post_type );
	}

	/**
	 * Clean a folder name.
	 *
	 * @param mixed $name Raw name.
	 * @return string Empty when unusable.
	 */
	public static function clean_name( $name ) {
		$name = trim( sanitize_text_field( (string) $name ) );
		if ( function_exists( 'mb_substr' ) ) {
			$name = mb_substr( $name, 0, 120 );
		} else {
			$name = substr( $name, 0, 120 );
		}
		return $name;
	}

	/**
	 * Read a folder filter value: absent or 0 means every item, -1 items in no folder, n > 0 one folder.
	 *
	 * @param mixed $raw Raw value.
	 * @return int|null Null for "all".
	 */
	public static function parse_filter( $raw ) {
		if ( null === $raw || '' === $raw || is_array( $raw ) ) {
			return null;
		}
		if ( 'none' === $raw ) {
			return self::NONE;
		}
		$n = (int) $raw;
		if ( self::NONE === $n ) {
			return self::NONE;
		}
		return $n > 0 ? $n : null;
	}

	/**
	 * Whether making $parent the parent of $id would put a folder inside itself.
	 *
	 * @param int   $id      Folder being moved.
	 * @param int   $parent_id New parent (0 = top level).
	 * @param int[] $parents   Map folder id => parent id.
	 * @return bool
	 */
	public static function makes_cycle( $id, $parent_id, array $parents ) {
		$seen = array();
		while ( $parent_id > 0 ) {
			if ( $parent_id === $id || isset( $seen[ $parent_id ] ) ) {
				return true;
			}
			$seen[ $parent_id ] = true;
			$parent_id          = isset( $parents[ $parent_id ] ) ? (int) $parents[ $parent_id ] : 0;
		}
		return false;
	}

	/**
	 * Tax query for a folder filter.
	 *
	 * @param int    $folder    Parsed filter (NONE or an id).
	 * @param string $post_type Context.
	 * @return array
	 */
	public static function tax_query( $folder, $post_type = 'attachment' ) {
		$c = self::context( $post_type );
		if ( self::NONE === $folder ) {
			return array(
				'taxonomy' => $c['taxonomy'],
				'operator' => 'NOT EXISTS',
			);
		}
		return array(
			'taxonomy'         => $c['taxonomy'],
			'field'            => 'term_id',
			'terms'            => array( (int) $folder ),
			'include_children' => (bool) apply_filters( 'medialoft_include_subfolders', false, $folder, $post_type ),
		);
	}

	/**
	 * Create a folder.
	 *
	 * @param string $name      Name.
	 * @param int    $parent_id Parent id or 0.
	 * @param string $post_type Context.
	 * @return array|\WP_Error Row.
	 */
	public static function create( $name, $parent_id = 0, $post_type = 'attachment' ) {
		$c    = self::context( $post_type );
		$name = self::clean_name( $name );
		if ( '' === $name ) {
			return new \WP_Error( 'medialoft_name', __( 'Give the folder a name.', 'medialoft' ), array( 'status' => 400 ) );
		}
		if ( $parent_id && ! self::exists( $parent_id, $post_type ) ) {
			return new \WP_Error( 'medialoft_parent', __( 'That parent folder no longer exists.', 'medialoft' ), array( 'status' => 404 ) );
		}
		$r = wp_insert_term( $name, $c['taxonomy'], array( 'parent' => (int) $parent_id ) );
		if ( is_wp_error( $r ) ) {
			return self::nice_error( $r );
		}
		do_action( 'medialoft_folder_created', (int) $r['term_id'], $post_type );
		return self::row( get_term( $r['term_id'], $c['taxonomy'] ), $post_type );
	}

	/**
	 * Rename and/or move a folder.
	 *
	 * @param int    $id        Folder.
	 * @param array  $changes   name and/or parent.
	 * @param string $post_type Context.
	 * @return array|\WP_Error Row.
	 */
	public static function update( $id, array $changes, $post_type = 'attachment' ) {
		$c = self::context( $post_type );
		if ( ! self::exists( $id, $post_type ) ) {
			return new \WP_Error( 'medialoft_missing', __( 'That folder no longer exists.', 'medialoft' ), array( 'status' => 404 ) );
		}
		$args = array();
		if ( array_key_exists( 'name', $changes ) ) {
			$name = self::clean_name( $changes['name'] );
			if ( '' === $name ) {
				return new \WP_Error( 'medialoft_name', __( 'Give the folder a name.', 'medialoft' ), array( 'status' => 400 ) );
			}
			$args['name'] = $name;
		}
		if ( array_key_exists( 'parent', $changes ) ) {
			$parent = max( 0, (int) $changes['parent'] );
			if ( $parent && ! self::exists( $parent, $post_type ) ) {
				return new \WP_Error( 'medialoft_parent', __( 'That parent folder no longer exists.', 'medialoft' ), array( 'status' => 404 ) );
			}
			$parents = array();
			foreach ( self::all( $post_type ) as $row ) {
				$parents[ $row['id'] ] = $row['parent'];
			}
			if ( self::makes_cycle( (int) $id, $parent, $parents ) ) {
				return new \WP_Error( 'medialoft_cycle', __( 'A folder can\'t go inside itself or one of its own subfolders.', 'medialoft' ), array( 'status' => 400 ) );
			}
			$args['parent'] = $parent;
		}
		if ( $args ) {
			$r = wp_update_term( (int) $id, $c['taxonomy'], $args );
			if ( is_wp_error( $r ) ) {
				return self::nice_error( $r );
			}
		}
		return self::row( get_term( (int) $id, $c['taxonomy'] ), $post_type );
	}

	/**
	 * Delete a folder. Its files go to "Uncategorised"; its subfolders move up one level (core does this).
	 *
	 * @param int    $id        Folder.
	 * @param string $post_type Context.
	 * @return true|\WP_Error
	 */
	public static function delete( $id, $post_type = 'attachment' ) {
		$c = self::context( $post_type );
		if ( ! self::exists( $id, $post_type ) ) {
			return new \WP_Error( 'medialoft_missing', __( 'That folder no longer exists.', 'medialoft' ), array( 'status' => 404 ) );
		}
		$r = wp_delete_term( (int) $id, $c['taxonomy'] );
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		return true;
	}

	/**
	 * Put items into a folder (one folder per item), or into none.
	 *
	 * @param int[]  $ids       Post ids.
	 * @param int    $folder    Folder id, or 0 / NONE for none.
	 * @param string $post_type Context.
	 * @return int|\WP_Error Number of items moved.
	 */
	public static function assign( array $ids, $folder, $post_type = 'attachment' ) {
		$c = self::context( $post_type );
		if ( $folder > 0 && ! self::exists( $folder, $post_type ) ) {
			return new \WP_Error( 'medialoft_missing', __( 'That folder no longer exists.', 'medialoft' ), array( 'status' => 404 ) );
		}
		$moved = 0;
		foreach ( array_unique( array_map( 'absint', $ids ) ) as $id ) {
			if ( ! $id || get_post_type( $id ) !== $post_type || ! current_user_can( 'edit_post', $id ) ) {
				continue;
			}
			$r = wp_set_object_terms( $id, $folder > 0 ? array( (int) $folder ) : array(), $c['taxonomy'], false );
			if ( ! is_wp_error( $r ) ) {
				++$moved;
				do_action( 'medialoft_item_moved', $id, $folder > 0 ? (int) $folder : 0, $post_type );
			}
		}
		return $moved;
	}

	/**
	 * The folder an item is in, or 0.
	 *
	 * @param int    $id        Post id.
	 * @param string $post_type Context.
	 * @return int
	 */
	public static function folder_of( $id, $post_type = 'attachment' ) {
		$c = self::context( $post_type );
		if ( ! $c ) {
			return 0;
		}
		$terms = wp_get_object_terms( (int) $id, $c['taxonomy'], array( 'fields' => 'ids' ) );
		return ( ! is_wp_error( $terms ) && $terms ) ? (int) $terms[0] : 0;
	}

	/**
	 * Folder names with their path ("Photos / 2026"), for select lists.
	 *
	 * @param string $post_type Context.
	 * @return array<int, string> id => label, in tree order.
	 */
	public static function options( $post_type = 'attachment' ) {
		$rows     = self::all( $post_type );
		$children = array();
		foreach ( $rows as $r ) {
			$children[ $r['parent'] ][] = $r;
		}
		$ids = array();
		foreach ( $rows as $r ) {
			$ids[ $r['id'] ] = true;
		}
		$out  = array();
		$walk = static function ( $parent_id, $depth ) use ( &$walk, &$out, $children ) {
			if ( empty( $children[ $parent_id ] ) ) {
				return;
			}
			foreach ( $children[ $parent_id ] as $r ) {
				$out[ $r['id'] ] = str_repeat( '— ', $depth ) . $r['name'];
				$walk( $r['id'], $depth + 1 );
			}
		};
		$walk( 0, 0 );
		// Folders whose parent the user can't see (per-user folders) still show, at the top level.
		foreach ( $rows as $r ) {
			if ( ! isset( $out[ $r['id'] ] ) && ! isset( $ids[ $r['parent'] ] ) ) {
				$out[ $r['id'] ] = $r['name'];
				$walk( $r['id'], 1 );
			}
		}
		return $out;
	}

	/**
	 * Plain-English version of core's term errors.
	 *
	 * @param \WP_Error $e Error.
	 * @return \WP_Error
	 */
	private static function nice_error( $e ) {
		if ( 'term_exists' === $e->get_error_code() ) {
			return new \WP_Error( 'medialoft_exists', __( 'There is already a folder with that name here.', 'medialoft' ), array( 'status' => 409 ) );
		}
		return new \WP_Error( $e->get_error_code(), $e->get_error_message(), array( 'status' => 400 ) );
	}
}

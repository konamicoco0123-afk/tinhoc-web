<?php
/**
 * SCORM database tables.
 *
 * @since 4.0.0
 * @version 1.0.0
 */

namespace LearnPress\Scorm\Databases;

use Exception;
use LearnPress\Databases\DataBase;
use LearnPress\Scorm\Filters\ScormFilter;
use wpdb;

defined( 'ABSPATH' ) || exit;

class ScormDB extends DataBase {
	public string $tb_lp_scorms;
	public string $tb_lp_scorm_tracking;

	public static $_instance;

	/**
	 * Get Instance
	 *
	 * @return ScormDB
	 */
	public static function getInstance() {
		if ( is_null( self::$_instance ) ) {
			self::$_instance = new self();
		}

		return self::$_instance;
	}

	protected function __construct() {
		parent::__construct();

		$this->tb_lp_scorms         = $this->wpdb->prefix . 'learnpress_scorms';
		$this->tb_lp_scorm_tracking = $this->wpdb->prefix . 'learnpress_scorms_tracking';
	}

	/**
	 * Get SCORM packages
	 *
	 * @param ScormFilter $filter
	 * @param int $total_rows
	 *
	 * @return array|object|null|int|string
	 * @throws Exception
	 * @since 4.0.0
	 * @version 1.0.0
	 */
	public function get_scorms( ScormFilter $filter, int &$total_rows = 0 ) {
		$filter->fields = array_merge( $filter->all_fields, $filter->fields );

		if ( empty( $filter->collection ) ) {
			$filter->collection = $this->tb_lp_scorms;
		}

		if ( empty( $filter->collection_alias ) ) {
			$filter->collection_alias = 'scr';
		}

		$ca = $filter->collection_alias;

		// Find ID.
		if ( isset( $filter->ID ) ) {
			$filter->where[] = $this->wpdb->prepare( "AND $ca.ID = %d", $filter->ID );
		}

		// Find by IDs.
		if ( ! empty( $filter->ids ) ) {
			$ids_format      = implode( ', ', array_fill( 0, count( $filter->ids ), '%d' ) );
			$filter->where[] = $this->wpdb->prepare( "AND $ca.ID IN ($ids_format)", $filter->ids );
		}

		// Find by title.
		if ( ! empty( $filter->title ) ) {
			$filter->where[] = $this->wpdb->prepare( "AND $ca.title LIKE %s", '%' . $filter->title . '%' );
		}

		// Find by slug.
		if ( ! empty( $filter->slug ) ) {
			$filter->where[] = $this->wpdb->prepare( "AND $ca.slug = %s", $filter->slug );
		}

		// Find by version.
		if ( ! empty( $filter->version ) ) {
			$filter->where[] = $this->wpdb->prepare( "AND $ca.version = %s", $filter->version );
		}

		// Find by status.
		if ( ! empty( $filter->status ) ) {
			$filter->where[] = $this->wpdb->prepare( "AND $ca.status = %s", $filter->status );
		}

		// Find by item_id.
		if ( ! empty( $filter->item_id ) ) {
			$filter->where[] = $this->wpdb->prepare( "AND $ca.item_id = %d", $filter->item_id );
		}

		// Find by item_type.
		if ( ! empty( $filter->item_type ) ) {
			$filter->where[] = $this->wpdb->prepare( "AND $ca.item_type = %s", $filter->item_type );
		}

		$filter = apply_filters( 'lp/scorm/query/filter', $filter );

		return $this->execute( $filter, $total_rows );
	}
}

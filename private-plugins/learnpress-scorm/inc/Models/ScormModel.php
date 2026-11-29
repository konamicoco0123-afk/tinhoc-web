<?php
/**
 * SCORM package model.
 *
 * @since 4.0.0
 * @version 1.0.0
 */

namespace LearnPress\Scorm\Models;

use Exception;
use LearnPress\Scorm\Databases\ScormDB;
use LearnPress\Scorm\Filters\ScormFilter;
use LP_Cache;
use LP_Debug;
use stdClass;
use Throwable;

defined( 'ABSPATH' ) || exit;

class ScormModel {
	/**
	 * Auto increment, Primary key.
	 *
	 * @var int
	 */
	public $ID = 0;

	/**
	 * @var string
	 */
	public $title = '';

	/**
	 * @var string
	 */
	public $slug = '';

	/**
	 * @var string
	 */
	public $version = '';

	/**
	 * @var string Package status: `enable` or `disable`.
	 */
	public $status = 'disable';

	/**
	 * @var string
	 */
	public $package_path = '';

	/**
	 * @var string
	 */
	public $package_url = '';

	/**
	 * @var string
	 */
	public $entry_file = '';

	/**
	 * @var string|null Filesystem path to `imsmanifest.xml`, or legacy XML content.
	 */
	public $manifest = null;

	/**
	 * @var int
	 */
	public $item_id = 0;

	/**
	 * @var string
	 */
	public $item_type = '';

	/**
	 * @var string|null
	 */
	public $created_at = null;

	/**
	 * @var string|null
	 */
	public $updated_at = null;

	/**
	 * If data get from database, map to object.
	 * Else create new object to save data to database.
	 *
	 * @param array|object|mixed $data
	 */
	public function __construct( $data = null ) {
		if ( $data ) {
			$this->map_to_object( $data );
		}
	}

	/**
	 * Map array, object data to ScormModel.
	 * Use for data get from database.
	 *
	 * @param array|object|mixed $data
	 *
	 * @return ScormModel
	 */
	public function map_to_object( $data ): ScormModel {
		foreach ( $data as $key => $value ) {
			if ( property_exists( $this, $key ) ) {
				$this->{$key} = $value;
			}
		}

		return $this;
	}

	/**
	 * Get SCORM by ID.
	 *
	 * @param int $scorm_id
	 * @param bool $cache
	 *
	 * @return false|static
	 */
	public static function find( int $scorm_id, bool $cache = true ) {
		$filter     = new ScormFilter();
		$filter->ID = $scorm_id;

		$key_cache = "scorm/find/{$scorm_id}";
		$lp_cache  = new LP_Cache();

		// Check cache.
		if ( $cache ) {
			$scorm_model = $lp_cache->get_cache( $key_cache );
			if ( $scorm_model instanceof ScormModel ) {
				return $scorm_model;
			}
		}

		// Query database no cache.
		$scorm_model = self::get_scorm_model_from_db( $filter );

		// Set cache.
		if ( $scorm_model instanceof ScormModel ) {
			$lp_cache->set_cache( $key_cache, $scorm_model );
		}

		return $scorm_model;
	}

	/**
	 * Get SCORM from database.
	 *
	 * @param ScormFilter $filter
	 *
	 * @return ScormModel|false|static
	 */
	public static function get_scorm_model_from_db( ScormFilter $filter ) {
		$scorm_db    = ScormDB::getInstance();
		$scorm_model = false;

		try {
			$scorm_db->get_query_single_row( $filter );
			$query_single_row = $scorm_db->get_scorms( $filter );
			$scorm_rs         = $scorm_db->wpdb->get_row( $query_single_row );

			if ( $scorm_rs instanceof stdClass ) {
				$scorm_model = new ScormModel( $scorm_rs );
			}
		} catch ( Throwable $e ) {
			LP_Debug::error_log( $e );
		}

		return $scorm_model;
	}

	/**
	 * @return int
	 */
	public function get_id(): int {
		return (int) $this->ID;
	}

	/**
	 * Get the manifest content.
	 *
	 * Reads `imsmanifest.xml` from the path stored in `$manifest`.
	 * If the stored value is legacy XML content, returns it directly.
	 *
	 * @return string|null Manifest XML content, or null if not available.
	 */
	public function get_manifest_content(): ?string {
		if ( empty( $this->manifest ) ) {
			return null;
		}

		$trimmed = ltrim( $this->manifest );

		// Legacy data: the column still contains the XML content.
		if ( str_starts_with( $trimmed, '<?xml' ) || str_starts_with( $trimmed, '<manifest' ) ) {
			return $this->manifest;
		}

		// The column now stores the filesystem path to the manifest.
		if ( is_file( $this->manifest ) && is_readable( $this->manifest ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$content = file_get_contents( $this->manifest );
			return false !== $content ? $content : null;
		}

		return null;
	}

	/**
	 * Save SCORM package data to table learnpress_scorms.
	 *
	 * @throws Exception
	 * @return ScormModel
	 */
	public function save(): ScormModel {
		$this->check_permission();

		$scorm_db = ScormDB::getInstance();
		$data     = get_object_vars( $this );

		$args = [
			'data'               => $data,
			'filter'             => new ScormFilter(),
			'table_name'         => $scorm_db->tb_lp_scorms,
			'key_auto_increment' => 'ID',
		];

		if ( empty( $data['ID'] ) ) { // Insert data.
			$this->set_time_on_create();
			$this->ID = $scorm_db->insert_data( $args );
		} else { // Update data.
			$this->set_time_on_update();
			$args['where_key'] = 'ID';
			$scorm_db->update_data( $args );
		}

		$this->clean_caches();

		return $this;
	}

	/**
	 * Delete SCORM package and its tracking rows.
	 *
	 * @throws Exception
	 */
	public function delete() {
		$this->check_permission();

		$scorm_db = ScormDB::getInstance();

		// Delete tracking rows.
		$filter             = new ScormFilter();
		$filter->where[]    = $scorm_db->wpdb->prepare( 'AND scorm_id = %d', $this->ID );
		$filter->collection = $scorm_db->tb_lp_scorm_tracking;
		$scorm_db->delete_execute( $filter );

		// Delete SCORM package.
		$filter             = new ScormFilter();
		$filter->where[]    = $scorm_db->wpdb->prepare( 'AND ID = %d', $this->ID );
		$filter->collection = $scorm_db->tb_lp_scorms;
		$scorm_db->delete_execute( $filter );

		$this->clean_caches();
	}

	/**
	 * Check permission to handle SCORM package.
	 *
	 * @throws Exception
	 */
	public function check_permission() {
		if ( ! current_user_can( 'manage_options' ) ) {
			throw new Exception( __( 'You do not have permission to manage this SCORM package.', 'learnpress-scorm' ) );
		}
	}

	/**
	 * Clean caches.
	 *
	 * @return void
	 */
	public function clean_caches() {
		$key_cache       = "scorm/find/{$this->get_id()}";
		$lp_course_cache = new LP_Cache();
		$lp_course_cache->clear( $key_cache );
	}

	/**
	 * Set created_at and updated_at on insert.
	 *
	 * @return void
	 */
	protected function set_time_on_create() {
		$now              = gmdate( 'Y-m-d H:i:s' );
		$this->created_at = $now;
		$this->updated_at = $now;
	}

	/**
	 * Set updated_at on update.
	 *
	 * @return void
	 */
	protected function set_time_on_update() {
		$this->updated_at = gmdate( 'Y-m-d H:i:s' );
	}
}

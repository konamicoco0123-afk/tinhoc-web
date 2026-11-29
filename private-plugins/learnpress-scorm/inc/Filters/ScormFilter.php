<?php
/**
 * SCORM filters.
 *
 * @since 4.0.0
 * @version 1.0.0
 */

namespace LearnPress\Scorm\Filters;

use LearnPress\Filters\FilterBase;

defined( 'ABSPATH' ) || exit;

class ScormFilter extends FilterBase {
	const COL_ID           = 'ID';
	const COL_TITLE        = 'title';
	const COL_SLUG         = 'slug';
	const COL_VERSION      = 'version';
	const COL_STATUS       = 'status';
	const COL_PACKAGE_PATH = 'package_path';
	const COL_PACKAGE_URL  = 'package_url';
	const COL_ENTRY_FILE   = 'entry_file';
	const COL_MANIFEST     = 'manifest';
	const COL_ITEM_ID      = 'item_id';
	const COL_ITEM_TYPE    = 'item_type';
	const COL_CREATED_AT   = 'created_at';
	const COL_UPDATED_AT   = 'updated_at';

	/**
	 * @var string[] List of fields can be filtered.
	 */
	public array $all_fields = [
		self::COL_ID,
		self::COL_TITLE,
		self::COL_SLUG,
		self::COL_VERSION,
		self::COL_STATUS,
		self::COL_PACKAGE_PATH,
		self::COL_PACKAGE_URL,
		self::COL_ENTRY_FILE,
		self::COL_MANIFEST,
		self::COL_ITEM_ID,
		self::COL_ITEM_TYPE,
		self::COL_CREATED_AT,
		self::COL_UPDATED_AT,
	];

	/**
	 * @var int SCORM id.
	 */
	public $ID;

	/**
	 * @var int[] List of SCORM ids.
	 */
	public $ids = [];

	/**
	 * @var string Package title.
	 */
	public $title;

	/**
	 * @var string Package slug.
	 */
	public $slug;

	/**
	 * @var string SCORM version.
	 */
	public $version;

	/**
	 * @var string Package status: `enable` or `disable`.
	 */
	public $status;

	/**
	 * @var string Filesystem path to extracted package.
	 */
	public $package_path;

	/**
	 * @var string Public URL to extracted package root.
	 */
	public $package_url;

	/**
	 * @var string Launch file relative to package path.
	 */
	public $entry_file;

	/**
	 * @var string Filesystem path to `imsmanifest.xml`, or legacy XML content.
	 */
	public $manifest;

	/**
	 * @var int Related LearnPress item ID.
	 */
	public $item_id;

	/**
	 * @var string Related LearnPress item type.
	 */
	public $item_type;

	/**
	 * @var string Creation time.
	 */
	public $created_at;

	/**
	 * @var string Last update time.
	 */
	public $updated_at;

	/**
	 * @var string
	 */
	public $field_count = self::COL_ID;
}

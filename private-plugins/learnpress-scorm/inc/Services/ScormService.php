<?php
/**
 * SCORM package service.
 *
 * @since 4.0.0
 * @version 1.0.0
 */

namespace LearnPress\Scorm\Services;

use Exception;
use LearnPress\Filters\FilterBase;
use LearnPress\Helpers\Singleton;
use LearnPress\Scorm\Databases\ScormDB;
use LearnPress\Scorm\Filters\ScormFilter;
use LearnPress\Scorm\Models\ScormModel;
use Throwable;

defined( 'ABSPATH' ) || exit;

class ScormService {
	use Singleton;

	const SCORM_PER_PAGE = 20;

	public function init(): void {
		// TODO: Implement init() method.
	}

	/**
	 * Get SCORM packages.
	 *
	 * @param array $args Optional arguments: limit, status, page.
	 *
	 * @return ScormModel[]
	 * @throws Exception
	 */
	public function get_scorms( array $args = array(), int &$total_rows = 0 ): array {
		$this->check_permission();

		$filter           = new ScormFilter();
		$filter->order_by = $args['order_by'] ?? ScormFilter::COL_ID;
		$filter->order    = $args['order'] ?? FilterBase::ORDER_DESC;
		$filter->limit    = $args['limit'] ?? self::SCORM_PER_PAGE;

		if ( ! empty( $args['status'] ) && 'all' !== $args['status'] ) {
			$filter->status = $args['status'];
		}

		if ( ! empty( $args['title'] ) ) {
			$filter->title = $args['title'];
		}

		if ( ! empty( $args['paged'] ) ) {
			$filter->page = (int) $args['paged'];
		}

		$scorms = ScormDB::getInstance()->get_scorms( $filter, $total_rows );

		if ( ! is_array( $scorms ) ) {
			return array();
		}

		return array_map(
			function ( $scorm ) {
				return new ScormModel( $scorm );
			},
			$scorms
		);
	}

	/**
	 * Create a SCORM package from an uploaded ZIP.
	 *
	 * @param array $data Sanitized form data. Expected key: title.
	 * @param array $file Uploaded file from $_FILES.
	 *
	 * @return ScormModel
	 * @throws Exception
	 */
	public function create_scorm( array $data, array $file ): ScormModel {
		$this->check_permission();

		$title = sanitize_text_field( $data['title'] ?? '' );
		if ( empty( $title ) ) {
			throw new Exception( __( 'SCORM title is required.', 'learnpress-scorm' ) );
		}

		if ( empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			throw new Exception( __( 'SCORM package file is required.', 'learnpress-scorm' ) );
		}

		if ( ! empty( $file['error'] ) && UPLOAD_ERR_OK !== $file['error'] ) {
			throw new Exception( __( 'SCORM package upload failed.', 'learnpress-scorm' ) );
		}

		$allowed_mimes = array( 'application/zip', 'application/x-zip-compressed', 'application/zip-compressed', 'multipart/x-zip' );
		if ( ! in_array( $file['type'], $allowed_mimes, true ) ) {
			$finfo_mime = '';
			if ( function_exists( 'finfo_open' ) ) {
				$finfo      = finfo_open( FILEINFO_MIME_TYPE );
				$finfo_mime = finfo_file( $finfo, $file['tmp_name'] );
				finfo_close( $finfo );
			}
			if ( ! in_array( $finfo_mime, $allowed_mimes, true ) ) {
				throw new Exception( __( 'SCORM package must be a valid ZIP file.', 'learnpress-scorm' ) );
			}
		}

		$max_size = apply_filters( 'learnpress_scorm_max_upload_size', wp_max_upload_size() );
		if ( $max_size > 0 && ( $file['size'] ?? 0 ) > $max_size ) {
			throw new Exception( __( 'SCORM package file exceeds maximum upload size.', 'learnpress-scorm' ) );
		}

		$ext = strtolower( pathinfo( $file['name'] ?? '', PATHINFO_EXTENSION ) );
		if ( 'zip' !== $ext ) {
			throw new Exception( __( 'SCORM package must be a ZIP file.', 'learnpress-scorm' ) );
		}

		$scorm        = new ScormModel();
		$scorm->title = $title;
		$scorm->slug  = sanitize_title( $title );
		$scorm->save();

		$scorm_id     = $scorm->get_id();
		$package_path = '';
		$package_url  = '';

		$upload_dir   = wp_upload_dir();
		$package_path = trailingslashit( $upload_dir['basedir'] ) . 'learnpress-scorms/' . $scorm_id;
		$package_url  = trailingslashit( $upload_dir['baseurl'] ) . 'learnpress-scorms/' . $scorm_id;

		if ( ! wp_mkdir_p( $package_path ) ) {
			throw new Exception( __( 'Could not create SCORM package directory.', 'learnpress-scorm' ) );
		}

		$this->extract_zip( $file['tmp_name'], $package_path );

			$manifest_path    = $this->find_manifest( $package_path );
			$version          = '';
			$entry_file       = '';
			$manifest_content = null;

		if ( $manifest_path ) {
			$manifest_content = file_get_contents( $manifest_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$version          = $this->parse_manifest_version( $manifest_content );
			$entry_file       = $this->parse_manifest_entry_file( $manifest_content );
		}

		if ( empty( $entry_file ) ) {
			$entry_file = $this->find_fallback_entry_file( $package_path );
		}

			$scorm->package_path = $package_path;
			$scorm->package_url  = $package_url;
			$scorm->version      = $version;
			$scorm->entry_file   = $entry_file;
			$scorm->manifest     = $manifest_path;

			$scorm->save();

			return $scorm;
	}

	/**
	 * Check permission to handle SCORM packages.
	 *
	 * @throws Exception
	 */
	protected function check_permission(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			throw new Exception( __( 'You do not have permission to manage SCORM packages.', 'learnpress-scorm' ) );
		}
	}

	/**
	 * Extract a ZIP file to a directory.
	 *
	 * @param string $zip_path Path to the ZIP file.
	 * @param string $destination Destination directory.
	 *
	 * @throws Exception
	 */
	protected function extract_zip( string $zip_path, string $destination ): void {
		if ( ! class_exists( 'ZipArchive' ) ) {
			throw new Exception( __( 'ZIP extension is not available.', 'learnpress-scorm' ) );
		}

		$zip    = new \ZipArchive();
		$opened = $zip->open( $zip_path );
		if ( true !== $opened ) {
			throw new Exception( __( 'Could not open SCORM package ZIP.', 'learnpress-scorm' ) );
		}

		$destination        = trailingslashit( $destination );
		$blocked_extensions = array( 'php', 'php3', 'php4', 'php5', 'phtml', 'phar', 'pl', 'py', 'sh', 'cgi', 'htaccess', 'htpasswd' );

		for ( $i = 0; $i < $zip->numFiles; $i++ ) {
			$entry = $zip->getNameIndex( $i );

			if ( substr( $entry, -1 ) === '/' ) {
				continue;
			}

			if ( strpos( $entry, '..' ) !== false || strpos( $entry, '\\' ) !== false || strpos( $entry, ':' ) !== false || substr( $entry, 0, 1 ) === '/' ) {
				continue;
			}

			$extension = strtolower( pathinfo( $entry, PATHINFO_EXTENSION ) );
			if ( in_array( $extension, $blocked_extensions, true ) ) {
				continue;
			}

			$zip->extractTo( $destination, $entry );
		}

		$zip->close();
	}

	/**
	 * Find the imsmanifest.xml in an extracted package.
	 *
	 * @param string $package_path Package directory.
	 *
	 * @return string Path to the manifest or empty.
	 */
	protected function find_manifest( string $package_path ): string {
		$candidates = array( 'imsmanifest.xml' );
		foreach ( $candidates as $candidate ) {
			$manifest_path = trailingslashit( $package_path ) . $candidate;
			if ( file_exists( $manifest_path ) ) {
				return $manifest_path;
			}
		}

		return '';
	}

	/**
	 * Parse the SCORM version from a manifest.
	 *
	 * @param string $manifest Manifest XML content.
	 *
	 * @return string
	 */
	protected function parse_manifest_version( string $manifest ): string {
		$doc = $this->load_manifest( $manifest );
		if ( ! $doc ) {
			return '';
		}

		$versions = $doc->getElementsByTagName( 'schemaversion' );
		if ( $versions->length > 0 ) {
			return trim( $versions->item( 0 )->textContent );
		}

		return '';
	}

	/**
	 * Parse the launch/entry file from a manifest.
	 *
	 * @param string $manifest Manifest XML content.
	 *
	 * @return string
	 */
	protected function parse_manifest_entry_file( string $manifest ): string {
		$doc = $this->load_manifest( $manifest );
		if ( ! $doc ) {
			return '';
		}

		$items = $doc->getElementsByTagName( 'item' );
		foreach ( $items as $item ) {
			$identifierref = $item->getAttribute( 'identifierref' );
			if ( empty( $identifierref ) ) {
				continue;
			}

			$resources = $doc->getElementsByTagName( 'resource' );
			foreach ( $resources as $resource ) {
				if ( $resource->getAttribute( 'identifier' ) === $identifierref ) {
					$href = sanitize_text_field( $resource->getAttribute( 'href' ) );
					if ( ! empty( $href ) && ! preg_match( '#^(\\\\|[a-zA-Z]+://|/)#', $href ) && strpos( $href, '..' ) === false ) {
						return ltrim( $href, '/\\' );
					}
				}
			}
		}

		// Fallback to the first resource href.
		$resources = $doc->getElementsByTagName( 'resource' );
		if ( $resources->length > 0 ) {
			$href = sanitize_text_field( $resources->item( 0 )->getAttribute( 'href' ) );
			if ( ! empty( $href ) && ! preg_match( '#^(\\\\|[a-zA-Z]+://|/)#', $href ) && strpos( $href, '..' ) === false ) {
				return ltrim( $href, '/\\' );
			}
		}

		return '';
	}

	/**
	 * Namespace URI used by SCORM 2004 sequencing elements.
	 *
	 * @var string
	 */
	protected $imsss_namespace = 'http://www.imsglobal.org/xsd/imsss';

	/**
	 * Check whether an item has a sequencing preConditionRule that disables it.
	 *
	 * This covers common forced-sequential strategies where an item is disabled
	 * until a previous objective is satisfied.
	 *
	 * @param \DOMElement $item Manifest item element.
	 *
	 * @return bool
	 */
	protected function item_requires_previous( \DOMElement $item ): bool {
		$sequencing_elements = $item->getElementsByTagNameNS( $this->imsss_namespace, 'sequencing' );

		foreach ( $sequencing_elements as $sequencing ) {
			$rules_containers = $sequencing->getElementsByTagNameNS( $this->imsss_namespace, 'sequencingRules' );
			foreach ( $rules_containers as $rules_container ) {
				$pre_conditions = $rules_container->getElementsByTagNameNS( $this->imsss_namespace, 'preConditionRule' );
				foreach ( $pre_conditions as $pre_condition ) {
					$actions = $pre_condition->getElementsByTagNameNS( $this->imsss_namespace, 'ruleAction' );
					foreach ( $actions as $action ) {
						if ( 'disabled' === $action->getAttribute( 'action' ) ) {
							return true;
						}
					}
				}
			}
		}

		return false;
	}

	/**
	 * Get the ordered list of launchable SCOs from a manifest.
	 *
	 * @param string $manifest Manifest XML content.
	 *
	 * @return array[] Array of ['id' => identifier, 'title' => title, 'href' => resource href, 'requires_previous' => bool].
	 */
	public function parse_manifest_items( string $manifest ): array {
		$doc = $this->load_manifest( $manifest );
		if ( ! $doc ) {
			return array();
		}

		$resources = array();
		foreach ( $doc->getElementsByTagName( 'resource' ) as $resource ) {
			$identifier = $resource->getAttribute( 'identifier' );
			$href       = $resource->getAttribute( 'href' );
			if ( $identifier && $href ) {
				$resources[ $identifier ] = $href;
			}
		}

		$items = array();
		foreach ( $doc->getElementsByTagName( 'item' ) as $item ) {
			$identifierref = $item->getAttribute( 'identifierref' );
			if ( empty( $identifierref ) || empty( $resources[ $identifierref ] ) ) {
				continue;
			}

			$title_nodes = $item->getElementsByTagName( 'title' );

			$items[] = array(
				'id'                => $item->getAttribute( 'identifier' ),
				'title'             => $title_nodes->length > 0 ? trim( $title_nodes->item( 0 )->textContent ) : '',
				'href'              => $resources[ $identifierref ],
				'parameters'        => $item->getAttribute( 'parameters' ),
				'requires_previous' => $this->item_requires_previous( $item ),
			);
		}

		return $items;
	}

	/**
	 * Load a manifest XML string into a DOMDocument.
	 *
	 * @param string $manifest Manifest XML content.
	 *
	 * @return \DOMDocument|false
	 */
	protected function load_manifest( string $manifest ) {
		libxml_use_internal_errors( true );

		$disable_entities = false;
		if ( PHP_VERSION_ID < 80000 && function_exists( 'libxml_disable_entity_loader' ) ) {
			$disable_entities = libxml_disable_entity_loader( true );
		}

		$doc    = new \DOMDocument();
		$loaded = $doc->loadXML( $manifest, LIBXML_NONET );

		if ( false !== $disable_entities ) {
			libxml_disable_entity_loader( $disable_entities );
		}

		libxml_clear_errors();

		return $loaded ? $doc : false;
	}

	/**
	 * Find the first HTML file in the package root as a fallback.
	 *
	 * @param string $package_path Package directory.
	 *
	 * @return string
	 */
	protected function find_fallback_entry_file( string $package_path ): string {
		if ( ! is_dir( $package_path ) ) {
			return '';
		}

		$iterator = new \DirectoryIterator( $package_path );
		foreach ( $iterator as $file ) {
			if ( $file->isDot() || $file->isDir() ) {
				continue;
			}

			$extension = strtolower( $file->getExtension() );
			if ( in_array( $extension, array( 'html', 'htm' ), true ) ) {
				return $file->getFilename();
			}
		}

		return '';
	}

	/**
	 * Update the title of a SCORM package.
	 *
	 * @param ScormModel $scorm SCORM package model.
	 * @param string     $title New title.
	 * @return ScormModel Updated model.
	 * @throws Exception
	 */
	public function update_title( ScormModel $scorm, string $title ): ScormModel {
		$this->check_permission();

		$title = sanitize_text_field( $title );
		if ( empty( $title ) ) {
			throw new Exception( __( 'SCORM title is required.', 'learnpress-scorm' ) );
		}

		$scorm->title = $title;
		$scorm->save();

		return $scorm;
	}

	/**
	 * Delete a SCORM package: DB record, tracking rows, and package files.
	 *
	 * @param ScormModel $scorm SCORM package model.
	 * @throws Exception
	 */
	public function delete_scorm( ScormModel $scorm ): void {
		$this->check_permission();

		$package_path = $scorm->package_path;
		$scorm->delete();
		$this->delete_package_directory( $package_path );
	}

	/**
	 * Delete a package directory recursively.
	 *
	 * @param string $package_path Package directory.
	 */
	protected function delete_package_directory( string $package_path ): void {
		if ( empty( $package_path ) || ! is_dir( $package_path ) ) {
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		\WP_Filesystem();
		global $wp_filesystem;
		if ( $wp_filesystem instanceof \WP_Filesystem_Base ) {
			$wp_filesystem->delete( $package_path, true );
		}
	}
}

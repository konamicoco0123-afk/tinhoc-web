<?php
/**
 * SCORM database installer.
 *
 * @since 4.0.0
 * @version 1.0.0
 */

namespace LearnPress\Scorm\Services;

use LearnPress\Databases\DataBase;
use LearnPress\Helpers\Singleton;
use LearnPress\Scorm\Helper\ScormConfig;

defined( 'ABSPATH' ) || exit;

class ScormInstallerService {
	use Singleton;

	public function init(): void {}

	public function install_tables() {
		$tables = include LP_ADDON_SCORM_PATH . '/config/tables-v1.php';
		if ( ! is_array( $tables ) ) {
			return;
		}

		foreach ( $tables as $table ) {
			DataBase::getInstance()->wpdb->query( $table );
		}
	}
}

<?php

namespace LearnPress\Scorm\Helper;

use LearnPress\Helpers\Config;

/**
 * Class ScormConfig
 * Read data config from file of SCORM addon
 *
 * @package LearnPress\Scorm\Helper
 * @since 4.0.0
 * @version 1.0.0
 */
class ScormConfig extends Config {
	/**
	 * Singleton.
	 *
	 * @return ScormConfig
	 */
	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * ScormConfig constructor.
	 *
	 * @param array $items
	 */
	protected function __construct() {
		parent::__construct();

		$this->dir = LP_ADDON_SCORM_PATH . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR;
	}
}

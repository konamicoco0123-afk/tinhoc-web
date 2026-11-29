<?php
/**
 * Plugin Name: LearnPress - SCORM
 * Plugin URI: https://thimpress.com/product/scorm-add-on-for-learnpress/
 * Description: SCORM add-on for LearnPress.
 * Author: ThimPress
 * Version: 4.0.0
 * Author URI: http://thimpress.com
 * Tags: learnpress, lms, scorm, elearning
 * Requires at least: 6.3
 * Requires PHP: 7.4
 * Text Domain: learnpress-scorm
 * Domain Path: /languages/
 * Require_LP_Version: 4.4.4
 *
 * @package learnpress-scorm
 */

use LearnPress\Scorm\Ajax\ScormAjax;
use LearnPress\Scorm\LPAddonScorm;
use LearnPress\Scorm\Services\ScormInstallerService;

defined( 'ABSPATH' ) || exit;

const LP_ADDON_SCORM_FILE = __FILE__;
const LP_ADDON_SCORM_PATH = __DIR__;

/**
 * Class LPAddonScormPreload
 */
class LPAddonScormPreload {
	/**
	 * @var array
	 */
	public static $addon_info = array();
	/**
	 * @var LPAddonScorm $addon
	 */
	public static $addon;

	/**
	 * Singleton.
	 *
	 * @return LPAddonScormPreload|mixed
	 */
	public static function instance() {
		static $instance;
		if ( is_null( $instance ) ) {
			$instance = new self();
		}

		return $instance;
	}

	/**
	 * LPAddonScormPreload constructor.
	 */
	protected function __construct() {
		$can_load = true;
		define( 'LP_ADDON_SCORM_BASENAME', plugin_basename( __FILE__ ) );

		// Set version addon for LP check .
		include_once ABSPATH . 'wp-admin/includes/plugin.php';
		self::$addon_info = get_file_data(
			LP_ADDON_SCORM_FILE,
			array(
				'Name'               => 'Plugin Name',
				'Require_LP_Version' => 'Require_LP_Version',
				'Version'            => 'Version',
			)
		);

		define( 'LP_ADDON_SCORM_VER', self::$addon_info['Version'] );
		define( 'LP_ADDON_SCORM_REQUIRE_VER', self::$addon_info['Require_LP_Version'] );

		// Check LP activated .
		if ( ! is_plugin_active( 'learnpress/learnpress.php' ) ) {
			$can_load = false;
		} else {
			// Check version LP
			if ( version_compare(
				LP_ADDON_SCORM_REQUIRE_VER,
				get_option( 'learnpress_version', '3.0.0' ),
				'>'
			) ) {
				$can_load = false;
			}
		}

		if ( ! $can_load ) {
			add_action( 'admin_notices', array( $this, 'show_note_errors_require_lp' ) );

			return;
		}

		include_once LP_ADDON_SCORM_PATH . '/vendor/autoload.php';

		register_activation_hook( __FILE__, array( $this, 'plugin_activate' ) );

		/**
		 * Hook learn-press/ready call on hook 'init' with priority -1000
		 */
		add_action( 'learn-press/ready', array( $this, 'load' ) );

		add_action(
			'learn-press/register-ajax-handlers',
			function () {
				ScormAjax::catch_lp_ajax();
			}
		);
	}

	public function plugin_activate() {
		ScormInstallerService::instance()->install_tables();
	}

	/**
	 * Load addon
	 */
	public function load() {
		self::$addon = LPAddonScorm::instance();
	}

	public function show_note_errors_require_lp() {
		?>
		<div class="notice notice-error">
			<p>
				<?php
				echo wp_kses_post(
					sprintf(
						/* translators: 1: required LearnPress version, 2: addon name. */
						__( 'Please activate <strong>LearnPress version %1$s or later</strong> before activating <strong>%2$s</strong>.', 'learnpress-scorm' ),
						esc_html( LP_ADDON_SCORM_REQUIRE_VER ),
						esc_html( self::$addon_info['Name'] )
					)
				);
				?>
			</p>
		</div>
		<?php
	}
}

LPAddonScormPreload::instance();

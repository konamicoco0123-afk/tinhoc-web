<?php
/**
 * Plugin load class.
 *
 * @since 4.0.0
 * @version 1.0.0
 */

namespace LearnPress\Scorm;

use LearnPress\Helpers\Singleton;
use LearnPress\Scorm\Admin\WpEditorIntegration;
use LP_Debug;
use LearnPress\Scorm\Ajax\ScormAjax;
use LearnPress\Scorm\Menus\ScormMenu;
use LearnPress\Scorm\Services\ScormInstallerService;
use LearnPress\Scorm\Shortcodes\SingleScormShortcode;
use LearnPress\Scorm\TemplateHooks\Admin\AdminListScormTemplate;
use LearnPress\Scorm\TemplateHooks\Admin\ScormModalTemplate;
use LearnPress\Scorm\TemplateHooks\CourseBuilder\BuilderScormTemplate;
use LP_Addon;

defined( 'ABSPATH' ) || exit;

class LPAddonScorm extends LP_Addon {
	use Singleton;

	public $version         = LP_ADDON_SCORM_VER;
	public $require_version = LP_ADDON_SCORM_REQUIRE_VER;
	public $plugin_file     = LP_ADDON_SCORM_FILE;
	public $text_domain     = 'learnpress-scorm';

	public function init(): void {
		parent::__construct();

		//ScormInstallerService::instance()->init();
		$this->hooks();
	}

	protected function hooks() {
		add_filter( 'learn-press/admin/menu-items', array( $this, 'register_admin_menu_items' ) );
		add_filter( 'learn-press/course-builder/menus', array( $this, 'register_course_builder_menus' ) );
		BuilderScormTemplate::instance();
		AdminListScormTemplate::instance();

		// Shortcodes.
		SingleScormShortcode::instance();

		add_filter( 'lp/rest/ajax/allow_callback', array( ScormModalTemplate::class, 'allow_callback' ) );

		// Register JS/CSS assets centrally so other classes only need to enqueue by handle.
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 1 );
		add_action( 'admin_enqueue_scripts', array( $this, 'register_assets' ), 1 );
		add_action( 'learn-press/course-builder/head', array( $this, 'register_assets' ), 1 );
		// Classic Editor "SCORM" insert-shortcode button.
		( new WpEditorIntegration() )->register();
	}

	/**
	 * Register SCORM submenu under LearnPress admin menu.
	 *
	 * @param array $menu_items
	 *
	 * @return array
	 */
	public function register_admin_menu_items( array $menu_items ): array {
		$menu_items['scorms'] = new ScormMenu();

		return $menu_items;
	}

	/**
	 * Register SCORM menu item in Course Builder side menu.
	 *
	 * @param array $menus
	 *
	 * @return array
	 */
	public function register_course_builder_menus( array $menus ): array {
		$menus['scorms'] = array(
			'title'    => esc_html__( 'SCORM', 'learnpress-scorm' ),
			'slug'     => 'scorms',
			'icon'     => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>',
			'priority' => 35,
		);

		return $menus;
	}

	/**
	 * Register all SCORM JS/CSS assets so callers can enqueue them by handle only.
	 *
	 * @return void
	 */
	public function register_assets(): void {
		$plugin_file = LP_ADDON_SCORM_FILE;
		$suffix      = '.min';
		$version     = LP_ADDON_SCORM_VER;

		if ( LP_Debug::is_debug() ) {
			$suffix  = '';
			$version = uniqid();
		}

		// Frontend assets.
		wp_register_style(
			'lp-scorm-frontend',
			plugins_url( 'assets/dist/css/lp-scorm' . $suffix . '.css', $plugin_file ),
			array(),
			$version
		);

		wp_register_script(
			'lp-scorms',
			plugins_url( 'assets/dist/js/frontend/lp-scorms' . $suffix . '.js', $plugin_file ),
			array(),
			$version,
			true
		);

		// Admin assets.
		wp_register_style(
			'lp-scorm-admin',
			plugins_url( 'assets/dist/css/lp-scorm-admin' . $suffix . '.css', $plugin_file ),
			array(),
			$version
		);

		wp_register_script(
			'lp-admin-scorm-js',
			plugins_url( 'assets/dist/js/admin/lp-admin-scorm' . $suffix . '.js', $plugin_file ),
			array( 'lp-load-ajax' ),
			$version,
			array( 'strategy' => 'defer' )
		);

		wp_localize_script(
			'lp-admin-scorm-js',
			'lpScorm',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
				'listUrl' => admin_url( 'admin.php?page=learn-press-scorms' ),
				'i18n'    => array(
					'admin'  => array(
						'creating'      => __( 'Creating...', 'learnpress-scorm' ),
						'create'        => __( 'Create', 'learnpress-scorm' ),
						'copied'        => __( 'Copied!', 'learnpress-scorm' ),
						'requestFailed' => __( 'Request failed.', 'learnpress-scorm' ),
						'error'         => __( 'An error occurred.', 'learnpress-scorm' ),
						'enable'        => __( 'Enable', 'learnpress-scorm' ),
						'disable'       => __( 'Disable', 'learnpress-scorm' ),
						'enabled'       => __( 'Enabled', 'learnpress-scorm' ),
						'disabled'      => __( 'Disabled', 'learnpress-scorm' ),
						'confirmDelete'      => __( 'Are you sure you want to delete this SCORM package? This cannot be undone.', 'learnpress-scorm' ),
						'confirmDeleteTitle' => __( 'Are you sure?', 'learnpress-scorm' ),
						'confirmDeleteText'  => __( 'This SCORM package will be deleted. This cannot be undone.', 'learnpress-scorm' ),
						'cancel'        => __( 'Cancel', 'learnpress-scorm' ),
						'yes'           => __( 'Yes', 'learnpress-scorm' ),
					),
					'editor' => array(
						'button'       => __( 'Add SCORM', 'learnpress-scorm' ),
						'tooltip'      => __( 'Insert SCORM Package', 'learnpress-scorm' ),
						'loading'      => __( 'Loading SCORM packages…', 'learnpress-scorm' ),
						'empty'        => __( 'No SCORM packages found.', 'learnpress-scorm' ),
						'error'        => __( 'Failed to load SCORM packages.', 'learnpress-scorm' ),
						'preview'      => __( 'Preview', 'learnpress-scorm' ),
						'insert'       => __( 'Insert', 'learnpress-scorm' ),
						'enabled'      => __( 'Enabled', 'learnpress-scorm' ),
						'disabled'     => __( 'Disabled', 'learnpress-scorm' ),
						'backToList'   => __( 'Back to List', 'learnpress-scorm' ),
						'previewTitle' => __( 'Preview', 'learnpress-scorm' ),
					),
				),
			)
		);
	}
}

<?php
/**
 * Class ScormMenu
 *
 * @package LearnPress/SCORM
 * @version 1.0.0
 */

namespace LearnPress\Scorm\Menus;

use LearnPress\Scorm\TemplateHooks\Admin\AdminListScormTemplate;
use LP_Abstract_Submenu;
use LP_Request;

defined( 'ABSPATH' ) || exit;

/**
 * Class ScormMenu
 */
class ScormMenu extends LP_Abstract_Submenu {

	/**
	 * ScormMenu constructor.
	 */
	public function __construct() {
		$this->id         = 'learn-press-scorms';
		$this->menu_title = __( 'SCORM', 'learnpress-scorm' );
		$this->page_title = __( 'SCORM', 'learnpress-scorm' );
		$this->priority   = 10;
		$this->capability = 'manage_options';
		$this->callback   = array( $this, 'display' );

		parent::__construct();
	}

	/**
	 * Output page content by loading the list or edit template.
	 *
	 * @return void
	 */
	public function page_content() {
		$this->load_template();
	}

	/**
	 * Load the correct admin template based on the current action.
	 *
	 * @return void
	 */
	protected function load_template() {
		$action   = LP_Request::get_param( 'action', 'list', 'text' );
		$scorm_id = (int) LP_Request::get_param( 'scorm_id', 0, 'int' );

		// Support the ?page=learn-press-scorms&id=[id] URL format.
		if ( ! $scorm_id ) {
			$scorm_id = (int) LP_Request::get_param( 'id', 0, 'int' );
			if ( $scorm_id ) {
				$action = 'edit';
			}
		}

		if ( 'list' === $action ) {
			$paged = LP_Request::get_param( 'paged', 1, 'int' );

			$data = array(
				'is_builder' => false,
				'paged'      => $paged,
			);

			echo AdminListScormTemplate::instance()->html_list_scorm( $data ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

			return;
		}

		$args = array(
			'action'   => $action,
			'scorm_id' => $scorm_id,
		);

		learn_press_get_template(
			'admin/edit-scorm.php',
			$args,
			'learnpress-scorm',
			LP_ADDON_SCORM_PATH . '/templates/'
		);
	}

	/**
	 * Enqueue admin scripts and styles for the SCORM edit/list screens.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		wp_enqueue_style( 'lp-scorm-admin' );
		wp_enqueue_script( 'lp-admin-scorm-js' );
	}
}

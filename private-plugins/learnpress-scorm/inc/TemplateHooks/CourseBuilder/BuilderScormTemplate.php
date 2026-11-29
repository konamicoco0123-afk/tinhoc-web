<?php
/**
 * Template hooks SCORM in Course Builder.
 *
 * @since 4.0.0
 * @version 1.0.0
 */

namespace LearnPress\Scorm\TemplateHooks\CourseBuilder;

use LearnPress\CourseBuilder\CourseBuilder;
use LearnPress\Helpers\Singleton;
use LearnPress\Scorm\LPAddonScorm;
use LearnPress\Scorm\TemplateHooks\Admin\AdminListScormTemplate;
use LP_Request;

defined( 'ABSPATH' ) || exit;

class BuilderScormTemplate {
	use Singleton;

	/**
	 * Course Builder menu slug handled by this template.
	 */
	const MENU_SLUG = 'scorms';

	public function init(): void {
		add_filter( 'learn-press/course-builder/content/layout', array( $this, 'render_content' ), 10, 3 );
		add_action( 'learn-press/course-builder/head', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Render SCORM content area inside Course Builder.
	 *
	 * @param string $content
	 * @param string $menu_current
	 * @param array  $data
	 *
	 * @return string
	 */
	public function render_content( string $content, string $menu_current, array $data = array() ): string {
		if ( self::MENU_SLUG !== $menu_current ) {
			return $content;
		}

		$action   = LP_Request::get_param( 'action', 'list' );
		$scorm_id = LP_Request::get_param( 'scorm_id', 0, 'int' );

		if ( 'list' === $action ) {
			$paged = LP_Request::get_param( 'paged', 1, 'int' );

			$data = array(
				'is_builder' => true,
				'paged'      => $paged,
			);

			return AdminListScormTemplate::instance()->html_list_scorm( $data );
		}

		$args = array(
			'action'     => $action,
			'scorm_id'   => $scorm_id,
			'is_builder' => true,
		);

		ob_start();
		LPAddonScorm::instance()->get_template(
			'admin/edit-scorm.php',
			$args,
			'learnpress-scorm'
		);

		return ob_get_clean();
	}

	/**
	 * Enqueue SCORM admin assets when the Course Builder SCORM tab is active.
	 *
	 * @return void
	 */
	public function enqueue_assets(): void {
		if ( ! CourseBuilder::can_view_course_builder() ) {
			return;
		}

		if ( self::MENU_SLUG !== CourseBuilder::get_menu_current() ) {
			return;
		}

		wp_enqueue_style( 'lp-scorm-admin' );
		wp_enqueue_script( 'lp-admin-scorm-js' );
	}
}

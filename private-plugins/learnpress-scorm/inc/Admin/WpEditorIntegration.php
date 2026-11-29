<?php
/**
 * Enqueues the SCORM picker modal assets for the Classic Editor
 * (media-buttons row), Gutenberg, and the LearnPress Course Builder.
 * The insert button itself is rendered by JavaScript.
 *
 * @since 4.0.0
 * @version 1.0.1
 */

namespace LearnPress\Scorm\Admin;

use LearnPress\Scorm\TemplateHooks\Admin\ScormModalTemplate;

defined( 'ABSPATH' ) || exit;

class WpEditorIntegration {

	/** @var bool True while the LearnPress Course Builder page is being rendered. */
	private bool $is_course_builder_context = false;

	private bool $modal_template_registered = false;

	public function register(): void {
		add_action( 'admin_init', array( $this, 'load_scorm_editor_assets' ) );
		add_action( 'admin_footer', array( $this, 'render_modal_templates' ) );
	}

	/**
	 * Whitelist of post types where the SCORM picker modal is supported.
	 *
	 * @return string[]
	 */
	private function supported_post_types(): array {
		return (array) apply_filters(
			'learn-press-scorm/wp-editor/post-types',
			array( 'post', 'page', 'lp_lesson', 'lp_course', 'lp_quiz' )
		);
	}

	public function load_scorm_editor_assets(): void {
		wp_enqueue_script( 'lp-admin-scorm-js' );
		wp_enqueue_style( 'lp-scorm-admin' );
	}

	public function render_modal_templates(): void {
		echo ( new ScormModalTemplate() )->render_admin_templates();
	}
}

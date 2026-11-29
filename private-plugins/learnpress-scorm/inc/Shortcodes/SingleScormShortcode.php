<?php
/**
 * Single SCORM shortcode.
 *
 * @since 4.0.0
 * @version 1.0.0
 */

namespace LearnPress\Scorm\Shortcodes;

use LearnPress\Helpers\Singleton;
use LearnPress\Scorm\LPAddonScorm;
use LearnPress\Scorm\Models\ScormModel;
use LearnPress\Shortcodes\AbstractShortcode;

defined( 'ABSPATH' ) || exit;

class SingleScormShortcode extends AbstractShortcode {
	use Singleton;

	protected $shortcode_name = 'scorm';

	public function render( $attrs ): string {
		$attrs    = is_array( $attrs ) ? $attrs : array();
		$scorm_id = absint( $attrs['id'] ?? 0 );

		if ( ! $scorm_id ) {
			return '';
		}

		$scorm = ScormModel::find( $scorm_id );

		if ( ! $scorm instanceof ScormModel ) {
			return '';
		}

		if ( 'enable' !== $scorm->status ) {
			return '';
		}

		$this->enqueue_assets();

		ob_start();
		LPAddonScorm::instance()->get_template( 'frontend/single-scorm.php', array( 'scorm' => $scorm ) );

		return ob_get_clean();
	}

	/**
	 * Enqueue frontend player script/style. Only called when the shortcode renders.
	 *
	 * @return void
	 */
	protected function enqueue_assets() {
		wp_enqueue_style( 'lp-scorm-frontend' );
		wp_enqueue_script( 'lp-scorms' );
	}
}

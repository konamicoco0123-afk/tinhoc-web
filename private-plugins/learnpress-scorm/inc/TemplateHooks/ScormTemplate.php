<?php
/**
 * Template hooks Single Course.
 *
 * @since 4.2.3
 * @version 1.0.5
 */

namespace LearnPress\Scorm\TemplateHooks;

use LearnPress\Helpers\Singleton;
use LearnPress\Helpers\Template;
use stdClass;
use Throwable;

defined( 'ABSPATH' ) || exit;

class ScormTemplate {
	use Singleton;

	public function init(): void {}

	/**
	 * HTML toggle enable
	 *
	 * @return string
	 */
	public static function html_toggle_enable( array $data = [] ): string {
		$classes = $data['classes'] ?? '';
		$name    = $data['name'] ?? 'lp_toggle_enable';
		$value   = $data['value'] ?? 0;
		$checked = $value ? 'checked' : '';

		$section = [
			'wrapper'     => sprintf(
				'<label class="lp-toggle-enable %s">',
				$value ? 'is-enabled' : ''
			),
			'input'        => sprintf(
				'<input type="checkbox" class="lp-toggle-enable__input %s"
				name="%s"
				value="%s"
				data-info="%s"
				%s/>',
				esc_attr( $classes ),
				esc_attr( $name ),
				esc_attr( $value ),
				esc_attr( Template::convert_data_to_json( $data ) ),
				esc_attr( $checked )
			),
			'track'        => '<span class="lp-toggle-enable__track"></span>',
			'wrapper-end' => '</label>',
		];

		return Template::combine_components( $section );
	}
}

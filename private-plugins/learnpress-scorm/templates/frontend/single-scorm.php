<?php
/**
 * Shared SCORM player markup.
 *
 * Used by the admin preview (templates/admin/edit-scorm.php) and the
 * frontend [learn_press_scorm id="..."] shortcode.
 *
 * @package learnpress-scorm
 */

use LearnPress\Scorm\Models\ScormModel;
use LearnPress\Scorm\Services\ScormService;

defined( 'ABSPATH' ) || exit;

$scorm = $args['scorm'] ?? null;

if ( ! $scorm instanceof ScormModel ) {
	return;
}

$manifest_content  = $scorm->get_manifest_content();
$scorm_items       = ! empty( $manifest_content )
	? ScormService::instance()->parse_manifest_items( $manifest_content )
	: array();
$scorm_package_url = ! empty( $scorm->package_url )
	? set_url_scheme( $scorm->package_url, is_ssl() ? 'https' : 'http' )
	: '';
?>

<div class="lp-scorm-player-wrap">
<?php if ( ! empty( $scorm_package_url ) && ! empty( $scorm_items ) ) : ?>
	<div
		class="lp-scorm-player"
		data-package-url="<?php echo esc_url( trailingslashit( $scorm_package_url ) ); ?>"
		data-items="<?php echo esc_attr( wp_json_encode( $scorm_items ) ); ?>"
		data-scorm-version="<?php echo esc_attr( $scorm->version ); ?>"
	>
		<iframe
			class="lp-scorm-preview"
			width="100%"
			height="600"
			frameborder="0"
			allowfullscreen
		></iframe>
	</div>
<?php elseif ( ! empty( $scorm_package_url ) && ! empty( $scorm->entry_file ) ) : ?>
	<iframe
		class="lp-scorm-preview"
		src="<?php echo esc_url( trailingslashit( $scorm_package_url ) . $scorm->entry_file ); ?>"
		width="100%"
		height="600"
		frameborder="0"
		allowfullscreen
	></iframe>
<?php endif; ?>
</div>

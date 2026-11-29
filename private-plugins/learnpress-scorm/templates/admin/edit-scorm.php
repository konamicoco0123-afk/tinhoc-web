<?php
/**
 * SCORM package edit/add template.
 *
 * Used by the backend submenu and the Course Builder.
 *
 * @package learnpress-scorm
 */

use LearnPress\Scorm\LPAddonScorm;
use LearnPress\Scorm\Models\ScormModel;
use LearnPress\Scorm\TemplateHooks\ScormTemplate;

wp_enqueue_style( 'lp-scorm-admin' );
wp_enqueue_script( 'lp-admin-scorm-js' );

defined( 'ABSPATH' ) || exit;

$action     = $args['action'] ?? 'add';
$scorm_id   = absint( $args['scorm_id'] ?? 0 );
$is_builder = ! empty( $args['is_builder'] );

$is_edit    = 'edit' === $action && $scorm_id > 0;
$page_title = $is_edit
	? __( 'Edit SCORM Package', 'learnpress-scorm' )
	: __( 'Add SCORM Package', 'learnpress-scorm' );

$scorm    = $is_edit ? ScormModel::find( $scorm_id ) : false;
$back_url = remove_query_arg( array( 'action', 'scorm_id', 'id', 'message' ) );

$wrapper_class  = $is_builder ? 'lp-scorm-admin-wrap lp-scorm-edit lp-cb-content' : 'lp-scorm-admin-wrap lp-scorm-edit';
$header_class   = $is_builder ? 'lp-scorm-admin-header cb-tab-header' : 'lp-scorm-admin-header';
$header_left    = $is_builder ? 'lp-scorm-admin-header-left cb-tab-header__left' : 'lp-scorm-admin-header-left';
$actions_class  = $is_builder ? 'lp-scorm-admin-header-actions cb-tab-header__actions' : 'lp-scorm-admin-header-actions';
$content_class  = $is_builder ? 'lp-scorm-admin-content lp-cb-tab-content' : 'lp-scorm-admin-content';
$panel_class    = $is_builder ? 'lp-cb-tab-panel is-active' : '';
$save_classes   = $is_builder ? 'lp-button cb-btn-update cb-btn-primary cb-btn-main-action lp-scorm-button lp-btn-scorm-save' : 'lp-button button button-primary lp-scorm-button lp-btn-scorm-save';
$delete_classes = $is_builder ? 'lp-button cb-btn-trash lp-scorm-button lp-scorm-delete' : 'lp-button button lp-scorm-button lp-scorm-delete';
$create_classes = $is_builder ? 'lp-button cb-btn-update cb-btn-primary cb-btn-main-action lp-scorm-button lp-scorm-submit' : 'lp-button button button-primary lp-scorm-button lp-scorm-submit';
$back_classes   = $is_builder ? 'lp-button cb-button cb-btn-secondary lp-scorm-button lp-scorm-back' : 'lp-button button lp-scorm-button lp-scorm-back';
?>

<div class="<?php echo esc_attr( $wrapper_class ); ?>" <?php echo $is_builder ? 'data-post-id="' . esc_attr( $scorm_id ) . '"' : ''; ?>>
	<div class="<?php echo esc_attr( $header_class ); ?>">
		<div class="<?php echo esc_attr( $header_left ); ?>">
			<?php if ( $is_builder ) : ?>
				<h1 class="cb-tab-header__title"><?php echo esc_html( $page_title ); ?></h1>
			<?php else : ?>
				<h2><?php echo esc_html( $page_title ); ?></h2>
			<?php endif; ?>
			<a href="<?php echo esc_url( $back_url ); ?>" class="<?php echo esc_attr( $back_classes ); ?>">
				<?php esc_html_e( 'Back to list', 'learnpress-scorm' ); ?>
			</a>
		</div>
		<div class="<?php echo esc_attr( $actions_class ); ?>">
			<?php if ( $is_edit && $scorm instanceof ScormModel ) : ?>
				<button type="button" class="<?php echo esc_attr( $save_classes ); ?>">
					<?php esc_html_e( 'Save', 'learnpress-scorm' ); ?>
				</button>
				<button type="button" class="<?php echo esc_attr( $delete_classes ); ?>"
						data-scorm-id="<?php echo esc_attr( $scorm->get_id() ); ?>"
					<?php echo $is_builder ? ' data-is-builder="1"' : ''; ?>>
					<?php esc_html_e( 'Delete', 'learnpress-scorm' ); ?>
				</button>
			<?php endif; ?>
		</div>
	</div>

	<div class="<?php echo esc_attr( $content_class ); ?>">
		<?php if ( $is_builder ) : ?>
			<div class="<?php echo esc_attr( $panel_class ); ?>">
		<?php endif; ?>
		<?php if ( $is_edit && $scorm instanceof ScormModel ) : ?>
			<form class="lp-scorm-edit-form">
				<input type="hidden" name="action" value="lp_update_scorm" />
				<input type="hidden" name="id_url" value="save-scorm" />
				<input type="hidden" name="scorm_id" value="<?php echo esc_attr( $scorm->get_id() ); ?>" />
				<div class="lp-meta-box">
					<div class="lp-meta-box__inner">
						<div class="lp-meta-box-field">
							<label for="lp_scorm_title">
								<?php esc_html_e( 'Title', 'learnpress-scorm' ); ?>
							</label>
							<input type="text" id="lp_scorm_title" name="title" class="lp-scorm-input lp-scorm-title" value="<?php echo esc_attr( $scorm->title ); ?>" />
						</div>

						<div class="lp-meta-box-field">
							<label>
								<?php esc_html_e( 'Enable/Disable', 'learnpress-scorm' ); ?>
							</label>
							<div class="lp-scorm-status-field">
								<?php
								echo ScormTemplate::html_toggle_enable(
									[
										'name'  => 'status',
										'value' => 'enable' === $scorm->status ? 1 : 0,
									]
								);
								?>
							</div>
						</div>

						<?php if ( ! empty( $scorm->version ) ) : ?>
							<div class="lp-meta-box-field">
								<label for="lp_scorm_version">
									<?php esc_html_e( 'Version', 'learnpress-scorm' ); ?>
								</label>
								<input type="text" id="lp_scorm_version" class="lp-scorm-input lp-scorm-version" value="<?php echo esc_attr( $scorm->version ); ?>" readonly />
							</div>
						<?php endif; ?>

						<div class="lp-meta-box-field">
							<label for="lp_scorm_shortcode">
								<?php esc_html_e( 'Shortcode', 'learnpress-scorm' ); ?>
							</label>
							<div class="lp-scorm-shortcode-field">
								<input type="text" id="lp_scorm_shortcode" class="lp-scorm-input lp-scorm-shortcode" value="[learn_press_scorm id=&quot;<?php echo esc_attr( $scorm->get_id() ); ?>&quot;]" readonly />
								<button type="button" class="button lp-scorm-copy" data-target=".lp-scorm-shortcode">
									<?php esc_html_e( 'Copy', 'learnpress-scorm' ); ?>
								</button>
							</div>
						</div>
					</div>
				</div>

				<?php if ( ! empty( $scorm->package_url ) && ( ! empty( $scorm->manifest ) || ! empty( $scorm->entry_file ) ) ) : ?>
					<div class="lp-scorm-preview-wrap">
						<div class="lp-scorm-preview-action">
							<h3><?php esc_html_e( 'Preview', 'learnpress-scorm' ); ?></h3>
							<button type="button" class="lp-button lp-btn-full-screen-view" data-target-fullscreen=".lp-scorm-player-wrap">
								<?php esc_html_e( 'Full screen', 'learnpress-scorm' ); ?>
							</button>
						</div>
						<?php
						LPAddonScorm::instance()->get_template(
							'frontend/single-scorm.php',
							array( 'scorm' => $scorm )
						);
						?>
					</div>
				<?php endif; ?>
			</form>
		<?php else : ?>
			<form method="post" enctype="multipart/form-data" class="lp-scorm-form lp-scorm-edit-form">
				<input type="hidden" name="lp-load-ajax" value="lp_create_scorm" />
				<?php wp_nonce_field( 'wp_rest', 'nonce' ); ?>
				<?php if ( $is_builder ) : ?>
					<input type="hidden" name="is_builder" value="1" />
				<?php endif; ?>

				<div class="lp-meta-box">
					<div class="lp-meta-box__inner">
						<div class="lp-meta-box-field">
							<label for="lp_scorm_title">
								<?php esc_html_e( 'Title', 'learnpress-scorm' ); ?>
							</label>
							<input type="text" id="lp_scorm_title" name="title" class="lp-scorm-input lp-scorm-title" value="" required />
						</div>

						<div class="lp-meta-box-field lp-scorm-package-field">
							<label for="lp_scorm_package">
								<?php esc_html_e( 'Package File', 'learnpress-scorm' ); ?>
							</label>
							<div class="lp-scorm-package-uploader">
								<input type="file" id="lp_scorm_package" name="lp_scorm_package" class="lp-scorm-input lp-scorm-package" accept=".zip" required onchange="var wrap=this.closest('.lp-scorm-package-uploader'); var el=wrap?wrap.querySelector('.lp-scorm-package-name'):null; var n=this.files&&this.files[0]?this.files[0].name:'<?php echo esc_js( __( 'No file selected', 'learnpress-scorm' ) ); ?>'; if(el) el.textContent=n;" />
								<label for="lp_scorm_package" class="lp-scorm-package-label">
									<span class="lp-scorm-package-icon">
										<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
									</span>
									<span class="lp-scorm-package-text">
										<span class="lp-scorm-package-prompt"><?php esc_html_e( 'Choose ZIP file', 'learnpress-scorm' ); ?></span>
										<span class="lp-scorm-package-name"><?php esc_html_e( 'No file selected', 'learnpress-scorm' ); ?></span>
									</span>
								</label>
							</div>
							<p class="description">
								<?php esc_html_e( 'Upload a SCORM package ZIP file.', 'learnpress-scorm' ); ?>
							</p>
						</div>
					</div>
				</div>

				<p class="submit">
					<button type="submit" class="<?php echo esc_attr( $create_classes ); ?>">
						<?php esc_html_e( 'Create', 'learnpress-scorm' ); ?>
					</button>
				</p>
			</form>
		<?php endif; ?>
		<?php if ( $is_builder ) : ?>
			</div>
		<?php endif; ?>
	</div>
</div>

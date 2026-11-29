<?php
/**
 * Admin modal templates for the SCORM insert-shortcode picker (Classic Editor).
 *
 * @since 4.0.0
 * @version 1.0.0
 */

namespace LearnPress\Scorm\TemplateHooks\Admin;

use LearnPress\Databases\DataBase;
use LearnPress\Helpers\Template;
use LearnPress\Scorm\Models\ScormModel;
use LearnPress\Scorm\Services\ScormService;
use LearnPress\TemplateHooks\TemplateAJAX;
use stdClass;
use Throwable;

defined( 'ABSPATH' ) || exit;

class ScormModalTemplate {
	/**
	 * Allow callback for AJAX security.
	 *
	 * @param array $callbacks
	 *
	 * @return array
	 */
	public static function allow_callback( array $callbacks ): array {
		$callbacks[] = self::class . ':render_scorm_list_ajax';

		return $callbacks;
	}

	/**
	 * Render the SCORM picker list body as a script template.
	 *
	 * Uses TemplateAJAX::load_content_via_ajax() so loadAJAX.js handles
	 * AJAX loading and pagination automatically.
	 *
	 * @return string
	 */
	public function render_admin_templates(): string {
		$search_input = sprintf(
			'<div class="lp-scorm-picker-search">
				<input type="text" class="lp-scorm-search-title" placeholder="%s">
			</div>',
			esc_attr__( 'Search SCORM...', 'learnpress-scorm' )
		);

		$html = TemplateAJAX::load_content_via_ajax(
			array(
				'id_url'             => admin_url( 'list-scorm' ),
				'paged'              => 1,
				'enableScrollToView' => false,
			),
			array(
				'class'  => self::class,
				'method' => 'render_scorm_list_ajax',
			)
		);

		return '<script type="text/template" id="lp-scorm-picker-list-template">' . $search_input . $html . '</script>';
	}

	/**
	 * AJAX callback: render SCORM list (rows + pagination) for a given page.
	 *
	 * @param array $data Must contain 'paged' key (1-based page number).
	 *
	 * @return stdClass { content: string }
	 */
	public static function render_scorm_list_ajax( $data ): stdClass {
		wp_enqueue_style( 'lp-scorm-admin' );
		$content      = new stdClass();
		$paged        = max( 1, (int) ( $data['paged'] ?? 1 ) );
		$search_title = sanitize_text_field( $data['search_title'] ?? '' );
		$total_rows   = 0;

		$args = array(
			'paged'  => $paged,
			'status' => 'enable',
		);

		if ( ! empty( $search_title ) ) {
			$args['title'] = $search_title;
		}

		try {
			$scorms = ScormService::instance()->get_scorms(
				$args,
				$total_rows
			);
		} catch ( Throwable $e ) {
			$content->content = self::error_template_html( $e->getMessage() );

			return $content;
		}

		if ( empty( $scorms ) ) {
			$content->content = self::empty_template_html();

			return $content;
		}

		$rows = array_map(
			function ( ScormModel $scorm ) {
				return self::row_template_html( $scorm );
			},
			$scorms
		);

		$html = '<div class="lp-scorm-picker-list">' . Template::combine_components( $rows ) . '</div>';

		$total_pages = DataBase::get_total_pages( ScormService::SCORM_PER_PAGE, $total_rows );

		if ( $total_pages > 1 ) {
			$html .= Template::instance()->html_pagination(
				array(
					'total_pages' => $total_pages,
					'paged'       => $paged,
				)
			);
		}

		$content->content = $html;

		return $content;
	}

	/**
	 * Render a single SCORM row.
	 *
	 * @param ScormModel $scorm
	 *
	 * @return string
	 */
	private static function row_template_html( ScormModel $scorm ): string {
		$scorm_id    = $scorm->get_id();
		$shortcode   = '[learn_press_scorm id="' . $scorm_id . '"]';
		$preview_url = '';
		$package_url = '';
		$items       = array();
		$entry_file  = $scorm->entry_file;

		if ( ! empty( $scorm->package_url ) && ! empty( $scorm->entry_file ) ) {
			$package_url = set_url_scheme( $scorm->package_url, is_ssl() ? 'https' : 'http' );
			$preview_url = trailingslashit( $package_url ) . $scorm->entry_file;
			$package_url = trailingslashit( $package_url );
			$manifest    = $scorm->get_manifest_content();
			if ( ! empty( $manifest ) ) {
				$items = ScormService::instance()->parse_manifest_items( $manifest );
				$items = is_array( $items ) ? $items : array();
			}
		}

		$edit_url = add_query_arg(
			array(
				'page' => 'learn-press-scorms',
				'id'   => $scorm_id,
			),
			admin_url( 'admin.php' )
		);

		$version_html = '';
		if ( ! empty( $scorm->version ) ) {
			$version_html = sprintf(
				'<span class="lp-scorm-picker-row__version">%s</span>',
				esc_html( $scorm->version )
			);
		}

		$preview_html = '';
		if ( ! empty( $preview_url ) ) {
			$preview_html = sprintf(
				'<button type="button" class="lp-button button lp-scorm-button lp-scorm-picker-row__preview">%s</button>',
				esc_html__( 'Preview', 'learnpress-scorm' )
			);
		}

		$sections = array(
			'row_open'      => sprintf(
				'<div class="lp-scorm-picker-row"
					data-scorm-id="%1$d"
					data-title="%2$s"
					data-shortcode="%3$s"
					data-preview-url="%4$s"
					data-package-url="%5$s"
					data-items="%6$s"
					data-scorm-version="%7$s"
					data-entry-file="%8$s">',
				esc_attr( $scorm_id ),
				esc_attr( $scorm->title ),
				esc_attr( $shortcode ),
				esc_attr( $preview_url ),
				esc_attr( $package_url ),
				esc_attr( wp_json_encode( $items ) ),
				esc_attr( $scorm->version ),
				esc_attr( $entry_file )
			),
			'info_open'     => '<div class="lp-scorm-picker-row__info">',
			'title'         => sprintf(
				'<div class="lp-scorm-picker-row__title">%s</div>',
				esc_html( $scorm->title )
			),
			'meta_open'     => '<div class="lp-scorm-picker-row__meta">',
			'version'       => $version_html,
			'edit'          => sprintf(
				'<a href="%s" class="lp-scorm-picker-row__edit" target="_blank">%s</a>',
				esc_url( $edit_url ),
				esc_html__( 'Edit', 'learnpress-scorm' )
			),
			'meta_close'    => '</div>',
			'info_close'    => '</div>',
			'actions_open'  => '<div class="lp-scorm-picker-row__actions">',
			'preview'       => $preview_html,
			'insert'        => sprintf(
				'<button type="button"
					class="lp-button button button-primary lp-scorm-button lp-scorm-picker-row__insert"
					data-shortcode="%s">
					%s
				</button>',
				esc_attr( $shortcode ),
				esc_html__( 'Insert', 'learnpress-scorm' )
			),
			'actions_close' => '</div>',
			'row_close'     => '</div>',
		);

		return Template::combine_components( $sections );
	}

	/**
	 * Render the empty state.
	 *
	 * @return string
	 */
	private static function empty_template_html(): string {
		return sprintf(
			'<div class="lp-scorm-picker-state lp-scorm-picker-state--empty">%s</div>',
			esc_html__( 'No SCORM packages found.', 'learnpress-scorm' )
		);
	}

	/**
	 * Render the error state.
	 *
	 * @param string $message Optional error message.
	 *
	 * @return string
	 */
	private static function error_template_html( string $message = '' ): string {
		if ( empty( $message ) ) {
			$message = __( 'Failed to load SCORM packages.', 'learnpress-scorm' );
		}

		return sprintf(
			'<div class="lp-scorm-picker-state lp-scorm-picker-state--error">%s</div>',
			esc_html( $message )
		);
	}
}

<?php
/**
 * Template hooks SCORM admin list.
 *
 * @since 4.0.0
 * @version 1.0.0
 */

namespace LearnPress\Scorm\TemplateHooks\Admin;

use Exception;
use LearnPress\CourseBuilder\CourseBuilder;
use LearnPress\Databases\DataBase;
use LearnPress\Helpers\LPDateTime;
use LearnPress\Helpers\Singleton;
use LearnPress\Helpers\Template;
use LearnPress\Scorm\Models\ScormModel;
use LearnPress\Scorm\Services\ScormService;
use LearnPress\Scorm\TemplateHooks\ScormTemplate;
use LearnPress\TemplateHooks\TemplateAJAX;
use stdClass;
use Throwable;

defined( 'ABSPATH' ) || exit;

class AdminListScormTemplate {
	use Singleton;

	/**
	 * Items per page in the list.
	 *
	 * @var int
	 */
	const PER_PAGE = 5;

	public function init(): void {
		add_filter( 'lp/rest/ajax/allow_callback', array( self::class, 'allow_callback' ) );
	}

	/**
	 * Register AJAX callback for loading the SCORM list.
	 *
	 * @param array $callbacks List of allowed callbacks.
	 *
	 * @return array
	 */
	public static function allow_callback( array $callbacks ): array {
		$callbacks[] = self::class . ':render_list_scorm';

		return $callbacks;
	}

	/**
	 * Render the full SCORM list markup (wrapper, header, filter, AJAX-loadable table + pagination).
	 *
	 * @param array $data { is_builder, paged, title, status }
	 *
	 * @return string
	 */
	public function html_list_scorm( array $data ): string {
		$is_builder = ! empty( $data['is_builder'] );
		$title      = $data['title'] ?? '';
		$status     = $data['status'] ?? 'all';

		$builder_base = $is_builder ? CourseBuilder::get_tab_link( 'scorms' ) : '';

		if ( $is_builder ) {
			$add_new_url = add_query_arg( array( 'action' => 'add' ), $builder_base );
		} else {
			$add_new_url = add_query_arg(
				array( 'action' => 'add' ),
				remove_query_arg( array( 'scorm_id', 'message' ) )
			);
		}

		$wrapper_class = 'lp-scorm-admin-wrap lp-scorm-list';
		$header_class  = $is_builder ? 'lp-scorm-admin-header cb-tab-header' : 'lp-scorm-admin-header';
		$add_classes   = $is_builder ? 'lp-button cb-btn-add-new lp-scorm-add-new' : 'lp-button button button-primary lp-scorm-button lp-scorm-add-new';

		$title_html = $is_builder
			? sprintf( '<h2 class="lp-cb-tab__title">%s</h2>', esc_html__( 'SCORM Packages', 'learnpress-scorm' ) )
			: sprintf( '<h2>%s</h2>', esc_html__( 'SCORM Packages', 'learnpress-scorm' ) );

		$sections = array(
			'wrap'    => sprintf( '<div class="%s">', esc_attr( $wrapper_class ) ),
			'header'  => sprintf( '<div class="%s">', esc_attr( $header_class ) ),
			'title'         => $title_html,
			'add_new'       => sprintf(
				'<a href="%1$s" class="%2$s">%3$s</a>',
				esc_url( $add_new_url ),
				esc_attr( $add_classes ),
				esc_html__( 'Add New', 'learnpress-scorm' )
			),
			'header_end'    => '</div>',
			'content'       => '',
			'wrap_end'      => '</div>',
		);

		try {
			$result       = self::render_list_scorm( $data );
			$ajax_content = TemplateAJAX::load_content_via_ajax(
				array(
					'id_url'                  => 'list-scorms',
					'paged'                   => 1,
					'enableScrollToView'      => false,
					'html_no_load_ajax_first' => $result->content,
					'is_builder'              => $is_builder,
				),
				array(
					'class'  => self::class,
					'method' => 'render_list_scorm',
				)
			);

			$content_section = array(
				'filter'      => $this->html_filter(
					array(
						'title'  => $title,
						'status' => $status,
					)
				),
				'wrap' => '<div class="lp-scorm-list-wrap" style="position: relative">',
				'ajax_content' => $ajax_content,
				'wrap_end' => '</div>',
			);

			$sections['content'] = Template::combine_components( $content_section );
		} catch ( Throwable $e ) {
			$sections['content'] = Template::print_message( $e->getMessage(), 'error', false );
		}

		return Template::combine_components( $sections );
	}

	/**
	 * Render the SCORM list filter form (title, status).
	 *
	 * @param array $args { 'title' => string, 'status' => string } Current filter values.
	 *
	 * @return string
	 */
	public function html_filter( array $args ): string {
		$title  = $args['title'] ?? '';
		$status = $args['status'] ?? 'all';

		$statuses = array(
			'all'     => __( 'All', 'learnpress-scorm' ),
			'enable'  => __( 'Enabled', 'learnpress-scorm' ),
			'disable' => __( 'Disabled', 'learnpress-scorm' ),
		);

		$options_html = '';
		foreach ( $statuses as $value => $label ) {
			$options_html .= sprintf(
				'<option value="%1$s"%2$s>%3$s</option>',
				esc_attr( $value ),
				selected( $status, $value, false ),
				esc_html( $label )
			);
		}

		$sections = array(
			'wrap_start'   => '<form id="lp-scorm-list-filter"
				class="lp-scorm-list-filter lp-form-filter"
				data-target-selector=".lp-target" novalidate>',
			'title_field'  => sprintf(
				'<div class="filter-field"><div class="label">%1$s</div><input type="text" id="lp_scorm_filter_title" name="title" class="lp-scorm-filter-input" value="%2$s"></div>',
				esc_html__( 'Title', 'learnpress-scorm' ),
				esc_attr( $title )
			),
			'status_field' => sprintf(
				'<div class="filter-field">
					<div class="label">%1$s</div>
					<select id="lp_scorm_filter_status" name="status"
						class="lp-scorm-filter-input">%2$s
					</select>
				</div>',
				esc_html__( 'Status', 'learnpress-scorm' ),
				$options_html
			),
			'actions'      => sprintf(
				'<div class="filter-actions">
					<button type="submit" class="lp-button button-primary lp-btn-scorm-filter-submit">%1$s</button>
					<button type="button" class="lp-button button-secondary lp-btn-scorm-filter-reset">%2$s</button>
				</div>',
				esc_html__( 'Filter', 'learnpress-scorm' ),
				esc_html__( 'Reset', 'learnpress-scorm' )
			),
			'wrap_end'     => '</form>',
		);

		return Template::combine_components( $sections );
	}

	/**
	 * Query SCORM packages and render the table + pagination markup (the part reloaded via AJAX
	 * on filter/pagination change).
	 *
	 * @param array $data Arguments passed by loadAJAX.js or direct call.
	 *                    Expected keys: 'is_builder', 'paged', 'title', 'status'.
	 *
	 * @return stdClass { content: string }
	 * @throws Exception
	 */
	public static function render_list_scorm( array $data = [] ): stdClass {
		$content = new stdClass();

		// Check permission
		if ( ! current_user_can( 'manage_options' ) ) {
			throw new Exception( __( 'You do not have permission to view this page.', 'learnpress-scorm' ) );
		}

		$is_builder     = ! empty( $data['is_builder'] );
		$paged          = max( 1, (int) ( $data['paged'] ?? 1 ) );
		$total_rows     = 0;
		$scorms         = ScormService::instance()->get_scorms( $data, $total_rows );
		$num_pages      = DataBase::get_total_pages( ScormService::SCORM_PER_PAGE, $total_rows );
		$builder_base   = $is_builder ? CourseBuilder::get_tab_link( 'scorms' ) : '';
		$delete_classes = $is_builder ? 'lp-button cb-btn-trash lp-scorm-button lp-scorm-delete' : 'lp-button button lp-scorm-button lp-scorm-delete';

		$row_ctx = array(
			'is_builder'     => $is_builder,
			'builder_base'   => $builder_base,
			'delete_classes' => $delete_classes,
		);

		if ( empty( $scorms ) ) {
			$rows_html = sprintf(
				'<tr class="lp-scorm-no-items"><td colspan="6">%s</td></tr>',
				esc_html__( 'No SCORM packages found.', 'learnpress-scorm' )
			);
		} else {
			$rows_html = '';
			foreach ( $scorms as $scorm ) {
				$rows_html .= self::instance()->html_row_scorm( $scorm, $row_ctx );
			}
		}

		$table_section = array(
			'wrap'  => '<div class="lp-table-wrap" style="position: relative">',
			'table_start' => '<table class="lp-list-table lp-scorm-list-table">',
			'thead'       => sprintf(
				'<thead><tr>
					<th class="lp-scorm-column-title">%1$s</th>
					<th class="lp-scorm-column-version">%2$s</th>
					<th class="lp-scorm-column-status">%3$s</th>
					<th class="lp-scorm-column-shortcode">%4$s</th>
					<th class="lp-scorm-column-created-at">%5$s</th>
					<th class="lp-scorm-column-actions">%6$s</th>
				</tr></thead>',
				esc_html__( 'Title', 'learnpress-scorm' ),
				esc_html__( 'SCORM Version', 'learnpress-scorm' ),
				esc_html__( 'Status', 'learnpress-scorm' ),
				esc_html__( 'Shortcode', 'learnpress-scorm' ),
				esc_html__( 'Created At', 'learnpress-scorm' ),
				esc_html__( 'Actions', 'learnpress-scorm' )
			),
			'tbody_start' => '<tbody>',
			'rows'        => $rows_html,
			'tbody_end'   => '</tbody>',
			'table_end'   => '</table>',
			'wrap_end'    => '</div>',
		);

		$pagination_html = '';
		if ( $num_pages > 1 ) {
			$pagination_html = Template::instance()->html_pagination(
				array(
					'paged'       => $paged,
					'total_pages' => $num_pages,
				)
			);
		}

		$sections = array(
			'table'      => Template::combine_components( $table_section ),
			'pagination' => $pagination_html,
		);

		$content->content = Template::combine_components( $sections );

		return $content;
	}

	/**
	 * Render a single SCORM row (<tr>) in the list table.
	 *
	 * @param ScormModel $scormModel SCORM row object with ID, title, version, status, created_at.
	 * @param array $ctx { is_builder: bool, builder_base: string, delete_classes: string }
	 *
	 * @return string
	 */
	public function html_row_scorm( ScormModel $scormModel, array $ctx ): string {
		$is_builder     = ! empty( $ctx['is_builder'] );
		$builder_base   = $ctx['builder_base'] ?? '';
		$delete_classes = $ctx['delete_classes'] ?? '';
		$scorm_id       = absint( $scormModel->ID );

		if ( $is_builder ) {
			$edit_url = add_query_arg(
				array(
					'action'   => 'edit',
					'scorm_id' => $scorm_id,
				),
				$builder_base
			);
		} else {
			$edit_url = add_query_arg(
				array(
					'page' => 'learn-press-scorms',
					'id'   => $scorm_id,
				),
				admin_url( 'admin.php' )
			);
		}

		$shortcode        = '[learn_press_scorm id="' . $scorm_id . '"]';
		$shortcode_field  = 'lp-scorm-shortcode-' . $scorm_id;
		$created_at_local = ! empty( $scormModel->created_at ) ? ( new LPDateTime( $scormModel->created_at ) )->format( LPDateTime::FORMAT_I18N_DATE_TIME ) : '';
		$status_class     = 'enable' === $scormModel->status ? 'lp-scorm-status-enabled' : 'lp-scorm-status-disabled';
		$status_label     = 'enable' === $scormModel->status ? esc_html__( 'Enabled', 'learnpress-scorm' ) : esc_html__( 'Disabled', 'learnpress-scorm' );

		$sections = array(
			'row_start'      => '<tr class="lp-scorm-row">',
			'title'          => sprintf(
				'<td class="lp-scorm-column-title"><a href="%1$s" class="lp-scorm-edit-link">%2$s</a></td>',
				esc_url( $edit_url ),
				esc_html( $scormModel->title )
			),
			'version'        => sprintf( '<td class="lp-scorm-column-version">%s</td>', esc_html( $scormModel->version ) ),
			'status'         => sprintf(
				'<td class="lp-scorm-column-status"><span class="lp-scorm-status-badge %1$s">%2$s</span></td>',
				esc_attr( $status_class ),
				$status_label
			),
			'shortcode'      => sprintf(
				'<td class="lp-scorm-column-shortcode"><div class="lp-scorm-shortcode" style="display: flex; gap: 5px"><input type="text" id="%1$s" class="lp-scorm-shortcode-input" value="%2$s" readonly/><button type="button" class="lp-button button lp-scorm-button lp-scorm-copy" data-target="#%1$s">%3$s</button></div></td>',
				esc_attr( $shortcode_field ),
				esc_attr( $shortcode ),
				esc_html__( 'Copy', 'learnpress-scorm' )
			),
			'created_at'     => sprintf( '<td class="lp-scorm-column-created-at">%s</td>', esc_html( $created_at_local ) ),
			'actions_start'  => '<td class="lp-scorm-column-actions"><div class="lp-scorm-actions">',
			'toggle_enable'  => ScormTemplate::html_toggle_enable(
				[
					'value'          => 'enable' === $scormModel->status ? 1 : 0,
					'scorm_id'       => $scorm_id,
					'ajax_action'    => 'lp_toggle_scorm_status',
				]
			),
			'delete_button'  => sprintf(
				'<button type="button" class="%1$s" data-scorm-id="%2$s"%3$s>%4$s</button>',
				esc_attr( $delete_classes ),
				esc_attr( $scorm_id ),
				$is_builder ? ' data-is-builder="1"' : '',
				esc_html__( 'Delete', 'learnpress-scorm' )
			),
			'actions_end'    => '</div></td>',
			'row_end'        => '</tr>',
		);

		return Template::combine_components( $sections );
	}
}

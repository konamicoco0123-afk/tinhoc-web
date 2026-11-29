<?php
/**
 * SCORM AJAX handler.
 *
 * @since 4.0.0
 * @version 1.0.0
 */

namespace LearnPress\Scorm\Ajax;

use Exception;
use LearnPress\Ajax\AbstractAjax;
use LearnPress\CourseBuilder\CourseBuilder;
use LearnPress\Helpers\Response;
use LearnPress\Scorm\Models\ScormModel;
use LearnPress\Scorm\Services\ScormService;
use LP_Helper;
use LP_Request;
use Throwable;

defined( 'ABSPATH' ) || exit;

class ScormAjax extends AbstractAjax {

	/**
	 * Retrieve request data sent by window.lpAJAXG.fetchAJAX.
	 *
	 * @return array
	 */
	private function get_request_data() {
		$data = LP_Request::get_param( 'data', array(), '', 'post' );
		if ( is_string( $data ) ) {
			$data = LP_Helper::json_decode( $data, true );
		}

		return is_array( $data ) ? $data : array();
	}

	/**
	 * Create a new SCORM package from the edit-scorm form.
	 *
	 * Reads sanitized form data and the uploaded ZIP, then delegates
	 * extraction, manifest parsing, and persistence to ScormService.
	 *
	 * @return void
	 */
	public function lp_create_scorm() {
		$response = new Response();

		try {
			$title = sanitize_text_field( LP_Request::get_param( 'title', '', 'text', 'post' ) );

			if ( empty( $title ) ) {
				throw new Exception( __( 'SCORM title is required.', 'learnpress-scorm' ) );
			}

			$file = $_FILES['lp_scorm_package'] ?? array();
			if ( empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
				throw new Exception( __( 'SCORM package file is required.', 'learnpress-scorm' ) );
			}

			$scorm = ScormService::instance()->create_scorm( array( 'title' => $title ), $file );

			$scorm_id   = $scorm->get_id();
			$is_builder = LP_Request::get_param( 'is_builder', 0, 'int', 'post' );

			if ( $is_builder ) {
				$redirect_url = add_query_arg(
					array(
						'action'   => 'edit',
						'scorm_id' => $scorm_id,
					),
					CourseBuilder::get_tab_link( 'scorms' )
				);
			} else {
				$redirect_url = admin_url( 'admin.php?page=learn-press-scorms&id=' . $scorm_id );
			}

			$shortcode = '[learn_press_scorm id="' . $scorm_id . '"]';

			$response->status             = Response::STATUS_SUCCESS;
			$response->message            = __( 'SCORM package created successfully.', 'learnpress-scorm' );
			$response->data->scorm_id     = $scorm_id;
			$response->data->redirect_url = $redirect_url;
			$response->data->shortcode    = $shortcode;
			$response->data->package_url  = $scorm->package_url;
			$response->data->entry_file   = $scorm->entry_file;
			$response->data->preview_url  = trailingslashit( $scorm->package_url ) . $scorm->entry_file;
		} catch ( Throwable $e ) {
			$response->message = $e->getMessage();
		}

		wp_send_json( $response );
	}

	/**
	 * Update an existing SCORM package (title + status).
	 *
	 * @return void
	 */
	public function lp_update_scorm() {
		$response = new Response();

		try {
			if ( ! current_user_can( 'manage_options' ) ) {
				throw new Exception( __( 'You do not have permission to manage SCORM packages.', 'learnpress-scorm' ) );
			}

			$data     = $this->get_request_data();
			$scorm_id = absint( $data['scorm_id'] ?? 0 );
			if ( ! $scorm_id ) {
				throw new Exception( __( 'Invalid SCORM package ID.', 'learnpress-scorm' ) );
			}

			$title  = sanitize_text_field( $data['title'] ?? '' );
			$status = ! empty( $data['status'] ) ? 'enable' : 'disable';

			$scorm = ScormModel::find( $scorm_id );
			if ( ! $scorm instanceof ScormModel ) {
				throw new Exception( __( 'SCORM package not found.', 'learnpress-scorm' ) );
			}

			$scorm         = ScormService::instance()->update_title( $scorm, $title );
			$scorm->status = $status;
			$scorm->save();

			$response->status         = Response::STATUS_SUCCESS;
			$response->message        = __( 'SCORM package updated successfully.', 'learnpress-scorm' );
			$response->data->scorm_id = $scorm->get_id();
			$response->data->title    = $scorm->title;
			$response->data->status   = $scorm->status;
		} catch ( Throwable $e ) {
			$response->message = $e->getMessage();
		}

		wp_send_json( $response );
	}

	/**
	 * Toggle a SCORM package status between enable and disable.
	 *
	 * @return void
	 */
	public function lp_toggle_scorm_status() {
		$response = new Response();

		try {
			if ( ! current_user_can( 'manage_options' ) ) {
				throw new Exception( __( 'You do not have permission to manage SCORM packages.', 'learnpress-scorm' ) );
			}

			$data     = $this->get_request_data();
			$scorm_id = absint( $data['scorm_id'] ?? 0 );
			$status   = LP_Helper::sanitize_params_submitted( $data['status'] ?? '' );
			if ( ! $scorm_id ) {
				throw new Exception( __( 'Invalid SCORM package ID.', 'learnpress-scorm' ) );
			}

			$scorm = ScormModel::find( $scorm_id );
			if ( ! $scorm instanceof ScormModel ) {
				throw new Exception( __( 'SCORM package not found.', 'learnpress-scorm' ) );
			}

			$scorm->status = $status;
			$scorm->save();

			$response->status         = Response::STATUS_SUCCESS;
			$response->message        = __( 'SCORM package status updated.', 'learnpress-scorm' );
			$response->data->scorm_id = $scorm->get_id();
			$response->data->status   = $scorm->status;
		} catch ( Throwable $e ) {
			$response->message = $e->getMessage();
		}

		wp_send_json( $response );
	}

	/**
	 * Delete a SCORM package (DB record, tracking rows, and files).
	 *
	 * @return void
	 */
	public function lp_delete_scorm() {
		$response = new Response();

		try {
			if ( ! current_user_can( 'manage_options' ) ) {
				throw new Exception( __( 'You do not have permission to manage SCORM packages.', 'learnpress-scorm' ) );
			}

			$data     = $this->get_request_data();
			$scorm_id = absint( $data['scorm_id'] ?? 0 );
			if ( ! $scorm_id ) {
				throw new Exception( __( 'Invalid SCORM package ID.', 'learnpress-scorm' ) );
			}

			$scorm = ScormModel::find( $scorm_id );
			if ( ! $scorm instanceof ScormModel ) {
				throw new Exception( __( 'SCORM package not found.', 'learnpress-scorm' ) );
			}

			ScormService::instance()->delete_scorm( $scorm );

			$is_builder = absint( $data['is_builder'] ?? 0 );
			if ( $is_builder ) {
				$redirect_url = CourseBuilder::get_tab_link( 'scorms' );
			} else {
				$redirect_url = admin_url( 'admin.php?page=learn-press-scorms' );
			}

			$response->status             = Response::STATUS_SUCCESS;
			$response->message            = __( 'SCORM package deleted.', 'learnpress-scorm' );
			$response->data->scorm_id     = $scorm_id;
			$response->data->redirect_url = $redirect_url;
		} catch ( Throwable $e ) {
			$response->message = $e->getMessage();
		}

		wp_send_json( $response );
	}
}

<?php
/**
 * Plugin Name:       Trợ lý học tập FAQ
 * Description:       Chatbot FAQ offline, tự động dùng Groq online khi câu hỏi nằm ngoài FAQ.
 * Version:           0.2.2
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Nhóm bài tập lớn PTPM MNM
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tro-ly-hoc-tap
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Tinhoc_FAQ_Chatbot {

	const VERSION = '0.2.2';

	public static function khoi_tao() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'nap_tai_nguyen' ) );
		add_action( 'wp_ajax_nopriv_tinhoc_chatbot_ask', array( __CLASS__, 'tra_loi_ai' ) );
		add_action( 'wp_ajax_tinhoc_chatbot_ask', array( __CLASS__, 'tra_loi_ai' ) );
	}

	public static function nap_tai_nguyen() {
		if ( is_admin() ) {
			return;
		}

		$url = plugin_dir_url( __FILE__ );
		wp_enqueue_style( 'tinhoc-faq-chatbot', $url . 'assets/chatbot.css', array(), self::VERSION );
		wp_enqueue_script( 'tinhoc-faq-chatbot', $url . 'assets/chatbot.js', array(), self::VERSION, true );
		wp_localize_script(
			'tinhoc-faq-chatbot',
			'TinhocFAQ',
			self::du_lieu()
		);
	}

	private static function du_lieu() {
		$course_url = get_post_type_archive_link( 'lp_course' );
		if ( ! $course_url ) {
			$course_url = home_url( '/courses/' );
		}

		$contact_page = get_page_by_path( 'contact' );
		$contact_url  = $contact_page ? get_permalink( $contact_page ) : home_url( '/contact/' );

		return array(
			'title'       => 'Trợ lý học tập',
			'label'       => 'Mở trợ lý học tập',
			'greeting'    => 'Chào em! Mình có thể giúp tìm thông tin về khóa học, tài liệu và đăng nhập.',
			'placeholder' => 'Nhập câu hỏi thường gặp…',
			'send'        => 'Gửi',
			'note'        => 'FAQ được tra cứu ngay trên thiết bị. Câu hỏi chưa khớp có thể được gửi an toàn đến Groq để trả lời.',
			'fallback'    => 'Mình chưa tìm thấy câu trả lời trong mục FAQ. Em có thể xem danh sách khóa học hoặc liên hệ giáo viên để được hỗ trợ.',
			'ai_loading'  => 'Đang tìm câu trả lời…',
			'ajax_url'    => admin_url( 'admin-ajax.php' ),
			'ai_nonce'    => wp_create_nonce( 'tinhoc_chatbot_ai' ),
			'ai_enabled'  => (bool) self::lay_khoa_groq(),
			'faqs'        => array(
				array(
					'question' => 'Các khóa học có mất phí không?',
					'keywords' => array( 'mất phí', 'miễn phí', 'học phí', 'tốn tiền', 'mất tiền', 'trả phí', 'đóng học phí', 'giá khóa học', 'giá bao nhiêu', 'khóa học có mất phí', 'các khóa học có mất phí', 'có phải trả phí' ),
					'answer'   => 'Không. Hiện tại cả Chủ đề 4A và Chủ đề B đều miễn phí.',
					'links'    => array(
						array(
							'label' => 'Xem các khóa học',
							'url'   => esc_url_raw( $course_url ),
						),
					),
				),
				array(
					'question' => 'Tôi cần chuẩn bị gì?',
					'keywords' => array( 'cần chuẩn bị', 'chuẩn bị gì', 'chuẩn bị máy tính', 'phần mềm cần', 'cần phần mềm nào', 'phần mềm nào', 'cài phần mềm gì', 'dùng phần mềm gì', 'máy tính cần', 'có cần máy tính' ),
					'answer'   => 'Em cần máy tính: Chủ đề 4A cần phần mềm bảng tính; Chủ đề B cần phần mềm làm video. Mở từng khóa học để xem hướng dẫn về công cụ cần chuẩn bị.',
					'links'    => array(
						array(
							'label' => 'Xem các khóa học',
							'url'   => esc_url_raw( $course_url ),
						),
					),
				),
				array(
					'question' => 'Tài liệu học ở đâu?',
					'keywords' => array( 'tài liệu học ở đâu', 'tài liệu ở đâu', 'tài liệu nằm ở đâu', 'tài liệu tải ở đâu', 'bài tập ở đâu', 'xem tài liệu', 'tải tài liệu', 'tải bài tập', 'file bài tập', 'tài liệu bài học', 'tài liệu khóa học', 'tài liệu học tập', 'download tài liệu', 'tài liệu' ),
					'answer'   => 'Mở khóa học và tìm mục Tài liệu học tập hoặc tài liệu trong từng bài. Chủ đề B có tài liệu lý thuyết, thực hành và ôn tập.',
					'links'    => array(
						array(
							'label' => 'Xem các khóa học',
							'url'   => esc_url_raw( $course_url ),
						),
					),
				),
				array(
					'question' => 'Tôi quên mật khẩu thì sao?',
					'keywords' => array( 'quên mật khẩu', 'không nhớ mật khẩu', 'mật khẩu không đúng', 'lấy lại mật khẩu', 'đặt lại mật khẩu', 'đổi mật khẩu', 'mất mật khẩu', 'quên pass' ),
					'answer'   => 'Ở trang đăng nhập, bấm “Quên mật khẩu” để đặt lại. Nếu vẫn cần trợ giúp, em có thể liên hệ giáo viên.',
					'links'    => array(
						array(
							'label' => 'Đặt lại mật khẩu',
							'url'   => esc_url_raw( wp_lostpassword_url() ),
						),
						array(
							'label' => 'Liên hệ giáo viên',
							'url'   => esc_url_raw( $contact_url ),
						),
					),
				),
				array(
					'question' => 'Làm sao để bắt đầu học?',
					'keywords' => array( 'bắt đầu học', 'cách bắt đầu học', 'làm sao để học', 'cách vào học', 'tham gia khóa học', 'đăng ký học', 'không có tài khoản' ),
					'answer'   => 'Vào trang khóa học, chọn Chủ đề 4A hoặc Chủ đề B, mở khóa học rồi đăng nhập và bấm nút tham gia. Nếu chưa có tài khoản hoặc không thấy nút tham gia, liên hệ giáo viên.',
					'links'    => array(
						array(
							'label' => 'Xem các khóa học',
							'url'   => esc_url_raw( $course_url ),
						),
						array(
							'label' => 'Liên hệ giáo viên',
							'url'   => esc_url_raw( $contact_url ),
						),
					),
				),
				array(
					'question' => 'Website có những khóa học nào?',
					'keywords' => array( 'website có khóa học nào', 'website có những khóa học nào', 'có khóa học nào', 'danh sách khóa học', 'khóa học gồm những gì', 'khóa học video' ),
					'answer'   => 'Website hiện có 2 khóa miễn phí: Chủ đề 4A về bảng tính điện tử nâng cao và Chủ đề B về làm quen với phần mềm làm video.',
					'links'    => array(
						array(
							'label' => 'Xem các khóa học',
							'url'   => esc_url_raw( $course_url ),
						),
					),
				),
				array(
					'question' => 'Chủ đề 4A học gì?',
					'keywords' => array( 'chủ đề 4a học gì', 'chủ đề 4a học những gì', 'chủ đề 4a học nội dung gì', 'nội dung chủ đề 4a', 'chủ đề 4a gồm gì', 'chủ đề 4a gồm những gì', 'bảng tính học gì', 'countif', 'sumif' ),
					'answer'   => 'Chủ đề 4A hướng dẫn kiểm soát dữ liệu, dùng COUNTIF để đếm và SUMIF để tính tổng theo điều kiện, rồi kết hợp hàm IF để hoàn thiện bảng quản lý thu chi gia đình.',
					'links'    => array(
						array(
							'label' => 'Xem các khóa học',
							'url'   => esc_url_raw( $course_url ),
						),
					),
				),
				array(
					'question' => 'Chủ đề B học gì?',
					'keywords' => array( 'chủ đề b học gì', 'chủ đề b học những gì', 'chủ đề b học nội dung gì', 'nội dung chủ đề b', 'chủ đề b gồm gì', 'chủ đề b gồm những gì', 'học làm video', 'cắt ghép video', 'dựng video', 'thêm chữ video', 'hiệu ứng video' ),
					'answer'   => 'Chủ đề B hướng dẫn cắt ghép video, thêm chữ và hiệu ứng để em tự dựng một video ngắn. Khóa học có tài liệu lý thuyết, thực hành và ôn tập.',
					'links'    => array(
						array(
							'label' => 'Xem các khóa học',
							'url'   => esc_url_raw( $course_url ),
						),
					),
				),
				array(
					'question' => 'Tôi không vào được bài học?',
					'keywords' => array( 'không vào được bài học', 'không mở được bài', 'không thấy bài học', 'không tham gia được', 'bài học bị khóa', 'khóa học bị khóa', 'không học được', 'nút tham gia' ),
					'answer'   => 'Hãy đăng nhập, mở khóa học và bấm nút tham gia. Nếu vẫn không được, liên hệ giáo viên và gửi kèm ảnh chụp màn hình.',
					'links'    => array(
						array(
							'label' => 'Liên hệ giáo viên',
							'url'   => esc_url_raw( $contact_url ),
						),
					),
				),
			),
			'fallback_links' => array(
				array(
					'label' => 'Xem các khóa học',
					'url'   => esc_url_raw( $course_url ),
				),
				array(
					'label' => 'Liên hệ giáo viên',
					'url'   => esc_url_raw( $contact_url ),
				),
			),
		);
	}

	private static function lay_khoa_groq() {
		if ( defined( 'GROQ_API_KEY' ) && is_string( GROQ_API_KEY ) ) {
			return trim( GROQ_API_KEY );
		}

		$environment_key = getenv( 'GROQ_API_KEY' );
		return is_string( $environment_key ) ? trim( $environment_key ) : '';
	}

	public static function tra_loi_ai() {
		check_ajax_referer( 'tinhoc_chatbot_ai', 'nonce' );

		$question = isset( $_POST['question'] ) ? sanitize_text_field( wp_unslash( $_POST['question'] ) ) : '';
		$question = trim( mb_substr( $question, 0, 300 ) );
		if ( '' === $question ) {
			wp_send_json_error( array( 'message' => 'Vui lòng nhập câu hỏi.' ), 400 );
		}

		$api_key = self::lay_khoa_groq();
		if ( '' === $api_key ) {
			wp_send_json_error( array( 'message' => 'AI online chưa được cấu hình.' ), 503 );
		}

		$ip_address = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$rate_key   = 'tinhoc_groq_' . md5( $ip_address );
		$request_count = (int) get_transient( $rate_key );
		if ( $request_count >= 10 ) {
			wp_send_json_error( array( 'message' => 'Bạn đã vượt giới hạn 10 câu AI trong một giờ. Hãy thử lại sau.' ), 429 );
		}
		set_transient( $rate_key, $request_count + 1, HOUR_IN_SECONDS );

		$data = self::du_lieu();
		$faq_context = array();
		foreach ( $data['faqs'] as $faq ) {
			$faq_context[] = array(
				'question' => $faq['question'],
				'answer'   => $faq['answer'],
			);
		}

		$system_prompt = 'Bạn là trợ lý hỗ trợ học tin học trên website khóa học. Ưu tiên thông tin trong danh sách FAQ được cung cấp. Hãy tự tin trả lời ngắn gọn các kiến thức tin học cơ bản bằng tiếng Việt, đặc biệt là Excel, bảng tính, biểu đồ, tài liệu và làm video. Có thể dùng kiến thức chung của bạn để giải thích khái niệm và liệt kê ví dụ. Không bịa đặt tên khóa học, học phí hoặc thông tin quản trị cụ thể chưa có trong FAQ. Không quá 4 câu.';
		$messages = array(
			array(
				'role'    => 'system',
				'content' => $system_prompt . "\nDanh sách FAQ:\n" . wp_json_encode( $faq_context, JSON_UNESCAPED_UNICODE ),
			),
			array(
				'role'    => 'user',
				'content' => $question,
			),
		);

		$response = wp_remote_post(
			'https://api.groq.com/openai/v1/chat/completions',
			array(
				'timeout' => 20,
				'headers' => array(
					'Authorization' => 'Bearer ' . $api_key,
					'Content-Type'  => 'application/json',
				),
				'body' => wp_json_encode(
					array(
						'model'       => 'openai/gpt-oss-20b',
						'messages'    => $messages,
						'temperature' => 0.1,
						'max_tokens'  => 300,
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => 'Không thể kết nối AI lúc này.' ), 502 );
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $status_code < 200 || $status_code >= 300 || ! is_array( $body ) ) {
			$error_code = is_array( $body ) && isset( $body['error']['code'] )
				? sanitize_text_field( (string) $body['error']['code'] )
				: '';
			$error_type = is_array( $body ) && isset( $body['error']['type'] )
				? sanitize_text_field( (string) $body['error']['type'] )
				: '';

			error_log(
				sprintf(
					'Tinhoc FAQ: Groq request failed (HTTP %d, code %s, type %s).',
					$status_code,
					$error_code ?: 'unknown',
					$error_type ?: 'unknown'
				)
			);

			if ( 401 === $status_code || 403 === $status_code ) {
				wp_send_json_error( array( 'message' => 'Khóa API Groq không hợp lệ hoặc không có quyền truy cập.' ), 502 );
			}
			if ( 429 === $status_code ) {
				wp_send_json_error( array( 'message' => 'Groq đã đạt giới hạn miễn phí hoặc hạn mức. Vui lòng thử lại sau.' ), 429 );
			}
			if ( 400 === $status_code || 404 === $status_code ) {
				wp_send_json_error( array( 'message' => 'Mô hình Groq không còn khả dụng hoặc yêu cầu không hợp lệ.' ), 502 );
			}
			wp_send_json_error( array( 'message' => 'Dịch vụ AI đang tạm gián đoạn.' ), 502 );
		}

		$answer = isset( $body['choices'][0]['message']['content'] ) ? trim( (string) $body['choices'][0]['message']['content'] ) : '';
		if ( '' === $answer ) {
			wp_send_json_error( array( 'message' => 'Dịch vụ AI không trả lời được câu hỏi này.' ), 502 );
		}

		wp_send_json_success( array( 'answer' => sanitize_text_field( $answer ) ) );
	}
}

add_action( 'plugins_loaded', array( 'Tinhoc_FAQ_Chatbot', 'khoi_tao' ) );

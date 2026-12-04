<?php
/**
 * Plugin Name:       Trợ lý học tập FAQ
 * Description:       Chatbot tra cứu câu hỏi thường gặp ngay trên thiết bị, không cần API hoặc Internet.
 * Version:           0.1.3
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

	const VERSION = '0.1.3';

	public static function khoi_tao() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'nap_tai_nguyen' ) );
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
			'note'        => 'Câu hỏi được tra cứu ngay trên thiết bị; không gửi đi nơi khác.',
			'fallback'    => 'Mình chưa tìm thấy câu trả lời trong mục FAQ. Em có thể xem danh sách khóa học hoặc liên hệ giáo viên để được hỗ trợ.',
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
}

add_action( 'plugins_loaded', array( 'Tinhoc_FAQ_Chatbot', 'khoi_tao' ) );

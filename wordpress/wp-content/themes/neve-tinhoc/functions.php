<?php
/**
 * Child theme Neve Tin học.
 *
 * @package neve-tinhoc
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Nạp style.css của child theme sau style của Neve.
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'neve-tinhoc', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
	},
	20
);

/**
 * Trả về tên file trong pages/ ứng với trang đang xem (không có đuôi .html).
 * Trả về chuỗi rỗng nếu trang đó không do child theme quản lý.
 */
function tinhoc_page_name() {
	if ( is_front_page() ) {
		return 'home';
	}
	if ( is_page( 'about' ) ) {
		return 'about';
	}
	if ( is_page( 'contact' ) ) {
		return 'contact';
	}
	return '';
}

/**
 * Nếu có file pages/<tên>.html thì dùng nó thay cho nội dung lưu trong database.
 * Không có file thì giữ nguyên nội dung cũ, nên bật theme không làm hỏng trang.
 */
add_filter(
	'the_content',
	function ( $content ) {
		if ( is_admin() || ! is_singular( 'page' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$name = tinhoc_page_name();
		if ( '' === $name ) {
			return $content;
		}
		$file = get_stylesheet_directory() . '/pages/' . $name . '.html';
		if ( ! is_readable( $file ) ) {
			return $content;
		}
		// Ưu tiên 99 để chạy sau wpautop, tránh WordPress chèn thêm thẻ <p>, <br>.
		return file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	},
	99
);

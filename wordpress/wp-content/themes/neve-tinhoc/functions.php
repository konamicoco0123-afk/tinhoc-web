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
		// Font Be Vietnam Pro (Google Fonts). Bỏ dòng này nếu cần chạy hoàn toàn offline.
		wp_enqueue_style( 'neve-tinhoc-font', 'https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;700;800&display=swap', array(), null );
		wp_enqueue_style( 'neve-tinhoc', get_stylesheet_uri(), array( 'neve-tinhoc-font' ), wp_get_theme()->get( 'Version' ) );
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
		$raw = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		// Phòng khi file bị lưu sai bảng mã (PowerShell hay lưu UTF-16 có BOM).
		if ( "\xFF\xFE" === substr( $raw, 0, 2 ) && function_exists( 'mb_convert_encoding' ) ) {
			$raw = mb_convert_encoding( substr( $raw, 2 ), 'UTF-8', 'UTF-16LE' );
		} elseif ( "\xEF\xBB\xBF" === substr( $raw, 0, 3 ) ) {
			$raw = substr( $raw, 3 );
		}
		return $raw;
	},
	99
);

add_filter(
	'the_content',
	function ( $content ) {
		if ( is_admin() || ! is_singular( 'lp_course' ) ) {
			return $content;
		}

		$course = get_queried_object();
		$current_post = get_post();
		if (
			! $course instanceof WP_Post ||
			! $current_post instanceof WP_Post ||
			$current_post->ID !== $course->ID ||
			'chu-de-4a-su-dung-bang-tinh-dien-tu-nang-cao' !== $course->post_name
		) {
			return $content;
		}

		$file = get_stylesheet_directory() . '/courses/chu-de-4a.html';
		if ( ! is_readable( $file ) ) {
			return $content;
		}

		$course_content = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		return do_shortcode( $course_content );
	},
	99
);

add_filter(
	'the_content',
	function ( $content ) {
		return str_replace(
			array(
				'http://192.168.61.128/wp-content/uploads/',
				'http://100.121.222.96/wp-content/uploads/',
				'http://localhost:8080/wp-content/uploads/',
			),
			content_url( '/uploads/' ),
			$content
		);
	},
	100
);

add_filter(
	'the_content',
	function ( $content ) {
		$uploads      = wp_upload_dir();
		$uploads_path = untrailingslashit( wp_parse_url( $uploads['baseurl'], PHP_URL_PATH ) );
		$uploads_dir  = trailingslashit( wp_normalize_path( $uploads['basedir'] ) );

		return preg_replace_callback(
			'~<a\b(?![^>]*\bdownload(?:\s|=|>))[^>]*\bhref=(["\'])([^"\']+\.docx)(?:\?[^"\']*)?\1[^>]*>(.*?)</a>~is',
			function ( $matches ) use ( $uploads, $uploads_path, $uploads_dir ) {
				$document_url  = html_entity_decode( $matches[2], ENT_QUOTES, 'UTF-8' );
				$document_path = rawurldecode( (string) wp_parse_url( $document_url, PHP_URL_PATH ) );
				if ( 0 !== strpos( $document_path, $uploads_path . '/' ) ) {
					return $matches[0];
				}

				$relative_path = substr( $document_path, strlen( $uploads_path ) + 1 );
				$pdf_relative  = preg_replace( '/\.docx$/i', '.pdf', $relative_path );
				$pdf_path      = wp_normalize_path( $uploads_dir . $pdf_relative );
				if ( 0 !== strpos( $pdf_path, $uploads_dir ) || ! is_file( $pdf_path ) ) {
					return $matches[0];
				}

				$label = trim( wp_strip_all_tags( $matches[3] ) );
				if ( '' === $label ) {
					$label = 'Tài liệu';
				}

				return sprintf(
					'<span class="th-document-links"><a href="%1$s" target="_blank" rel="noopener">%2$s</a><a href="%3$s" download data-th-file-download>%4$s</a></span>',
					esc_url( preg_replace( '/\.docx$/i', '.pdf', $document_url ) ),
					esc_html( 'Xem ' . $label . ' (PDF)' ),
					esc_url( $document_url ),
					esc_html( 'Tải bản Word' )
				);
			},
			$content
		);
	},
	110
);

add_action(
	'wp_footer',
	function () {
		if ( ! is_singular( 'lp_course' ) ) {
			return;
		}
		echo '<script>
			(function () {
				var mobile = window.matchMedia("(max-width: 820px)");
				var toggle = document.getElementById("sidebar-toggle");
				if (!toggle) return;
				if (mobile.matches && !toggle.checked) toggle.click();
				document.body.classList.toggle("mobile-curriculum-open", mobile.matches && !toggle.checked);
				toggle.addEventListener("change", function () {
					document.body.classList.toggle("mobile-curriculum-open", mobile.matches && !toggle.checked);
				});
			})();
		</script>';
	},
	100
);

add_filter(
	'theme_mod_footer_copyright_content',
	function () {
		return '&copy; ' . gmdate( 'Y' ) . ' Tinhocchuyennghiep · Học Tin học miễn phí.';
	}
);

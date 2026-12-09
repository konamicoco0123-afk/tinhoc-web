<?php
/**
 * Xuất ngân hàng câu hỏi ra tệp CSV (UTF-8) để mở bằng Excel.
 * Chỉ đọc dữ liệu, không thay đổi cơ sở dữ liệu (trừ việc gán UUID cho câu chưa có).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Số cột đáp án tối đa trong tệp. Câu có nhiều đáp án hơn sẽ bị cắt bớt.
const TNH_MAX_DAP_AN = 8;

/**
 * Danh sách cột của tệp xuất, theo đúng thứ tự.
 */
function tnh_cot_xuat() {
	$cot = array(
		'uuid',
		'loai',
		'tieu_de',
		'diem',
		'goi_y',
		'loi_giai',
		'chu_de',
		'muc_do',
		'lop',
		'cau_dien_khuyet',
	);
	for ( $i = 1; $i <= TNH_MAX_DAP_AN; $i++ ) {
		$cot[] = 'dap_an_' . $i;
	}
	$cot[] = 'dap_an_dung';
	return $cot;
}

/**
 * Bỏ thẻ HTML, đổi &agrave; ... về chữ thường, gọn khoảng trắng.
 */
function tnh_lam_sach( $chuoi ) {
	$chuoi = wp_strip_all_tags( (string) $chuoi );
	$chuoi = html_entity_decode( $chuoi, ENT_QUOTES, 'UTF-8' );
	$chuoi = str_replace( "\xC2\xA0", ' ', $chuoi );
	return trim( $chuoi );
}

/**
 * Đổi [fib fill="Excel" id="..."] thành {{Excel}}.
 */
function tnh_chuyen_cho_trong( $chuoi ) {
	return preg_replace_callback(
		'/\[fib\s+([^\]]*)\]/',
		function ( $m ) {
			if ( preg_match( '/fill="([^"]*)"/', $m[1], $f ) ) {
				$fill = html_entity_decode( $f[1], ENT_QUOTES, 'UTF-8' );
				preg_match( '/^(\s*)(.*?)(\s*)$/su', $fill, $p );
				return $p[1] . '{{' . $p[2] . '}}' . $p[3];
			}
			return '{{}}';
		},
		(string) $chuoi
	);
}

/**
 * Lấy tên các mục phân loại của một câu hỏi, nối bằng " | ".
 */
function tnh_ten_phan_loai( $post_id, $taxonomy ) {
	$ten = wp_get_post_terms( $post_id, $taxonomy, array( 'fields' => 'names' ) );
	if ( is_wp_error( $ten ) || empty( $ten ) ) {
		return '';
	}
	return implode( ' | ', array_map( 'tnh_lam_sach', $ten ) );
}

/**
 * Chặn Excel hiểu ô văn bản là công thức (=, +, -, @).
 */
function tnh_chong_cong_thuc( $gia_tri ) {
	$gia_tri = (string) $gia_tri;
	if ( preg_match( '/^[=+\-@\t\r]/', $gia_tri ) ) {
		return "'" . $gia_tri;
	}
	return $gia_tri;
}

/**
 * Tạo một dòng dữ liệu cho một câu hỏi.
 */
function tnh_dong_xuat( $post_id ) {
	global $wpdb;

	$uuid = get_post_meta( $post_id, '_tinhoc_uuid', true );
	if ( ! $uuid ) {
		tnh_gan_uuid( $post_id );
		$uuid = get_post_meta( $post_id, '_tinhoc_uuid', true );
	}

	$loai = get_post_meta( $post_id, '_lp_type', true );

	$dong = array(
		'uuid'            => $uuid,
		'loai'            => $loai,
		'tieu_de'         => tnh_lam_sach( get_post_field( 'post_title', $post_id ) ),
		'diem'            => get_post_meta( $post_id, '_lp_mark', true ),
		'goi_y'           => tnh_lam_sach( get_post_meta( $post_id, '_lp_hint', true ) ),
		'loi_giai'        => tnh_lam_sach( get_post_meta( $post_id, '_lp_explanation', true ) ),
		'chu_de'          => tnh_ten_phan_loai( $post_id, 'tinhoc_chu_de' ),
		'muc_do'          => tnh_ten_phan_loai( $post_id, 'tinhoc_muc_do' ),
		'lop'             => tnh_ten_phan_loai( $post_id, 'tinhoc_lop' ),
		'cau_dien_khuyet' => '',
	);
	for ( $i = 1; $i <= TNH_MAX_DAP_AN; $i++ ) {
		$dong[ 'dap_an_' . $i ] = '';
	}
	$dong['dap_an_dung'] = '';

	$bang    = $wpdb->prefix . 'learnpress_question_answers';
	$dap_an  = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT title, is_true FROM {$bang} WHERE question_id = %d ORDER BY `order` ASC, question_answer_id ASC",
			$post_id
		)
	);

	if ( 'fill_in_blanks' === $loai ) {
		$cac_dong = array();
		foreach ( (array) $dap_an as $r ) {
			$cac_dong[] = tnh_lam_sach( tnh_chuyen_cho_trong( $r->title ) );
		}
		$dong['cau_dien_khuyet'] = implode( "\n", $cac_dong );
	} else {
		$dung = array();
		foreach ( (array) $dap_an as $vi_tri => $r ) {
			$so = $vi_tri + 1;
			if ( $so > TNH_MAX_DAP_AN ) {
				break;
			}
			$dong[ 'dap_an_' . $so ] = tnh_lam_sach( $r->title );
			if ( 'yes' === $r->is_true ) {
				$dung[] = $so;
			}
		}
		$dong['dap_an_dung'] = implode( ',', $dung );
	}

	$ket_qua = array();
	foreach ( tnh_cot_xuat() as $cot ) {
		$ket_qua[] = tnh_chong_cong_thuc( $dong[ $cot ] );
	}
	return $ket_qua;
}

/**
 * Xử lý yêu cầu tải tệp.
 */
function tnh_xuat_csv() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Bạn không có quyền thực hiện thao tác này.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'tnh_xuat' );

	$ids = get_posts( array(
		'post_type'      => TNH_POST_TYPE,
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'ID',
		'order'          => 'ASC',
		'fields'         => 'ids',
	) );

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="ngan-hang-cau-hoi-' . wp_date( 'Ymd-Hi' ) . '.csv"' );

	$out = fopen( 'php://output', 'w' );
	// BOM để Excel/WPS đọc đúng tiếng Việt.
	fwrite( $out, "\xEF\xBB\xBF" );
	fputcsv( $out, tnh_cot_xuat() );
	foreach ( $ids as $id ) {
		fputcsv( $out, tnh_dong_xuat( $id ) );
	}
	fclose( $out );
	exit;
}
add_action( 'admin_post_tnh_xuat', 'tnh_xuat_csv' );

/**
 * Menu: Công cụ → Ngân hàng câu hỏi.
 */
function tnh_them_menu() {
	add_management_page(
		'Ngân hàng câu hỏi',
		'Ngân hàng câu hỏi',
		'manage_options',
		'tinhoc-ngan-hang',
		'tnh_trang_quan_ly'
	);
}
add_action( 'admin_menu', 'tnh_them_menu' );

function tnh_trang_quan_ly() {
	$so       = (int) wp_count_posts( TNH_POST_TYPE )->publish;
	$lien_ket = wp_nonce_url( admin_url( 'admin-post.php?action=tnh_xuat' ), 'tnh_xuat' );

	echo '<div class="wrap">';
	echo '<h1>Ngân hàng câu hỏi</h1>';
	echo '<p>Hiện có <strong>' . esc_html( $so ) . '</strong> câu hỏi đã xuất bản.</p>';
	echo '<h2>Xuất ra Excel</h2>';
	echo '<p>Tải tệp CSV (UTF-8) chứa toàn bộ câu hỏi đã xuất bản. Mở bằng Excel.</p>';
	echo '<p><a class="button button-primary" href="' . esc_url( $lien_ket ) . '">Tải tệp CSV</a></p>';
	echo '</div>';
}
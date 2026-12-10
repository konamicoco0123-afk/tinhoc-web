<?php
/**
 * Tạo đề kiểm tra tự động từ ngân hàng câu hỏi (ma trận đề: chủ đề × mức độ nhận thức × số câu).
 *
 * Mỗi mã đề là một Quiz (lp_quiz) của LearnPress, được tạo ở trạng thái NHÁP để giáo viên xem lại
 * rồi mới xuất bản. Việc làm bài, chấm điểm, lưu kết quả do LearnPress đảm nhiệm.
 * Ma trận được lưu kèm đề (meta _tnh_ma_tran) để dùng lại cho lần sau.
 *
 * Phải nạp sau tinhoc-ngan-hang-cau-hoi.php (dùng hằng TNH_POST_TYPE và các phân loại).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const TNH_DE_TRANG    = 'tinhoc-tao-de';
const TNH_DE_META     = '_tnh_ma_tran';
const TNH_DE_QUIZ     = 'lp_quiz';
const TNH_DE_TOI_DA   = 10; // số mã đề tối đa cho mỗi lần tạo

/* ------------------------------------------------------------------------
 * Dữ liệu: nhóm câu hỏi theo (chủ đề, mức độ)
 * --------------------------------------------------------------------- */

function tnh_de_ban_do_term( $ids, $taxonomy ) {
	$ban_do = array();
	if ( ! $ids ) {
		return $ban_do;
	}
	$rows = wp_get_object_terms( $ids, $taxonomy, array( 'fields' => 'all_with_object_id' ) );
	if ( is_wp_error( $rows ) ) {
		return $ban_do;
	}
	foreach ( $rows as $r ) {
		$ban_do[ (int) $r->object_id ][] = (int) $r->term_id;
	}
	return $ban_do;
}

/**
 * Các câu hỏi đã xuất bản, nhóm theo [chủ đề][mức độ] (0 = chưa gán). Lọc theo lớp nếu $lop_id > 0.
 * Một câu gán nhiều chủ đề/mức độ sẽ xuất hiện ở nhiều ô; khi bốc đề mỗi câu chỉ được chọn một lần.
 *
 * @return array [ cd_id => [ md_id => [ question_id, ... ] ] ]
 */
function tnh_de_lay_nhom( $lop_id ) {
	$args = array(
		'post_type'      => TNH_POST_TYPE,
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'orderby'        => 'ID',
		'order'          => 'ASC',
		'no_found_rows'  => true,
	);
	if ( $lop_id > 0 ) {
		$args['tax_query'] = array(
			array(
				'taxonomy' => 'tinhoc_lop',
				'field'    => 'term_id',
				'terms'    => array( (int) $lop_id ),
			),
		);
	}
	$ids = get_posts( $args );

	$nhom = array();
	if ( ! $ids ) {
		return $nhom;
	}
	$cd = tnh_de_ban_do_term( $ids, 'tinhoc_chu_de' );
	$md = tnh_de_ban_do_term( $ids, 'tinhoc_muc_do' );
	foreach ( $ids as $id ) {
		$ds_cd = isset( $cd[ $id ] ) ? $cd[ $id ] : array( 0 );
		$ds_md = isset( $md[ $id ] ) ? $md[ $id ] : array( 0 );
		foreach ( $ds_cd as $c ) {
			foreach ( $ds_md as $m ) {
				$nhom[ $c ][ $m ][] = $id;
			}
		}
	}
	return $nhom;
}

function tnh_de_ten_term( $term_id, $taxonomy, $mac_dinh ) {
	if ( 0 === (int) $term_id ) {
		return $mac_dinh;
	}
	$t = get_term( (int) $term_id, $taxonomy );
	return ( $t && ! is_wp_error( $t ) ) ? $t->name : '(đã xóa #' . (int) $term_id . ')';
}

/* ------------------------------------------------------------------------
 * Kiểm tra tham số
 * --------------------------------------------------------------------- */

/**
 * @param array $p Dữ liệu biểu mẫu (đã wp_unslash).
 * @return array array( $tham_so, $loi )
 */
function tnh_de_chuan_hoa_tham_so( $p ) {
	$loi = array();
	$tp  = array();

	$tp['ten_de'] = sanitize_text_field( isset( $p['ten_de'] ) ? $p['ten_de'] : '' );
	if ( '' === $tp['ten_de'] ) {
		$loi[] = 'Hãy nhập tên đề.';
	}

	$tp['lop'] = isset( $p['lop'] ) ? max( 0, (int) $p['lop'] ) : 0;

	$gioi_han = array(
		'thoi_gian' => array( 45, 0, 600, 'Thời gian (phút) phải từ 0 đến 600 (0 = không giới hạn).' ),
		'diem_dat'  => array( 50, 0, 100, 'Điểm đạt (%) phải từ 0 đến 100.' ),
		'lam_lai'   => array( 0, 0, 100, 'Số lần làm lại phải từ 0 đến 100 (0 = không cho làm lại).' ),
		'so_ma_de'  => array( 1, 1, TNH_DE_TOI_DA, 'Số mã đề phải từ 1 đến ' . TNH_DE_TOI_DA . '.' ),
	);
	foreach ( $gioi_han as $khoa => $g ) {
		$v = isset( $p[ $khoa ] ) && '' !== trim( (string) $p[ $khoa ] ) ? $p[ $khoa ] : $g[0];
		if ( ! is_numeric( $v ) || (float) $v < $g[1] || (float) $v > $g[2] ) {
			$loi[]       = $g[3];
			$tp[ $khoa ] = $g[0];
		} else {
			$tp[ $khoa ] = (int) $v;
		}
	}

	$tp['khac_cau'] = ! empty( $p['khac_cau'] ) ? 1 : 0;
	$tp['tron_cau'] = ! empty( $p['tron_cau'] ) ? 1 : 0;

	$ma_tran = array();
	if ( isset( $p['so_cau'] ) && is_array( $p['so_cau'] ) ) {
		foreach ( $p['so_cau'] as $cd => $cot ) {
			if ( ! is_array( $cot ) ) {
				continue;
			}
			foreach ( $cot as $md => $n ) {
				$n = (int) $n;
				if ( $n > 0 ) {
					$ma_tran[] = array( 'cd' => max( 0, (int) $cd ), 'md' => max( 0, (int) $md ), 'n' => $n );
				}
			}
		}
	}
	$tp['ma_tran'] = $ma_tran;
	if ( ! $ma_tran ) {
		$loi[] = 'Ma trận đề trống: hãy nhập số câu ít nhất ở một ô.';
	}

	return array( $tp, $loi );
}

/* ------------------------------------------------------------------------
 * Bốc câu hỏi và tạo đề
 * --------------------------------------------------------------------- */

function tnh_de_mo_ta_o( $o ) {
	return tnh_de_ten_term( $o['cd'], 'tinhoc_chu_de', 'chưa gán chủ đề' ) . ' × ' . tnh_de_ten_term( $o['md'], 'tinhoc_muc_do', 'chưa gán mức độ' );
}

/**
 * Kiểm tra mỗi ô của ma trận có đủ câu không.
 *
 * @return string[] Danh sách lỗi (rỗng nếu đủ).
 */
function tnh_de_kiem_tra_du_cau( $nhom, $ma_tran ) {
	$loi = array();
	foreach ( $ma_tran as $o ) {
		$co = isset( $nhom[ $o['cd'] ][ $o['md'] ] ) ? count( $nhom[ $o['cd'] ][ $o['md'] ] ) : 0;
		if ( $o['n'] > $co ) {
			$loi[] = 'Ô "' . tnh_de_mo_ta_o( $o ) . '" cần ' . $o['n'] . ' câu nhưng chỉ có ' . $co . '.';
		}
	}
	return $loi;
}

/**
 * Bốc ngẫu nhiên câu hỏi theo ma trận; mỗi câu chỉ được chọn một lần trong một đề.
 *
 * @return int[]|WP_Error
 */
function tnh_de_boc_cau( $nhom, $ma_tran ) {
	$da_chon = array();
	foreach ( $ma_tran as $o ) {
		$ung_vien = isset( $nhom[ $o['cd'] ][ $o['md'] ] ) ? $nhom[ $o['cd'] ][ $o['md'] ] : array();
		$ung_vien = array_values( array_diff( $ung_vien, $da_chon ) );
		if ( count( $ung_vien ) < $o['n'] ) {
			return new WP_Error( 'tnh_thieu_cau', 'Ô "' . tnh_de_mo_ta_o( $o ) . '" không đủ ' . $o['n'] . ' câu khác nhau (một số câu đã được chọn ở ô khác).' );
		}
		shuffle( $ung_vien );
		$da_chon = array_merge( $da_chon, array_slice( $ung_vien, 0, $o['n'] ) );
	}
	return $da_chon;
}

/**
 * Tạo một Quiz LearnPress (nháp) với danh sách câu hỏi cho trước. Gọi trong giao dịch.
 */
function tnh_de_ghi_quiz( $ten, $ds_cau, $tp, $ma_de ) {
	global $wpdb;

	$id = wp_insert_post(
		wp_slash( array(
			'post_type'   => TNH_DE_QUIZ,
			'post_status' => 'draft',
			'post_title'  => $ten,
			'post_author' => get_current_user_id(),
		) ),
		true
	);
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}

	update_post_meta( $id, '_lp_duration', (int) $tp['thoi_gian'] . ' minute' );
	update_post_meta( $id, '_lp_passing_grade', (string) (int) $tp['diem_dat'] );
	update_post_meta( $id, '_lp_retake_count', (string) (int) $tp['lam_lai'] );
	update_post_meta(
		$id,
		TNH_DE_META,
		wp_slash( array(
			'ten_goc'   => $tp['ten_de'],
			'ma_de'     => $ma_de,
			'lop'       => $tp['lop'],
			'thoi_gian' => $tp['thoi_gian'],
			'diem_dat'  => $tp['diem_dat'],
			'lam_lai'   => $tp['lam_lai'],
			'khac_cau'  => $tp['khac_cau'],
			'tron_cau'  => $tp['tron_cau'],
			'ma_tran'   => $tp['ma_tran'],
			'ngay_tao'  => current_time( 'mysql' ),
		) )
	);

	$bang = $wpdb->prefix . 'learnpress_quiz_questions';
	$wpdb->last_error = '';
	foreach ( array_values( $ds_cau ) as $i => $cau ) {
		$kq = $wpdb->insert(
			$bang,
			array( 'quiz_id' => $id, 'question_id' => (int) $cau, 'question_order' => $i + 1 ),
			array( '%d', '%d', '%d' )
		);
		if ( ! $kq ) {
			throw new RuntimeException( 'Không thêm được câu hỏi vào đề.' . ( $wpdb->last_error ? ' (' . $wpdb->last_error . ')' : '' ) );
		}
	}
	clean_post_cache( $id );
	return $id;
}

/**
 * Tạo các mã đề theo tham số đã chuẩn hóa.
 *
 * @return array|WP_Error array( 'de' => [ array( id, ten, so_cau ) ], 'loi' => [ ... ] )
 */
function tnh_de_tao( $tp ) {
	global $wpdb;

	$nhom = tnh_de_lay_nhom( $tp['lop'] );
	$loi  = tnh_de_kiem_tra_du_cau( $nhom, $tp['ma_tran'] );
	if ( $loi ) {
		return new WP_Error( 'tnh_thieu', implode( ' ', $loi ) );
	}

	$ket_qua   = array( 'de' => array(), 'loi' => array() );
	$bo_goc    = null;
	$tong_ma   = (int) $tp['so_ma_de'];

	for ( $k = 1; $k <= $tong_ma; $k++ ) {
		// Mã đề 1 luôn bốc mới; các mã sau bốc lại hoặc dùng cùng bộ câu tùy lựa chọn.
		if ( null === $bo_goc || $tp['khac_cau'] ) {
			$ds = tnh_de_boc_cau( $nhom, $tp['ma_tran'] );
			if ( is_wp_error( $ds ) ) {
				return $ds;
			}
			$bo_goc = $ds;
		} else {
			$ds = $bo_goc;
		}
		if ( $tp['tron_cau'] ) {
			shuffle( $ds );
		}

		$ten = $tong_ma > 1 ? $tp['ten_de'] . ' - Mã đề ' . $k : $tp['ten_de'];

		$wpdb->query( 'START TRANSACTION' );
		try {
			$id = tnh_de_ghi_quiz( $ten, $ds, $tp, $k );
			$wpdb->query( 'COMMIT' );
			$ket_qua['de'][] = array( 'id' => $id, 'ten' => $ten, 'so_cau' => count( $ds ) );
		} catch ( Throwable $e ) {
			$wpdb->query( 'ROLLBACK' );
			$ket_qua['loi'][] = 'Mã đề ' . $k . ': ' . $e->getMessage();
		}
	}
	return $ket_qua;
}

/* ------------------------------------------------------------------------
 * Giao diện quản trị: Công cụ -> Tạo đề kiểm tra
 * --------------------------------------------------------------------- */

function tnh_de_them_menu() {
	add_management_page( 'Tạo đề kiểm tra', 'Tạo đề kiểm tra', 'manage_options', TNH_DE_TRANG, 'tnh_de_trang' );
}
add_action( 'admin_menu', 'tnh_de_them_menu' );

function tnh_de_url( $them = array() ) {
	return add_query_arg( array_merge( array( 'page' => TNH_DE_TRANG ), $them ), admin_url( 'tools.php' ) );
}

function tnh_de_gia_tri_mac_dinh() {
	return array(
		'ten_de'    => '',
		'lop'       => 0,
		'thoi_gian' => 45,
		'diem_dat'  => 50,
		'lam_lai'   => 0,
		'so_ma_de'  => 1,
		'khac_cau'  => 0,
		'tron_cau'  => 1,
		'ma_tran'   => array(),
	);
}

function tnh_de_trang() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Bạn không có quyền thực hiện thao tác này.', '', array( 'response' => 403 ) );
	}

	echo '<div class="wrap"><h1>Tạo đề kiểm tra</h1>';
	$gt = tnh_de_gia_tri_mac_dinh();

	if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['tnh_de_tao'] ) ) {
		check_admin_referer( 'tnh_de_tao' );
		list( $tp, $loi ) = tnh_de_chuan_hoa_tham_so( wp_unslash( $_POST ) );
		$gt = array_merge( $gt, $tp );
		if ( $loi ) {
			foreach ( $loi as $l ) {
				echo '<div class="notice notice-error"><p>' . esc_html( $l ) . '</p></div>';
			}
		} else {
			$kq = tnh_de_tao( $tp );
			if ( is_wp_error( $kq ) ) {
				echo '<div class="notice notice-error"><p>' . esc_html( $kq->get_error_message() ) . '</p></div>';
			} else {
				tnh_de_hien_ket_qua( $kq );
				$gt = tnh_de_gia_tri_mac_dinh();
			}
		}
	} elseif ( isset( $_GET['dung_lai'] ) ) {
		$meta = get_post_meta( (int) $_GET['dung_lai'], TNH_DE_META, true );
		if ( is_array( $meta ) ) {
			$gt['ten_de'] = isset( $meta['ten_goc'] ) ? $meta['ten_goc'] : '';
			foreach ( array( 'lop', 'thoi_gian', 'diem_dat', 'lam_lai', 'khac_cau', 'tron_cau', 'ma_tran' ) as $k ) {
				if ( isset( $meta[ $k ] ) ) {
					$gt[ $k ] = $meta[ $k ];
				}
			}
			echo '<div class="notice notice-info"><p>Đã nạp lại ma trận của đề "' . esc_html( get_the_title( (int) $_GET['dung_lai'] ) ) . '". Kiểm tra rồi bấm Tạo đề.</p></div>';
		}
	}

	// Lớp đang chọn: ưu tiên tham số trên địa chỉ khi vừa đổi lớp.
	if ( isset( $_GET['lop'] ) && ! isset( $_POST['tnh_de_tao'] ) ) {
		$gt['lop'] = max( 0, (int) $_GET['lop'] );
	}

	tnh_de_form( $gt );
	tnh_de_danh_sach_gan_day();
	echo '</div>';
}

function tnh_de_hien_ket_qua( $kq ) {
	if ( $kq['de'] ) {
		echo '<div class="notice notice-success"><p>Đã tạo <strong>' . esc_html( count( $kq['de'] ) ) . '</strong> đề ở trạng thái <strong>Nháp</strong>. Hãy xem lại rồi xuất bản; để học sinh làm bài, thêm đề vào một bài học/khóa học.</p></div>';
		echo '<table class="widefat striped" style="max-width:800px"><thead><tr><th>Đề</th><th style="width:80px">Số câu</th><th style="width:160px"></th></tr></thead><tbody>';
		foreach ( $kq['de'] as $d ) {
			echo '<tr><td>' . esc_html( $d['ten'] ) . '</td><td>' . esc_html( $d['so_cau'] ) . '</td><td><a class="button" href="' . esc_url( get_edit_post_link( $d['id'], 'raw' ) ) . '">Mở trong LearnPress</a></td></tr>';
		}
		echo '</tbody></table>';
	}
	foreach ( $kq['loi'] as $l ) {
		echo '<div class="notice notice-error"><p>' . esc_html( $l ) . ' (đã hoàn tác đề này)</p></div>';
	}
}

function tnh_de_form( $gt ) {
	$lop_terms = get_terms( array( 'taxonomy' => 'tinhoc_lop', 'hide_empty' => false ) );
	$lop_terms = is_wp_error( $lop_terms ) ? array() : $lop_terms;
	$cd_terms  = get_terms( array( 'taxonomy' => 'tinhoc_chu_de', 'hide_empty' => false ) );
	$cd_terms  = is_wp_error( $cd_terms ) ? array() : $cd_terms;
	$md_terms  = get_terms( array( 'taxonomy' => 'tinhoc_muc_do', 'hide_empty' => false, 'orderby' => 'term_id' ) );
	$md_terms  = is_wp_error( $md_terms ) ? array() : $md_terms;

	$nhom = tnh_de_lay_nhom( (int) $gt['lop'] );
	$duy_nhat = array();
	foreach ( $nhom as $cot ) {
		foreach ( $cot as $ds ) {
			foreach ( $ds as $cau ) {
				$duy_nhat[ $cau ] = true;
			}
		}
	}
	$tong = count( $duy_nhat );

	// Số câu đã nhập (nạp lại).
	$da_nhap = array();
	foreach ( (array) $gt['ma_tran'] as $o ) {
		$da_nhap[ (int) $o['cd'] ][ (int) $o['md'] ] = (int) $o['n'];
	}

	echo '<h2>Bước 1: Chọn lớp</h2>';
	echo '<form method="get" action="' . esc_url( admin_url( 'tools.php' ) ) . '">';
	echo '<input type="hidden" name="page" value="' . esc_attr( TNH_DE_TRANG ) . '">';
	echo '<select name="lop"><option value="0">Tất cả các lớp</option>';
	foreach ( $lop_terms as $t ) {
		echo '<option value="' . esc_attr( $t->term_id ) . '"' . selected( (int) $gt['lop'], (int) $t->term_id, false ) . '>' . esc_html( $t->name ) . '</option>';
	}
	echo '</select> <button class="button">Xem số câu có sẵn</button> ';
	echo '<span>Ngân hàng hiện có <strong>' . esc_html( $tong ) . '</strong> câu hỏi đã xuất bản' . ( (int) $gt['lop'] > 0 ? ' thuộc lớp này' : '' ) . '.</span>';
	echo '</form>';

	echo '<h2>Bước 2: Ma trận đề và thiết lập</h2>';
	echo '<form method="post" action="' . esc_url( tnh_de_url( array( 'lop' => (int) $gt['lop'] ) ) ) . '">';
	wp_nonce_field( 'tnh_de_tao' );
	echo '<input type="hidden" name="lop" value="' . esc_attr( (int) $gt['lop'] ) . '">';

	echo '<table class="form-table" style="max-width:800px"><tbody>';
	echo '<tr><th><label for="ten_de">Tên đề</label></th><td><input type="text" id="ten_de" name="ten_de" class="regular-text" required value="' . esc_attr( $gt['ten_de'] ) . '" placeholder="Ví dụ: Kiểm tra 15 phút - Bảng tính"></td></tr>';
	echo '<tr><th><label for="thoi_gian">Thời gian (phút)</label></th><td><input type="number" id="thoi_gian" name="thoi_gian" min="0" max="600" value="' . esc_attr( $gt['thoi_gian'] ) . '"> <em>0 = không giới hạn</em></td></tr>';
	echo '<tr><th><label for="diem_dat">Điểm đạt (%)</label></th><td><input type="number" id="diem_dat" name="diem_dat" min="0" max="100" value="' . esc_attr( $gt['diem_dat'] ) . '"></td></tr>';
	echo '<tr><th><label for="lam_lai">Số lần làm lại</label></th><td><input type="number" id="lam_lai" name="lam_lai" min="0" max="100" value="' . esc_attr( $gt['lam_lai'] ) . '"> <em>0 = chỉ làm một lần</em></td></tr>';
	echo '<tr><th><label for="so_ma_de">Số mã đề</label></th><td><input type="number" id="so_ma_de" name="so_ma_de" min="1" max="' . esc_attr( TNH_DE_TOI_DA ) . '" value="' . esc_attr( $gt['so_ma_de'] ) . '">';
	echo '<p><label><input type="checkbox" name="tron_cau" value="1"' . checked( $gt['tron_cau'], 1, false ) . '> Trộn thứ tự câu hỏi trong mỗi mã đề</label></p>';
	echo '<p><label><input type="checkbox" name="khac_cau" value="1"' . checked( $gt['khac_cau'], 1, false ) . '> Mỗi mã đề bốc bộ câu khác nhau (bỏ chọn = các mã đề cùng bộ câu, chỉ khác thứ tự)</label></p></td></tr>';
	echo '</tbody></table>';

	echo '<p><strong>Số câu cần lấy ở mỗi ô</strong> (chủ đề × mức độ). Số sau dấu <code>/</code> là số câu hiện có.</p>';
	if ( ! $nhom ) {
		echo '<div class="notice notice-warning inline"><p>Chưa có câu hỏi nào đã xuất bản' . ( (int) $gt['lop'] > 0 ? ' thuộc lớp này' : '' ) . '.</p></div>';
	} else {
		$cot_md = array( 0 => '(chưa gán mức độ)' );
		foreach ( $md_terms as $t ) {
			$cot_md[ (int) $t->term_id ] = $t->name;
		}
		$hang_cd = array( 0 => '(chưa gán chủ đề)' );
		foreach ( $cd_terms as $t ) {
			$hang_cd[ (int) $t->term_id ] = $t->name;
		}
		echo '<div style="overflow-x:auto"><table class="widefat striped" style="width:auto"><thead><tr><th>Chủ đề \\ Mức độ</th>';
		foreach ( $cot_md as $ten ) {
			echo '<th>' . esc_html( $ten ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( $hang_cd as $cd_id => $cd_ten ) {
			$co_du_lieu = isset( $nhom[ $cd_id ] );
			if ( ! $co_du_lieu && 0 === $cd_id ) {
				continue;
			}
			echo '<tr><th>' . esc_html( $cd_ten ) . '</th>';
			foreach ( $cot_md as $md_id => $md_ten ) {
				$n = isset( $nhom[ $cd_id ][ $md_id ] ) ? count( $nhom[ $cd_id ][ $md_id ] ) : 0;
				if ( 0 === $n ) {
					echo '<td style="color:#999">—</td>';
					continue;
				}
				$v = isset( $da_nhap[ $cd_id ][ $md_id ] ) ? $da_nhap[ $cd_id ][ $md_id ] : '';
				echo '<td><input type="number" style="width:64px" min="0" max="' . esc_attr( $n ) . '" name="so_cau[' . esc_attr( $cd_id ) . '][' . esc_attr( $md_id ) . ']" value="' . esc_attr( $v ) . '" placeholder="0"> / ' . esc_html( $n ) . '</td>';
			}
			echo '</tr>';
		}
		echo '</tbody></table></div>';
		echo '<p class="description">Tổng ' . esc_html( $tong ) . ' câu hiện có. Câu chưa gán chủ đề hoặc mức độ nằm ở hàng/cột "(chưa gán)".</p>';
	}

	echo '<p><button type="submit" name="tnh_de_tao" value="1" class="button button-primary">Tạo đề (lưu ở trạng thái Nháp)</button></p>';
	echo '</form>';
}

function tnh_de_danh_sach_gan_day() {
	global $wpdb;
	$ds = get_posts( array(
		'post_type'      => TNH_DE_QUIZ,
		'post_status'    => 'any',
		'posts_per_page' => 15,
		'meta_key'       => TNH_DE_META,
		'orderby'        => 'ID',
		'order'          => 'DESC',
	) );
	if ( ! $ds ) {
		return;
	}
	echo '<hr><h2>Đề đã tạo gần đây</h2>';
	echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>Đề</th><th style="width:90px">Trạng thái</th><th style="width:70px">Số câu</th><th style="width:240px"></th></tr></thead><tbody>';
	foreach ( $ds as $q ) {
		$so = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}learnpress_quiz_questions WHERE quiz_id = %d", $q->ID ) );
		echo '<tr><td>' . esc_html( $q->post_title ) . '</td><td>' . esc_html( 'publish' === $q->post_status ? 'Đã xuất bản' : ( 'draft' === $q->post_status ? 'Nháp' : $q->post_status ) ) . '</td><td>' . esc_html( $so ) . '</td>';
		echo '<td><a class="button" href="' . esc_url( get_edit_post_link( $q->ID, 'raw' ) ) . '">Mở</a> <a class="button" href="' . esc_url( tnh_de_url( array( 'dung_lai' => $q->ID ) ) ) . '">Dùng lại ma trận</a></td></tr>';
	}
	echo '</tbody></table>';
}

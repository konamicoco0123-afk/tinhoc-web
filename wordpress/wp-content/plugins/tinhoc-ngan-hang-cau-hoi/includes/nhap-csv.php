<?php
/**
 * Nhập ngân hàng câu hỏi từ tệp CSV (cùng định dạng với tệp xuất).
 *
 * Quy trình an toàn:
 *  1. Tải tệp lên -> chỉ phân tích và xem trước, chưa ghi gì vào cơ sở dữ liệu.
 *  2. Mỗi dòng được phân loại: Thêm mới / Cập nhật / Không đổi / Lỗi.
 *  3. Chỉ khi bấm "Xác nhận nhập" mới ghi. Dòng lỗi bị bỏ qua.
 *
 * Không có chức năng xóa câu hỏi: nhập chỉ thêm mới hoặc sửa.
 * Phải nạp sau xuat-csv.php (dùng lại các hàm tnh_lam_sach, tnh_cot_xuat...).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const TNH_NHAP_TRANG         = 'tinhoc-ngan-hang-nhap';
const TNH_NHAP_TOI_DA_DONG   = 2000;
const TNH_NHAP_TOI_DA_BYTE   = 5242880; // 5 MB
const TNH_NHAP_UUID_REGEX    = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/';

/* ------------------------------------------------------------------------
 * Tiện ích nhỏ
 * --------------------------------------------------------------------- */

function tnh_nhap_loai_ho_tro() {
	return array( 'single_choice', 'multi_choice', 'true_or_false', 'fill_in_blanks' );
}

function tnh_nhap_thuong( $chuoi ) {
	return function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $chuoi, 'UTF-8' ) : strtolower( (string) $chuoi );
}

function tnh_nhap_rut_gon( $chuoi, $so = 40 ) {
	return wp_html_excerpt( (string) $chuoi, $so, '…' );
}

function tnh_nhap_ma_ngau_nhien( $da_co = array() ) {
	do {
		$ma = substr( bin2hex( random_bytes( 5 ) ), 0, 10 );
	} while ( in_array( $ma, $da_co, true ) );
	return $ma;
}

/**
 * Bỏ dấu ' mà tệp xuất thêm trước ô bắt đầu bằng = + - @ (chống công thức Excel).
 */
function tnh_nhap_bo_nhay( $gia_tri ) {
	$gia_tri = (string) $gia_tri;
	$gia_tri = preg_replace( '/^\'([=+\-@\t\r])/', '$1', $gia_tri );
	$gia_tri = str_replace( array( "\r\n", "\r" ), "\n", $gia_tri );
	return trim( $gia_tri );
}

/**
 * Tách "A | B | C" thành mảng tên, bỏ trống và trùng.
 */
function tnh_nhap_tach_ten( $chuoi ) {
	$ket_qua = array();
	foreach ( explode( '|', (string) $chuoi ) as $t ) {
		$t = trim( tnh_lam_sach( $t ) );
		if ( '' === $t ) {
			continue;
		}
		$ket_qua[ tnh_nhap_thuong( $t ) ] = $t;
	}
	return array_values( $ket_qua );
}

function tnh_nhap_khac_ten( $a, $b ) {
	$chuan = function ( $ds ) {
		$ds = array_map( 'tnh_nhap_thuong', $ds );
		sort( $ds );
		return $ds;
	};
	return $chuan( $a ) !== $chuan( $b );
}

function tnh_nhap_tim_term( $ten, $taxonomy ) {
	$t = get_terms( array(
		'taxonomy'   => $taxonomy,
		'name'       => $ten,
		'hide_empty' => false,
		'number'     => 1,
	) );
	if ( is_wp_error( $t ) || empty( $t ) ) {
		return null;
	}
	return $t[0];
}

/* ------------------------------------------------------------------------
 * Đọc tệp CSV
 * --------------------------------------------------------------------- */

/**
 * Đọc CSV thành danh sách dòng: array( array( 'dong' => số dòng Excel, 'cells' => cột => giá trị ) ).
 * Trả về WP_Error nếu tệp không hợp lệ.
 */
function tnh_nhap_doc_csv( $duong_dan ) {
	$nd = file_get_contents( $duong_dan );
	if ( false === $nd || '' === trim( $nd ) ) {
		return new WP_Error( 'tnh_rong', 'Tệp rỗng hoặc không đọc được.' );
	}
	if ( 0 === strncmp( $nd, "\xEF\xBB\xBF", 3 ) ) {
		$nd = substr( $nd, 3 );
	}
	if ( 1 !== preg_match( '//u', $nd ) ) {
		return new WP_Error( 'tnh_ma_hoa', 'Tệp không phải mã hóa UTF-8. Trong Excel hãy lưu bằng "CSV UTF-8 (phân tách bằng dấu phẩy)".' );
	}

	// Đoán dấu phân cách từ dòng tiêu đề (Excel một số máy dùng dấu chấm phẩy).
	$dong_dau = strtok( $nd, "\n" );
	$dem      = array(
		','  => substr_count( (string) $dong_dau, ',' ),
		';'  => substr_count( (string) $dong_dau, ';' ),
		"\t" => substr_count( (string) $dong_dau, "\t" ),
	);
	arsort( $dem );
	$dau = key( $dem );
	if ( 0 === reset( $dem ) ) {
		$dau = ',';
	}

	$h = fopen( 'php://temp', 'r+' );
	fwrite( $h, $nd );
	rewind( $h );

	$tieu_de = null;
	$rows    = array();
	$stt     = 0;
	while ( false !== ( $r = fgetcsv( $h, 0, $dau, '"', '\\' ) ) ) {
		$stt++;
		if ( null === $tieu_de ) {
			$tieu_de = array_map( function ( $t ) {
				return trim( tnh_nhap_thuong( preg_replace( '/^\xEF\xBB\xBF/', '', (string) $t ) ) );
			}, $r );
			$thieu = array_diff( tnh_cot_xuat(), $tieu_de );
			if ( $thieu ) {
				fclose( $h );
				return new WP_Error( 'tnh_thieu_cot', 'Tệp thiếu cột: ' . implode( ', ', $thieu ) . '. Hãy dùng tệp được xuất từ chức năng "Tải tệp CSV".' );
			}
			continue;
		}
		$cells = array();
		$co_du_lieu = false;
		foreach ( $tieu_de as $i => $ten ) {
			$v = isset( $r[ $i ] ) ? tnh_nhap_bo_nhay( $r[ $i ] ) : '';
			if ( '' !== $v ) {
				$co_du_lieu = true;
			}
			if ( '' !== $ten && ! isset( $cells[ $ten ] ) ) {
				$cells[ $ten ] = $v;
			}
		}
		if ( ! $co_du_lieu ) {
			continue; // dòng trống
		}
		$rows[] = array( 'dong' => $stt, 'cells' => $cells );
		if ( count( $rows ) > TNH_NHAP_TOI_DA_DONG ) {
			fclose( $h );
			return new WP_Error( 'tnh_qua_nhieu', 'Tệp có quá ' . TNH_NHAP_TOI_DA_DONG . ' dòng. Hãy chia nhỏ tệp.' );
		}
	}
	fclose( $h );

	if ( ! $rows ) {
		return new WP_Error( 'tnh_khong_co_dong', 'Tệp chỉ có dòng tiêu đề, không có câu hỏi nào.' );
	}
	return $rows;
}

/* ------------------------------------------------------------------------
 * Chuẩn hóa và kiểm tra một dòng
 * --------------------------------------------------------------------- */

/**
 * @return array( $du_lieu, $loi )
 */
function tnh_nhap_chuan_hoa( $c ) {
	$loi = array();
	$d   = array();

	$d['uuid'] = strtolower( $c['uuid'] );
	if ( '' !== $d['uuid'] && ! preg_match( TNH_NHAP_UUID_REGEX, $d['uuid'] ) ) {
		$loi[] = 'uuid không đúng định dạng (để trống nếu là câu mới).';
	}

	$d['loai'] = $c['loai'];
	if ( ! in_array( $d['loai'], tnh_nhap_loai_ho_tro(), true ) ) {
		$loi[] = 'Loại câu hỏi "' . tnh_nhap_rut_gon( $d['loai'], 30 ) . '" chưa được hỗ trợ khi nhập (chỉ: ' . implode( ', ', tnh_nhap_loai_ho_tro() ) . ').';
	}

	$d['tieu_de'] = tnh_lam_sach( $c['tieu_de'] );
	if ( '' === $d['tieu_de'] ) {
		$loi[] = 'Thiếu tiêu đề câu hỏi.';
	}

	$diem = str_replace( ',', '.', trim( $c['diem'] ) );
	if ( '' === $diem ) {
		$diem = '1';
	}
	if ( ! is_numeric( $diem ) || (float) $diem < 0 ) {
		$loi[]     = 'Điểm phải là số không âm.';
		$d['diem'] = '1';
	} else {
		$d['diem'] = (string) (float) $diem;
	}

	$d['goi_y']    = tnh_lam_sach( $c['goi_y'] );
	$d['loi_giai'] = tnh_lam_sach( $c['loi_giai'] );
	$d['chu_de']   = tnh_nhap_tach_ten( $c['chu_de'] );
	$d['muc_do']   = tnh_nhap_tach_ten( $c['muc_do'] );
	$d['lop']      = tnh_nhap_tach_ten( $c['lop'] );

	$d['dap_an']  = array();
	$d['dung']    = array();
	$d['fib_dong'] = array();

	if ( in_array( $d['loai'], array( 'single_choice', 'multi_choice', 'true_or_false' ), true ) ) {
		$dap_an  = array();
		$da_trong = false;
		$bao_gap  = false;
		for ( $i = 1; $i <= TNH_MAX_DAP_AN; $i++ ) {
			$v = tnh_lam_sach( isset( $c[ 'dap_an_' . $i ] ) ? $c[ 'dap_an_' . $i ] : '' );
			if ( '' === $v ) {
				$da_trong = true;
				continue;
			}
			if ( $da_trong && ! $bao_gap ) {
				$loi[]    = 'Các đáp án phải liền nhau, không được bỏ trống giữa chừng.';
				$bao_gap  = true;
			}
			$dap_an[] = $v;
		}
		if ( 'true_or_false' === $d['loai'] ) {
			// Excel hay tự đổi True/False thành TRUE/FALSE; đưa về dạng LearnPress dùng.
			foreach ( $dap_an as $i => $v ) {
				if ( 'true' === strtolower( $v ) ) {
					$dap_an[ $i ] = 'True';
				} elseif ( 'false' === strtolower( $v ) ) {
					$dap_an[ $i ] = 'False';
				}
			}
		}
		$d['dap_an'] = $dap_an;
		$n           = count( $dap_an );

		if ( 'true_or_false' === $d['loai'] ) {
			if ( 2 !== $n ) {
				$loi[] = 'Câu đúng/sai phải có đúng 2 đáp án.';
			}
		} elseif ( $n < 2 ) {
			$loi[] = 'Cần ít nhất 2 đáp án.';
		}

		$dung = array();
		$ok   = true;
		foreach ( preg_split( '/[\s,;]+/', $c['dap_an_dung'], -1, PREG_SPLIT_NO_EMPTY ) as $so ) {
			if ( ! ctype_digit( $so ) || (int) $so < 1 || (int) $so > $n ) {
				$ok = false;
				break;
			}
			$dung[ (int) $so - 1 ] = (int) $so - 1;
		}
		if ( ! $ok ) {
			$loi[] = 'Cột dap_an_dung phải là số thứ tự đáp án (từ 1 đến ' . $n . '), cách nhau bằng dấu phẩy.';
		} elseif ( ! $dung ) {
			$loi[] = 'Chưa chọn đáp án đúng (cột dap_an_dung).';
		} elseif ( 'multi_choice' !== $d['loai'] && count( $dung ) !== 1 ) {
			$loi[] = 'Loại này chỉ có đúng 1 đáp án đúng.';
		}
		$d['dung'] = array_values( $dung );
	} elseif ( 'fill_in_blanks' === $d['loai'] ) {
		$dong = array();
		foreach ( preg_split( '/\n+/', $c['cau_dien_khuyet'] ) as $l ) {
			$l = trim( wp_strip_all_tags( $l ) );
			if ( '' !== $l ) {
				$dong[] = $l;
			}
		}
		$so_cho_trong = 0;
		foreach ( $dong as $l ) {
			if ( preg_match_all( '/\{\{(.*?)\}\}/su', $l, $m ) ) {
				foreach ( $m[1] as $noi_dung ) {
					$so_cho_trong++;
					$noi_dung = trim( $noi_dung );
					if ( '' === $noi_dung ) {
						$loi[] = 'Có chỗ trống {{ }} chưa điền đáp án.';
					} elseif ( false !== strpos( $noi_dung, '[' ) || false !== strpos( $noi_dung, ']' ) ) {
						$loi[] = 'Đáp án trong {{ }} không được chứa dấu [ hoặc ].';
					}
				}
			}
		}
		if ( ! $dong ) {
			$loi[] = 'Thiếu nội dung câu điền khuyết (cột cau_dien_khuyet).';
		} elseif ( 0 === $so_cho_trong ) {
			$loi[] = 'Câu điền khuyết cần ít nhất một chỗ trống dạng {{đáp án}}.';
		}
		$d['fib_dong'] = $dong;
	}

	return array( $d, array_values( array_unique( $loi ) ) );
}

/* ------------------------------------------------------------------------
 * Dữ liệu hiện có trong CSDL
 * --------------------------------------------------------------------- */

function tnh_nhap_tim_cau_hoi( $uuid ) {
	global $wpdb;
	return $wpdb->get_results(
		$wpdb->prepare(
			"SELECT p.ID, p.post_status FROM {$wpdb->postmeta} pm
			 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
			 WHERE pm.meta_key = '_tinhoc_uuid' AND pm.meta_value = %s AND p.post_type = %s
			 ORDER BY p.ID ASC",
			$uuid,
			TNH_POST_TYPE
		)
	);
}

function tnh_nhap_doc_hien_tai( $post_id ) {
	global $wpdb;
	$bang   = $wpdb->prefix . 'learnpress_question_answers';
	$dap_an = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT question_answer_id, title, value, `order`, is_true FROM {$bang} WHERE question_id = %d ORDER BY `order` ASC, question_answer_id ASC",
			$post_id
		)
	);
	$ten = function ( $tax ) use ( $post_id ) {
		$t = wp_get_post_terms( $post_id, $tax, array( 'fields' => 'names' ) );
		return is_wp_error( $t ) ? array() : array_map( 'tnh_lam_sach', $t );
	};
	return array(
		'loai'     => (string) get_post_meta( $post_id, '_lp_type', true ),
		'tieu_de'  => tnh_lam_sach( get_post_field( 'post_title', $post_id ) ),
		'diem'     => (string) get_post_meta( $post_id, '_lp_mark', true ),
		'goi_y'    => tnh_lam_sach( get_post_meta( $post_id, '_lp_hint', true ) ),
		'loi_giai' => tnh_lam_sach( get_post_meta( $post_id, '_lp_explanation', true ) ),
		'chu_de'   => $ten( 'tinhoc_chu_de' ),
		'muc_do'   => $ten( 'tinhoc_muc_do' ),
		'lop'      => $ten( 'tinhoc_lop' ),
		'dap_an'   => is_array( $dap_an ) ? $dap_an : array(),
	);
}

/**
 * Chuỗi đáp án dùng để so sánh: bỏ HTML, đổi [fib ...] thành {{...}} (giống tệp xuất).
 */
function tnh_nhap_dang_so_sanh( $title ) {
	return tnh_lam_sach( tnh_chuyen_cho_trong( $title ) );
}

/* ------------------------------------------------------------------------
 * Phân tích: phân loại từng dòng, chưa ghi gì
 * --------------------------------------------------------------------- */

/**
 * @param array $rows Kết quả của tnh_nhap_doc_csv().
 * @return array Danh sách kết quả phân tích, mỗi phần tử một dòng CSV.
 */
function tnh_nhap_phan_tich( $rows ) {
	$ket_qua    = array();
	$uuid_da_co = array();
	$muc_do_hop_le = get_terms( array(
		'taxonomy'   => 'tinhoc_muc_do',
		'hide_empty' => false,
		'fields'     => 'names',
	) );
	$muc_do_hop_le = is_wp_error( $muc_do_hop_le ) ? array() : $muc_do_hop_le;

	foreach ( $rows as $row ) {
		$c  = $row['cells'];
		$kq = array(
			'dong'       => $row['dong'],
			'tieu_de'    => tnh_nhap_rut_gon( tnh_lam_sach( isset( $c['tieu_de'] ) ? $c['tieu_de'] : '' ), 70 ),
			'loai'       => isset( $c['loai'] ) ? $c['loai'] : '',
			'trang_thai' => 'loi',
			'loi'        => array(),
			'doi'        => array(),
			'ghi_chu'    => array(),
			'post_id'    => 0,
			'du_lieu'    => null,
		);

		list( $d, $loi ) = tnh_nhap_chuan_hoa( $c );

		// Mức độ nhận thức chỉ được chọn trong danh sách có sẵn.
		foreach ( $d['muc_do'] as $ten ) {
			if ( ! in_array( tnh_nhap_thuong( $ten ), array_map( 'tnh_nhap_thuong', $muc_do_hop_le ), true ) ) {
				$loi[] = 'Mức độ "' . tnh_nhap_rut_gon( $ten, 30 ) . '" không có trong danh sách (' . implode( ', ', $muc_do_hop_le ) . ').';
			}
		}

		// uuid trùng trong cùng tệp.
		if ( '' !== $d['uuid'] ) {
			if ( isset( $uuid_da_co[ $d['uuid'] ] ) ) {
				$loi[] = 'uuid trùng với dòng ' . $uuid_da_co[ $d['uuid'] ] . ' trong cùng tệp.';
			} else {
				$uuid_da_co[ $d['uuid'] ] = $row['dong'];
			}
		}

		$hien = null;
		if ( '' !== $d['uuid'] && ! $loi ) {
			$tim = tnh_nhap_tim_cau_hoi( $d['uuid'] );
			if ( count( $tim ) > 1 ) {
				$loi[] = 'uuid này đang gắn với nhiều câu hỏi trong CSDL, cần xử lý thủ công.';
			} elseif ( 1 === count( $tim ) ) {
				if ( 'trash' === $tim[0]->post_status ) {
					$loi[] = 'Câu hỏi đang nằm trong thùng rác. Hãy khôi phục trước khi nhập.';
				} else {
					$kq['post_id'] = (int) $tim[0]->ID;
					$hien          = tnh_nhap_doc_hien_tai( $kq['post_id'] );
					if ( $hien['loai'] !== $d['loai'] ) {
						$loi[] = 'Không đổi loại câu hỏi đã có (CSDL: ' . $hien['loai'] . ', tệp: ' . $d['loai'] . ').';
					}
				}
			}
		}

		if ( $loi ) {
			$kq['loi'] = $loi;
			$ket_qua[] = $kq;
			continue;
		}

		// Các mục phân loại mới sẽ được tạo.
		foreach ( array( 'chu_de' => 'Chủ đề', 'lop' => 'Lớp' ) as $khoa => $nhan ) {
			foreach ( $d[ $khoa ] as $ten ) {
				if ( ! tnh_nhap_tim_term( $ten, 'tinhoc_' . $khoa ) ) {
					$kq['ghi_chu'][] = 'Sẽ tạo ' . tnh_nhap_thuong( $nhan ) . ' mới: ' . $ten;
				}
			}
		}

		$doi = array(
			'tieu_de'  => false,
			'diem'     => false,
			'goi_y'    => false,
			'loi_giai' => false,
			'chu_de'   => false,
			'muc_do'   => false,
			'lop'      => false,
			'dap_an'   => false,
		);
		$giu_dap_an = false;

		if ( ! $hien ) {
			$kq['trang_thai'] = 'them';
			$kq['doi'][]      = 'Câu hỏi mới';
			$doi              = array_fill_keys( array_keys( $doi ), true );
		} else {
			if ( $hien['tieu_de'] !== $d['tieu_de'] ) {
				$doi['tieu_de'] = true;
				$kq['doi'][]    = 'Tiêu đề';
			}
			if ( (float) $hien['diem'] !== (float) $d['diem'] ) {
				$doi['diem'] = true;
				$kq['doi'][] = 'Điểm: ' . ( '' === $hien['diem'] ? '(trống)' : $hien['diem'] ) . ' → ' . $d['diem'];
			}
			if ( $hien['goi_y'] !== $d['goi_y'] ) {
				$doi['goi_y'] = true;
				$kq['doi'][]  = 'Gợi ý';
			}
			if ( $hien['loi_giai'] !== $d['loi_giai'] ) {
				$doi['loi_giai'] = true;
				$kq['doi'][]     = 'Lời giải';
			}
			$nhan_pl = array( 'chu_de' => 'Chủ đề', 'muc_do' => 'Mức độ', 'lop' => 'Lớp' );
			foreach ( $nhan_pl as $khoa => $nhan ) {
				if ( tnh_nhap_khac_ten( $hien[ $khoa ], $d[ $khoa ] ) ) {
					$doi[ $khoa ] = true;
					$kq['doi'][]  = $nhan . ': ' . ( $hien[ $khoa ] ? implode( ' | ', $hien[ $khoa ] ) : '(trống)' ) . ' → ' . ( $d[ $khoa ] ? implode( ' | ', $d[ $khoa ] ) : '(trống)' );
				}
			}

			if ( 'fill_in_blanks' === $d['loai'] ) {
				$cu = array();
				foreach ( $hien['dap_an'] as $r ) {
					$cu[] = tnh_nhap_dang_so_sanh( $r->title );
				}
				if ( $cu !== $d['fib_dong'] ) {
					$doi['dap_an'] = true;
					$kq['doi'][]   = 'Nội dung câu điền khuyết';
				}
			} elseif ( count( $hien['dap_an'] ) > TNH_MAX_DAP_AN ) {
				$giu_dap_an    = true;
				$kq['ghi_chu'][] = 'Câu có hơn ' . TNH_MAX_DAP_AN . ' đáp án trong CSDL (tệp chỉ chứa ' . TNH_MAX_DAP_AN . '), nên đáp án được giữ nguyên.';
			} else {
				$cu = array();
				foreach ( $hien['dap_an'] as $r ) {
					$cu[] = array( tnh_nhap_dang_so_sanh( $r->title ), 'yes' === $r->is_true );
				}
				$moi = array();
				foreach ( $d['dap_an'] as $i => $t ) {
					$moi[] = array( $t, in_array( $i, $d['dung'], true ) );
				}
				if ( $cu !== $moi ) {
					$doi['dap_an'] = true;
					$mo_ta         = 'Đáp án (' . count( $cu ) . ' → ' . count( $moi ) . ')';
					if ( count( $moi ) < count( $cu ) ) {
						$mo_ta .= ', sẽ xóa ' . ( count( $cu ) - count( $moi ) ) . ' đáp án cuối';
					}
					$kq['doi'][] = $mo_ta;
					for ( $i = 0, $tong = max( count( $cu ), count( $moi ) ); $i < $tong; $i++ ) {
						$a = isset( $cu[ $i ] ) ? $cu[ $i ] : null;
						$b = isset( $moi[ $i ] ) ? $moi[ $i ] : null;
						if ( $a === $b ) {
							continue;
						}
						$stt = $i + 1;
						if ( null === $a ) {
							$kq['doi'][] = '  + Đáp án ' . $stt . ': "' . tnh_nhap_rut_gon( $b[0], 30 ) . '"' . ( $b[1] ? ' (đúng)' : '' );
						} elseif ( null === $b ) {
							$kq['doi'][] = '  − Đáp án ' . $stt . ': "' . tnh_nhap_rut_gon( $a[0], 30 ) . '"';
						} else {
							if ( $a[0] !== $b[0] ) {
								$kq['doi'][] = '  Đáp án ' . $stt . ': "' . tnh_nhap_rut_gon( $a[0], 30 ) . '" → "' . tnh_nhap_rut_gon( $b[0], 30 ) . '"';
							}
							if ( $a[1] !== $b[1] ) {
								$kq['doi'][] = '  Đáp án ' . $stt . ': ' . ( $b[1] ? 'đổi thành ĐÚNG' : 'bỏ đánh dấu đúng' );
							}
						}
					}
				}
			}

			$kq['trang_thai'] = $kq['doi'] ? 'capnhat' : 'khongdoi';
		}

		$kq['du_lieu'] = array(
			'd'          => $d,
			'doi'        => $doi,
			'giu_dap_an' => $giu_dap_an,
		);
		$ket_qua[]     = $kq;
	}
	return $ket_qua;
}

/* ------------------------------------------------------------------------
 * Ghi vào cơ sở dữ liệu
 * --------------------------------------------------------------------- */

function tnh_nhap_kiem_tra_ghi( $ket_qua, $thong_bao ) {
	global $wpdb;
	if ( false === $ket_qua || '' !== $wpdb->last_error ) {
		throw new RuntimeException( $thong_bao . ( $wpdb->last_error ? ' (' . $wpdb->last_error . ')' : '' ) );
	}
}

function tnh_nhap_gan_phan_loai( $post_id, $taxonomy, $ds_ten ) {
	$ids = array();
	foreach ( $ds_ten as $ten ) {
		$t = tnh_nhap_tim_term( $ten, $taxonomy );
		if ( $t ) {
			$ids[] = (int) $t->term_id;
			continue;
		}
		$r = wp_insert_term( $ten, $taxonomy );
		if ( is_wp_error( $r ) ) {
			$da_co = $r->get_error_data( 'term_exists' );
			if ( $da_co ) {
				$ids[] = (int) $da_co;
				continue;
			}
			throw new RuntimeException( 'Không tạo được mục phân loại "' . $ten . '": ' . $r->get_error_message() );
		}
		$ids[] = (int) $r['term_id'];
	}
	$r = wp_set_object_terms( $post_id, $ids, $taxonomy );
	if ( is_wp_error( $r ) ) {
		throw new RuntimeException( $r->get_error_message() );
	}
}

/**
 * Dựng tiêu đề đáp án điền khuyết: đổi {{X}} thành [fib fill="X" id="..."].
 * Giữ nguyên các thuộc tính cũ (id, so sánh...) của chỗ trống cùng vị trí nếu có.
 */
function tnh_nhap_dung_fib( $dong, $mau_cu ) {
	$j = 0;
	return preg_replace_callback(
		'/\{\{(.*?)\}\}/su',
		function ( $m ) use ( &$j, $mau_cu ) {
			$fill = esc_attr( trim( $m[1] ) );
			$mau  = isset( $mau_cu[ $j ] ) ? $mau_cu[ $j ] : '';
			$j++;
			if ( '' !== $mau && preg_match( '/fill="[^"]*"/', $mau ) ) {
				return preg_replace_callback(
					'/fill="[^"]*"/',
					function () use ( $fill ) {
						return 'fill="' . $fill . '"';
					},
					$mau,
					1
				);
			}
			return '[fib fill="' . $fill . '" id="' . tnh_nhap_ma_ngau_nhien() . '"]';
		},
		$dong
	);
}

/**
 * Ghi danh sách đáp án mới của một câu hỏi.
 * Đáp án cùng vị trí được sửa tại chỗ (giữ nguyên mã value mà LearnPress dùng cho bài làm cũ).
 *
 * @param array $moi Mỗi phần tử: array( 'title' => ..., 'is_true' => 'yes'|''|null ). null = không đụng cột is_true.
 */
function tnh_nhap_ghi_dap_an( $post_id, $moi ) {
	global $wpdb;
	$bang = $wpdb->prefix . 'learnpress_question_answers';
	$cu   = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT question_answer_id, title, value, `order`, is_true FROM {$bang} WHERE question_id = %d ORDER BY `order` ASC, question_answer_id ASC",
			$post_id
		)
	);
	$cu       = is_array( $cu ) ? $cu : array();
	$ma_da_co = array();
	foreach ( $cu as $r ) {
		$ma_da_co[] = $r->value;
	}

	foreach ( $moi as $i => $m ) {
		$thu_tu = $i + 1;
		if ( isset( $cu[ $i ] ) ) {
			$r      = $cu[ $i ];
			$sua    = array();
			$dang   = array();
			if ( tnh_nhap_dang_so_sanh( $r->title ) !== tnh_nhap_dang_so_sanh( $m['title'] ) ) {
				$sua['title'] = $m['title'];
				$dang[]       = '%s';
			}
			if ( null !== $m['is_true'] && (string) $r->is_true !== $m['is_true'] ) {
				$sua['is_true'] = $m['is_true'];
				$dang[]         = '%s';
			}
			if ( (int) $r->order !== $thu_tu ) {
				$sua['order'] = $thu_tu;
				$dang[]       = '%d';
			}
			if ( $sua ) {
				$kq = $wpdb->update( $bang, $sua, array( 'question_answer_id' => (int) $r->question_answer_id ), $dang, array( '%d' ) );
				tnh_nhap_kiem_tra_ghi( $kq, 'Không sửa được đáp án.' );
			}
		} else {
			$ma         = tnh_nhap_ma_ngau_nhien( $ma_da_co );
			$ma_da_co[] = $ma;
			$kq         = $wpdb->insert(
				$bang,
				array(
					'question_id' => $post_id,
					'title'       => $m['title'],
					'value'       => $ma,
					'order'       => $thu_tu,
					'is_true'     => null === $m['is_true'] ? '' : $m['is_true'],
				),
				array( '%d', '%s', '%s', '%d', '%s' )
			);
			tnh_nhap_kiem_tra_ghi( $kq, 'Không thêm được đáp án.' );
		}
	}

	// Xóa đáp án thừa (khi số đáp án giảm).
	for ( $i = count( $moi ); $i < count( $cu ); $i++ ) {
		$kq = $wpdb->delete( $bang, array( 'question_answer_id' => (int) $cu[ $i ]->question_answer_id ), array( '%d' ) );
		tnh_nhap_kiem_tra_ghi( $kq, 'Không xóa được đáp án thừa.' );
	}
}

/**
 * Thêm mới hoặc cập nhật một câu hỏi theo kết quả phân tích. Gọi trong giao dịch.
 */
function tnh_nhap_ghi_cau_hoi( $kq ) {
	global $wpdb;
	$d   = $kq['du_lieu']['d'];
	$doi = $kq['du_lieu']['doi'];
	$moi = 0 === $kq['post_id'];

	if ( $moi ) {
		$id = wp_insert_post(
			wp_slash( array(
				'post_type'   => TNH_POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => $d['tieu_de'],
				'post_author' => get_current_user_id(),
			) ),
			true
		);
		if ( is_wp_error( $id ) ) {
			throw new RuntimeException( $id->get_error_message() );
		}
		update_post_meta( $id, '_lp_type', $d['loai'] );
		if ( '' !== $d['uuid'] ) {
			update_post_meta( $id, '_tinhoc_uuid', $d['uuid'] );
		}
	} else {
		$id = $kq['post_id'];
		if ( $doi['tieu_de'] ) {
			$r = wp_update_post( wp_slash( array( 'ID' => $id, 'post_title' => $d['tieu_de'] ) ), true );
			if ( is_wp_error( $r ) ) {
				throw new RuntimeException( $r->get_error_message() );
			}
		}
	}

	if ( $doi['diem'] ) {
		update_post_meta( $id, '_lp_mark', $d['diem'] );
	}
	if ( $doi['goi_y'] && ( ! $moi || '' !== $d['goi_y'] ) ) {
		update_post_meta( $id, '_lp_hint', $d['goi_y'] );
	}
	if ( $doi['loi_giai'] && ( ! $moi || '' !== $d['loi_giai'] ) ) {
		update_post_meta( $id, '_lp_explanation', $d['loi_giai'] );
	}
	foreach ( array( 'chu_de', 'muc_do', 'lop' ) as $khoa ) {
		if ( $doi[ $khoa ] && ( ! $moi || $d[ $khoa ] ) ) {
			tnh_nhap_gan_phan_loai( $id, 'tinhoc_' . $khoa, $d[ $khoa ] );
		}
	}

	if ( $doi['dap_an'] && ! $kq['du_lieu']['giu_dap_an'] ) {
		$ds = array();
		if ( 'fill_in_blanks' === $d['loai'] ) {
			$bang = $wpdb->prefix . 'learnpress_question_answers';
			$cu   = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT title FROM {$bang} WHERE question_id = %d ORDER BY `order` ASC, question_answer_id ASC",
					$id
				)
			);
			foreach ( $d['fib_dong'] as $i => $dong ) {
				$mau_cu = array();
				if ( isset( $cu[ $i ] ) ) {
					preg_match_all( '/\[fib\s+[^\]]*\]/', $cu[ $i ]->title, $m );
					$mau_cu = $m[0];
				}
				$ds[] = array( 'title' => tnh_nhap_dung_fib( $dong, $mau_cu ), 'is_true' => null );
			}
		} else {
			foreach ( $d['dap_an'] as $i => $t ) {
				$ds[] = array( 'title' => $t, 'is_true' => in_array( $i, $d['dung'], true ) ? 'yes' : '' );
			}
		}
		tnh_nhap_ghi_dap_an( $id, $ds );
	}

	clean_post_cache( $id );
	return $id;
}

/**
 * Ghi tất cả dòng Thêm mới / Cập nhật. Mỗi câu hỏi nằm trong một giao dịch riêng:
 * lỗi ở câu nào thì hoàn tác câu đó, các câu khác vẫn được ghi.
 */
function tnh_nhap_ap_dung( $ds_phan_tich ) {
	global $wpdb;
	$ket_qua = array( 'them' => 0, 'capnhat' => 0, 'khongdoi' => 0, 'loi' => array() );

	foreach ( $ds_phan_tich as $kq ) {
		if ( 'khongdoi' === $kq['trang_thai'] ) {
			$ket_qua['khongdoi']++;
			continue;
		}
		if ( 'loi' === $kq['trang_thai'] ) {
			$ket_qua['loi'][] = array( 'dong' => $kq['dong'], 'tieu_de' => $kq['tieu_de'], 'ly_do' => implode( ' ', $kq['loi'] ) );
			continue;
		}
		$wpdb->last_error = '';
		$wpdb->query( 'START TRANSACTION' );
		try {
			tnh_nhap_ghi_cau_hoi( $kq );
			$wpdb->query( 'COMMIT' );
			$ket_qua[ $kq['trang_thai'] ]++;
		} catch ( Throwable $e ) {
			$wpdb->query( 'ROLLBACK' );
			$ket_qua['loi'][] = array( 'dong' => $kq['dong'], 'tieu_de' => $kq['tieu_de'], 'ly_do' => 'Lỗi khi ghi, đã hoàn tác câu này: ' . $e->getMessage() );
		}
	}
	return $ket_qua;
}

/* ------------------------------------------------------------------------
 * Giao diện quản trị: Công cụ -> Nhập câu hỏi từ CSV
 * --------------------------------------------------------------------- */

function tnh_nhap_them_menu() {
	add_management_page(
		'Nhập câu hỏi từ CSV',
		'Nhập câu hỏi từ CSV',
		'manage_options',
		TNH_NHAP_TRANG,
		'tnh_nhap_trang'
	);
}
add_action( 'admin_menu', 'tnh_nhap_them_menu' );

function tnh_nhap_khoa_phien( $token ) {
	return 'tnh_nhap_' . get_current_user_id() . '_' . $token;
}

function tnh_nhap_nhan_trang_thai( $tt ) {
	$map = array(
		'them'     => array( 'Thêm mới', '#1a7f37' ),
		'capnhat'  => array( 'Cập nhật', '#9a6700' ),
		'khongdoi' => array( 'Không đổi', '#57606a' ),
		'loi'      => array( 'Lỗi', '#cf222e' ),
	);
	$m = $map[ $tt ];
	return '<span style="display:inline-block;padding:1px 8px;border-radius:10px;color:#fff;background:' . esc_attr( $m[1] ) . ';">' . esc_html( $m[0] ) . '</span>';
}

function tnh_nhap_trang() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Bạn không có quyền thực hiện thao tác này.', '', array( 'response' => 403 ) );
	}

	echo '<div class="wrap"><h1>Nhập câu hỏi từ CSV</h1>';

	// Kết quả sau khi xác nhận.
	if ( isset( $_GET['ketqua'] ) ) {
		$kq = get_transient( 'tnh_nhap_kq_' . get_current_user_id() );
		if ( is_array( $kq ) ) {
			tnh_nhap_hien_ket_qua( $kq );
		} else {
			echo '<div class="notice notice-warning"><p>Không còn kết quả để hiển thị.</p></div>';
		}
		tnh_nhap_form_tai_len();
		echo '</div>';
		return;
	}

	// Tải tệp lên -> xem trước.
	if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['tnh_nhap_tai'] ) ) {
		check_admin_referer( 'tnh_nhap_tai' );
		$rows = tnh_nhap_xu_ly_tep_tai_len();
		if ( is_wp_error( $rows ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $rows->get_error_message() ) . '</p></div>';
		} else {
			$token = wp_generate_password( 20, false );
			set_transient( tnh_nhap_khoa_phien( $token ), $rows, HOUR_IN_SECONDS );
			tnh_nhap_hien_xem_truoc( tnh_nhap_phan_tich( $rows ), $token );
			echo '<hr>';
		}
	}

	tnh_nhap_form_tai_len();
	echo '</div>';
}

function tnh_nhap_xu_ly_tep_tai_len() {
	if ( empty( $_FILES['tep_csv'] ) || UPLOAD_ERR_OK !== (int) $_FILES['tep_csv']['error'] ) {
		return new WP_Error( 'tnh_tai', 'Chưa chọn tệp hoặc tải tệp lên bị lỗi.' );
	}
	$tep = $_FILES['tep_csv'];
	if ( $tep['size'] > TNH_NHAP_TOI_DA_BYTE ) {
		return new WP_Error( 'tnh_lon', 'Tệp quá lớn (tối đa 5 MB).' );
	}
	if ( 'csv' !== strtolower( pathinfo( (string) $tep['name'], PATHINFO_EXTENSION ) ) || ! is_uploaded_file( $tep['tmp_name'] ) ) {
		return new WP_Error( 'tnh_dinh_dang', 'Chỉ nhận tệp .csv.' );
	}
	return tnh_nhap_doc_csv( $tep['tmp_name'] );
}

function tnh_nhap_form_tai_len() {
	echo '<h2>Bước 1: Chọn tệp CSV</h2>';
	echo '<p>Dùng tệp được xuất từ <em>Công cụ → Ngân hàng câu hỏi → Tải tệp CSV</em> (sau khi chỉnh sửa trong Excel, lưu dạng <strong>CSV UTF-8</strong>). Tệp được xem trước, <strong>chưa ghi gì</strong> vào CSDL cho đến khi bạn xác nhận.</p>';
	echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'tools.php?page=' . TNH_NHAP_TRANG ) ) . '">';
	wp_nonce_field( 'tnh_nhap_tai' );
	echo '<input type="file" name="tep_csv" accept=".csv,text/csv" required> ';
	echo '<button type="submit" name="tnh_nhap_tai" value="1" class="button button-primary">Phân tích và xem trước</button>';
	echo '</form>';
}

function tnh_nhap_hien_xem_truoc( $ds, $token ) {
	$dem = array( 'them' => 0, 'capnhat' => 0, 'khongdoi' => 0, 'loi' => 0 );
	foreach ( $ds as $kq ) {
		$dem[ $kq['trang_thai'] ]++;
	}

	echo '<h2>Bước 2: Xem trước</h2>';
	echo '<p>Tổng ' . esc_html( count( $ds ) ) . ' dòng: ';
	echo tnh_nhap_nhan_trang_thai( 'them' ) . ' ' . esc_html( $dem['them'] ) . ' &nbsp; ';
	echo tnh_nhap_nhan_trang_thai( 'capnhat' ) . ' ' . esc_html( $dem['capnhat'] ) . ' &nbsp; ';
	echo tnh_nhap_nhan_trang_thai( 'khongdoi' ) . ' ' . esc_html( $dem['khongdoi'] ) . ' &nbsp; ';
	echo tnh_nhap_nhan_trang_thai( 'loi' ) . ' ' . esc_html( $dem['loi'] ) . '</p>';

	$khong_doi = array();
	echo '<table class="widefat striped"><thead><tr><th style="width:60px">Dòng</th><th style="width:100px">Trạng thái</th><th>Câu hỏi</th><th style="width:120px">Loại</th><th>Chi tiết</th></tr></thead><tbody>';
	foreach ( $ds as $kq ) {
		if ( 'khongdoi' === $kq['trang_thai'] ) {
			$khong_doi[] = $kq;
			continue;
		}
		$chi_tiet = array();
		foreach ( $kq['loi'] as $l ) {
			$chi_tiet[] = '<span style="color:#cf222e">' . esc_html( $l ) . '</span>';
		}
		foreach ( $kq['doi'] as $l ) {
			$chi_tiet[] = esc_html( $l );
		}
		foreach ( $kq['ghi_chu'] as $l ) {
			$chi_tiet[] = '<em>' . esc_html( $l ) . '</em>';
		}
		echo '<tr><td>' . esc_html( $kq['dong'] ) . '</td><td>' . tnh_nhap_nhan_trang_thai( $kq['trang_thai'] ) . '</td><td>' . esc_html( $kq['tieu_de'] ) . '</td><td>' . esc_html( $kq['loai'] ) . '</td><td>' . implode( '<br>', $chi_tiet ) . '</td></tr>';
	}
	echo '</tbody></table>';

	if ( $khong_doi ) {
		echo '<details style="margin-top:12px"><summary>' . esc_html( count( $khong_doi ) ) . ' dòng không đổi (bấm để xem)</summary><ul style="list-style:disc;margin-left:24px">';
		foreach ( $khong_doi as $kq ) {
			echo '<li>Dòng ' . esc_html( $kq['dong'] ) . ': ' . esc_html( $kq['tieu_de'] ) . '</li>';
		}
		echo '</ul></details>';
	}

	if ( $dem['them'] + $dem['capnhat'] > 0 ) {
		echo '<h2>Bước 3: Xác nhận</h2>';
		if ( $dem['loi'] > 0 ) {
			echo '<p>Dòng lỗi sẽ <strong>bị bỏ qua</strong>; các dòng hợp lệ vẫn được ghi.</p>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="tnh_nhap_xacnhan">';
		echo '<input type="hidden" name="token" value="' . esc_attr( $token ) . '">';
		wp_nonce_field( 'tnh_nhap_xacnhan' );
		echo '<p><label><input type="checkbox" name="da_sao_luu" value="1" required> Tôi đã sao lưu cơ sở dữ liệu (chạy <code>backup.bat</code>) trước khi nhập.</label></p>';
		echo '<p><button type="submit" class="button button-primary">Xác nhận nhập ' . esc_html( $dem['them'] + $dem['capnhat'] ) . ' câu hỏi</button></p>';
		echo '</form>';
	} else {
		echo '<p><strong>Không có gì để ghi.</strong></p>';
	}
}

function tnh_nhap_hien_ket_qua( $kq ) {
	echo '<div class="notice notice-success"><p>Đã nhập xong: <strong>' . esc_html( $kq['them'] ) . '</strong> câu thêm mới, <strong>' . esc_html( $kq['capnhat'] ) . '</strong> câu cập nhật, ' . esc_html( $kq['khongdoi'] ) . ' câu không đổi, <strong>' . esc_html( count( $kq['loi'] ) ) . '</strong> dòng bị bỏ qua do lỗi.</p></div>';
	if ( $kq['loi'] ) {
		echo '<table class="widefat striped"><thead><tr><th style="width:60px">Dòng</th><th>Câu hỏi</th><th>Lý do</th></tr></thead><tbody>';
		foreach ( $kq['loi'] as $l ) {
			echo '<tr><td>' . esc_html( $l['dong'] ) . '</td><td>' . esc_html( $l['tieu_de'] ) . '</td><td>' . esc_html( $l['ly_do'] ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
	echo '<p>Nếu LearnPress chưa hiện nội dung mới, hãy làm mới trang hoặc mở câu hỏi rồi bấm Cập nhật.</p>';
}

/**
 * Bước xác nhận: phân tích lại từ dữ liệu đã tải lên (phòng khi CSDL đã đổi), rồi ghi.
 */
function tnh_nhap_xac_nhan() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Bạn không có quyền thực hiện thao tác này.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'tnh_nhap_xacnhan' );

	$token = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
	if ( '' === $token || ! ctype_alnum( $token ) ) {
		wp_die( 'Mã phiên không hợp lệ.' );
	}
	if ( empty( $_POST['da_sao_luu'] ) ) {
		wp_die( 'Hãy xác nhận đã sao lưu cơ sở dữ liệu trước khi nhập.' );
	}
	$rows = get_transient( tnh_nhap_khoa_phien( $token ) );
	if ( ! is_array( $rows ) ) {
		wp_die( 'Phiên xem trước đã hết hạn hoặc đã được dùng. Hãy tải lại tệp CSV.' );
	}
	delete_transient( tnh_nhap_khoa_phien( $token ) ); // mỗi bản xem trước chỉ nhập được một lần

	@set_time_limit( 300 );
	$ket_qua = tnh_nhap_ap_dung( tnh_nhap_phan_tich( $rows ) );
	set_transient( 'tnh_nhap_kq_' . get_current_user_id(), $ket_qua, 10 * MINUTE_IN_SECONDS );

	wp_safe_redirect( admin_url( 'tools.php?page=' . TNH_NHAP_TRANG . '&ketqua=1' ) );
	exit;
}
add_action( 'admin_post_tnh_nhap_xacnhan', 'tnh_nhap_xac_nhan' );
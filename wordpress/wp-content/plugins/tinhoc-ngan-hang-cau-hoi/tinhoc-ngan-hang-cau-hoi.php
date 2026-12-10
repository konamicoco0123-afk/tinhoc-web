<?php
/**
 * Plugin Name: Tinhoc Ngân hàng câu hỏi
 * Description: Bổ sung phân loại (chủ đề, mức độ nhận thức, lớp) và mã UUID cho câu hỏi LearnPress.
 * Version: 0.1.0
 * Requires PHP: 7.4
 * License: GPL v2 or later
 * Text Domain: tinhoc-ngan-hang-cau-hoi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const TNH_POST_TYPE = 'lp_question';

/**
 * Đăng ký 3 phân loại cho câu hỏi LearnPress.
 */
function tnh_dang_ky_phan_loai() {
	$dung_chung = array(
		'hierarchical'      => true,
		'public'            => false,
		'show_ui'           => true,
		'show_admin_column' => true,
		'show_in_rest'      => true,
	);

	register_taxonomy( 'tinhoc_chu_de', TNH_POST_TYPE, array_merge( $dung_chung, array(
		'labels' => array(
			'name'          => 'Chủ đề',
			'singular_name' => 'Chủ đề',
			'menu_name'     => 'Chủ đề',
			'add_new_item'  => 'Thêm chủ đề mới',
		),
	) ) );

	register_taxonomy( 'tinhoc_muc_do', TNH_POST_TYPE, array_merge( $dung_chung, array(
		'labels' => array(
			'name'          => 'Mức độ nhận thức',
			'singular_name' => 'Mức độ nhận thức',
			'menu_name'     => 'Mức độ nhận thức',
			'add_new_item'  => 'Thêm mức độ mới',
		),
	) ) );

	register_taxonomy( 'tinhoc_lop', TNH_POST_TYPE, array_merge( $dung_chung, array(
		'labels' => array(
			'name'          => 'Lớp',
			'singular_name' => 'Lớp',
			'menu_name'     => 'Lớp',
			'add_new_item'  => 'Thêm lớp mới',
		),
	) ) );
}
add_action( 'init', 'tnh_dang_ky_phan_loai' );

/**
 * Gán UUID cho câu hỏi nếu chưa có.
 */
function tnh_gan_uuid( $post_id ) {
	if ( wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! get_post_meta( $post_id, '_tinhoc_uuid', true ) ) {
		update_post_meta( $post_id, '_tinhoc_uuid', wp_generate_uuid4() );
	}
}
add_action( 'save_post_' . TNH_POST_TYPE, 'tnh_gan_uuid' );

/**
 * Khi kích hoạt: tạo mức độ nhận thức mặc định và gán UUID cho câu hỏi đã có.
 */
function tnh_kich_hoat() {
	tnh_dang_ky_phan_loai();

	$muc_do = array( 'Nhận biết', 'Thông hiểu', 'Vận dụng', 'Vận dụng cao' );
	foreach ( $muc_do as $ten ) {
		if ( ! term_exists( $ten, 'tinhoc_muc_do' ) ) {
			wp_insert_term( $ten, 'tinhoc_muc_do' );
		}
	}

	$ids = get_posts( array(
		'post_type'      => TNH_POST_TYPE,
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	) );
	foreach ( $ids as $id ) {
		tnh_gan_uuid( $id );
	}
}
register_activation_hook( __FILE__, 'tnh_kich_hoat' );

/**
 * Cột UUID (rút gọn) trong danh sách câu hỏi để dễ kiểm tra.
 */
function tnh_them_cot( $cot ) {
	$cot['tinhoc_uuid'] = 'UUID';
	return $cot;
}
add_filter( 'manage_' . TNH_POST_TYPE . '_posts_columns', 'tnh_them_cot' );

function tnh_hien_cot( $cot, $post_id ) {
	if ( 'tinhoc_uuid' === $cot ) {
		$uuid = get_post_meta( $post_id, '_tinhoc_uuid', true );
		echo esc_html( $uuid ? substr( $uuid, 0, 8 ) . '…' : '—' );
	}
}
add_action( 'manage_' . TNH_POST_TYPE . '_posts_custom_column', 'tnh_hien_cot', 10, 2 );
require_once __DIR__ . '/includes/xuat-csv.php';
require_once __DIR__ . '/includes/nhap-csv.php';
require_once __DIR__ . '/includes/tao-de.php';

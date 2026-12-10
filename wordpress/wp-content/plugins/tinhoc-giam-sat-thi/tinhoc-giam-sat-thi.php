<?php
/**
 * Plugin Name: Tinhoc Giám sát thi
 * Description: Ghi nhận dấu hiệu rời trang khi học sinh làm bài kiểm tra LearnPress. Chỉ ghi nhận để giáo viên xem xét, không tự kết luận gian lận.
 * Version: 0.1.0
 * License: GPL-2.0-or-later
 * Text Domain: tinhoc-giam-sat-thi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const TGS_DB_VERSION = '1';

function tgs_ten_bang() {
	global $wpdb;
	return $wpdb->prefix . 'tgs_su_kien';
}

function tgs_tao_bang() {
	global $wpdb;
	$bang    = tgs_ten_bang();
	$charset = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE {$bang} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		uuid char(36) NOT NULL,
		attempt_uuid char(36) NOT NULL,
		user_item_id bigint(20) unsigned NOT NULL DEFAULT 0,
		quiz_id bigint(20) unsigned NOT NULL DEFAULT 0,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		loai varchar(20) NOT NULL,
		xay_ra_luc datetime NOT NULL,
		nhan_luc datetime NOT NULL,
		thoi_luong_ms int(10) unsigned NOT NULL DEFAULT 0,
		da_dong_bo tinyint(1) NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		UNIQUE KEY uuid (uuid),
		KEY attempt_uuid (attempt_uuid),
		KEY user_item_id (user_item_id),
		KEY quiz_user (quiz_id, user_id)
	) {$charset};";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );
	update_option( 'tgs_db_version', TGS_DB_VERSION );
}

register_activation_hook( __FILE__, 'tgs_tao_bang' );

add_action( 'plugins_loaded', function () {
	if ( get_option( 'tgs_db_version' ) !== TGS_DB_VERSION ) {
		tgs_tao_bang();
	}
} );
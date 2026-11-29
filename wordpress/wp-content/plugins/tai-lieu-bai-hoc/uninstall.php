<?php
/**
 * Khi xóa plugin: xóa cài đặt. Các bài "Tài liệu" và tệp đã tải lên được giữ lại.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
delete_option( 'tlbh_options' );

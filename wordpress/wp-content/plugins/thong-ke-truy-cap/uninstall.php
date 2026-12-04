<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;
$ten_bang = $wpdb->prefix . 'tkt_luot_xem_ngay';
$wpdb->query( "DROP TABLE IF EXISTS {$ten_bang}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
delete_option( 'tkt_phien_ban' );

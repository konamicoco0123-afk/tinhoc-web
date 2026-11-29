<?php
/**
 * Plugin Name:       Tài liệu bài học
 * Plugin URI:        https://github.com/konamicoco0123-afk/tinhoc-web
 * Description:       Quản lý tài liệu tải về (lý thuyết, thực hành, ôn tập) cho khóa học hoặc bài học, hiển thị bằng shortcode [tai_lieu_bai_hoc] và đếm lượt tải.
 * Version:           0.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Nhóm bài tập lớn PTPM MNM
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tai-lieu-bai-hoc
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TLBH_VERSION', '0.1.0' );
define( 'TLBH_DIR', plugin_dir_path( __FILE__ ) );
define( 'TLBH_URL', plugin_dir_url( __FILE__ ) );

require_once TLBH_DIR . 'includes/class-tlbh-cai-dat.php';
require_once TLBH_DIR . 'includes/class-tlbh-tai-lieu.php';
require_once TLBH_DIR . 'includes/class-tlbh-hien-thi.php';

add_action(
	'plugins_loaded',
	function () {
		TLBH_Cai_Dat::khoi_tao();
		TLBH_Tai_Lieu::khoi_tao();
		TLBH_Hien_Thi::khoi_tao();
	}
);

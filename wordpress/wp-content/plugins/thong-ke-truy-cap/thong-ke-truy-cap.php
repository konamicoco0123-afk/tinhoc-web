<?php
/**
 * Plugin Name:       Thống kê truy cập
 * Description:       Thống kê lượt xem trang và khóa học theo ngày, không lưu dữ liệu định danh.
 * Version:           0.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Nhóm bài tập lớn PTPM MNM
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       thong-ke-truy-cap
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TKT_Thong_Ke_Truy_Cap {

	const VERSION = '0.1.0';

	public static function khoi_tao() {
		add_action( 'wp', array( __CLASS__, 'ghi_nhan_luot_xem' ) );
		add_action( 'admin_menu', array( __CLASS__, 'them_menu' ) );
	}

	public static function ten_bang() {
		global $wpdb;
		return $wpdb->prefix . 'tkt_luot_xem_ngay';
	}

	public static function kich_hoat() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$ten_bang       = self::ten_bang();
		$charset_collate = $wpdb->get_charset_collate();
		$sql             = "CREATE TABLE {$ten_bang} (
			ngay date NOT NULL,
			noi_dung_id bigint(20) unsigned NOT NULL DEFAULT 0,
			luot_xem bigint(20) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (ngay, noi_dung_id),
			KEY ngay (ngay)
		) {$charset_collate};";

		dbDelta( $sql );
		update_option( 'tkt_phien_ban', self::VERSION );
	}

	public static function ghi_nhan_luot_xem() {
		global $wpdb;

		if (
			is_admin() ||
			wp_doing_ajax() ||
			wp_doing_cron() ||
			is_feed() ||
			is_robots() ||
			is_trackback() ||
			is_404() ||
			is_search() ||
			is_preview() ||
			current_user_can( 'manage_options' )
		) {
			return;
		}

		if ( is_front_page() && ! is_singular() ) {
			$noi_dung_id = 0;
		} elseif ( is_singular() ) {
			$bai_viet = get_queried_object();
			if ( ! ( $bai_viet instanceof WP_Post ) || 'publish' !== $bai_viet->post_status || post_password_required( $bai_viet ) ) {
				return;
			}
			$noi_dung_id = (int) $bai_viet->ID;
		} else {
			return;
		}

		$ngay     = current_datetime()->format( 'Y-m-d' );
		$ten_bang = self::ten_bang();
		$result   = $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$ten_bang} (ngay, noi_dung_id, luot_xem) VALUES (%s, %d, 1)
				ON DUPLICATE KEY UPDATE luot_xem = luot_xem + 1",
				$ngay,
				$noi_dung_id
			)
		);

		if ( false === $result ) {
			error_log( 'Thống kê truy cập: không ghi được lượt xem: ' . $wpdb->last_error );
		}
	}

	public static function them_menu() {
		add_submenu_page(
			'index.php',
			'Thống kê truy cập',
			'Thống kê truy cập',
			'manage_options',
			'tkt-thong-ke',
			array( __CLASS__, 've_trang_thong_ke' )
		);
	}

	public static function ve_trang_thong_ke() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Bạn không có quyền xem trang này.', 'thong-ke-truy-cap' ) );
		}

		global $wpdb;

		$so_ngay = isset( $_GET['days'] ) ? absint( $_GET['days'] ) : 7; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! in_array( $so_ngay, array( 7, 30 ), true ) ) {
			$so_ngay = 7;
		}

		$ngay_bat_dau = current_datetime()->modify( '-' . ( $so_ngay - 1 ) . ' days' )->format( 'Y-m-d' );
		$ten_bang     = self::ten_bang();
		$tong_luot_xem = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COALESCE(SUM(luot_xem), 0) FROM {$ten_bang} WHERE ngay >= %s",
				$ngay_bat_dau
			)
		);
		$trang_noi_bat = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT s.noi_dung_id,
					COALESCE(p.post_title, CASE WHEN s.noi_dung_id = 0 THEN 'Trang chủ' ELSE 'Nội dung đã xóa' END) AS tieu_de,
					MAX(p.post_type) AS loai,
					SUM(s.luot_xem) AS luot_xem
				FROM {$ten_bang} s
				LEFT JOIN {$wpdb->posts} p ON p.ID = s.noi_dung_id
				WHERE s.ngay >= %s
				GROUP BY s.noi_dung_id, p.post_title, p.post_type
				ORDER BY SUM(s.luot_xem) DESC
				LIMIT 10",
				$ngay_bat_dau
			)
		);
		$luot_xem_theo_ngay = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ngay, SUM(luot_xem) AS luot_xem
				FROM {$ten_bang}
				WHERE ngay >= %s
				GROUP BY ngay
				ORDER BY ngay ASC",
				$ngay_bat_dau
			),
			OBJECT_K
		);

		$ngay_hien_tai = current_datetime();
		$du_lieu_bieu_do = array();
		for ( $i = $so_ngay - 1; $i >= 0; $i-- ) {
			$ngay = $ngay_hien_tai->modify( '-' . $i . ' days' )->format( 'Y-m-d' );
			$du_lieu_bieu_do[ $ngay ] = isset( $luot_xem_theo_ngay[ $ngay ] ) ? (int) $luot_xem_theo_ngay[ $ngay ]->luot_xem : 0;
		}
		$luot_cao_nhat = max( 1, max( $du_lieu_bieu_do ) );
		?>
		<div class="wrap">
			<h1>Thống kê truy cập</h1>
			<form method="get">
				<input type="hidden" name="page" value="tkt-thong-ke">
				<label for="tkt-days">Khoảng thời gian:</label>
				<select name="days" id="tkt-days">
					<option value="7" <?php selected( 7, $so_ngay ); ?>>7 ngày</option>
					<option value="30" <?php selected( 30, $so_ngay ); ?>>30 ngày</option>
				</select>
				<?php submit_button( 'Xem thống kê', 'secondary', '', false ); ?>
			</form>

			<h2><?php echo esc_html( number_format_i18n( $tong_luot_xem ) ); ?> lượt xem trong <?php echo esc_html( $so_ngay ); ?> ngày</h2>
			<p>Biểu đồ lượt xem theo ngày</p>
			<table class="widefat striped" style="max-width: 760px">
				<thead><tr><th>Ngày</th><th>Lượt xem</th><th>Biểu đồ</th></tr></thead>
				<tbody>
					<?php foreach ( $du_lieu_bieu_do as $ngay => $luot_xem ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( mysql2date( 'd/m/Y', $ngay, false ) ); ?></th>
							<td><?php echo esc_html( number_format_i18n( $luot_xem ) ); ?></td>
							<td><div style="height:12px;width:<?php echo esc_attr( (string) ( 100 * $luot_xem / $luot_cao_nhat ) ); ?>%;background:#2271b1"></div></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<h2>Trang và khóa học được xem nhiều</h2>
			<table class="widefat striped" style="max-width: 760px">
				<thead><tr><th>Nội dung</th><th>Loại</th><th>Lượt xem</th></tr></thead>
				<tbody>
					<?php if ( empty( $trang_noi_bat ) ) : ?>
						<tr><td colspan="3">Chưa có lượt xem trong khoảng thời gian này.</td></tr>
					<?php else : ?>
						<?php foreach ( $trang_noi_bat as $trang ) : ?>
							<tr>
								<td><?php echo esc_html( $trang->tieu_de ); ?></td>
								<td><?php echo esc_html( 'lp_course' === $trang->loai ? 'Khóa học' : ( 0 === (int) $trang->noi_dung_id ? 'Trang chủ' : 'Trang/bài viết' ) ); ?></td>
								<td><?php echo esc_html( number_format_i18n( (int) $trang->luot_xem ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
			<p><strong>Quyền riêng tư:</strong> plugin chỉ lưu tổng lượt xem theo ngày và nội dung; không lưu địa chỉ IP, cookie, tài khoản hay dữ liệu trình duyệt. Lượt xem của quản trị viên bị bỏ qua. Đây là lượt xem trang, không phải số khách truy cập duy nhất.</p>
		</div>
		<?php
	}
}

register_activation_hook( __FILE__, array( 'TKT_Thong_Ke_Truy_Cap', 'kich_hoat' ) );
add_action( 'plugins_loaded', array( 'TKT_Thong_Ke_Truy_Cap', 'khoi_tao' ) );

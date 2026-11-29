<?php
/**
 * Trang cài đặt: Cài đặt → Tài liệu bài học.
 *
 * @package tai-lieu-bai-hoc
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TLBH_Cai_Dat {

	const OPTION = 'tlbh_options';

	public static function mac_dinh() {
		return array(
			'tieu_de'           => 'Tài liệu bài học',
			'yeu_cau_dang_nhap' => 0,
			'hien_luot_tai'     => 1,
		);
	}

	/**
	 * Lấy một giá trị cài đặt.
	 */
	public static function lay( $khoa ) {
		$o = wp_parse_args( get_option( self::OPTION, array() ), self::mac_dinh() );
		return isset( $o[ $khoa ] ) ? $o[ $khoa ] : null;
	}

	public static function khoi_tao() {
		add_action( 'admin_menu', array( __CLASS__, 'them_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'dang_ky' ) );
	}

	public static function them_menu() {
		add_options_page( 'Tài liệu bài học', 'Tài liệu bài học', 'manage_options', 'tlbh-cai-dat', array( __CLASS__, 've_trang' ) );
	}

	public static function dang_ky() {
		register_setting(
			'tlbh_nhom',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'lam_sach' ),
				'default'           => self::mac_dinh(),
			)
		);
	}

	/**
	 * Làm sạch dữ liệu người dùng nhập ở trang cài đặt.
	 */
	public static function lam_sach( $dau_vao ) {
		$dau_vao = is_array( $dau_vao ) ? $dau_vao : array();
		return array(
			'tieu_de'           => sanitize_text_field( isset( $dau_vao['tieu_de'] ) ? $dau_vao['tieu_de'] : '' ),
			'yeu_cau_dang_nhap' => empty( $dau_vao['yeu_cau_dang_nhap'] ) ? 0 : 1,
			'hien_luot_tai'     => empty( $dau_vao['hien_luot_tai'] ) ? 0 : 1,
		);
	}

	public static function ve_trang() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$tieu_de = self::lay( 'tieu_de' );
		?>
		<div class="wrap">
			<h1>Tài liệu bài học</h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'tlbh_nhom' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="tlbh_tieu_de">Tiêu đề danh sách</label></th>
						<td><input type="text" id="tlbh_tieu_de" class="regular-text" name="<?php echo esc_attr( self::OPTION ); ?>[tieu_de]" value="<?php echo esc_attr( $tieu_de ); ?>"></td>
					</tr>
					<tr>
						<th scope="row">Yêu cầu đăng nhập</th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[yeu_cau_dang_nhap]" value="1" <?php checked( 1, (int) self::lay( 'yeu_cau_dang_nhap' ) ); ?>> Chỉ thành viên đã đăng nhập mới tải được tài liệu</label></td>
					</tr>
					<tr>
						<th scope="row">Hiển thị lượt tải</th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[hien_luot_tai]" value="1" <?php checked( 1, (int) self::lay( 'hien_luot_tai' ) ); ?>> Cho học viên thấy số lượt tải của mỗi tài liệu</label></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
			<p>Cách dùng: tạo tài liệu ở mục <strong>Tài liệu</strong> trong menu bên trái, gắn với khóa học hoặc bài học, rồi chèn shortcode <code>[tai_lieu_bai_hoc]</code> vào nội dung khóa học hoặc bài học đó.</p>
		</div>
		<?php
	}
}

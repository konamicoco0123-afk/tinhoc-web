<?php
/**
 * Kiểu nội dung "Tài liệu": tệp tải về, loại tài liệu, bài học liên kết, lượt tải.
 *
 * @package tai-lieu-bai-hoc
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TLBH_Tai_Lieu {

	const KIEU = 'tai_lieu';

	public static function loai_tai_lieu() {
		return array(
			'ly-thuyet' => 'Lý thuyết',
			'thuc-hanh' => 'Thực hành',
			'on-tap'    => 'Ôn tập',
			'khac'      => 'Khác',
		);
	}

	/**
	 * Các kiểu nội dung có thể gắn tài liệu vào (khóa học, bài học của LearnPress, trang).
	 */
	public static function kieu_bai_viet_gan() {
		return apply_filters( 'tlbh_kieu_bai_viet', array( 'lp_course', 'lp_lesson', 'page' ) );
	}

	public static function lay_luot_tai( $id ) {
		return (int) get_post_meta( $id, '_tlbh_luot_tai', true );
	}

	public static function khoi_tao() {
		add_action( 'init', array( __CLASS__, 'dang_ky_kieu' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'them_hop' ) );
		add_action( 'save_post_' . self::KIEU, array( __CLASS__, 'luu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'nap_js' ) );
		add_filter( 'manage_' . self::KIEU . '_posts_columns', array( __CLASS__, 'cot' ) );
		add_action( 'manage_' . self::KIEU . '_posts_custom_column', array( __CLASS__, 'noi_dung_cot' ), 10, 2 );
	}

	public static function dang_ky_kieu() {
		register_post_type(
			self::KIEU,
			array(
				'labels'        => array(
					'name'          => 'Tài liệu',
					'singular_name' => 'Tài liệu',
					'add_new'       => 'Thêm tài liệu',
					'add_new_item'  => 'Thêm tài liệu mới',
					'edit_item'     => 'Sửa tài liệu',
					'all_items'     => 'Tất cả tài liệu',
					'search_items'  => 'Tìm tài liệu',
					'not_found'     => 'Chưa có tài liệu nào.',
				),
				'public'        => false,
				'show_ui'       => true,
				'menu_icon'     => 'dashicons-media-document',
				'menu_position' => 25,
				'supports'      => array( 'title' ),
			)
		);
	}

	public static function them_hop() {
		add_meta_box( 'tlbh_hop', 'Thông tin tài liệu', array( __CLASS__, 've_hop' ), self::KIEU, 'normal', 'high' );
	}

	public static function ve_hop( $post ) {
		wp_nonce_field( 'tlbh_luu', 'tlbh_nonce' );
		$file_id = (int) get_post_meta( $post->ID, '_tlbh_file_id', true );
		$gan     = (int) get_post_meta( $post->ID, '_tlbh_gan_voi', true );
		$loai    = get_post_meta( $post->ID, '_tlbh_loai', true );
		$ten_tep = $file_id ? basename( (string) get_attached_file( $file_id ) ) : '';
		$bai     = get_posts(
			array(
				'post_type'   => self::kieu_bai_viet_gan(),
				'post_status' => array( 'publish', 'draft', 'private' ),
				'numberposts' => 200,
				'orderby'     => 'title',
				'order'       => 'ASC',
			)
		);
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row">Tệp tải về</th>
				<td>
					<input type="hidden" id="tlbh_file_id" name="tlbh_file_id" value="<?php echo esc_attr( $file_id ); ?>">
					<button type="button" class="button" id="tlbh-chon-tep">Chọn tệp</button>
					<span id="tlbh-ten-tep"><?php echo esc_html( $ten_tep ); ?></span>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="tlbh_gan_voi">Gắn với khóa học / bài học</label></th>
				<td>
					<select id="tlbh_gan_voi" name="tlbh_gan_voi">
						<option value="0">-- Chọn --</option>
						<?php foreach ( $bai as $b ) : ?>
							<?php $kieu = get_post_type_object( $b->post_type ); ?>
							<option value="<?php echo esc_attr( $b->ID ); ?>" <?php selected( $gan, $b->ID ); ?>>
								<?php echo esc_html( $b->post_title . ' (' . ( $kieu ? $kieu->labels->singular_name : $b->post_type ) . ')' ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="tlbh_loai">Loại tài liệu</label></th>
				<td>
					<select id="tlbh_loai" name="tlbh_loai">
						<?php foreach ( self::loai_tai_lieu() as $ma => $ten ) : ?>
							<option value="<?php echo esc_attr( $ma ); ?>" <?php selected( $loai, $ma ); ?>><?php echo esc_html( $ten ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row">Lượt tải</th>
				<td><?php echo esc_html( self::lay_luot_tai( $post->ID ) ); ?></td>
			</tr>
		</table>
		<?php
	}

	public static function luu( $post_id ) {
		if ( ! isset( $_POST['tlbh_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tlbh_nonce'] ) ), 'tlbh_luu' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$file_id = isset( $_POST['tlbh_file_id'] ) ? absint( $_POST['tlbh_file_id'] ) : 0;
		if ( $file_id && 'attachment' !== get_post_type( $file_id ) ) {
			$file_id = 0;
		}

		$gan = isset( $_POST['tlbh_gan_voi'] ) ? absint( $_POST['tlbh_gan_voi'] ) : 0;
		if ( $gan && ! in_array( get_post_type( $gan ), self::kieu_bai_viet_gan(), true ) ) {
			$gan = 0;
		}

		$ds   = self::loai_tai_lieu();
		$loai = isset( $_POST['tlbh_loai'] ) ? sanitize_key( wp_unslash( $_POST['tlbh_loai'] ) ) : 'khac';
		if ( ! isset( $ds[ $loai ] ) ) {
			$loai = 'khac';
		}

		update_post_meta( $post_id, '_tlbh_file_id', $file_id );
		update_post_meta( $post_id, '_tlbh_gan_voi', $gan );
		update_post_meta( $post_id, '_tlbh_loai', $loai );
	}

	public static function nap_js() {
		$man_hinh = get_current_screen();
		if ( ! $man_hinh || self::KIEU !== $man_hinh->post_type || 'post' !== $man_hinh->base ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'tlbh-admin', TLBH_URL . 'assets/tlbh-admin.js', array( 'jquery' ), TLBH_VERSION, true );
	}

	public static function cot( $cot ) {
		$moi = array();
		foreach ( $cot as $khoa => $ten ) {
			$moi[ $khoa ] = $ten;
			if ( 'title' === $khoa ) {
				$moi['tlbh_loai'] = 'Loại';
				$moi['tlbh_gan']  = 'Gắn với';
				$moi['tlbh_tai']  = 'Lượt tải';
			}
		}
		return $moi;
	}

	public static function noi_dung_cot( $cot, $post_id ) {
		if ( 'tlbh_loai' === $cot ) {
			$ds   = self::loai_tai_lieu();
			$loai = get_post_meta( $post_id, '_tlbh_loai', true );
			echo esc_html( isset( $ds[ $loai ] ) ? $ds[ $loai ] : '' );
		} elseif ( 'tlbh_gan' === $cot ) {
			$gan = (int) get_post_meta( $post_id, '_tlbh_gan_voi', true );
			echo $gan ? esc_html( get_the_title( $gan ) ) : '&mdash;';
		} elseif ( 'tlbh_tai' === $cot ) {
			echo esc_html( self::lay_luot_tai( $post_id ) );
		}
	}
}

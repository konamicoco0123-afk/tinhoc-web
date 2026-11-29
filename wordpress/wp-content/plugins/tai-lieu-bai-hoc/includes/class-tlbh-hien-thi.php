<?php
/**
 * Hiển thị danh sách tài liệu (shortcode) và xử lý tải về, đếm lượt tải.
 *
 * @package tai-lieu-bai-hoc
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TLBH_Hien_Thi {

	public static function khoi_tao() {
		add_shortcode( 'tai_lieu_bai_hoc', array( __CLASS__, 'shortcode' ) );
		add_action( 'template_redirect', array( __CLASS__, 'xu_ly_tai' ) );
	}

	public static function url_tai( $id ) {
		return add_query_arg( 'tlbh_tai', (int) $id, home_url( '/' ) );
	}

	/**
	 * [tai_lieu_bai_hoc]  hoặc  [tai_lieu_bai_hoc bai="123" loai="thuc-hanh"]
	 */
	public static function shortcode( $thuoc_tinh ) {
		$tt  = shortcode_atts(
			array(
				'bai'  => 0,
				'loai' => '',
			),
			$thuoc_tinh,
			'tai_lieu_bai_hoc'
		);
		$bai = absint( $tt['bai'] );
		if ( ! $bai ) {
			$bai = (int) get_the_ID();
		}
		if ( ! $bai ) {
			return '';
		}

		$truy_van = array(
			array(
				'key'     => '_tlbh_gan_voi',
				'value'   => $bai,
				'compare' => '=',
				'type'    => 'NUMERIC',
			),
		);
		$loai     = sanitize_key( $tt['loai'] );
		if ( $loai ) {
			$truy_van[] = array(
				'key'   => '_tlbh_loai',
				'value' => $loai,
			);
		}
		$ds = get_posts(
			array(
				'post_type'   => TLBH_Tai_Lieu::KIEU,
				'post_status' => 'publish',
				'numberposts' => -1,
				'orderby'     => 'menu_order title',
				'order'       => 'ASC',
				'meta_query'  => $truy_van, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		if ( empty( $ds ) ) {
			return '';
		}

		wp_enqueue_style( 'tlbh', TLBH_URL . 'assets/tlbh.css', array(), TLBH_VERSION );

		$loai_ds  = TLBH_Tai_Lieu::loai_tai_lieu();
		$tieu_de  = (string) TLBH_Cai_Dat::lay( 'tieu_de' );
		$tieu_de  = '' !== $tieu_de ? $tieu_de : 'Tài liệu bài học';
		$hien_tai = (bool) TLBH_Cai_Dat::lay( 'hien_luot_tai' );
		$can_dn   = (bool) TLBH_Cai_Dat::lay( 'yeu_cau_dang_nhap' ) && ! is_user_logged_in();

		$html  = '<div class="tlbh-danh-sach"><h3 class="tlbh-tieu-de">' . esc_html( $tieu_de ) . '</h3><ul class="tlbh-ds">';
		foreach ( $ds as $tl ) {
			$file_id = (int) get_post_meta( $tl->ID, '_tlbh_file_id', true );
			if ( ! $file_id ) {
				continue;
			}
			$duong_dan = get_attached_file( $file_id );
			$thong_tin = array();
			if ( $duong_dan ) {
				$duoi = strtoupper( pathinfo( $duong_dan, PATHINFO_EXTENSION ) );
				if ( $duoi ) {
					$thong_tin[] = $duoi;
				}
				$dung_luong = file_exists( $duong_dan ) ? filesize( $duong_dan ) : 0;
				if ( $dung_luong ) {
					$thong_tin[] = size_format( $dung_luong );
				}
			}
			if ( $hien_tai ) {
				$thong_tin[] = TLBH_Tai_Lieu::lay_luot_tai( $tl->ID ) . ' lượt tải';
			}
			$ma_loai = get_post_meta( $tl->ID, '_tlbh_loai', true );
			$ten_loai = isset( $loai_ds[ $ma_loai ] ) ? $loai_ds[ $ma_loai ] : '';

			$html .= '<li class="tlbh-muc">';
			if ( $ten_loai ) {
				$html .= '<span class="tlbh-loai">' . esc_html( $ten_loai ) . '</span>';
			}
			$html .= '<a class="tlbh-lien-ket" href="' . esc_url( self::url_tai( $tl->ID ) ) . '">' . esc_html( get_the_title( $tl ) ) . '</a>';
			if ( $thong_tin ) {
				$html .= '<span class="tlbh-thong-tin">' . esc_html( implode( ' · ', $thong_tin ) ) . '</span>';
			}
			$html .= '</li>';
		}
		$html .= '</ul>';
		if ( $can_dn ) {
			$html .= '<p class="tlbh-ghi-chu">Bạn cần đăng nhập để tải tài liệu.</p>';
		}
		$html .= '</div>';
		return $html;
	}

	/**
	 * Xử lý đường dẫn ?tlbh_tai=ID: kiểm tra, tăng lượt tải rồi chuyển tới tệp.
	 */
	public static function xu_ly_tai() {
		if ( empty( $_GET['tlbh_tai'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$id = absint( $_GET['tlbh_tai'] ); // phpcs:ignore WordPress.Security.NonceVerification
		$tl = $id ? get_post( $id ) : null;
		if ( ! $tl || TLBH_Tai_Lieu::KIEU !== $tl->post_type || 'publish' !== $tl->post_status ) {
			wp_die( 'Không tìm thấy tài liệu.', 'Không tìm thấy', array( 'response' => 404 ) );
		}
		if ( TLBH_Cai_Dat::lay( 'yeu_cau_dang_nhap' ) && ! is_user_logged_in() ) {
			wp_safe_redirect( wp_login_url( self::url_tai( $id ) ) );
			exit;
		}
		$url = wp_get_attachment_url( (int) get_post_meta( $id, '_tlbh_file_id', true ) );
		if ( ! $url ) {
			wp_die( 'Tài liệu chưa có tệp.', 'Không có tệp', array( 'response' => 404 ) );
		}
		update_post_meta( $id, '_tlbh_luot_tai', TLBH_Tai_Lieu::lay_luot_tai( $id ) + 1 );
		nocache_headers();
		wp_redirect( esc_url_raw( $url ) ); // phpcs:ignore WordPress.Security.SafeRedirect
		exit;
	}
}

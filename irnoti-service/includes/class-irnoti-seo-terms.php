<?php
defined( 'ABSPATH' ) || exit;

/** SEO title, description and noindex on the edit screen of categories, tags and product categories. */
class IRNoti_SEO_Terms {
	const NONCE = 'irnoti_seo_term';

	public static function init(): void {
		add_action( 'admin_init', array( __CLASS__, 'hooks' ) );
	}

	public static function hooks(): void {
		if ( ! IRNoti_SEO_Head::active() ) {
			return;
		}
		foreach ( get_taxonomies( array( 'public' => true ) ) as $tax ) {
			add_action( $tax . '_edit_form_fields', array( __CLASS__, 'render' ) );
			add_action( 'edited_' . $tax, array( __CLASS__, 'save' ) );
		}
	}

	public static function render( WP_Term $term ): void {
		wp_nonce_field( self::NONCE, 'irnoti_seo_term_nonce' );
		$title = (string) get_term_meta( $term->term_id, IRNoti_SEO_Head::TITLE, true );
		$desc  = (string) get_term_meta( $term->term_id, IRNoti_SEO_Head::DESC, true );
		echo '<tr class="form-field"><th><label for="irnoti-term-title">' . esc_html__( 'عنوان سئو', 'irnoti-service' ) . '</label></th><td><input type="text" id="irnoti-term-title" name="irnoti_term_title" value="' . esc_attr( $title ) . '" dir="auto"><p class="description">' . esc_html__( 'خالی بماند، از الگوی عنوان ساخته می‌شود.', 'irnoti-service' ) . '</p></td></tr>';
		echo '<tr class="form-field"><th><label for="irnoti-term-desc">' . esc_html__( 'توضیحات متا', 'irnoti-service' ) . '</label></th><td><textarea id="irnoti-term-desc" name="irnoti_term_desc" rows="3" dir="auto">' . esc_textarea( $desc ) . '</textarea></td></tr>';
		echo '<tr class="form-field"><th>' . esc_html__( 'موتورهای جستجو', 'irnoti-service' ) . '</th><td><label><input type="checkbox" name="irnoti_term_noindex" value="1" ' . checked( '1', (string) get_term_meta( $term->term_id, IRNoti_SEO_Head::NOINDEX, true ), false ) . '> ' . esc_html__( 'این بایگانی در نتایج جستجو نیاید (noindex)', 'irnoti-service' ) . '</label></td></tr>';
	}

	public static function save( int $term_id ): void {
		if ( ! isset( $_POST['irnoti_seo_term_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['irnoti_seo_term_nonce'] ) ), self::NONCE ) || ! current_user_can( 'edit_term', $term_id ) ) {
			return;
		}
		$values = array(
			IRNoti_SEO_Head::TITLE   => sanitize_text_field( wp_unslash( (string) ( $_POST['irnoti_term_title'] ?? '' ) ) ),
			IRNoti_SEO_Head::DESC    => sanitize_text_field( wp_unslash( (string) ( $_POST['irnoti_term_desc'] ?? '' ) ) ),
			IRNoti_SEO_Head::NOINDEX => empty( $_POST['irnoti_term_noindex'] ) ? '' : '1',
		);
		foreach ( $values as $key => $value ) {
			if ( '' === $value ) {
				delete_term_meta( $term_id, $key );
			} else {
				update_term_meta( $term_id, $key, wp_slash( $value ) );
			}
		}
	}
}

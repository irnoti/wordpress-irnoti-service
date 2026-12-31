<?php
defined( 'ABSPATH' ) || exit;

/** Order screen (manual SMS, tracking code), product manager mobile and the checkout SMS consent. */
class IRNoti_Order {
	const TRACK   = '_irnoti_tracking_code';
	const CARRIER = '_irnoti_tracking_carrier';
	const OPTIN   = '_irnoti_optin';
	const VENDOR  = '_irnoti_vendor_mobile';
	const FIELD   = 'irnoti/sms-optin';

	public static function init(): void {
		add_action( 'add_meta_boxes', array( __CLASS__, 'boxes' ) );
		add_action( 'woocommerce_process_shop_order_meta', array( __CLASS__, 'save' ), 60 );
		add_action( 'wp_ajax_irnoti_order_sms', array( __CLASS__, 'ajax_sms' ) );
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'vendor_field' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'vendor_save' ) );
		// Consent: classic checkout…
		add_action( 'woocommerce_review_order_before_submit', array( __CLASS__, 'optin_checkbox' ) );
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'optin_save' ) );
		// …and block checkout.
		add_action( 'woocommerce_init', array( __CLASS__, 'optin_block_field' ) );
		add_action( 'woocommerce_store_api_checkout_update_order_meta', array( __CLASS__, 'optin_from_block' ) );
	}

	private static function consent_on(): bool {
		return (bool) IRNoti_Settings::get( 'sms_optin' );
	}

	/** False only when the buyer was asked at checkout and said no. */
	public static function consented( WC_Order $order ): bool {
		return ! self::consent_on() || '0' !== (string) $order->get_meta( self::OPTIN );
	}

	public static function optin_checkbox(): void {
		if ( self::consent_on() ) {
			echo '<p class="form-row"><label class="woocommerce-form__label checkbox"><input type="checkbox" class="woocommerce-form__input-checkbox" name="irnoti_optin" value="1" checked> <span>' . esc_html__( 'پیامک وضعیت سفارش برایم ارسال شود', 'irnoti-service' ) . '</span></label></p>';
		}
	}

	public static function optin_save( WC_Order $order ): void {
		if ( self::consent_on() ) {
			$order->update_meta_data( self::OPTIN, empty( $_POST['irnoti_optin'] ) ? '0' : '1' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verifies the checkout nonce.
		}
	}

	public static function optin_block_field(): void {
		if ( self::consent_on() && function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			woocommerce_register_additional_checkout_field( array( 'id' => self::FIELD, 'label' => __( 'پیامک وضعیت سفارش برایم ارسال شود', 'irnoti-service' ), 'location' => 'order', 'type' => 'checkbox' ) );
		}
	}

	public static function optin_from_block( WC_Order $order ): void {
		if ( self::consent_on() && function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			$order->update_meta_data( self::OPTIN, $order->get_meta( '_wc_other/' . self::FIELD ) ? '1' : '0' );
		}
	}

	/* ---------- order screen ---------- */

	public static function boxes(): void {
		$screens = array( 'shop_order' );
		if ( function_exists( 'wc_get_page_screen_id' ) ) {
			$screens[] = wc_get_page_screen_id( 'shop-order' ); // High-performance order storage.
		}
		add_meta_box( 'irnoti_order', __( 'پیامک و رهگیری (IRNoti)', 'irnoti-service' ), array( __CLASS__, 'box' ), array_unique( $screens ), 'side' );
	}

	public static function box( $post_or_order ): void {
		$order = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID ?? 0 );
		if ( ! $order ) {
			return;
		}
		wp_nonce_field( 'irnoti_order', 'irnoti_order_nonce' );
		echo '<p><label>' . esc_html__( 'کد رهگیری مرسوله', 'irnoti-service' ) . '<input type="text" dir="ltr" class="widefat" name="irnoti_tracking_code" value="' . esc_attr( (string) $order->get_meta( self::TRACK ) ) . '"></label></p>';
		echo '<p><label>' . esc_html__( 'شرکت ارسال (پست، تیپاکس…)', 'irnoti-service' ) . '<input type="text" class="widefat" name="irnoti_tracking_carrier" value="' . esc_attr( (string) $order->get_meta( self::CARRIER ) ) . '"></label></p>';
		echo '<p class="description">' . esc_html__( 'با ذخیرهٔ سفارش، قانون «ثبت کد رهگیری» اجرا می‌شود.', 'irnoti-service' ) . '</p><hr>';
		echo '<p><label>' . esc_html__( 'پیامک دستی به مشتری', 'irnoti-service' ) . '<textarea class="widefat" rows="3" id="irnoti-order-text"></textarea></label></p>';
		echo '<p><button type="button" class="button" id="irnoti-order-send">' . esc_html__( 'ارسال', 'irnoti-service' ) . '</button> <span id="irnoti-order-result"></span></p>';
		$data = array( 'order' => $order->get_id(), 'nonce' => wp_create_nonce( 'irnoti_order_sms' ) );
		wp_print_inline_script_tag( '(function(d){var b=document.getElementById("irnoti-order-send");b.addEventListener("click",function(){var f=new FormData(),o=document.getElementById("irnoti-order-result");f.append("action","irnoti_order_sms");f.append("order",d.order);f.append("nonce",d.nonce);f.append("text",document.getElementById("irnoti-order-text").value);b.disabled=true;fetch(ajaxurl,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(r){o.textContent=r.data&&r.data.message||"";b.disabled=false})})})(' . wp_json_encode( $data ) . ');' );
	}

	public static function save( $order_id ): void {
		if ( ! isset( $_POST['irnoti_order_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['irnoti_order_nonce'] ) ), 'irnoti_order' ) || ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		$code    = sanitize_text_field( wp_unslash( $_POST['irnoti_tracking_code'] ?? '' ) );
		$carrier = sanitize_text_field( wp_unslash( $_POST['irnoti_tracking_carrier'] ?? '' ) );
		$changed = '' !== $code && $code !== (string) $order->get_meta( self::TRACK );
		$order->update_meta_data( self::TRACK, $code );
		$order->update_meta_data( self::CARRIER, $carrier );
		$order->save();
		if ( $changed ) {
			IRNoti_SMS_Rules::order_event( 'wc_tracking', $order, 'track-' . md5( $code ) );
		}
	}

	public static function ajax_sms(): void {
		check_ajax_referer( 'irnoti_order_sms', 'nonce' );
		current_user_can( 'edit_shop_orders' ) || wp_send_json_error( null, 403 );
		$order = wc_get_order( absint( $_POST['order'] ?? 0 ) );
		$text  = sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) );
		if ( ! $order || '' === $text ) {
			wp_send_json_error( array( 'message' => __( 'متن خالی است.', 'irnoti-service' ) ), 400 );
		}
		$text = IRNoti_SMS_Rules::render( $text, IRNoti_SMS_Rules::order_vars( $order ) );
		$res  = IRNoti_SMS::send( $order->get_billing_phone(), $text );
		is_wp_error( $res ) && wp_send_json_error( array( 'message' => $res->get_error_message() ) );
		$order->add_order_note( __( 'پیامک دستی: ', 'irnoti-service' ) . $text );
		wp_send_json_success( array( 'message' => __( 'ارسال شد.', 'irnoti-service' ) ) );
	}

	/* ---------- product manager ---------- */

	public static function vendor_field(): void {
		woocommerce_wp_text_input( array( 'id' => self::VENDOR, 'label' => __( 'موبایل مسئول محصول', 'irnoti-service' ), 'description' => __( 'قانون‌هایی با گیرندهٔ «مسئول محصول» به این شماره پیامک می‌زنند.', 'irnoti-service' ), 'desc_tip' => true, 'type' => 'tel' ) );
	}

	public static function vendor_save( WC_Product $product ): void {
		if ( isset( $_POST[ self::VENDOR ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verifies the product nonce.
			$product->update_meta_data( self::VENDOR, IRNoti_SMS::normalize( sanitize_text_field( wp_unslash( $_POST[ self::VENDOR ] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}
	}

	/** @return array<string,string[]> vendor mobile => their lines of the order. */
	public static function vendor_items( WC_Order $order ): array {
		$out = array();
		foreach ( $order->get_items() as $item ) {
			$mobile = (string) get_post_meta( $item->get_product_id(), self::VENDOR, true );
			if ( IRNoti_Mobile::valid( $mobile ) ) {
				$out[ $mobile ][] = $item->get_name() . ' × ' . $item->get_quantity();
			}
		}
		return $out;
	}
}

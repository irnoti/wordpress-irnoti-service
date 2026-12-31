<?php
defined( 'ABSPATH' ) || exit;

/** "Tell me when it is back in stock / on sale" on WooCommerce product pages. Numbers are confirmed by a code before they are stored. */
class IRNoti_Stock_Notify {
	const META = '_irnoti_notify';

	public static function init(): void {
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'box' ), 35 );
		add_action( 'wp_ajax_irnoti_notify', array( __CLASS__, 'ajax' ) );
		add_action( 'wp_ajax_nopriv_irnoti_notify', array( __CLASS__, 'ajax' ) );
		add_action( 'woocommerce_product_set_stock_status', array( __CLASS__, 'on_stock' ), 10, 3 );
		add_action( 'woocommerce_variation_set_stock_status', array( __CLASS__, 'on_stock' ), 10, 3 );
		add_action( 'woocommerce_update_product', array( __CLASS__, 'on_sale' ) );
		add_action( 'wc_after_products_starting_sales', array( __CLASS__, 'on_sales_start' ) );
	}

	public static function enabled(): bool {
		return (bool) IRNoti_Settings::get( 'stock_notify' ) && IRNoti_API::configured();
	}

	public static function box(): void {
		global $product;
		if ( ! self::enabled() || ! $product instanceof WC_Product ) {
			return;
		}
		$types = array();
		if ( ! $product->is_in_stock() ) {
			$types['stock'] = __( 'وقتی موجود شد', 'irnoti-service' );
		}
		if ( ! $product->is_on_sale() ) {
			$types['sale'] = __( 'وقتی تخفیف خورد', 'irnoti-service' );
		}
		if ( ! $types ) {
			return;
		}
		wp_enqueue_style( 'irnoti-auth', IRNOTI_URL . 'assets/css/otp.css', array(), IRNOTI_VERSION );
		wp_enqueue_script( 'irnoti-notify', IRNOTI_URL . 'assets/js/notify.js', array(), IRNOTI_VERSION, true );
		$mine = is_user_logged_in() ? IRNoti_Mobile::of( get_current_user_id() ) : '';
		echo '<details class="irnoti-notify" dir="rtl" data-ajax="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '" data-nonce="' . esc_attr( wp_create_nonce( 'irnoti_notify' ) ) . '"><summary>' . esc_html__( '🔔 با پیامک خبرم کن', 'irnoti-service' ) . '</summary><form>';
		echo '<input type="hidden" name="product" value="' . (int) $product->get_id() . '"><select name="type">';
		foreach ( $types as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '">' . esc_html( $label ) . '</option>';
		}
		echo '</select> <input type="tel" name="mobile" dir="ltr" required placeholder="09123456789" value="' . esc_attr( $mine ) . '"> ';
		echo '<input type="text" name="code" dir="ltr" inputmode="numeric" maxlength="6" autocomplete="one-time-code" placeholder="' . esc_attr__( 'کد تأیید', 'irnoti-service' ) . '" hidden> <button type="submit" class="button">' . esc_html__( 'ثبت', 'irnoti-service' ) . '</button></form><p class="irnoti-msg" role="status"></p></details>';
	}

	public static function ajax(): void {
		check_ajax_referer( 'irnoti_notify', 'nonce' );
		$mobile  = IRNoti_SMS::normalize( sanitize_text_field( wp_unslash( $_POST['mobile'] ?? '' ) ) );
		$type    = 'sale' === sanitize_key( wp_unslash( $_POST['type'] ?? '' ) ) ? 'sale' : 'stock';
		$product = wc_get_product( absint( $_POST['product'] ?? 0 ) );
		if ( ! self::enabled() || ! $product || 'publish' !== $product->get_status() || ! IRNoti_Mobile::valid( $mobile ) ) {
			wp_send_json_error( array( 'message' => __( 'اطلاعات نادرست است.', 'irnoti-service' ) ), 400 );
		}
		// A signed-in user's own verified number needs no code; any other number must prove itself.
		if ( ! is_user_logged_in() || IRNoti_Mobile::of( get_current_user_id() ) !== $mobile ) {
			$code    = sanitize_text_field( wp_unslash( $_POST['code'] ?? '' ) );
			$purpose = 'notify' . $product->get_id();
			if ( '' === $code ) {
				IRNoti_OTP::send( $purpose, $mobile ) || wp_send_json_error( array( 'message' => __( 'تعداد درخواست‌ها زیاد است؛ کمی بعد تلاش کنید.', 'irnoti-service' ) ), 429 );
				wp_send_json_success( array( 'need_code' => true, 'message' => __( 'کد تأیید ارسال شد؛ آن را وارد کنید.', 'irnoti-service' ) ) );
			}
			IRNoti_OTP::check( $purpose, $mobile, $code ) || wp_send_json_error( array( 'message' => __( 'کد نادرست یا منقضی است.', 'irnoti-service' ) ), 400 );
		}
		self::subscribe( $product->get_id(), $mobile, $type );
		wp_send_json_success( array( 'message' => __( 'ثبت شد؛ به شما خبر می‌دهیم.', 'irnoti-service' ) ) );
	}

	public static function subscribe( int $product_id, string $mobile, string $type ): void {
		$value = $type . '|' . $mobile;
		if ( ! in_array( $value, (array) get_post_meta( $product_id, self::META ), true ) ) {
			add_post_meta( $product_id, self::META, $value );
		}
	}

	/** Takes (and removes) everyone waiting for this event, then queues their message. */
	private static function notify( int $product_id, string $type ): void {
		$numbers = array();
		foreach ( (array) get_post_meta( $product_id, self::META ) as $value ) {
			list( $t, $mobile ) = array_pad( explode( '|', (string) $value, 2 ), 2, '' );
			if ( $t === $type && delete_post_meta( $product_id, self::META, $value ) ) {
				$numbers[] = $mobile;
			}
		}
		$product = $numbers ? wc_get_product( $product_id ) : null;
		if ( ! $product ) {
			return;
		}
		$tpl  = (string) IRNoti_Settings::get( 'sale' === $type ? 'sale_text' : 'stock_text' );
		$text = IRNoti_SMS_Rules::render( $tpl, array( 'site' => get_bloginfo( 'name' ), 'product_name' => $product->get_name(), 'product_url' => get_permalink( $product_id ) ) );
		IRNoti_Bulk::enqueue( $numbers, $text, ( 'sale' === $type ? __( 'خبر تخفیف: ', 'irnoti-service' ) : __( 'خبر موجودی: ', 'irnoti-service' ) ) . $product->get_name() );
	}

	public static function on_stock( $product_id, $status, $product = null ): void {
		if ( 'instock' !== $status || ! self::enabled() ) {
			return;
		}
		self::notify( (int) $product_id, 'stock' );
		if ( $product instanceof WC_Product && $product->get_parent_id() ) {
			self::notify( $product->get_parent_id(), 'stock' );
		}
	}

	public static function on_sale( $product_id ): void {
		$product = self::enabled() ? wc_get_product( $product_id ) : null;
		if ( $product && 'publish' === $product->get_status() && $product->is_on_sale() ) {
			self::notify( (int) $product_id, 'sale' );
		}
	}

	public static function on_sales_start( $ids ): void {
		array_map( array( __CLASS__, 'on_sale' ), (array) $ids );
	}
}

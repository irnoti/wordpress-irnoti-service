<?php
defined( 'ABSPATH' ) || exit;

/**
 * Login and registration with a mobile number: SMS code or password, password reset, popup,
 * WooCommerce / wp-login forms and mobile verification for signed-in users.
 * Shortcodes: [irnoti_login], [irnoti_login_button], [irnoti_mobile_verify].
 */
class IRNoti_Auth {
	private static bool $need_modal = false;

	public static function init(): void {
		add_shortcode( 'irnoti_login', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'irnoti_login_button', array( __CLASS__, 'button_shortcode' ) );
		add_shortcode( 'irnoti_mobile_verify', array( __CLASS__, 'verify_shortcode' ) );
		foreach ( array( 'send', 'verify', 'register', 'password', 'reset', 'own' ) as $a ) {
			add_action( 'wp_ajax_nopriv_irnoti_auth_' . $a, array( __CLASS__, 'ajax_' . $a ) );
			add_action( 'wp_ajax_irnoti_auth_' . $a, array( __CLASS__, 'ajax_' . $a ) );
		}
		add_action( 'show_user_profile', array( __CLASS__, 'profile_field' ) );
		add_action( 'edit_user_profile', array( __CLASS__, 'profile_field' ) );
		add_action( 'personal_options_update', array( __CLASS__, 'save_profile' ) );
		add_action( 'edit_user_profile_update', array( __CLASS__, 'save_profile' ) );
		add_filter( 'manage_users_columns', array( __CLASS__, 'column' ) );
		add_filter( 'manage_users_custom_column', array( __CLASS__, 'column_value' ), 10, 3 );
		add_action( 'wp_footer', array( __CLASS__, 'footer' ), 5 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'popup_assets' ) );
		add_action( 'woocommerce_before_customer_login_form', array( __CLASS__, 'woo_login' ) );
		add_action( 'woocommerce_before_checkout_form', array( __CLASS__, 'woo_checkout_login' ), 5 );
		add_action( 'woocommerce_after_edit_account_form', array( __CLASS__, 'woo_account' ) );
		add_action( 'login_enqueue_scripts', array( __CLASS__, 'wp_login_assets' ) );
		add_action( 'login_footer', array( __CLASS__, 'wp_login_form' ) );
		add_action( 'template_redirect', array( __CLASS__, 'require_login_at_checkout' ) );
	}

	public static function enabled(): bool {
		return (bool) IRNoti_Settings::get( 'otp_login' ) && IRNoti_API::configured();
	}

	private static function registration(): bool {
		return (bool) IRNoti_Settings::get( 'auth_register' );
	}

	/* ---------- markup ---------- */

	private static function assets(): void {
		wp_enqueue_style( 'irnoti-auth', IRNOTI_URL . 'assets/css/otp.css', array(), IRNOTI_VERSION );
		wp_enqueue_script( 'irnoti-auth', IRNOTI_URL . 'assets/js/otp.js', array(), IRNOTI_VERSION, true );
		wp_localize_script( 'irnoti-auth', 'IRNOTI_AUTH', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'irnoti_auth' ) ) );
	}

	private static function field( string $label, string $name, string $type, string $attrs = '' ): string {
		return '<p><label>' . esc_html( $label ) . '<input type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" ' . $attrs . '></label></p>';
	}

	private static function submit( string $label ): string {
		return '<p><button type="submit">' . esc_html( $label ) . '</button></p>';
	}

	private static function link( string $goto, string $label ): string {
		return '<button type="button" class="irnoti-link" data-goto="' . esc_attr( $goto ) . '">' . esc_html( $label ) . '</button>';
	}

	/** The login / registration box. */
	public static function form( string $redirect = '' ): string {
		self::assets();
		$redirect = $redirect ?: (string) IRNoti_Settings::get( 'auth_redirect' );
		$password = (bool) IRNoti_Settings::get( 'auth_password' );
		$mobile   = self::field( __( 'شمارهٔ موبایل', 'irnoti-service' ), 'mobile', 'tel', 'dir="ltr" required autocomplete="tel" placeholder="09123456789"' );
		$code     = self::field( __( 'کد دریافتی', 'irnoti-service' ), 'code', 'text', 'dir="ltr" inputmode="numeric" maxlength="6" required autocomplete="one-time-code"' );
		$newpass  = 'dir="ltr" minlength="8" autocomplete="new-password"';

		$h  = '<div class="irnoti-otp" dir="rtl" data-redirect="' . esc_url( $redirect ) . '">';
		$h .= '<h3>' . esc_html( self::registration() ? __( 'ورود | ثبت‌نام', 'irnoti-service' ) : __( 'ورود', 'irnoti-service' ) ) . '</h3>';
		$h .= '<form data-step="send">' . $mobile . self::submit( __( 'دریافت کد', 'irnoti-service' ) );
		$h .= $password ? self::link( 'password', __( 'ورود با رمز عبور', 'irnoti-service' ) ) : '';
		$h .= '</form>';
		$h .= '<form data-step="verify" hidden>' . $code . self::submit( __( 'تأیید', 'irnoti-service' ) ) . '<button type="button" class="irnoti-link" data-resend disabled></button> ' . self::link( 'send', __( 'تغییر شماره', 'irnoti-service' ) ) . '</form>';
		if ( self::registration() ) {
			$h .= '<form data-step="register" hidden>';
			if ( IRNoti_Settings::get( 'auth_ask_name' ) ) {
				$h .= self::field( __( 'نام', 'irnoti-service' ), 'first_name', 'text', 'required autocomplete="given-name"' );
				$h .= self::field( __( 'نام خانوادگی', 'irnoti-service' ), 'last_name', 'text', 'required autocomplete="family-name"' );
			}
			if ( IRNoti_Settings::get( 'auth_ask_email' ) ) {
				$h .= self::field( __( 'ایمیل (اختیاری)', 'irnoti-service' ), 'email', 'email', 'dir="ltr" autocomplete="email"' );
			}
			$h .= self::field( __( 'رمز عبور (اختیاری)', 'irnoti-service' ), 'password', 'password', $newpass );
			$h .= self::submit( __( 'ساخت حساب', 'irnoti-service' ) ) . '</form>';
		}
		if ( $password ) {
			$h .= '<form data-step="password" hidden>' . $mobile . self::field( __( 'رمز عبور', 'irnoti-service' ), 'password', 'password', 'dir="ltr" required autocomplete="current-password"' ) . self::submit( __( 'ورود', 'irnoti-service' ) ) . self::link( 'forgot', __( 'فراموشی رمز', 'irnoti-service' ) ) . ' ' . self::link( 'send', __( 'ورود با کد پیامکی', 'irnoti-service' ) ) . '</form>';
			$h .= '<form data-step="forgot" hidden>' . $mobile . self::submit( __( 'دریافت کد بازیابی', 'irnoti-service' ) ) . self::link( 'password', __( 'بازگشت', 'irnoti-service' ) ) . '</form>';
			$h .= '<form data-step="reset" hidden>' . $code . self::field( __( 'رمز عبور جدید', 'irnoti-service' ), 'password', 'password', $newpass . ' required' ) . self::submit( __( 'ذخیره و ورود', 'irnoti-service' ) ) . '</form>';
		}
		return $h . '<p class="irnoti-msg" role="status"></p></div>';
	}

	public static function shortcode( $atts = array() ): string {
		if ( ! self::enabled() || is_user_logged_in() ) {
			return '';
		}
		$atts = shortcode_atts( array( 'redirect' => '' ), (array) $atts );
		return self::form( $atts['redirect'] );
	}

	public static function button_shortcode( $atts = array() ): string {
		$atts = shortcode_atts( array( 'text' => __( 'ورود / ثبت‌نام', 'irnoti-service' ) ), (array) $atts );
		if ( is_user_logged_in() ) {
			$url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : admin_url( 'profile.php' );
			return '<a class="irnoti-btn" href="' . esc_url( $url ) . '">' . esc_html__( 'حساب من', 'irnoti-service' ) . '</a>';
		}
		if ( ! self::enabled() ) {
			return '';
		}
		self::assets();
		self::$need_modal = true;
		return '<a class="irnoti-btn irnoti-login-trigger" href="#irnoti-login">' . esc_html( $atts['text'] ) . '</a>';
	}

	/** With the popup option on, any link to #irnoti-login (e.g. a menu item) opens it. */
	public static function popup_assets(): void {
		if ( self::enabled() && ! is_user_logged_in() && IRNoti_Settings::get( 'auth_popup' ) ) {
			self::assets();
			self::$need_modal = true;
		}
	}

	public static function footer(): void {
		if ( self::$need_modal && ! is_user_logged_in() ) {
			echo '<div class="irnoti-modal" id="irnoti-login" hidden><div class="irnoti-modal-box"><button type="button" class="irnoti-close" aria-label="' . esc_attr__( 'بستن', 'irnoti-service' ) . '">×</button>' . self::form() . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in form().
		}
	}

	public static function woo_login(): void {
		if ( self::enabled() && IRNoti_Settings::get( 'auth_woo' ) && ! is_user_logged_in() ) {
			// Sent here from the checkout: go back there after signing in.
			$to = isset( $_GET['irnoti_checkout'] ) ? wc_get_checkout_url() : wc_get_page_permalink( 'myaccount' );
			echo self::form( (string) $to ); // phpcs:ignore WordPress.Security.EscapeOutput
			if ( IRNoti_Settings::get( 'auth_woo_only' ) ) {
				echo '<style>#customer_login,.woocommerce-form-login{display:none!important}</style>';
			}
		}
	}

	public static function woo_checkout_login(): void {
		if ( self::enabled() && IRNoti_Settings::get( 'auth_woo' ) && ! is_user_logged_in() ) {
			echo self::form( (string) wc_get_checkout_url() ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	/** Optional: guests must sign in with their mobile before the checkout (classic and block). */
	public static function require_login_at_checkout(): void {
		if ( ! self::enabled() || ! IRNoti_Settings::get( 'auth_checkout_required' ) || ! IRNoti_Settings::get( 'auth_woo' ) || is_user_logged_in() ) {
			return;
		}
		if ( function_exists( 'is_checkout' ) && is_checkout() && ! is_order_received_page() && ! is_checkout_pay_page() ) {
			wp_safe_redirect( add_query_arg( 'irnoti_checkout', 1, wc_get_page_permalink( 'myaccount' ) ) );
			exit;
		}
	}

	public static function wp_login_assets(): void {
		if ( self::enabled() && IRNoti_Settings::get( 'auth_wplogin' ) ) {
			self::assets();
		}
	}

	public static function wp_login_form(): void {
		$action = isset( $_GET['action'] ) ? sanitize_key( $_GET['action'] ) : 'login';
		if ( self::enabled() && IRNoti_Settings::get( 'auth_wplogin' ) && 'login' === $action ) {
			$to = isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : admin_url();
			echo self::form( $to ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	/* ---------- own number ---------- */

	public static function verify_shortcode(): string {
		if ( ! self::enabled() || ! is_user_logged_in() ) {
			return '';
		}
		self::assets();
		$current = IRNoti_Mobile::of( get_current_user_id() );
		$h       = '<div class="irnoti-otp irnoti-own" dir="rtl"><h3>' . esc_html__( 'شمارهٔ موبایل', 'irnoti-service' ) . '</h3>';
		$h      .= '<p>' . ( $current ? esc_html__( 'شمارهٔ تأیید شده:', 'irnoti-service' ) . ' <bdi dir="ltr">' . esc_html( $current ) . '</bdi>' : esc_html__( 'هنوز شماره‌ای تأیید نکرده‌اید.', 'irnoti-service' ) ) . '</p>';
		$h      .= '<form data-step="own">' . self::field( __( 'شمارهٔ جدید', 'irnoti-service' ), 'mobile', 'tel', 'dir="ltr" required' ) . self::submit( __( 'دریافت کد', 'irnoti-service' ) ) . '</form>';
		$h      .= '<form data-step="owncode" hidden>' . self::field( __( 'کد دریافتی', 'irnoti-service' ), 'code', 'text', 'dir="ltr" inputmode="numeric" maxlength="6" required autocomplete="one-time-code"' ) . self::submit( __( 'تأیید شماره', 'irnoti-service' ) ) . '</form>';
		return $h . '<p class="irnoti-msg" role="status"></p></div>';
	}

	public static function woo_account(): void {
		echo self::verify_shortcode(); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	/* ---------- AJAX ---------- */

	private static function input( string $key ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- every caller runs start() first.
		return sanitize_text_field( wp_unslash( (string) ( $_POST[ $key ] ?? '' ) ) );
	}

	private static function password_input(): string {
		return (string) wp_unslash( $_POST['password'] ?? '' ); // phpcs:ignore WordPress.Security -- passwords are not altered; nonce checked in start().
	}

	/** Common checks; returns the normalized mobile. */
	private static function start(): string {
		check_ajax_referer( 'irnoti_auth', 'nonce' );
		self::enabled() || wp_send_json_error( array( 'message' => __( 'غیرفعال است.', 'irnoti-service' ) ), 403 );
		$mobile = IRNoti_SMS::normalize( self::input( 'mobile' ) );
		if ( ! IRNoti_Mobile::valid( $mobile ) ) {
			self::fail( 400, __( 'شمارهٔ موبایل نامعتبر است.', 'irnoti-service' ) );
		}
		return $mobile;
	}

	private static function fail( int $status = 400, string $message = '' ): void {
		wp_send_json_error( array( 'message' => $message ?: __( 'کد یا اطلاعات نادرست یا منقضی است.', 'irnoti-service' ) ), $status );
	}

	private static function too_many(): void {
		self::fail( 429, __( 'تعداد درخواست‌ها زیاد است؛ کمی بعد تلاش کنید.', 'irnoti-service' ) );
	}

	/** Administrators are excluded unless the site owner opts in with the `irnoti_otp_allow_admins` filter. */
	private static function login_allowed( WP_User $u ): bool {
		return ! user_can( $u, 'manage_options' ) || (bool) apply_filters( 'irnoti_otp_allow_admins', false );
	}

	private static function user_for( string $mobile ): ?WP_User {
		$u = IRNoti_Mobile::find_user( $mobile );
		return $u && self::login_allowed( $u ) ? $u : null;
	}

	/** Step 1. `purpose` is login (also registers) or reset. */
	public static function ajax_send(): void {
		$mobile  = self::start();
		$purpose = 'reset' === self::input( 'purpose' ) ? 'reset' : 'login';
		$deliver = null !== self::user_for( $mobile ) || ( 'login' === $purpose && self::registration() && IRNoti_Mobile::available( $mobile ) && null === IRNoti_Mobile::find_user( $mobile ) );
		IRNoti_OTP::send( $purpose, $mobile, $deliver ) || self::too_many();
		wp_send_json_success( array( 'message' => self::registration() && 'login' === $purpose ? __( 'کد تأیید ارسال شد.', 'irnoti-service' ) : __( 'اگر این شماره ثبت شده باشد، کد ارسال شد.', 'irnoti-service' ) ) );
	}

	/** Step 2: the code proves the number; sign in, or continue to registration. */
	public static function ajax_verify(): void {
		$mobile = self::start();
		IRNoti_OTP::check( 'login', $mobile, self::input( 'code' ) ) || self::fail();
		$user = self::user_for( $mobile );
		if ( $user ) {
			IRNoti_Mobile::of( $user->ID ) || IRNoti_Mobile::assign( $user->ID, $mobile ); // proven now.
			self::sign_in( $user );
		}
		( self::registration() && ! IRNoti_Mobile::find_user( $mobile ) && IRNoti_Mobile::available( $mobile ) ) || self::fail();
		$token = wp_generate_password( 40, false );
		set_transient( 'irnoti_tk_' . hash( 'sha256', $token ), $mobile, 15 * MINUTE_IN_SECONDS );
		wp_send_json_success( array( 'next' => 'register', 'token' => $token, 'message' => __( 'شماره تأیید شد؛ اطلاعات حساب را کامل کنید.', 'irnoti-service' ) ) );
	}

	public static function ajax_register(): void {
		$mobile = self::start();
		self::registration() || self::fail( 403 );
		$key = 'irnoti_tk_' . hash( 'sha256', self::input( 'token' ) );
		( get_transient( $key ) === $mobile && IRNoti_Mobile::available( $mobile ) && ! IRNoti_Mobile::find_user( $mobile ) ) || self::fail();

		$email = sanitize_email( self::input( 'email' ) );
		if ( '' !== self::input( 'email' ) && ( ! is_email( $email ) || email_exists( $email ) ) ) {
			self::fail( 400, __( 'این ایمیل قابل استفاده نیست.', 'irnoti-service' ) );
		}
		$password = self::password_input();
		if ( '' !== $password && strlen( $password ) < 8 ) {
			self::fail( 400, __( 'رمز عبور دست‌کم ۸ نویسه باشد.', 'irnoti-service' ) );
		}
		$first = self::input( 'first_name' );
		$last  = self::input( 'last_name' );
		$login = 'user_' . strtolower( wp_generate_password( 10, false ) ); // Not the mobile: author URLs would publish it.
		$role  = class_exists( 'WooCommerce' ) ? 'customer' : 'subscriber';
		$id    = wp_insert_user( array(
			'user_login'   => $login,
			'user_pass'    => $password ?: wp_generate_password( 24 ),
			'user_email'   => $email,
			'first_name'   => $first,
			'last_name'    => $last,
			'display_name' => trim( $first . ' ' . $last ) ?: __( 'کاربر', 'irnoti-service' ),
			'role'         => $role,
			'meta_input'   => array( IRNoti_Mobile::META => $mobile, 'billing_phone' => $mobile, 'billing_first_name' => $first, 'billing_last_name' => $last ),
		) );
		is_wp_error( $id ) && self::fail( 400, $id->get_error_message() );
		delete_transient( $key );
		do_action( 'irnoti_user_registered', $id, $mobile );
		self::sign_in( get_userdata( $id ) );
	}

	public static function ajax_password(): void {
		$mobile = self::start();
		IRNoti_Settings::get( 'auth_password' ) || self::fail( 403 );
		if ( ! IRNoti_OTP::throttle( 'pip:' . IRNoti_OTP::ip(), 20, HOUR_IN_SECONDS ) || ! IRNoti_OTP::throttle( 'pm:' . $mobile, 10, HOUR_IN_SECONDS ) ) {
			self::too_many();
		}
		$user = self::user_for( $mobile );
		$user || self::fail();
		// The core authentication chain, so lockout and 2FA plugins keep their say.
		$res = wp_authenticate( $user->user_login, self::password_input() );
		is_wp_error( $res ) && self::fail();
		self::finish( $res );
	}

	public static function ajax_reset(): void {
		$mobile = self::start();
		IRNoti_Settings::get( 'auth_password' ) || self::fail( 403 );
		$password = self::password_input();
		if ( strlen( $password ) < 8 ) {
			self::fail( 400, __( 'رمز عبور دست‌کم ۸ نویسه باشد.', 'irnoti-service' ) );
		}
		IRNoti_OTP::check( 'reset', $mobile, self::input( 'code' ) ) || self::fail();
		$user = self::user_for( $mobile );
		( $user && wp_is_password_reset_allowed_for_user( $user ) === true ) || self::fail();
		reset_password( $user, $password );
		self::sign_in( get_userdata( $user->ID ) );
	}

	/** A signed-in user proves a new number for their own account. */
	public static function ajax_own(): void {
		$mobile = self::start();
		$uid    = get_current_user_id();
		$uid || self::fail( 403 );
		IRNoti_Mobile::available( $mobile, $uid ) || self::fail( 400, __( 'این شماره برای حساب دیگری ثبت شده است.', 'irnoti-service' ) );
		$code = self::input( 'code' );
		if ( '' === $code ) {
			IRNoti_OTP::send( 'own' . $uid, $mobile ) || self::too_many();
			wp_send_json_success( array( 'next' => 'owncode', 'message' => __( 'کد تأیید ارسال شد.', 'irnoti-service' ) ) );
		}
		IRNoti_OTP::check( 'own' . $uid, $mobile, $code ) || self::fail();
		IRNoti_Mobile::assign( $uid, $mobile ) || self::fail();
		wp_send_json_success( array( 'next' => 'reload', 'message' => __( 'شماره تأیید شد.', 'irnoti-service' ) ) );
	}

	/**
	 * Signs in an account whose mobile was just proven. Security plugins keep their say through the core
	 * `wp_authenticate_user` filter (lockouts, blocked accounts, 2FA gates).
	 */
	private static function sign_in( WP_User $account ): void {
		self::login_allowed( $account ) || self::fail();
		$allowed = apply_filters( 'wp_authenticate_user', $account, '' );
		( $allowed instanceof WP_User && (int) $allowed->ID === (int) $account->ID ) || self::fail();
		self::finish( $account );
	}

	private static function finish( WP_User $account ): void {
		wp_set_current_user( $account->ID );
		wp_set_auth_cookie( $account->ID, true, is_ssl() );
		do_action( 'wp_login', $account->user_login, $account ); // Lets login loggers and 2FA plugins react as for a normal login.
		wp_send_json_success( array( 'redirect' => wp_validate_redirect( esc_url_raw( self::input( 'redirect' ) ), home_url( '/' ) ) ) );
	}

	/* ---------- admin ---------- */

	public static function profile_field( WP_User $user ): void {
		$can = current_user_can( 'edit_users' );
		echo '<h2>IRNoti</h2><table class="form-table"><tr><th><label for="irnoti_mobile">' . esc_html__( 'موبایل (ورود با پیامک)', 'irnoti-service' ) . '</label></th><td><input type="tel" dir="ltr" class="regular-text" name="irnoti_mobile" id="irnoti_mobile" value="' . esc_attr( IRNoti_Mobile::of( $user->ID ) ) . '" ' . ( $can ? '' : 'readonly' ) . '>';
		if ( ! $can ) {
			echo '<p class="description">' . esc_html__( 'برای تغییر، شماره باید با کد پیامکی تأیید شود: حساب کاربری فروشگاه یا برگه‌ای با شورت‌کد [irnoti_mobile_verify].', 'irnoti-service' ) . '</p>';
		}
		echo '</td></tr></table>';
	}

	/** Only user managers type a number directly; everyone else proves it with a code. */
	public static function save_profile( int $user_id ): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- core verifies the profile nonce before these hooks fire.
		if ( ! current_user_can( 'edit_users' ) || ! isset( $_POST['irnoti_mobile'] ) ) {
			return;
		}
		$m = IRNoti_SMS::normalize( sanitize_text_field( wp_unslash( $_POST['irnoti_mobile'] ) ) );
		if ( '' === $m ) {
			delete_user_meta( $user_id, IRNoti_Mobile::META );
		} else {
			IRNoti_Mobile::assign( $user_id, $m );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}

	public static function column( array $cols ): array {
		$cols['irnoti_mobile'] = __( 'موبایل', 'irnoti-service' );
		return $cols;
	}

	public static function column_value( $out, $column, $user_id ) {
		return 'irnoti_mobile' === $column ? '<bdi dir="ltr">' . esc_html( IRNoti_Mobile::of( (int) $user_id ) ) . '</bdi>' : $out;
	}
}

<?php
defined( 'ABSPATH' ) || exit;

/**
 * One-click ownership of this site in IRNoti Rank, and the headline of its report. The server gives a token, the plugin prints it as a meta tag, and the
 * server reads the home page from outside to check it — the same proof as doing it by hand. Uses the account's API key (scope `rank.claim`).
 */
class IRNoti_Site_Claim {
	const TOKEN    = 'irnoti_verify_token';
	const OVERVIEW = 'irnoti_rank_overview';

	public static function init(): void {
		add_action( 'wp_head', array( __CLASS__, 'print_tag' ), 1 );
	}

	public static function print_tag(): void {
		$token = (string) get_option( self::TOKEN, '' );
		if ( '' !== $token && is_front_page() ) {
			echo '<meta name="irnoti-site-verification" content="' . esc_attr( $token ) . '">' . "\n";
		}
	}

	public static function host(): string {
		return strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	}

	/** What an API refusal means to the person, since a missing scope and a missing plan both answer 403. */
	public static function explain( WP_Error $e ): string {
		$status = (int) ( $e->get_error_data()['status'] ?? 0 );
		if ( 403 === $status ) {
			return __( 'دسترسی رد شد: کلید API باید دسترسی «رتبه سایت» را داشته باشد؛ بررسی کل سایت به پلن حرفه‌ای همین دامنه هم نیاز دارد.', 'irnoti-service' );
		}
		if ( 404 === $status ) {
			return __( 'این امکان هنوز روی سرور IRNoti فعال نیست یا سایت سنجیده نشده است.', 'irnoti-service' );
		}
		if ( 429 === $status ) {
			return __( 'به سقف درخواست یا سقف ماهانهٔ پلن رسیده‌اید؛ کمی بعد دوباره تلاش کنید.', 'irnoti-service' );
		}
		return $e->get_error_message();
	}

	/** @return array{ok:bool,message:string} */
	public static function claim(): array {
		$start = IRNoti_API::post( 'rank/plugin/claim/start', array( 'domain' => self::host() ) );
		if ( is_wp_error( $start ) ) {
			return array( 'ok' => false, 'message' => self::explain( $start ) );
		}
		$token = (string) ( $start['token'] ?? '' );
		if ( '' !== $token && preg_match( '/^[A-Za-z0-9_-]{8,100}$/', $token ) ) {
			update_option( self::TOKEN, $token, true );
		}
		// Page caches would keep serving the home page without the new tag.
		wp_cache_flush();
		do_action( 'irnoti_claim_tag_ready' );
		$check = IRNoti_API::post( 'rank/plugin/claim/check', array( 'domain' => self::host() ) );
		delete_transient( self::OVERVIEW );
		if ( is_wp_error( $check ) ) {
			return array( 'ok' => false, 'message' => self::explain( $check ) );
		}
		return array( 'ok' => ! empty( $check['claimed'] ), 'message' => sanitize_text_field( (string) ( $check['message'] ?? '' ) ) );
	}

	/** The report headline, cached for ten minutes so opening the screen does not call the server every time. */
	public static function overview( bool $fresh = false ) {
		$cached = $fresh ? false : get_transient( self::OVERVIEW );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$res = IRNoti_API::get( 'rank/plugin/overview', array( 'domain' => self::host() ) );
		if ( ! is_wp_error( $res ) ) {
			set_transient( self::OVERVIEW, $res, 10 * MINUTE_IN_SECONDS );
		}
		return $res;
	}
}

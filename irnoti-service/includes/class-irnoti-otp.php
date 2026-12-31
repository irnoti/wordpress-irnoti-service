<?php
defined( 'ABSPATH' ) || exit;

/** One-time codes by SMS: hashed storage, expiry, attempt limits and spending limits. Shared by login, registration and verification. */
class IRNoti_OTP {
	const TTL = 300;

	/** Returns false when over the limit; counts the attempt otherwise. */
	public static function throttle( string $bucket, int $max, int $window ): bool {
		$key = 'irnoti_rl_' . md5( $bucket );
		$n   = (int) get_transient( $key );
		if ( $n >= $max ) {
			return false;
		}
		set_transient( $key, $n + 1, $window );
		return true;
	}

	public static function ip(): string {
		return sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) ); // Not X-Forwarded-For: spoofable.
	}

	private static function key( string $purpose, string $mobile ): string {
		return 'irnoti_otp_' . hash_hmac( 'sha256', $purpose . '|' . $mobile, wp_salt( 'auth' ) );
	}

	/** Per-IP, per-number and site-wide limits, so a bot cannot drain the SMS credit. */
	private static function may_send( string $mobile ): bool {
		$cap = max( 1, (int) IRNoti_Settings::get( 'otp_daily_cap' ) );
		return self::throttle( 'ip:' . self::ip(), 20, HOUR_IN_SECONDS )
			&& self::throttle( 'm60:' . $mobile, 1, 60 )
			&& self::throttle( 'm:' . $mobile, 5, HOUR_IN_SECONDS )
			&& self::throttle( 'site:' . gmdate( 'Ymd' ), $cap, DAY_IN_SECONDS );
	}

	/**
	 * Sends a fresh code. With `$deliver` false the limits apply but nothing is sent (so answers do not differ for unknown numbers).
	 * Returns false when over a limit.
	 */
	public static function send( string $purpose, string $mobile, bool $deliver = true ): bool {
		if ( ! self::may_send( $mobile ) ) {
			return false;
		}
		if ( ! $deliver ) {
			return true;
		}
		$code = str_pad( (string) random_int( 0, 999999 ), 6, '0', STR_PAD_LEFT );
		set_transient( self::key( $purpose, $mobile ), array( 'h' => hash_hmac( 'sha256', $code, wp_salt( 'auth' ) ), 'tries' => 0, 'exp' => time() + self::TTL ), self::TTL );
		$pattern = (string) IRNoti_Settings::get( 'otp_pattern' );
		if ( $pattern ) {
			IRNoti_SMS::pattern( $pattern, $mobile, array( 'code' => $code ) );
		} else {
			$text = sprintf( /* translators: 1: site name, 2: one-time code */ __( 'کد تأیید %1$s: %2$s', 'irnoti-service' ), get_bloginfo( 'name' ), $code );
			// Web OTP format: lets phones offer to fill the code in by themselves.
			$text .= "\n\n@" . wp_parse_url( home_url(), PHP_URL_HOST ) . ' #' . $code;
			IRNoti_SMS::send( $mobile, $text, '', true );
		}
		return true;
	}

	/** True exactly once for the right code. */
	public static function check( string $purpose, string $mobile, string $code ): bool {
		if ( ! self::throttle( 'vip:' . self::ip(), 30, HOUR_IN_SECONDS ) || ! self::throttle( 'vm:' . $mobile, 15, HOUR_IN_SECONDS ) ) {
			return false;
		}
		$key = self::key( $purpose, $mobile );
		$rec = get_transient( $key );
		if ( ! is_array( $rec ) || (int) $rec['tries'] >= 5 || time() > (int) $rec['exp'] ) {
			delete_transient( $key );
			return false;
		}
		$code = preg_replace( '/\D/', '', IRNoti_SMS::digits( $code ) );
		if ( ! hash_equals( (string) $rec['h'], hash_hmac( 'sha256', $code, wp_salt( 'auth' ) ) ) ) {
			++$rec['tries'];
			set_transient( $key, $rec, max( 1, (int) $rec['exp'] - time() ) ); // Keep the original expiry.
			return false;
		}
		delete_transient( $key ); // One use only.
		return true;
	}
}

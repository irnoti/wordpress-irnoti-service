<?php
defined( 'ABSPATH' ) || exit;

/**
 * The sign-up offer on the plugin's own screen only (never a site-wide notice). The wording mirrors what the platform really gives:
 * the 30-day gift every new account gets, and the first-purchase discount set in the IRNoti console (its code is shown in the panel).
 */
class IRNoti_Promo {
	const META   = 'irnoti_promo_hidden_at';
	const SNOOZE = 30 * DAY_IN_SECONDS;

	public static function init(): void {
		add_action( 'admin_post_irnoti_promo_dismiss', array( __CLASS__, 'dismiss' ) );
	}

	/** A new visitor signs up; a connected site goes to its own report, where an older account can take the gift. */
	public static function url( bool $connected, string $medium = 'banner' ): string {
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$path = $connected && '' !== $host ? 'rank/' . rawurlencode( preg_replace( '/^www\./', '', $host ) ) : 'login';
		return add_query_arg( array( 'utm_source' => 'wp-plugin', 'utm_medium' => $medium, 'utm_campaign' => 'free-month' ), 'https://irnoti.com/' . $path );
	}

	public static function hidden( int $hidden_at, int $now ): bool {
		return $hidden_at > 0 && $now - $hidden_at < self::SNOOZE;
	}

	public static function dismiss(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( '', '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'irnoti_promo_dismiss' );
		update_user_meta( get_current_user_id(), self::META, time() );
		wp_safe_redirect( wp_get_referer() ?: admin_url( 'admin.php?page=irnoti' ) );
		exit;
	}

	public static function banner( bool $connected ): void {
		if ( self::hidden( (int) get_user_meta( get_current_user_id(), self::META, true ), time() ) ) {
			return;
		}
		$perks = array(
			__( 'تحلیل حرفه‌ای رتبهٔ سایت', 'irnoti-service' ),
			__( 'آمار کامل بازدیدکنندگان', 'irnoti-service' ),
			__( 'بدون کارت بانکی و تمدید خودکار', 'irnoti-service' ),
		);
		$close = wp_nonce_url( admin_url( 'admin-post.php?action=irnoti_promo_dismiss' ), 'irnoti_promo_dismiss' );
		echo '<aside class="irn-offer" aria-label="' . esc_attr__( 'هدیهٔ ثبت‌نام', 'irnoti-service' ) . '">';
		echo '<a class="irn-offer-close" href="' . esc_url( $close ) . '" title="' . esc_attr__( 'تا ۳۰ روز نشان نده', 'irnoti-service' ) . '" aria-label="' . esc_attr__( 'بستن', 'irnoti-service' ) . '">×</a>';
		echo '<div class="irn-offer-seal"><b>' . esc_html__( '۳۰٪', 'irnoti-service' ) . '</b><span>' . esc_html__( 'تخفیف اولین خرید', 'irnoti-service' ) . '</span></div>';
		echo '<div class="irn-offer-body"><span class="irn-offer-tag">' . esc_html__( 'هدیهٔ ثبت‌نام', 'irnoti-service' ) . '</span>';
		echo '<h2>' . esc_html__( 'یک ماه خدمات حرفه‌ای، رایگان', 'irnoti-service' ) . '</h2>';
		echo '<p>' . esc_html__( 'پنل IRNoti را فعال کنید و پیامک، ربات بله و تلگرام، ایمیل و VoIP را از داخل وردپرس به کار بگیرید.', 'irnoti-service' ) . '</p><ul>';
		foreach ( $perks as $p ) {
			echo '<li>' . esc_html( $p ) . '</li>';
		}
		echo '</ul></div><div class="irn-offer-cta">';
		echo '<a class="irn-offer-btn" href="' . esc_url( self::url( $connected ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'فعال‌سازی رایگان', 'irnoti-service' ) . '</a>';
		echo '<small>' . esc_html__( 'برای حساب‌های تازه؛ کد و مهلت تخفیف در پنل نمایش داده می‌شود.', 'irnoti-service' ) . '</small>';
		echo '</div></aside>';
	}
}

<?php
defined( 'ABSPATH' ) || exit;

/**
 * Redirects and the log of addresses that answered 404. Two small tables of the site's own database; nothing leaves the site.
 * The log keeps the address, a count and the referring page: no visitor address or other personal data.
 */
class IRNoti_Redirects {
	const DB_VERSION = '1';
	const CODES      = array( 301, 302, 307, 410 );
	const MAX_404    = 2000;

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'install' ), 5 );
		add_action( 'template_redirect', array( __CLASS__, 'handle' ), 1 );
		add_action( 'post_updated', array( __CLASS__, 'slug_changed' ), 20, 3 );
	}

	public static function table( string $name = 'redirects' ): string {
		global $wpdb;
		return $wpdb->prefix . 'irnoti_' . $name;
	}

	public static function install(): void {
		if ( self::DB_VERSION === get_option( 'irnoti_db_version' ) ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		dbDelta( 'CREATE TABLE ' . self::table() . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			hash char(32) NOT NULL,
			source text NOT NULL,
			target text NOT NULL,
			code smallint(5) unsigned NOT NULL DEFAULT 301,
			hits bigint(20) unsigned NOT NULL DEFAULT 0,
			last_hit datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY hash (hash)
		) $c;" );
		dbDelta( 'CREATE TABLE ' . self::table( '404' ) . " (
			hash char(32) NOT NULL,
			path text NOT NULL,
			referer text NOT NULL,
			hits bigint(20) unsigned NOT NULL DEFAULT 1,
			last_hit datetime NOT NULL,
			PRIMARY KEY  (hash),
			KEY last_hit (last_hit)
		) $c;" );
		update_option( 'irnoti_db_version', self::DB_VERSION );
	}

	/* ───────────── pure helpers ───────────── */

	/**
	 * The path of a request or of what the admin typed, in one comparable form: decoded, no host, query or trailing slash,
	 * relative to the site's home path. '' when it is not a usable path.
	 */
	public static function normalize( string $input, string $home_path = '' ): string {
		$input = trim( $input );
		if ( preg_match( '#^[a-z][a-z0-9+.-]*://[^/]*#i', $input, $m ) ) {
			$input = substr( $input, strlen( $m[0] ) );
		}
		$path = rawurldecode( (string) strtok( $input . ' ', '?#' ) );
		$path = '/' . trim( $path, " /\t\n\r" );
		$home = '/' . trim( rawurldecode( $home_path ), '/' );
		if ( '/' !== $home && 0 === stripos( $path . '/', $home . '/' ) ) {
			$path = '/' . trim( substr( $path, strlen( $home ) ), '/' );
		}
		if ( strlen( $path ) > 1000 || preg_match( '/[\x00-\x1F\x7F]/', $path ) ) {
			return '';
		}
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $path, 'UTF-8' ) : strtolower( $path );
	}

	/** A target is a path of this site or an http(s) address; anything else is refused. */
	public static function clean_target( string $t ): string {
		$t = trim( $t );
		if ( '' === $t || strlen( $t ) > 1000 || preg_match( '/[\x00-\x20\x7F"\'<>\\\\]/', $t ) ) {
			return '';
		}
		if ( preg_match( '#^https?://#i', $t ) ) {
			return $t;
		}
		return preg_match( '#^[a-z][a-z0-9+.-]*:|^//#i', $t ) ? '' : '/' . ltrim( $t, '/' );
	}

	/** Why a rule cannot be saved, or '' when it can. */
	public static function problem( string $source, string $target, int $code ): string {
		if ( '' === $source || '/' === $source ) {
			return __( 'نشانی مبدأ معتبر نیست (صفحهٔ اصلی را نمی‌شود ریدایرکت کرد).', 'irnoti-service' );
		}
		if ( preg_match( '#^/(wp-admin|wp-login\.php|wp-json)(/|$)#', $source ) ) {
			return __( 'نشانی‌های مدیریت وردپرس را نمی‌شود ریدایرکت کرد.', 'irnoti-service' );
		}
		if ( ! in_array( $code, self::CODES, true ) ) {
			return __( 'نوع ریدایرکت پشتیبانی نمی‌شود.', 'irnoti-service' );
		}
		if ( 410 !== $code && '' === $target ) {
			return __( 'نشانی مقصد را بنویسید (مسیری از همین سایت یا نشانی کامل با https).', 'irnoti-service' );
		}
		return '';
	}

	/* ───────────── storage ───────────── */

	private static function home_path(): string {
		return (string) wp_parse_url( home_url(), PHP_URL_PATH );
	}

	/** Adds or replaces the rule of one source. Returns an error text, or '' on success. */
	public static function add( string $source, string $target, int $code = 301 ): string {
		global $wpdb;
		$src = self::normalize( $source, self::home_path() );
		$dst = 410 === $code ? '' : self::clean_target( $target );
		$why = self::problem( $src, $dst, $code );
		if ( '' !== $why ) {
			return $why;
		}
		// The target of a rule on this site must not be the source itself, or point straight back to it.
		if ( '' !== $dst && self::points_here( $dst, $src ) ) {
			return __( 'مبدأ و مقصد یکی است.', 'irnoti-service' );
		}
		$back = '' !== $dst ? self::find( self::normalize( $dst, self::home_path() ) ) : null;
		if ( $back && self::points_here( (string) $back['target'], $src ) ) {
			return __( 'این دو ریدایرکت یک حلقهٔ بی‌پایان می‌سازند.', 'irnoti-service' );
		}
		$table = self::table();
		$old   = self::find( $src );
		$data  = array( 'hash' => md5( $src ), 'source' => $src, 'target' => $dst, 'code' => $code );
		$old ? $wpdb->update( $table, $data, array( 'id' => $old['id'] ) ) : $wpdb->insert( $table, $data );
		$wpdb->delete( self::table( '404' ), array( 'hash' => md5( $src ) ) );
		return '';
	}

	private static function points_here( string $target, string $source ): bool {
		$host = (string) wp_parse_url( $target, PHP_URL_HOST );
		if ( '' !== $host && 0 !== strcasecmp( $host, (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
			return false;
		}
		return self::normalize( $target, self::home_path() ) === $source;
	}

	public static function find( string $source ): ?array {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE hash = %s', md5( $source ) ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return $row ?: null;
	}

	public static function delete( int $id ): void {
		global $wpdb;
		$wpdb->delete( self::table(), array( 'id' => $id ) );
	}

	/** @return array{0:array<int,array>,1:int} rows and total */
	public static function page( string $name, int $page, int $per = 20 ): array {
		global $wpdb;
		$table = self::table( $name );
		$order = '404' === $name ? 'hits DESC, last_hit DESC' : 'id DESC';
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table ORDER BY $order LIMIT %d OFFSET %d", $per, ( max( 1, $page ) - 1 ) * $per ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return array( (array) $rows, (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table" ) ); // phpcs:ignore WordPress.DB
	}

	public static function clear_404( string $hash = '' ): void {
		global $wpdb;
		$table = self::table( '404' );
		'' === $hash ? $wpdb->query( "DELETE FROM $table" ) : $wpdb->delete( $table, array( 'hash' => $hash ) ); // phpcs:ignore WordPress.DB
	}

	/* ───────────── front end ───────────── */

	public static function handle(): void {
		if ( is_admin() ) {
			return;
		}
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( (string) $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- normalized below.
		$path = self::normalize( $uri, self::home_path() );
		if ( '' === $path || '/' === $path ) {
			return;
		}
		$rule = self::find( $path );
		if ( $rule ) {
			global $wpdb;
			$wpdb->query( $wpdb->prepare( 'UPDATE ' . self::table() . ' SET hits = hits + 1, last_hit = %s WHERE id = %d', current_time( 'mysql', true ), $rule['id'] ) ); // phpcs:ignore WordPress.DB
			if ( 410 === (int) $rule['code'] ) {
				status_header( 410 );
				nocache_headers();
				wp_die( esc_html__( 'این صفحه برای همیشه حذف شده است.', 'irnoti-service' ), '', array( 'response' => 410 ) );
			}
			$target = (string) $rule['target'];
			if ( '/' === $target[0] ) {
				$target = home_url( $target );
			}
			// The address was written by an administrator, so another host is intended when it is one.
			wp_redirect( esc_url_raw( $target ), (int) $rule['code'], 'IRNoti' ); // phpcs:ignore WordPress.Security.SafeRedirect
			exit;
		}
		if ( is_404() && IRNoti_Settings::get( 'seo_404_log' ) && ! preg_match( '#\.(css|js|map|png|jpe?g|gif|webp|svg|ico|woff2?|ttf|php|env|git)$#', $path ) ) {
			self::log_404( $path );
		}
	}

	private static function log_404( string $path ): void {
		global $wpdb;
		$table = self::table( '404' );
		$hash  = md5( $path );
		$now   = current_time( 'mysql', true );
		if ( $wpdb->query( $wpdb->prepare( "UPDATE $table SET hits = hits + 1, last_hit = %s WHERE hash = %s", $now, $hash ) ) ) { // phpcs:ignore WordPress.DB
			return;
		}
		$ref = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( (string) $_SERVER['HTTP_REFERER'] ) ) : '';
		// The referring page without its query: a query can carry personal data.
		$wpdb->insert( $table, array( 'hash' => $hash, 'path' => $path, 'referer' => substr( (string) strtok( $ref . ' ', '?# ' ), 0, 500 ), 'last_hit' => $now ) );
		// A scanner asking for random addresses must not grow the table without end.
		$extra = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table" ) - self::MAX_404; // phpcs:ignore WordPress.DB
		if ( $extra > 0 ) {
			$old = $wpdb->get_col( $wpdb->prepare( "SELECT hash FROM $table ORDER BY last_hit ASC LIMIT %d", $extra ) ); // phpcs:ignore WordPress.DB
			foreach ( $old as $h ) {
				$wpdb->delete( $table, array( 'hash' => $h ) );
			}
		}
	}

	/** A published address that changes keeps working: the old one is redirected to the new one. */
	public static function slug_changed( int $post_id, WP_Post $after, WP_Post $before ): void {
		if ( ! IRNoti_Settings::get( 'seo_auto_redirect' ) || 'publish' !== $after->post_status || 'publish' !== $before->post_status || ! is_post_type_viewable( $after->post_type ) ) {
			return;
		}
		if ( $after->post_name === $before->post_name && $after->post_parent === $before->post_parent ) {
			return;
		}
		$old = self::normalize( (string) get_permalink( $before ), self::home_path() );
		$new = self::normalize( (string) get_permalink( $after ), self::home_path() );
		if ( $old === $new || '/' === $old || '' === $old ) {
			return;
		}
		// A rule that sent the new address elsewhere would now loop or hide the page.
		$stale = self::find( $new );
		if ( $stale ) {
			self::delete( (int) $stale['id'] );
		}
		self::add( $old, (string) wp_parse_url( (string) get_permalink( $after ), PHP_URL_PATH ), 301 );
	}
}

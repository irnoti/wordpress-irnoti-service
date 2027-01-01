<?php
defined( 'ABSPATH' ) || exit;

/** The screens of the SEO menu that are not about writing one post: dashboard, appearance, sitemap, redirects, bulk edit, import and rank. */
class IRNoti_Admin_Suite {
	const PER_PAGE = 20;

	public static function init(): void {
		foreach ( array( 'seo_options', 'redirect_add', 'redirect_delete', '404_clear', 'bulk_save', 'claim', 'audit' ) as $a ) {
			add_action( 'admin_post_irnoti_' . $a, array( __CLASS__, 'post_' . $a ) );
		}
		add_action( 'wp_ajax_irnoti_seo_import', array( __CLASS__, 'ajax_import' ) );
	}

	/* ───────────── helpers ───────────── */

	private static function num( int $n ): string {
		return number_format_i18n( $n );
	}

	private static function guard( string $action ): void {
		check_admin_referer( 'irnoti_' . $action );
		current_user_can( 'manage_options' ) || wp_die( 'forbidden', 403 );
	}

	private static function back( string $tab, bool $ok, string $msg, array $extra = array() ): void {
		wp_safe_redirect( IRNoti_Nav::url( $tab, array_merge( $extra, array( 'ok' => $ok ? 1 : 0, 'irnoti_msg' => rawurlencode( $msg ) ) ) ) );
		exit;
	}

	private static function open( string $action, string $class = '' ): void {
		echo '<form method="post" class="' . esc_attr( $class ) . '" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="irnoti_' . esc_attr( $action ) . '">';
		wp_nonce_field( 'irnoti_' . $action );
	}

	private static function row( string $label, string $field, string $help = '' ): void {
		echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . $field; // phpcs:ignore WordPress.Security.EscapeOutput -- built by the helpers below.
		if ( $help ) {
			echo '<p class="description">' . esc_html( $help ) . '</p>';
		}
		echo '</td></tr>';
	}

	private static function text( string $name, string $value, string $dir = 'auto', string $type = 'text' ): string {
		return '<input type="' . esc_attr( $type ) . '" class="regular-text" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" dir="' . esc_attr( $dir ) . '">';
	}

	private static function toggle( string $name, bool $on, string $label ): string {
		return '<label class="irn-switch"><input type="checkbox" name="' . esc_attr( $name ) . '" value="1" ' . checked( true, $on, false ) . '><span class="irn-track"></span><span>' . esc_html( $label ) . '</span></label>';
	}

	private static function stat( string $value, string $label, string $tone = '', string $url = '' ): void {
		$tag = $url ? 'a href="' . esc_url( $url ) . '"' : 'div';
		echo '<' . $tag . ' class="irn-stat ' . esc_attr( $tone ) . '"><b>' . esc_html( $value ) . '</b><span>' . esc_html( $label ) . '</span></' . ( $url ? 'a' : 'div' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
	}

	private static function external_notice(): void {
		$other = IRNoti_SEO::external();
		if ( '' !== $other ) {
			/* translators: %s: plugin name */
			echo '<div class="notice notice-info inline"><p>' . esc_html( sprintf( __( '%s فعال است؛ تا وقتی فعال باشد IRNoti هیچ تگ سئویی در سایت چاپ نمی‌کند. برای جابه‌جایی: از «انتقال و ابزارها» داده‌ها را وارد کنید و بعد آن افزونه را غیرفعال کنید.', 'irnoti-service' ), $other ) ) . '</p></div>';
		} elseif ( ! IRNoti_Settings::get( 'seo_head' ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( '«سئوی پایه» خاموش است و تنظیم‌های این بخش هنوز در سایت اثر ندارند.', 'irnoti-service' ) . ' <a href="' . esc_url( IRNoti_Nav::url( 'appearance' ) ) . '">' . esc_html__( 'روشن کنید', 'irnoti-service' ) . '</a></p></div>';
		}
	}

	private static function pager( int $total, int $page, string $tab, array $extra = array() ): void {
		$links = paginate_links( array( 'base' => add_query_arg( 'paged', '%#%', IRNoti_Nav::url( $tab, $extra ) ), 'format' => '', 'current' => $page, 'total' => max( 1, (int) ceil( $total / self::PER_PAGE ) ), 'prev_text' => '›', 'next_text' => '‹' ) );
		if ( $links ) {
			echo '<p class="irn-pages">' . wp_kses_post( $links ) . '</p>';
		}
	}

	private static function paged(): int {
		return max( 1, absint( $_GET['paged'] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification
	}

	/* ───────────── SEO dashboard ───────────── */

	private static function scores(): array {
		global $wpdb;
		$types = IRNoti_SEO::post_types();
		$out   = array( 'total' => 0, 'good' => 0, 'mid' => 0, 'low' => 0, 'sum' => 0 );
		if ( ! $types ) {
			return $out;
		}
		$in    = implode( ',', array_fill( 0, count( $types ), '%s' ) );
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) AS n, SUM(m.meta_value+0 >= 80) AS good, SUM(m.meta_value+0 >= 50 AND m.meta_value+0 < 80) AS mid, SUM(m.meta_value+0) AS total FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = '_irnoti_seo_score' AND p.post_status = 'publish' AND p.post_type IN ($in)", $types ), ARRAY_A ); // phpcs:ignore WordPress.DB
		$n     = (int) ( $row['n'] ?? 0 );
		return array( 'total' => $n, 'good' => (int) ( $row['good'] ?? 0 ), 'mid' => (int) ( $row['mid'] ?? 0 ), 'low' => $n - (int) ( $row['good'] ?? 0 ) - (int) ( $row['mid'] ?? 0 ), 'sum' => (int) ( $row['total'] ?? 0 ) );
	}

	public static function seo_home(): void {
		self::external_notice();
		if ( ! get_option( IRNoti_Setup::DONE ) ) {
			echo '<div class="irn-claim"><span class="dashicons dashicons-welcome-learn-more"></span><div><h3>' . esc_html__( 'راه‌اندازی را کامل کنید', 'irnoti-service' ) . '</h3><p>' . esc_html__( 'چند پرسش کوتاه و تنظیم پیشنهادی برای سایت شما.', 'irnoti-service' ) . '</p></div><form action="' . esc_url( admin_url( 'admin.php' ) ) . '"><input type="hidden" name="page" value="' . esc_attr( IRNoti_Setup::PAGE ) . '"><button class="button button-primary">' . esc_html__( 'شروع', 'irnoti-service' ) . '</button></form></div>';
		}
		$s   = self::scores();
		$avg = $s['total'] ? (int) round( $s['sum'] / $s['total'] ) : 0;
		echo '<div class="irn-score-hero"><div class="irn-gauge ' . ( $avg >= 80 ? 'ok' : ( $avg >= 50 ? 'warn' : 'bad' ) ) . '" style="--p:' . (int) $avg . '"><b>' . esc_html( $s['total'] ? self::num( $avg ) : '—' ) . '</b><small>' . esc_html__( 'از ۱۰۰', 'irnoti-service' ) . '</small></div><div class="irn-score-body"><h3>' . esc_html__( 'امتیاز سئوی محتوا', 'irnoti-service' ) . '</h3>';
		if ( $s['total'] ) {
			echo '<div class="irn-bar">';
			foreach ( array( 'good' => 'ok', 'mid' => 'warn', 'low' => 'bad' ) as $k => $tone ) {
				echo '<i class="' . esc_attr( $tone ) . '" style="width:' . esc_attr( (string) round( $s[ $k ] / $s['total'] * 100, 2 ) ) . '%"></i>';
			}
			echo '</div><p class="irn-legend"><span class="ok">' . esc_html( sprintf( /* translators: %s: count */ __( '%s خوب', 'irnoti-service' ), self::num( $s['good'] ) ) ) . '</span><span class="warn">' . esc_html( sprintf( /* translators: %s: count */ __( '%s قابل‌بهبود', 'irnoti-service' ), self::num( $s['mid'] ) ) ) . '</span><span class="bad">' . esc_html( sprintf( /* translators: %s: count */ __( '%s ضعیف', 'irnoti-service' ), self::num( $s['low'] ) ) ) . '</span></p>';
		} else {
			echo '<p>' . esc_html__( 'هنوز محتوایی تحلیل نشده است.', 'irnoti-service' ) . '</p>';
		}
		echo '<p><a class="button button-primary" href="' . esc_url( IRNoti_Nav::url( 'content', array( 'sort' => 'worst' ) ) ) . '">' . esc_html__( 'ضعیف‌ترین صفحه‌ها را بهتر کنید', 'irnoti-service' ) . '</a></p></div></div>';

		list( , $redirects ) = IRNoti_Redirects::page( 'redirects', 1, 1 );
		list( , $missing )   = IRNoti_Redirects::page( '404', 1, 1 );
		echo '<div class="irn-stats">';
		self::stat( self::num( $s['total'] ), __( 'صفحهٔ تحلیل‌شده', 'irnoti-service' ), '', IRNoti_Nav::url( 'content' ) );
		self::stat( self::num( $redirects ), __( 'ریدایرکت', 'irnoti-service' ), '', IRNoti_Nav::url( 'redirects' ) );
		self::stat( self::num( $missing ), __( 'نشانی ۴۰۴', 'irnoti-service' ), $missing ? 'warn' : '', IRNoti_Nav::url( 'redirects', array( 'sub' => '404' ) ) );
		echo '</div>';

		$checks = array(
			array( IRNoti_SEO_Head::active(), __( 'عنوان، توضیحات، canonical و اسکیما در سایت گذاشته می‌شود', 'irnoti-service' ), 'appearance' ),
			array( '1' === (string) get_option( 'blog_public' ), __( 'موتورهای جستجو اجازهٔ ایندکس سایت را دارند', 'irnoti-service' ), '' ),
			array( '' !== (string) get_option( 'permalink_structure' ), __( 'پیوندهای یکتا خوانا هستند', 'irnoti-service' ), '' ),
			array( is_ssl() || 0 === strpos( home_url(), 'https://' ), __( 'سایت با https کار می‌کند', 'irnoti-service' ), '' ),
			array( '' !== (string) get_site_icon_url() || (int) get_theme_mod( 'custom_logo' ) > 0, __( 'لوگو یا آیکن سایت تنظیم شده (برای اسکیما)', 'irnoti-service' ), '' ),
			array( IRNoti_API::connected(), __( 'کلید API وصل است (هوش مصنوعی و رتبه)', 'irnoti-service' ), 'connection' ),
		);
		echo '<h2>' . esc_html__( 'بررسی پایهٔ سایت', 'irnoti-service' ) . '</h2><ol class="irn-steps irn-checklist">';
		$core = array( 1 => admin_url( 'options-reading.php' ), 2 => admin_url( 'options-permalink.php' ), 3 => admin_url( 'options-general.php' ), 4 => admin_url( 'customize.php' ) );
		foreach ( $checks as $i => $c ) {
			$url = $c[2] ? IRNoti_Nav::url( $c[2] ) : $core[ $i ];
			printf( '<li class="%s"><span class="irn-check">%s</span><a href="%s">%s</a></li>', $c[0] ? 'done' : '', $c[0] ? '✓' : '', esc_url( $url ), esc_html( $c[1] ) );
		}
		echo '</ol>';
	}

	/* ───────────── appearance and sitemap ───────────── */

	public static function appearance( string $sub ): void {
		self::external_notice();
		self::open( 'seo_options' );
		echo '<input type="hidden" name="section" value="' . esc_attr( $sub ) . '"><table class="form-table">';
		$get = static function ( string $k ): string {
			return (string) IRNoti_Settings::get( $k );
		};
		if ( 'titles' === $sub ) {
			self::row( __( 'سئوی پایه', 'irnoti-service' ), self::toggle( 'seo_head', (bool) IRNoti_Settings::get( 'seo_head' ), __( 'عنوان، توضیحات، canonical، کارت اشتراک و اسکیما را در سایت بگذار', 'irnoti-service' ) ), __( 'اگر قالب شما خودش این تگ‌ها را می‌گذارد، یکی از دو طرف را خاموش کنید.', 'irnoti-service' ) );
			self::row( __( 'توضیحات متا', 'irnoti-service' ), self::toggle( 'seo_meta_output', (bool) IRNoti_Settings::get( 'seo_meta_output' ), __( 'تگ description چاپ شود', 'irnoti-service' ) ) );
			$sep = '';
			foreach ( IRNoti_Admin_SEO::SEPARATORS as $o ) {
				$sep .= '<option value="' . esc_attr( $o ) . '" ' . selected( $get( 'seo_sep' ), $o, false ) . '>' . esc_html( $o ) . '</option>';
			}
			self::row( __( 'جداکنندهٔ عنوان', 'irnoti-service' ), '<select name="seo_sep">' . $sep . '</select>' );
			self::row( __( 'عنوان صفحهٔ اصلی', 'irnoti-service' ), self::text( 'seo_title_home', $get( 'seo_title_home' ), 'ltr' ) );
			self::row( __( 'توضیحات صفحهٔ اصلی', 'irnoti-service' ), '<textarea name="seo_home_desc" rows="3" class="large-text" dir="auto">' . esc_textarea( $get( 'seo_home_desc' ) ) . '</textarea>' );
			self::row( __( 'الگوی نوشته، برگه و محصول', 'irnoti-service' ), self::text( 'seo_title_post', $get( 'seo_title_post' ), 'ltr' ) );
			self::row( __( 'الگوی دسته و برچسب', 'irnoti-service' ), self::text( 'seo_title_term', $get( 'seo_title_term' ), 'ltr' ), '%title% %sitename% %tagline% %page% %sep%' );
		} elseif ( 'social' === $sub ) {
			self::row( __( 'تصویر پیش‌فرض اشتراک', 'irnoti-service' ), self::text( 'seo_social_image', $get( 'seo_social_image' ), 'ltr', 'url' ), __( 'وقتی صفحه تصویر شاخص ندارد، در تلگرام، واتساپ، X و لینکدین این تصویر دیده می‌شود (۱۲۰۰×۶۳۰).', 'irnoti-service' ) );
		} else {
			self::row( __( 'نام پیوند خانه', 'irnoti-service' ), self::text( 'seo_crumb_home', $get( 'seo_crumb_home' ) ), __( 'خالی = «خانه»', 'irnoti-service' ) );
			self::row( __( 'جداکننده', 'irnoti-service' ), self::text( 'seo_crumb_sep', $get( 'seo_crumb_sep' ) ) );
		}
		echo '</table>';
		submit_button( __( 'ذخیرهٔ تغییرات', 'irnoti-service' ) );
		echo '</form>';
		if ( 'breadcrumbs' === $sub ) {
			echo '<div class="irn-note"><h3>' . esc_html__( 'نمایش در قالب', 'irnoti-service' ) . '</h3><p>' . esc_html__( 'کد کوتاه را در محتوا یا ابزارک بگذارید:', 'irnoti-service' ) . ' <code dir="ltr">[irnoti_breadcrumbs]</code></p><p>' . esc_html__( 'یا در فایل قالب:', 'irnoti-service' ) . ' <code dir="ltr">&lt;?php irnoti_breadcrumbs(); ?&gt;</code></p></div>';
		}
	}

	public static function sitemap(): void {
		self::external_notice();
		if ( '' === IRNoti_SEO::external() ) {
			echo '<p>' . esc_html__( 'نقشهٔ سایت:', 'irnoti-service' ) . ' <a href="' . esc_url( home_url( '/wp-sitemap.xml' ) ) . '" target="_blank" rel="noopener" dir="ltr">' . esc_html( home_url( '/wp-sitemap.xml' ) ) . '</a></p>';
		}
		self::open( 'seo_options' );
		echo '<input type="hidden" name="section" value="sitemap"><table class="form-table">';
		$lists = array(
			'seo_hidden_types' => array( __( 'انواع محتوا', 'irnoti-service' ), get_post_types( array( 'public' => true ), 'objects' ) ),
			'seo_hidden_taxes' => array( __( 'دسته‌بندی‌ها', 'irnoti-service' ), get_taxonomies( array( 'public' => true ), 'objects' ) ),
		);
		foreach ( $lists as $key => $l ) {
			$hidden = (array) IRNoti_Settings::get( $key );
			$boxes  = '';
			foreach ( $l[1] as $slug => $o ) {
				if ( in_array( $slug, array( 'attachment', 'post_format' ), true ) ) {
					continue;
				}
				$boxes .= '<label class="irn-check-line"><input type="checkbox" name="' . esc_attr( $key ) . '[]" value="' . esc_attr( $slug ) . '" ' . checked( in_array( $slug, $hidden, true ), true, false ) . '> ' . esc_html( $o->labels->name ) . ' <code dir="ltr">' . esc_html( $slug ) . '</code></label>';
			}
			self::row( $l[0], $boxes, __( 'تیک‌خورده‌ها از نقشهٔ سایت و نتایج جستجو بیرون می‌مانند.', 'irnoti-service' ) );
		}
		self::row( __( 'بایگانی نویسنده', 'irnoti-service' ), self::toggle( 'seo_noindex_author', (bool) IRNoti_Settings::get( 'seo_noindex_author' ), __( 'ایندکس نشود', 'irnoti-service' ) ) );
		self::row( __( 'بایگانی تاریخی', 'irnoti-service' ), self::toggle( 'seo_noindex_date', (bool) IRNoti_Settings::get( 'seo_noindex_date' ), __( 'ایندکس نشود', 'irnoti-service' ) ) );
		echo '</table>';
		submit_button( __( 'ذخیرهٔ تغییرات', 'irnoti-service' ) );
		echo '</form>';
	}

	public static function post_seo_options(): void {
		self::guard( 'seo_options' );
		$p       = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification -- guard() verified it.
		$section = sanitize_key( $p['section'] ?? '' );
		$line    = static function ( string $k ) use ( $p ): string {
			return mb_substr( sanitize_text_field( (string) ( $p[ $k ] ?? '' ) ), 0, 300 );
		};
		$v = array();
		if ( 'titles' === $section ) {
			$v = array(
				'seo_head'        => empty( $p['seo_head'] ) ? 0 : 1,
				'seo_meta_output' => empty( $p['seo_meta_output'] ) ? 0 : 1,
				'seo_sep'         => in_array( $p['seo_sep'] ?? '', IRNoti_Admin_SEO::SEPARATORS, true ) ? $p['seo_sep'] : '|',
				'seo_title_post'  => IRNoti_Admin_SEO::template_value( $p, 'seo_title_post' ),
				'seo_title_term'  => IRNoti_Admin_SEO::template_value( $p, 'seo_title_term' ),
				'seo_title_home'  => IRNoti_Admin_SEO::template_value( $p, 'seo_title_home' ),
				'seo_home_desc'   => $line( 'seo_home_desc' ),
			);
		} elseif ( 'social' === $section ) {
			$v = array( 'seo_social_image' => esc_url_raw( trim( (string) ( $p['seo_social_image'] ?? '' ) ), array( 'http', 'https' ) ) );
		} elseif ( 'breadcrumbs' === $section ) {
			$v = array( 'seo_crumb_home' => $line( 'seo_crumb_home' ), 'seo_crumb_sep' => $line( 'seo_crumb_sep' ) ?: '‹' );
		} elseif ( 'sitemap' === $section ) {
			$v = array(
				'seo_hidden_types'   => array_values( array_filter( array_map( 'sanitize_key', (array) ( $p['seo_hidden_types'] ?? array() ) ), 'post_type_exists' ) ),
				'seo_hidden_taxes'   => array_values( array_filter( array_map( 'sanitize_key', (array) ( $p['seo_hidden_taxes'] ?? array() ) ), 'taxonomy_exists' ) ),
				'seo_noindex_author' => empty( $p['seo_noindex_author'] ) ? 0 : 1,
				'seo_noindex_date'   => empty( $p['seo_noindex_date'] ) ? 0 : 1,
			);
		}
		IRNoti_Settings::update( $v );
		self::back( 'sitemap' === $section ? 'sitemap' : 'appearance', true, __( 'ذخیره شد.', 'irnoti-service' ), 'sitemap' === $section ? array() : array( 'sub' => $section ) );
	}

	/* ───────────── redirects ───────────── */

	public static function redirects( string $sub ): void {
		$page = self::paged();
		if ( '404' === $sub ) {
			list( $rows, $total ) = IRNoti_Redirects::page( '404', $page, self::PER_PAGE );
			self::open( 'seo_options', 'irn-inline-options' );
			echo '</form>';
			self::open( '404_clear', 'irn-toolbar' );
			echo '<label class="irn-switch"><input type="checkbox" name="log" value="1" ' . checked( (bool) IRNoti_Settings::get( 'seo_404_log' ), true, false ) . '><span class="irn-track"></span><span>' . esc_html__( 'ثبت خطاهای ۴۰۴', 'irnoti-service' ) . '</span></label><button class="button" name="op" value="save">' . esc_html__( 'ذخیره', 'irnoti-service' ) . '</button><span class="irn-spacer"></span><button class="button irn-danger" name="op" value="all" onclick="return confirm(\'' . esc_js( __( 'همهٔ ثبت‌ها پاک شود؟', 'irnoti-service' ) ) . '\')">' . esc_html__( 'پاک‌کردن همه', 'irnoti-service' ) . '</button></form>';
			if ( ! $rows ) {
				echo '<div class="irn-blank"><span class="dashicons dashicons-yes-alt"></span><p>' . esc_html__( 'نشانی پیدانشده‌ای ثبت نشده است.', 'irnoti-service' ) . '</p></div>';
				return;
			}
			echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'نشانی', 'irnoti-service' ) . '</th><th>' . esc_html__( 'دفعه', 'irnoti-service' ) . '</th><th>' . esc_html__( 'از صفحهٔ', 'irnoti-service' ) . '</th><th>' . esc_html__( 'آخرین بار', 'irnoti-service' ) . '</th><th></th></tr></thead><tbody>';
			foreach ( $rows as $r ) {
				echo '<tr><td dir="ltr">' . esc_html( $r['path'] ) . '</td><td>' . esc_html( self::num( (int) $r['hits'] ) ) . '</td><td dir="ltr" class="irn-clip">' . esc_html( $r['referer'] ) . '</td><td>' . esc_html( wp_date( 'Y/m/d H:i', (int) strtotime( $r['last_hit'] . ' UTC' ) ) ) . '</td><td><a class="button button-small" href="' . esc_url( IRNoti_Nav::url( 'redirects', array( 'source' => rawurlencode( $r['path'] ) ) ) ) . '">' . esc_html__( 'ساخت ریدایرکت', 'irnoti-service' ) . '</a></td></tr>';
			}
			echo '</tbody></table>';
			self::pager( $total, $page, 'redirects', array( 'sub' => '404' ) );
			return;
		}
		$source = isset( $_GET['source'] ) ? sanitize_text_field( wp_unslash( $_GET['source'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		self::open( 'redirect_add', 'irn-add' );
		echo '<label><span>' . esc_html__( 'از نشانی', 'irnoti-service' ) . '</span><input type="text" name="source" dir="ltr" required placeholder="/old-page" value="' . esc_attr( $source ) . '"></label>';
		echo '<label><span>' . esc_html__( 'به نشانی', 'irnoti-service' ) . '</span><input type="text" name="target" dir="ltr" placeholder="/new-page"></label>';
		echo '<label class="is-narrow"><span>' . esc_html__( 'نوع', 'irnoti-service' ) . '</span><select name="code"><option value="301">301 — ' . esc_html__( 'دائمی', 'irnoti-service' ) . '</option><option value="302">302 — ' . esc_html__( 'موقت', 'irnoti-service' ) . '</option><option value="307">307</option><option value="410">410 — ' . esc_html__( 'حذف‌شده', 'irnoti-service' ) . '</option></select></label>';
		echo '<button class="button button-primary">' . esc_html__( 'افزودن', 'irnoti-service' ) . '</button></form>';
		echo '<p class="irn-toolbar"><span class="description">' . esc_html( IRNoti_Settings::get( 'seo_auto_redirect' ) ? __( 'با تغییر نشانی یک صفحهٔ منتشرشده، ریدایرکت آن خودکار ساخته می‌شود.', 'irnoti-service' ) : __( 'ساخت خودکار ریدایرکت خاموش است.', 'irnoti-service' ) ) . '</span></p>';
		self::open( '404_clear', 'irn-toolbar' );
		echo '<label class="irn-switch"><input type="checkbox" name="auto" value="1" ' . checked( (bool) IRNoti_Settings::get( 'seo_auto_redirect' ), true, false ) . '><span class="irn-track"></span><span>' . esc_html__( 'ریدایرکت خودکار با تغییر نامک', 'irnoti-service' ) . '</span></label><button class="button" name="op" value="auto">' . esc_html__( 'ذخیره', 'irnoti-service' ) . '</button></form>';
		list( $rows, $total ) = IRNoti_Redirects::page( 'redirects', $page, self::PER_PAGE );
		if ( ! $rows ) {
			echo '<div class="irn-blank"><span class="dashicons dashicons-randomize"></span><p>' . esc_html__( 'هنوز ریدایرکتی ندارید.', 'irnoti-service' ) . '</p></div>';
			return;
		}
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'از', 'irnoti-service' ) . '</th><th>' . esc_html__( 'به', 'irnoti-service' ) . '</th><th>' . esc_html__( 'نوع', 'irnoti-service' ) . '</th><th>' . esc_html__( 'استفاده', 'irnoti-service' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$del = wp_nonce_url( admin_url( 'admin-post.php?action=irnoti_redirect_delete&id=' . (int) $r['id'] ), 'irnoti_redirect_delete' );
			echo '<tr><td dir="ltr">' . esc_html( $r['source'] ) . '</td><td dir="ltr">' . esc_html( $r['target'] ?: '—' ) . '</td><td><span class="irn-badge">' . esc_html( (string) $r['code'] ) . '</span></td><td>' . esc_html( self::num( (int) $r['hits'] ) ) . '</td><td><a class="irn-icon-btn" href="' . esc_url( $del ) . '" title="' . esc_attr__( 'حذف', 'irnoti-service' ) . '" aria-label="' . esc_attr__( 'حذف', 'irnoti-service' ) . '" onclick="return confirm(\'' . esc_js( __( 'این ریدایرکت حذف شود؟', 'irnoti-service' ) ) . '\')"><span class="dashicons dashicons-trash"></span></a></td></tr>';
		}
		echo '</tbody></table>';
		self::pager( $total, $page, 'redirects' );
	}

	public static function post_redirect_add(): void {
		self::guard( 'redirect_add' );
		$why = IRNoti_Redirects::add( sanitize_text_field( wp_unslash( $_POST['source'] ?? '' ) ), sanitize_text_field( wp_unslash( $_POST['target'] ?? '' ) ), (int) ( $_POST['code'] ?? 301 ) ); // phpcs:ignore WordPress.Security.NonceVerification
		self::back( 'redirects', '' === $why, '' === $why ? __( 'ریدایرکت ذخیره شد.', 'irnoti-service' ) : $why );
	}

	public static function post_redirect_delete(): void {
		self::guard( 'redirect_delete' );
		IRNoti_Redirects::delete( absint( $_GET['id'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification
		self::back( 'redirects', true, __( 'حذف شد.', 'irnoti-service' ) );
	}

	public static function post_404_clear(): void {
		self::guard( '404_clear' );
		$op = sanitize_key( $_POST['op'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'all' === $op ) {
			IRNoti_Redirects::clear_404();
		} elseif ( 'auto' === $op ) {
			IRNoti_Settings::update( array( 'seo_auto_redirect' => empty( $_POST['auto'] ) ? 0 : 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification
		} else {
			IRNoti_Settings::update( array( 'seo_404_log' => empty( $_POST['log'] ) ? 0 : 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		self::back( 'redirects', true, __( 'انجام شد.', 'irnoti-service' ), 'auto' === $op ? array() : array( 'sub' => '404' ) );
	}

	/* ───────────── bulk edit ───────────── */

	public static function bulk(): void {
		self::external_notice();
		if ( 'own' !== IRNoti_SEO::store() || '' !== IRNoti_SEO::external() ) {
			return;
		}
		$types = IRNoti_SEO::post_types();
		$type  = isset( $_GET['ptype'] ) && in_array( $_GET['ptype'], $types, true ) ? sanitize_key( $_GET['ptype'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$page  = self::paged();
		$q     = new WP_Query( array( 'post_type' => $type ? $type : $types, 'post_status' => array( 'publish', 'draft', 'pending', 'future' ), 'posts_per_page' => self::PER_PAGE, 'paged' => $page ) );
		echo '<p class="irn-chips"><a class="' . ( '' === $type ? 'is-active' : '' ) . '" href="' . esc_url( IRNoti_Nav::url( 'bulk' ) ) . '">' . esc_html__( 'همه', 'irnoti-service' ) . '</a>';
		foreach ( $types as $t ) {
			$o = get_post_type_object( $t );
			echo '<a class="' . ( $t === $type ? 'is-active' : '' ) . '" href="' . esc_url( IRNoti_Nav::url( 'bulk', array( 'ptype' => $t ) ) ) . '">' . esc_html( $o ? $o->labels->name : $t ) . '</a>';
		}
		echo '</p>';
		self::open( 'bulk_save' );
		echo '<input type="hidden" name="ptype" value="' . esc_attr( $type ) . '"><input type="hidden" name="paged" value="' . (int) $page . '"><div class="irn-bulk">';
		foreach ( $q->posts as $p ) {
			if ( ! current_user_can( 'edit_post', $p->ID ) ) {
				continue;
			}
			$score = (int) get_post_meta( $p->ID, IRNoti_SEO::SCORE, true );
			echo '<div class="irn-bulk-row"><div class="irn-bulk-head"><span class="irn-badge ' . ( $score >= 80 ? 'ok' : ( $score >= 50 ? 'warn' : 'bad' ) ) . '">' . esc_html( self::num( $score ) ) . '</span><strong>' . esc_html( get_the_title( $p ) ?: __( '(بدون عنوان)', 'irnoti-service' ) ) . '</strong><a href="' . esc_url( (string) get_edit_post_link( $p->ID, 'raw' ) ) . '">' . esc_html__( 'ویرایش کامل', 'irnoti-service' ) . '</a></div>';
			echo '<input type="text" name="title[' . (int) $p->ID . ']" value="' . esc_attr( (string) get_post_meta( $p->ID, IRNoti_SEO_Head::TITLE, true ) ) . '" placeholder="' . esc_attr__( 'عنوان سئو (خالی = از الگو)', 'irnoti-service' ) . '" dir="auto" data-count="60">';
			echo '<textarea name="desc[' . (int) $p->ID . ']" rows="2" placeholder="' . esc_attr__( 'توضیحات متا', 'irnoti-service' ) . '" dir="auto" data-count="160">' . esc_textarea( IRNoti_SEO::get_desc( $p->ID ) ) . '</textarea></div>';
		}
		echo '</div>';
		if ( $q->posts ) {
			echo '<div class="irn-sticky-save">';
			submit_button( __( 'ذخیرهٔ همهٔ این صفحه', 'irnoti-service' ), 'primary', 'submit', false );
			echo '</div>';
		} else {
			echo '<div class="irn-blank"><span class="dashicons dashicons-editor-table"></span><p>' . esc_html__( 'محتوایی پیدا نشد.', 'irnoti-service' ) . '</p></div>';
		}
		echo '</form>';
		self::pager( (int) $q->found_posts, $page, 'bulk', array_filter( array( 'ptype' => $type ) ) );
	}

	public static function post_bulk_save(): void {
		self::guard( 'bulk_save' );
		$titles = (array) wp_unslash( $_POST['title'] ?? array() ); // phpcs:ignore WordPress.Security
		$descs  = (array) wp_unslash( $_POST['desc'] ?? array() ); // phpcs:ignore WordPress.Security
		$saved  = 0;
		foreach ( $titles as $id => $title ) {
			$post = get_post( (int) $id );
			if ( ! $post || ! current_user_can( 'edit_post', $post->ID ) ) {
				continue;
			}
			foreach ( array( IRNoti_SEO_Head::TITLE => (string) $title, IRNoti_SEO_Head::DESC => (string) ( $descs[ $id ] ?? '' ) ) as $key => $value ) {
				$value = sanitize_text_field( $value );
				'' === $value ? delete_post_meta( $post->ID, $key ) : update_post_meta( $post->ID, $key, wp_slash( $value ) );
			}
			IRNoti_SEO::analyze_post( $post );
			++$saved;
		}
		self::back( 'bulk', true, sprintf( /* translators: %s: count */ __( '%s مورد ذخیره شد.', 'irnoti-service' ), self::num( $saved ) ), array_filter( array( 'ptype' => sanitize_key( $_POST['ptype'] ?? '' ), 'paged' => absint( $_POST['paged'] ?? 1 ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	}

	/* ───────────── import ───────────── */

	public static function tools(): void {
		if ( isset( $_GET['page'] ) && IRNoti_Nav::page( 'tools' ) === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<p class="irn-toolbar"><a class="button" href="' . esc_url( IRNoti_Setup::url() ) . '">' . esc_html__( 'اجرای دوبارهٔ راه‌اندازی', 'irnoti-service' ) . '</a></p>';
		}
		echo '<p>' . esc_html__( 'عنوان، توضیحات، کلمهٔ کلیدی، noindex، canonical و تصویر اشتراک از افزونهٔ قبلی کپی می‌شود. دادهٔ اصلی دست نمی‌خورد و چیزی که اینجا نوشته‌اید بازنویسی نمی‌شود.', 'irnoti-service' ) . '</p><div class="irn-grid">';
		foreach ( IRNoti_SEO_Import::SOURCES as $id => $src ) {
			$n = IRNoti_SEO_Import::count( $id );
			echo '<div class="irn-import"><h3>' . esc_html( $src['label'] ) . '</h3><p>' . esc_html( $n ? sprintf( /* translators: %s: count */ __( '%s صفحه داده دارد.', 'irnoti-service' ), self::num( $n ) ) : __( 'داده‌ای پیدا نشد.', 'irnoti-service' ) ) . '</p>';
			echo '<button type="button" class="button button-primary irn-import-btn" data-source="' . esc_attr( $id ) . '" ' . disabled( $n, 0, false ) . '>' . esc_html__( 'شروع انتقال', 'irnoti-service' ) . '</button><p class="irn-import-status" aria-live="polite"></p></div>';
		}
		echo '</div>';
	}

	public static function ajax_import(): void {
		check_ajax_referer( 'irnoti_sync', 'nonce' );
		current_user_can( 'manage_options' ) || wp_send_json_error( null, 403 );
		$source = sanitize_key( $_POST['source'] ?? '' );
		if ( ! isset( IRNoti_SEO_Import::SOURCES[ $source ] ) ) {
			wp_send_json_error( array( 'message' => __( 'منبع ناشناخته است.', 'irnoti-service' ) ), 400 );
		}
		wp_send_json_success( IRNoti_SEO_Import::run( $source, absint( $_POST['after'] ?? 0 ) ) );
	}

	/* ───────────── rank: ownership, score and site audit ───────────── */

	private static function need_key(): bool {
		if ( IRNoti_API::configured() ) {
			return false;
		}
		echo '<div class="irn-blank"><span class="dashicons dashicons-admin-network"></span><p>' . esc_html__( 'برای دیدن امتیاز و ادعای مالکیت، کلید API حساب IRNoti را وارد کنید.', 'irnoti-service' ) . '</p><p><a class="button button-primary" href="' . esc_url( IRNoti_Nav::url( 'connection' ) ) . '">' . esc_html__( 'اتصال', 'irnoti-service' ) . '</a></p></div>';
		return true;
	}

	public static function rank_overview(): void {
		if ( self::need_key() ) {
			return;
		}
		$r = IRNoti_Site_Claim::overview();
		if ( is_wp_error( $r ) ) {
			echo '<div class="notice inline notice-warning"><p>' . esc_html( IRNoti_Site_Claim::explain( $r ) ) . '</p></div>';
			return;
		}
		$claimed = ! empty( $r['claimed'] );
		echo '<div class="irn-claim ' . ( $claimed ? 'is-done' : '' ) . '"><span class="dashicons dashicons-' . ( $claimed ? 'yes-alt' : 'shield' ) . '"></span><div><h3 dir="rtl">' . esc_html( $claimed ? __( 'مالکیت این سایت تأیید شده است', 'irnoti-service' ) : ( empty( $r['claimedByOther'] ) ? __( 'این سایت را به نام خودتان ادعا کنید', 'irnoti-service' ) : __( 'این سایت به نام حساب دیگری ثبت است', 'irnoti-service' ) ) ) . '</h3><p dir="ltr">' . esc_html( IRNoti_Site_Claim::host() ) . '</p></div>';
		if ( ! $claimed ) {
			self::open( 'claim' );
			echo '<button class="button button-primary">' . esc_html__( 'ادعای مالکیت با یک کلیک', 'irnoti-service' ) . '</button></form>';
		}
		echo '</div>';
		if ( empty( $r['measured'] ) ) {
			echo '<div class="irn-blank"><span class="dashicons dashicons-performance"></span><p>' . esc_html__( 'این سایت هنوز سنجیده نشده است. با ادعای مالکیت، اندازه‌گیری شروع می‌شود.', 'irnoti-service' ) . '</p></div>';
			return;
		}
		$score = isset( $r['score'] ) ? (int) $r['score'] : 0;
		echo '<div class="irn-score-hero"><div class="irn-gauge ' . ( $score >= 80 ? 'ok' : ( $score >= 50 ? 'warn' : 'bad' ) ) . '" style="--p:' . (int) $score . '"><b>' . esc_html( self::num( $score ) ) . '</b><small>' . esc_html__( 'کیفیت فنی', 'irnoti-service' ) . '</small></div><div class="irn-score-body"><div class="irn-axes">';
		foreach ( array_slice( (array) ( $r['axes'] ?? array() ), 0, 8 ) as $a ) {
			if ( ! isset( $a['score'] ) ) {
				continue;
			}
			$v = (int) $a['score'];
			echo '<div><span>' . esc_html( (string) $a['label'] ) . '</span><i><b class="' . ( $v >= 80 ? 'ok' : ( $v >= 50 ? 'warn' : 'bad' ) ) . '" style="width:' . (int) min( 100, $v ) . '%"></b></i><em>' . esc_html( self::num( $v ) ) . '</em></div>';
		}
		echo '</div></div></div>';
		if ( ! empty( $r['rank']['position'] ) ) {
			echo '<div class="irn-stats">';
			self::stat( self::num( (int) $r['rank']['position'] ), __( 'رتبه در میان همهٔ سایت‌ها', 'irnoti-service' ) );
			self::stat( isset( $r['overall'] ) ? self::num( (int) $r['overall'] ) : '—', __( 'امتیاز منصفانهٔ کل', 'irnoti-service' ) );
			echo '</div>';
		}
		if ( ! empty( $r['fixes'] ) ) {
			echo '<h2>' . esc_html__( 'مهم‌ترین اصلاح‌ها', 'irnoti-service' ) . '</h2><ol class="irn-fixes">';
			foreach ( (array) $r['fixes'] as $f ) {
				echo '<li><strong>' . esc_html( (string) ( $f['label'] ?? '' ) ) . '</strong><p>' . esc_html( (string) ( $f['fix'] ?? '' ) ) . '</p></li>';
			}
			echo '</ol>';
			if ( ! empty( $r['moreFixes'] ) ) {
				echo '<p class="irn-more">' . esc_html( sprintf( /* translators: %s: count */ __( '%s اصلاح دیگر در پلن حرفه‌ای همین دامنه دیده می‌شود.', 'irnoti-service' ), self::num( (int) $r['moreFixes'] ) ) ) . '</p>';
			}
		}
		echo '<p><a class="button" href="' . esc_url( 'https://irnoti.com/rank/' . IRNoti_Site_Claim::host() ) . '" target="_blank" rel="noopener">' . esc_html__( 'گزارش کامل در IRNoti', 'irnoti-service' ) . '</a></p>';
	}

	public static function rank_audit(): void {
		if ( self::need_key() ) {
			return;
		}
		self::open( 'audit', 'irn-toolbar' );
		echo '<span class="description">' . esc_html__( 'در هر دور چند صفحه از نقشهٔ سایت از بیرون خوانده و سنجیده می‌شود (پلن حرفه‌ای).', 'irnoti-service' ) . '</span><span class="irn-spacer"></span><button class="button button-primary">' . esc_html__( 'بررسی دستهٔ بعدی', 'irnoti-service' ) . '</button></form>';
		$r = IRNoti_API::get( 'rank/content/audit-site', array( 'domain' => IRNoti_Site_Claim::host() ) );
		if ( is_wp_error( $r ) ) {
			echo '<div class="notice inline notice-warning"><p>' . esc_html( IRNoti_Site_Claim::explain( $r ) ) . '</p></div>';
			return;
		}
		if ( empty( $r['pages'] ) ) {
			echo '<div class="irn-blank"><span class="dashicons dashicons-search"></span><p>' . esc_html__( 'هنوز صفحه‌ای بررسی نشده است.', 'irnoti-service' ) . '</p></div>';
			return;
		}
		echo '<div class="irn-stats">';
		self::stat( self::num( (int) ( $r['count'] ?? 0 ) ), __( 'صفحهٔ بررسی‌شده', 'irnoti-service' ) );
		self::stat( isset( $r['average'] ) ? self::num( (int) $r['average'] ) : '—', __( 'میانگین امتیاز', 'irnoti-service' ) );
		echo '</div><table class="widefat striped"><thead><tr><th>' . esc_html__( 'امتیاز', 'irnoti-service' ) . '</th><th>' . esc_html__( 'صفحه', 'irnoti-service' ) . '</th><th>' . esc_html__( 'سه اصلاح مهم', 'irnoti-service' ) . '</th></tr></thead><tbody>';
		foreach ( array_slice( (array) $r['pages'], 0, 50 ) as $p ) {
			$v = (int) ( $p['score'] ?? 0 );
			echo '<tr><td><span class="irn-badge ' . ( $v >= 80 ? 'ok' : ( $v >= 50 ? 'warn' : 'bad' ) ) . '">' . esc_html( self::num( $v ) ) . '</span></td><td dir="ltr">' . esc_html( rawurldecode( (string) ( $p['url'] ?? '' ) ) ) . '</td><td><ul>';
			foreach ( (array) ( $p['fixes'] ?? array() ) as $f ) {
				echo '<li><b>' . esc_html( (string) ( $f['label'] ?? '' ) ) . '</b> — ' . esc_html( (string) ( $f['fix'] ?? '' ) ) . '</li>';
			}
			echo '</ul></td></tr>';
		}
		echo '</tbody></table>';
	}

	public static function post_claim(): void {
		self::guard( 'claim' );
		$res = IRNoti_Site_Claim::claim();
		self::back( 'rank', $res['ok'], $res['message'] );
	}

	public static function post_audit(): void {
		self::guard( 'audit' );
		IRNoti_API::$timeout = 90; // a batch reads several pages one after another
		$res                 = IRNoti_API::post( 'rank/content/audit-site', array( 'domain' => IRNoti_Site_Claim::host() ) );
		IRNoti_API::$timeout = 20;
		self::back( 'rank', ! is_wp_error( $res ), is_wp_error( $res ) ? IRNoti_Site_Claim::explain( $res ) : __( 'دستهٔ بعدی بررسی شد.', 'irnoti-service' ), array( 'sub' => 'audit' ) );
	}
}

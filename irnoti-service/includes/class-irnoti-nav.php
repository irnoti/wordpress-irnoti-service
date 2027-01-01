<?php
defined( 'ABSPATH' ) || exit;

/**
 * The plugin's menu, in one place: two WordPress menus (communication and SEO), their submenus, and the side navigation
 * drawn inside every screen. A screen is a «tab»; some tabs have sub-pages (`&sub=`).
 */
class IRNoti_Nav {
	const MAIN = 'irnoti';
	const SEO  = 'irnoti-seo';

	/** menu => array( title, groups => array( label => array( tab => array( label, dashicon, sub-pages ) ) ) ) */
	public static function tree(): array {
		return array(
			self::MAIN => array(
				'title'  => 'IRNoti',
				'groups' => array(
					''                                   => array(
						'overview' => array( __( 'پیشخوان', 'irnoti-service' ), 'dashboard', array() ),
					),
					__( 'ارتباط با مشتری', 'irnoti-service' ) => array(
						'sms'    => array( __( 'پیامک', 'irnoti-service' ), 'smartphone', array( 'rules' => __( 'قوانین', 'irnoti-service' ), 'patterns' => __( 'پترن‌ها', 'irnoti-service' ), 'settings' => __( 'تنظیمات', 'irnoti-service' ), 'log' => __( 'ارسال و گزارش', 'irnoti-service' ) ) ),
						'bot'    => array( __( 'ربات و محصولات', 'irnoti-service' ), 'cart', array() ),
						'email'  => array( __( 'ایمیل', 'irnoti-service' ), 'email-alt', array() ),
						'widget' => array( __( 'ویجت سایت', 'irnoti-service' ), 'format-chat', array() ),
						'voip'   => array( __( 'VoIP و سافت‌فون', 'irnoti-service' ), 'phone', array() ),
					),
					__( 'سامانه', 'irnoti-service' )     => array(
						'connection'  => array( __( 'اتصال', 'irnoti-service' ), 'admin-network', array() ),
						'health'      => array( __( 'سلامت سیستم', 'irnoti-service' ), 'heart', array() ),
						'reliability' => array( __( 'پایداری API', 'irnoti-service' ), 'shield', array() ),
					),
				),
			),
			self::SEO  => array(
				'title'  => __( 'سئو IRNoti', 'irnoti-service' ),
				'groups' => array(
					''                                  => array(
						'seo-home' => array( __( 'پیشخوان سئو', 'irnoti-service' ), 'chart-pie', array() ),
					),
					__( 'محتوا', 'irnoti-service' )      => array(
						'content' => array( __( 'امتیاز و هوش مصنوعی', 'irnoti-service' ), 'edit', array() ),
						'bulk'    => array( __( 'ویرایش گروهی', 'irnoti-service' ), 'editor-table', array() ),
					),
					__( 'در نتایج جستجو', 'irnoti-service' ) => array(
						'appearance' => array( __( 'ظاهر در جستجو', 'irnoti-service' ), 'search', array( 'titles' => __( 'عنوان و توضیحات', 'irnoti-service' ), 'social' => __( 'شبکه‌های اجتماعی', 'irnoti-service' ), 'breadcrumbs' => __( 'مسیر راهنما', 'irnoti-service' ) ) ),
						'sitemap'    => array( __( 'نقشهٔ سایت و ایندکس', 'irnoti-service' ), 'networking', array() ),
						'redirects'  => array( __( 'ریدایرکت‌ها', 'irnoti-service' ), 'randomize', array( 'list' => __( 'فهرست', 'irnoti-service' ), '404' => __( 'خطاهای ۴۰۴', 'irnoti-service' ) ) ),
					),
					__( 'رشد', 'irnoti-service' )        => array(
						'rank'  => array( __( 'رتبهٔ سایت', 'irnoti-service' ), 'performance', array( 'overview' => __( 'امتیاز و مالکیت', 'irnoti-service' ), 'audit' => __( 'بررسی کل سایت', 'irnoti-service' ), 'link' => __( 'اتصال استودیو', 'irnoti-service' ) ) ),
						'tools' => array( __( 'انتقال و ابزارها', 'irnoti-service' ), 'admin-tools', array() ),
					),
				),
			),
		);
	}

	/** Every tab => array( menu, label, icon, sub-pages ). */
	public static function tabs(): array {
		$out = array();
		foreach ( self::tree() as $menu => $m ) {
			foreach ( $m['groups'] as $items ) {
				foreach ( $items as $tab => $i ) {
					$out[ $tab ] = array( 'menu' => $menu, 'label' => $i[0], 'icon' => $i[1], 'subs' => $i[2] );
				}
			}
		}
		return $out;
	}

	/** The WordPress page slug of a tab: a menu's first tab is the menu itself. */
	public static function page( string $tab ): string {
		foreach ( self::tree() as $menu => $m ) {
			$first = array_key_first( reset( $m['groups'] ) );
			if ( $tab === $first ) {
				return $menu;
			}
		}
		return 'irnoti-' . $tab;
	}

	/** The tab a request asks for, from the page slug or the old `?page=irnoti&tab=` form. */
	public static function resolve( string $page, string $tab ): string {
		$tabs = self::tabs();
		if ( '' !== $tab && isset( $tabs[ $tab ] ) ) {
			return $tab;
		}
		foreach ( array_keys( $tabs ) as $t ) {
			if ( self::page( $t ) === $page ) {
				return $t;
			}
		}
		return 'overview';
	}

	public static function current(): string {
		// phpcs:disable WordPress.Security.NonceVerification -- navigation only.
		$page = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '';
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : '';
		// phpcs:enable
		return self::resolve( $page, $tab );
	}

	public static function sub(): string {
		$subs = self::tabs()[ self::current() ]['subs'];
		$sub  = isset( $_GET['sub'] ) ? sanitize_key( $_GET['sub'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		return isset( $subs[ $sub ] ) ? $sub : (string) ( array_key_first( $subs ) ?? '' );
	}

	public static function url( string $tab, array $extra = array() ): string {
		return add_query_arg( array_merge( array( 'page' => self::page( $tab ) ), $extra ), admin_url( 'admin.php' ) );
	}

	public static function is_ours( string $hook ): bool {
		return (bool) preg_match( '/_page_irnoti(-[a-z0-9-]+)?$/', $hook );
	}

	/** The side navigation of the current menu. */
	public static function sidebar( string $current, string $sub ): void {
		$menu = self::tabs()[ $current ]['menu'];
		echo '<aside class="irn-side"><nav aria-label="' . esc_attr( self::tree()[ $menu ]['title'] ) . '">';
		foreach ( self::tree()[ $menu ]['groups'] as $group => $items ) {
			if ( '' !== $group ) {
				echo '<h6>' . esc_html( $group ) . '</h6>';
			}
			echo '<ul>';
			foreach ( $items as $tab => $i ) {
				$on = $tab === $current;
				printf( '<li class="%s"><a href="%s"%s><span class="dashicons dashicons-%s"></span><span>%s</span></a>', $on ? 'is-active' : '', esc_url( self::url( $tab ) ), $on ? ' aria-current="page"' : '', esc_attr( $i[1] ), esc_html( $i[0] ) );
				if ( $on && $i[2] ) {
					echo '<ul class="irn-side-sub">';
					foreach ( $i[2] as $k => $label ) {
						printf( '<li class="%s"><a href="%s">%s</a></li>', (string) $k === $sub ? 'is-active' : '', esc_url( self::url( $tab, array( 'sub' => $k ) ) ), esc_html( $label ) );
					}
					echo '</ul>';
				}
				echo '</li>';
			}
			echo '</ul>';
		}
		$other = self::SEO === $menu ? self::MAIN : self::SEO;
		$first = array_key_first( reset( self::tree()[ $other ]['groups'] ) );
		printf( '<a class="irn-side-switch" href="%s"><span>%s</span><span class="dashicons dashicons-arrow-left-alt2"></span></a>', esc_url( self::url( $first ) ), esc_html( self::tree()[ $other ]['title'] ) );
		echo '</nav></aside>';
	}
}

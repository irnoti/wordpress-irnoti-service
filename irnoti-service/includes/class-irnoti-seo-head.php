<?php
defined( 'ABSPATH' ) || exit;

/**
 * Basic front-end SEO: document title, meta description, robots, canonical, Open Graph / X cards and a schema.org graph,
 * for posts, pages, products, the front page and term archives.
 *
 * It is off until the admin turns it on (an update must not change a live site's tags by itself), and it stays silent
 * whenever another SEO plugin is active, so a page never carries two sets of tags.
 */
class IRNoti_SEO_Head {
	const TITLE     = '_irnoti_seo_title';
	const DESC      = '_irnoti_seo_desc';
	const NOINDEX   = '_irnoti_seo_noindex';
	const CANONICAL = '_irnoti_seo_canonical';
	const IMAGE     = '_irnoti_seo_image';
	const AUTO_DESC = 155;

	public static function init(): void {
		add_action( 'wp', array( __CLASS__, 'setup' ) );
		add_action( 'wp_head', array( __CLASS__, 'print_head' ), 1 );
		add_filter( 'wp_sitemaps_posts_query_args', array( __CLASS__, 'sitemap_args' ) );
		add_filter( 'wp_sitemaps_taxonomies_query_args', array( __CLASS__, 'sitemap_args' ) );
	}

	public static function active(): bool {
		return (bool) apply_filters( 'irnoti_seo_head_enabled', IRNoti_Settings::get( 'seo_head' ) && '' === IRNoti_SEO::external() );
	}

	public static function setup(): void {
		if ( ! self::active() ) {
			return;
		}
		add_filter( 'pre_get_document_title', array( __CLASS__, 'filter_title' ), 15 );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
		// Core prints a canonical for single items only; ours replaces it so there is exactly one.
		if ( self::context() ) {
			remove_action( 'wp_head', 'rel_canonical' );
		}
	}

	/* ───────────── pure helpers (tested in tests/pure-test.php) ───────────── */

	/** Fills %title%, %sitename%, %tagline%, %page% and %sep%, then drops the separators an empty variable leaves behind. */
	public static function template( string $tpl, array $vars, string $sep ): string {
		$map = array( '%sep%' => "\x01" );
		foreach ( array( 'title', 'sitename', 'tagline', 'page' ) as $k ) {
			$map[ '%' . $k . '%' ] = (string) ( $vars[ $k ] ?? '' );
		}
		$out = strtr( $tpl, $map );
		$out = (string) preg_replace( '/\x01(\s*\x01)+/u', "\x01", $out );
		$out = (string) preg_replace( '/^[\s\x01]+|[\s\x01]+$/u', '', $out );
		$out = str_replace( "\x01", $sep, $out );
		return trim( (string) preg_replace( '/\s+/u', ' ', $out ) );
	}

	/** A description made from the text when none was written: cut at a word, never in the middle of one. */
	public static function summarize( string $text, int $max = self::AUTO_DESC ): string {
		$text = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
		if ( mb_strlen( $text, 'UTF-8' ) <= $max ) {
			return $text;
		}
		$cut   = mb_substr( $text, 0, $max, 'UTF-8' );
		$space = mb_strrpos( $cut, ' ', 0, 'UTF-8' );
		return rtrim( false === $space ? $cut : mb_substr( $cut, 0, $space, 'UTF-8' ), ' ،,.؛;:' ) . '…';
	}

	/** An absolute http(s) address, or ''. */
	public static function web_url( string $url ): string {
		$url = trim( $url );
		return preg_match( '#^https?://[^\s"\'<>]+$#i', $url ) ? $url : '';
	}

	/**
	 * The schema.org graph of one page.
	 *
	 * @param array{home:string,site:string,logo?:string,lang?:string,url:string,title:string,desc?:string,image?:string,article?:array{published:string,modified:string,author:string}} $d
	 */
	public static function graph( array $d ): array {
		$org  = $d['home'] . '#organization';
		$site = $d['home'] . '#website';
		$page = $d['url'] . '#webpage';
		$o    = array( '@type' => 'Organization', '@id' => $org, 'name' => $d['site'], 'url' => $d['home'] );
		if ( ! empty( $d['logo'] ) ) {
			$o['logo'] = array( '@type' => 'ImageObject', 'url' => $d['logo'] );
		}
		$w = array( '@type' => 'WebPage', '@id' => $page, 'url' => $d['url'], 'name' => $d['title'], 'isPartOf' => array( '@id' => $site ) );
		if ( ! empty( $d['desc'] ) ) {
			$w['description'] = $d['desc'];
		}
		if ( ! empty( $d['image'] ) ) {
			$w['primaryImageOfPage'] = array( '@type' => 'ImageObject', 'url' => $d['image'] );
		}
		if ( ! empty( $d['lang'] ) ) {
			$w['inLanguage'] = $d['lang'];
		}
		$graph = array( $o, array( '@type' => 'WebSite', '@id' => $site, 'url' => $d['home'], 'name' => $d['site'], 'publisher' => array( '@id' => $org ) ), $w );
		if ( ! empty( $d['article'] ) ) {
			$a = array(
				'@type'            => 'Article',
				'@id'              => $d['url'] . '#article',
				'headline'         => mb_substr( $d['title'], 0, 110, 'UTF-8' ),
				'datePublished'    => $d['article']['published'],
				'dateModified'     => $d['article']['modified'],
				'author'           => array( '@type' => 'Person', 'name' => $d['article']['author'] ),
				'publisher'        => array( '@id' => $org ),
				'mainEntityOfPage' => array( '@id' => $page ),
			);
			if ( ! empty( $d['image'] ) ) {
				$a['image'] = $d['image'];
			}
			$graph[] = $a;
		}
		return array( '@context' => 'https://schema.org', '@graph' => $graph );
	}

	/* ───────────── what page is this ───────────── */

	/** array( kind: post|term|home, id ) for the pages we handle, null for the rest (search, 404, date and author archives). */
	public static function context(): ?array {
		if ( function_exists( 'is_shop' ) && is_shop() ) {
			$id = (int) wc_get_page_id( 'shop' );
			return $id > 0 ? array( 'kind' => 'post', 'id' => $id ) : null;
		}
		if ( is_singular() ) {
			return array( 'kind' => 'post', 'id' => (int) get_queried_object_id() );
		}
		if ( is_home() ) {
			$blog = (int) get_option( 'page_for_posts' );
			return ! is_front_page() && $blog ? array( 'kind' => 'post', 'id' => $blog ) : array( 'kind' => 'home', 'id' => 0 );
		}
		if ( is_category() || is_tag() || is_tax() ) {
			return array( 'kind' => 'term', 'id' => (int) get_queried_object_id() );
		}
		return null;
	}

	private static function meta( array $c, string $key ): string {
		if ( 'post' === $c['kind'] ) {
			return trim( (string) get_post_meta( $c['id'], $key, true ) );
		}
		return 'term' === $c['kind'] ? trim( (string) get_term_meta( $c['id'], $key, true ) ) : '';
	}

	private static function page_number(): int {
		return (int) max( 1, get_query_var( 'paged' ), get_query_var( 'page' ) );
	}

	private static function template_vars( string $title ): array {
		$page = self::page_number();
		return array(
			'title'    => $title,
			'sitename' => wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ),
			'tagline'  => wp_specialchars_decode( (string) get_bloginfo( 'description' ), ENT_QUOTES ),
			/* translators: %s: page number */
			'page'     => $page > 1 ? sprintf( __( 'صفحهٔ %s', 'irnoti-service' ), number_format_i18n( $page ) ) : '',
		);
	}

	public static function title_for( array $c ): string {
		$own = self::meta( $c, self::TITLE );
		if ( '' !== $own ) {
			return $own;
		}
		$sep = (string) IRNoti_Settings::get( 'seo_sep' );
		if ( 'home' === $c['kind'] ) {
			return self::template( (string) IRNoti_Settings::get( 'seo_title_home' ), self::template_vars( '' ), $sep );
		}
		if ( 'term' === $c['kind'] ) {
			$term = get_term( $c['id'] );
			$name = $term instanceof WP_Term ? $term->name : '';
			return self::template( (string) IRNoti_Settings::get( 'seo_title_term' ), self::template_vars( wp_specialchars_decode( $name, ENT_QUOTES ) ), $sep );
		}
		// A static front page is named by the home template, not by its page title ("Home").
		$front = 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) === $c['id'];
		$tpl   = (string) IRNoti_Settings::get( $front ? 'seo_title_home' : 'seo_title_post' );
		return self::template( $tpl, self::template_vars( wp_specialchars_decode( (string) get_post_field( 'post_title', $c['id'], 'raw' ), ENT_QUOTES ) ), $sep );
	}

	public static function filter_title( $title ) {
		$c = self::context();
		$t = $c ? self::title_for( $c ) : '';
		return '' !== $t ? esc_html( $t ) : $title;
	}

	public static function desc_for( array $c ): string {
		$own = self::meta( $c, self::DESC );
		if ( '' !== $own ) {
			return $own;
		}
		if ( 'home' === $c['kind'] ) {
			$d = (string) IRNoti_Settings::get( 'seo_home_desc' );
			return '' !== $d ? $d : wp_specialchars_decode( (string) get_bloginfo( 'description' ), ENT_QUOTES );
		}
		if ( 'term' === $c['kind'] ) {
			return self::summarize( IRNoti_SEO::text( (string) term_description( $c['id'] ) ) );
		}
		$post = get_post( $c['id'] );
		// Never quote a protected post: its text must not leak into the head.
		if ( ! $post || '' !== $post->post_password ) {
			return '';
		}
		$source = '' !== trim( $post->post_excerpt ) ? $post->post_excerpt : $post->post_content;
		return self::summarize( IRNoti_SEO::text( $source ) );
	}

	private static function url_for( array $c ): string {
		$page = self::page_number();
		if ( 'post' === $c['kind'] && is_singular() ) {
			return (string) wp_get_canonical_url( $c['id'] );
		}
		if ( 'post' === $c['kind'] ) {
			$url = (string) get_permalink( $c['id'] );
		} elseif ( 'term' === $c['kind'] ) {
			$link = get_term_link( $c['id'] );
			$url  = is_wp_error( $link ) ? '' : $link;
		} else {
			$url = home_url( '/' );
		}
		return $page > 1 && '' !== $url ? get_pagenum_link( $page, false ) : $url;
	}

	private static function image_for( array $c ): string {
		$url = self::web_url( self::meta( $c, self::IMAGE ) );
		if ( '' === $url && 'post' === $c['kind'] ) {
			$post = get_post( $c['id'] );
			if ( $post && '' === $post->post_password ) {
				$url = (string) get_the_post_thumbnail_url( $post, 'full' );
			}
		}
		return '' !== $url ? $url : self::web_url( (string) IRNoti_Settings::get( 'seo_social_image' ) );
	}

	private static function logo(): string {
		$id = (int) get_theme_mod( 'custom_logo' );
		$u  = $id ? (string) wp_get_attachment_image_url( $id, 'full' ) : '';
		return '' !== $u ? $u : (string) get_site_icon_url();
	}

	/* ───────────── output ───────────── */

	public static function robots( array $robots ): array {
		$c = self::context();
		if ( $c && '1' === self::meta( $c, self::NOINDEX ) ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
			unset( $robots['max-image-preview'] );
		}
		return $robots;
	}

	public static function sitemap_args( array $args ): array {
		if ( ! self::active() ) {
			return $args;
		}
		$q   = (array) ( $args['meta_query'] ?? array() );
		$q[] = array( 'key' => self::NOINDEX, 'compare' => 'NOT EXISTS' );
		$args['meta_query'] = $q; // phpcs:ignore WordPress.DB.SlowDBQuery
		return $args;
	}

	private static function tag( string $attr, string $name, string $value ): void {
		if ( '' !== $value ) {
			printf( '<meta %s="%s" content="%s">' . "\n", esc_attr( $attr ), esc_attr( $name ), esc_attr( $value ) );
		}
	}

	public static function print_head(): void {
		if ( ! self::active() ) {
			// The one tag the plugin printed before basic SEO existed; it keeps working with the new switch off.
			if ( '' === IRNoti_SEO::external() && IRNoti_Settings::get( 'seo_meta_output' ) && is_singular() ) {
				self::tag( 'name', 'description', trim( (string) get_post_meta( (int) get_queried_object_id(), self::DESC, true ) ) );
			}
			return;
		}
		$c = self::context();
		if ( ! $c ) {
			return;
		}
		$desc      = self::desc_for( $c );
		$title     = self::title_for( $c );
		$canonical = self::web_url( self::meta( $c, self::CANONICAL ) );
		$url       = '' !== $canonical ? $canonical : self::url_for( $c );
		$image     = self::image_for( $c );
		$is_post   = 'post' === $c['kind'] && is_singular( 'post' );
		$type      = $is_post ? 'article' : ( is_singular( 'product' ) ? 'product' : 'website' );

		if ( IRNoti_Settings::get( 'seo_meta_output' ) ) {
			self::tag( 'name', 'description', $desc );
		}
		if ( '' !== $url && '1' !== self::meta( $c, self::NOINDEX ) ) {
			echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
		}
		self::tag( 'property', 'og:locale', get_locale() );
		self::tag( 'property', 'og:type', $type );
		self::tag( 'property', 'og:title', $title );
		self::tag( 'property', 'og:description', $desc );
		self::tag( 'property', 'og:url', $url );
		self::tag( 'property', 'og:site_name', wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ) );
		self::tag( 'property', 'og:image', $image );
		self::tag( 'name', 'twitter:card', '' !== $image ? 'summary_large_image' : 'summary' );
		self::tag( 'name', 'twitter:title', $title );
		self::tag( 'name', 'twitter:description', $desc );
		self::tag( 'name', 'twitter:image', $image );

		if ( '' === $url ) {
			return;
		}
		$data = array(
			'home'  => home_url( '/' ),
			'site'  => wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ),
			'logo'  => self::logo(),
			'lang'  => (string) get_bloginfo( 'language' ),
			'url'   => $url,
			'title' => $title,
			'desc'  => $desc,
			'image' => $image,
		);
		// A schema the owner approved in IRNoti Rank is more specific than the automatic Article; do not print both.
		if ( $is_post && '' === (string) get_post_meta( $c['id'], IRNoti_Rank::LD, true ) ) {
			$post = get_post( $c['id'] );
			$data['article'] = array(
				'published' => (string) get_post_time( 'c', true, $post ),
				'modified'  => (string) get_post_modified_time( 'c', true, $post ),
				'author'    => (string) get_the_author_meta( 'display_name', (int) $post->post_author ),
			);
		}
		$schema = self::graph( $data );
		$crumbs = IRNoti_Breadcrumbs::schema( IRNoti_Breadcrumbs::trail(), $url );
		if ( $crumbs ) {
			$schema['@graph'][] = $crumbs;
		}
		echo '<script type="application/ld+json">' . IRNoti_Rank::encode_ld( $schema ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON_HEX_TAG.
	}
}

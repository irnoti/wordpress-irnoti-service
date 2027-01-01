<?php
defined( 'ABSPATH' ) || exit;

/** What goes in WordPress's own sitemap, and which kinds of archive are kept out of search results. */
class IRNoti_Sitemap {
	public static function init(): void {
		add_filter( 'wp_sitemaps_post_types', array( __CLASS__, 'post_types' ) );
		add_filter( 'wp_sitemaps_taxonomies', array( __CLASS__, 'taxonomies' ) );
		add_filter( 'wp_sitemaps_add_provider', array( __CLASS__, 'provider' ), 10, 2 );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ), 20 );
	}

	private static function excluded( string $key ): array {
		return IRNoti_SEO_Head::active() ? (array) IRNoti_Settings::get( $key ) : array();
	}

	public static function post_types( array $types ): array {
		return array_diff_key( $types, array_flip( self::excluded( 'seo_hidden_types' ) ) );
	}

	public static function taxonomies( array $taxes ): array {
		return array_diff_key( $taxes, array_flip( self::excluded( 'seo_hidden_taxes' ) ) );
	}

	public static function provider( $provider, string $name ) {
		return 'users' === $name && IRNoti_SEO_Head::active() && IRNoti_Settings::get( 'seo_noindex_author' ) ? false : $provider;
	}

	/** A type or archive left out of the sitemap is also asked to stay out of results. */
	public static function robots( array $robots ): array {
		if ( ! IRNoti_SEO_Head::active() ) {
			return $robots;
		}
		$types = self::excluded( 'seo_hidden_types' );
		$taxes = self::excluded( 'seo_hidden_taxes' );
		$hide  = ( $types && is_singular( $types ) )
			|| ( $taxes && ( ( in_array( 'category', $taxes, true ) && is_category() ) || ( in_array( 'post_tag', $taxes, true ) && is_tag() ) || is_tax( $taxes ) ) )
			|| ( IRNoti_Settings::get( 'seo_noindex_author' ) && is_author() )
			|| ( IRNoti_Settings::get( 'seo_noindex_date' ) && is_date() );
		if ( $hide ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
			unset( $robots['max-image-preview'] );
		}
		return $robots;
	}
}

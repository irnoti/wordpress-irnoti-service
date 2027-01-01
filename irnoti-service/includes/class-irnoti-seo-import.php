<?php
defined( 'ABSPATH' ) || exit;

/**
 * Copies the SEO fields written with Yoast SEO or Rank Math into this plugin's own fields. The source data is only read,
 * and a field that already has a value here is never overwritten, so running it twice changes nothing.
 */
class IRNoti_SEO_Import {
	const BATCH   = 50;
	const SOURCES = array(
		'yoast'    => array(
			'label'  => 'Yoast SEO',
			'fields' => array( '_yoast_wpseo_title' => '_irnoti_seo_title', '_yoast_wpseo_metadesc' => '_irnoti_seo_desc', '_yoast_wpseo_focuskw' => '_irnoti_seo_kw', '_yoast_wpseo_canonical' => '_irnoti_seo_canonical', '_yoast_wpseo_opengraph-image' => '_irnoti_seo_image', '_yoast_wpseo_meta-robots-noindex' => '_irnoti_seo_noindex' ),
		),
		'rankmath' => array(
			'label'  => 'Rank Math',
			'fields' => array( 'rank_math_title' => '_irnoti_seo_title', 'rank_math_description' => '_irnoti_seo_desc', 'rank_math_focus_keyword' => '_irnoti_seo_kw', 'rank_math_canonical_url' => '_irnoti_seo_canonical', 'rank_math_facebook_image' => '_irnoti_seo_image', 'rank_math_robots' => '_irnoti_seo_noindex' ),
		),
	);

	/**
	 * A stored value turned into ours, or '' when it cannot be carried over. Both plugins keep templates such as
	 * «%%title%% %%sep%% %%sitename%%»; the variables we know are filled, and a value with any other one is skipped.
	 */
	public static function convert( string $target, $value, array $vars = array() ): string {
		if ( '_irnoti_seo_noindex' === $target ) {
			return ( is_array( $value ) ? in_array( 'noindex', $value, true ) : '1' === (string) $value ) ? '1' : '';
		}
		if ( ! is_string( $value ) ) {
			return '';
		}
		$value = trim( $value );
		if ( '_irnoti_seo_canonical' === $target || '_irnoti_seo_image' === $target ) {
			return IRNoti_SEO_Head::web_url( $value );
		}
		$value = preg_replace_callback(
			'/%%?([a-z_]+)%%?/',
			static function ( $m ) use ( $vars ) {
				return array_key_exists( $m[1], $vars ) ? (string) $vars[ $m[1] ] : $m[0];
			},
			$value
		);
		if ( preg_match( '/%%?[a-z_]+(\([^)]*\))?%%?/', (string) $value ) ) {
			return '';
		}
		$value = trim( (string) preg_replace( '/\s+/u', ' ', (string) $value ) );
		// Only separators left means the template had nothing of its own.
		return '_irnoti_seo_kw' === $target ? trim( explode( ',', $value )[0] ) : trim( $value, ' |-–—·' );
	}

	private static function vars( string $title ): array {
		$sep = (string) IRNoti_Settings::get( 'seo_sep' );
		return array( 'title' => $title, 'term' => $title, 'sitename' => wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ), 'sitedesc' => wp_specialchars_decode( (string) get_bloginfo( 'description' ), ENT_QUOTES ), 'sep' => $sep, 'page' => '' );
	}

	/** How many posts carry data of a source. */
	public static function count( string $source ): int {
		global $wpdb;
		$keys = array_keys( self::SOURCES[ $source ]['fields'] ?? array() );
		if ( ! $keys ) {
			return 0;
		}
		$in = implode( ',', array_fill( 0, count( $keys ), '%s' ) );
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} WHERE meta_key IN ($in)", $keys ) ); // phpcs:ignore WordPress.DB
	}

	/** One batch, by post id. Returns the fields written, the last id seen and whether anything is left. */
	public static function run( string $source, int $after ): array {
		global $wpdb;
		$fields = self::SOURCES[ $source ]['fields'] ?? array();
		if ( ! $fields ) {
			return array( 'written' => 0, 'after' => $after, 'done' => true );
		}
		$keys = array_keys( $fields );
		$in   = implode( ',', array_fill( 0, count( $keys ), '%s' ) );
		$ids  = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key IN ($in) AND post_id > %d ORDER BY post_id LIMIT %d", array_merge( $keys, array( $after, self::BATCH ) ) ) ) ); // phpcs:ignore WordPress.DB
		$written = 0;
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			if ( ! $post || 'revision' === $post->post_type ) {
				continue;
			}
			$vars = self::vars( wp_specialchars_decode( $post->post_title, ENT_QUOTES ) );
			foreach ( $fields as $from => $to ) {
				$value = self::convert( $to, get_post_meta( $id, $from, true ), $vars );
				if ( '' !== $value && '' === (string) get_post_meta( $id, $to, true ) ) {
					update_post_meta( $id, $to, wp_slash( $value ) );
					++$written;
				}
			}
		}
		$done = count( $ids ) < self::BATCH;
		if ( $done ) {
			$written += self::terms( $source );
		}
		return array( 'written' => $written, 'after' => $ids ? end( $ids ) : $after, 'done' => $done );
	}

	/** Category and tag fields: Yoast keeps them in one option, Rank Math in term meta. */
	private static function terms( string $source ): int {
		$map     = array( 'title' => '_irnoti_seo_title', 'desc' => '_irnoti_seo_desc', 'noindex' => '_irnoti_seo_noindex' );
		$written = 0;
		$yoast   = 'yoast' === $source ? (array) get_option( 'wpseo_taxonomy_meta', array() ) : array();
		$terms   = get_terms( array( 'taxonomy' => array_values( get_taxonomies( array( 'public' => true ) ) ), 'hide_empty' => false ) );
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			if ( 'yoast' === $source ) {
				$d    = (array) ( $yoast[ $term->taxonomy ][ $term->term_id ] ?? array() );
				$from = array( 'title' => $d['wpseo_title'] ?? '', 'desc' => $d['wpseo_desc'] ?? '', 'noindex' => 'noindex' === ( $d['wpseo_noindex'] ?? '' ) ? '1' : '' );
			} else {
				$from = array( 'title' => get_term_meta( $term->term_id, 'rank_math_title', true ), 'desc' => get_term_meta( $term->term_id, 'rank_math_description', true ), 'noindex' => get_term_meta( $term->term_id, 'rank_math_robots', true ) );
			}
			$vars = self::vars( wp_specialchars_decode( $term->name, ENT_QUOTES ) );
			foreach ( $map as $k => $to ) {
				$value = self::convert( $to, $from[ $k ], $vars );
				if ( '' !== $value && '' === (string) get_term_meta( $term->term_id, $to, true ) ) {
					update_term_meta( $term->term_id, $to, wp_slash( $value ) );
					++$written;
				}
			}
		}
		return $written;
	}
}

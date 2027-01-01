<?php
defined( 'ABSPATH' ) || exit;

/** Breadcrumbs: `[irnoti_breadcrumbs]` (or irnoti_breadcrumbs() in a theme) and the matching BreadcrumbList schema. */
class IRNoti_Breadcrumbs {
	public static function init(): void {
		add_shortcode( 'irnoti_breadcrumbs', array( __CLASS__, 'render' ) );
	}

	/** @return array<int,array{name:string,url:string}> from the home page down to the current page; empty on the home page. */
	public static function trail(): array {
		if ( is_front_page() ) {
			return array();
		}
		$t = array( array( 'name' => (string) ( IRNoti_Settings::get( 'seo_crumb_home' ) ?: __( 'خانه', 'irnoti-service' ) ), 'url' => home_url( '/' ) ) );
		$add = static function ( string $name, string $url ) use ( &$t ) {
			$name = wp_specialchars_decode( wp_strip_all_tags( $name ), ENT_QUOTES );
			if ( '' !== $name ) {
				$t[] = array( 'name' => $name, 'url' => $url );
			}
		};
		$term_chain = static function ( WP_Term $term ) use ( $add ) {
			foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $id ) {
				$a = get_term( $id, $term->taxonomy );
				$a instanceof WP_Term && $add( $a->name, (string) get_term_link( $a ) );
			}
			$add( $term->name, (string) get_term_link( $term ) );
		};
		if ( is_singular() ) {
			$post = get_queried_object();
			if ( ! $post instanceof WP_Post ) {
				return array();
			}
			if ( $post->post_parent ) {
				foreach ( array_reverse( get_post_ancestors( $post ) ) as $id ) {
					$add( get_the_title( $id ), (string) get_permalink( $id ) );
				}
			} else {
				$tax = 'product' === $post->post_type ? 'product_cat' : ( 'post' === $post->post_type ? 'category' : '' );
				if ( 'product' === $post->post_type && function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'shop' ) > 0 ) {
					$add( get_the_title( wc_get_page_id( 'shop' ) ), (string) get_permalink( wc_get_page_id( 'shop' ) ) );
				}
				$terms = $tax ? get_the_terms( $post, $tax ) : false;
				if ( is_array( $terms ) && $terms ) {
					$term_chain( $terms[0] );
				}
			}
			$add( get_the_title( $post ), (string) get_permalink( $post ) );
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			$term instanceof WP_Term && $term_chain( $term );
		} elseif ( is_search() ) {
			$add( __( 'جستجو', 'irnoti-service' ), '' );
		} elseif ( is_404() ) {
			$add( __( 'صفحه پیدا نشد', 'irnoti-service' ), '' );
		} elseif ( is_home() ) {
			$add( get_the_title( (int) get_option( 'page_for_posts' ) ), (string) get_permalink( (int) get_option( 'page_for_posts' ) ) );
		} elseif ( is_archive() ) {
			$add( wp_strip_all_tags( get_the_archive_title() ), '' );
		}
		return count( $t ) > 1 ? $t : array();
	}

	/** The schema.org list of a trail, or null when there is nothing to list. */
	public static function schema( array $trail, string $page_url ): ?array {
		if ( count( $trail ) < 2 ) {
			return null;
		}
		$items = array();
		foreach ( array_values( $trail ) as $i => $c ) {
			$item = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c['name'] );
			if ( '' !== $c['url'] ) {
				$item['item'] = $c['url'];
			}
			$items[] = $item;
		}
		return array( '@type' => 'BreadcrumbList', '@id' => $page_url . '#breadcrumb', 'itemListElement' => $items );
	}

	public static function render(): string {
		$trail = self::trail();
		if ( ! $trail ) {
			return '';
		}
		$sep  = (string) IRNoti_Settings::get( 'seo_crumb_sep' );
		$last = count( $trail ) - 1;
		$out  = array();
		foreach ( $trail as $i => $c ) {
			$out[] = ( $i < $last && '' !== $c['url'] )
				? '<a href="' . esc_url( $c['url'] ) . '">' . esc_html( $c['name'] ) . '</a>'
				: '<span aria-current="page">' . esc_html( $c['name'] ) . '</span>';
		}
		return '<nav class="irnoti-breadcrumbs" aria-label="' . esc_attr__( 'مسیر راهنما', 'irnoti-service' ) . '">' . implode( ' <span class="sep" aria-hidden="true">' . esc_html( $sep ) . '</span> ', $out ) . '</nav>';
	}
}

if ( ! function_exists( 'irnoti_breadcrumbs' ) ) {
	/** Template tag for themes. */
	function irnoti_breadcrumbs(): void {
		echo IRNoti_Breadcrumbs::render(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in render().
	}
}

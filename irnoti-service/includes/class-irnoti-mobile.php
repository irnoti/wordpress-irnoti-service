<?php
defined( 'ABSPATH' ) || exit;

/** Which WordPress account owns a mobile number. */
class IRNoti_Mobile {
	const META = 'irnoti_mobile';

	public static function valid( string $mobile ): bool {
		return (bool) preg_match( '/^09\d{9}$/', $mobile );
	}

	public static function of( int $user_id ): string {
		return (string) get_user_meta( $user_id, self::META, true );
	}

	public static function privileged( WP_User $u ): bool {
		return user_can( $u, 'manage_options' ) || user_can( $u, 'edit_others_posts' ) || user_can( $u, 'manage_woocommerce' );
	}

	/** @return int[] */
	private static function ids_by_meta( string $key, array $values ): array {
		return array_map( 'intval', get_users( array( 'fields' => 'ID', 'number' => 2, 'meta_query' => array( array( 'key' => $key, 'value' => $values, 'compare' => 'IN' ) ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	/** Every way a stored number may be written by WooCommerce or other plugins. */
	public static function formats( string $mobile ): array {
		$n = substr( $mobile, 1 );
		return array( $mobile, $n, '98' . $n, '+98' . $n, '0098' . $n );
	}

	/**
	 * The one account for this number, or null (none, or more than one).
	 * Order: our own verified field, then the Digits field, then the WooCommerce billing phone.
	 * The last two were not verified by us, so they never open a privileged account.
	 */
	public static function find_user( string $mobile ): ?WP_User {
		if ( ! self::valid( $mobile ) ) {
			return null;
		}
		$sources = array( self::META => true );
		if ( IRNoti_Settings::get( 'auth_digits_match' ) ) {
			$sources['digits_phone'] = false;
		}
		if ( IRNoti_Settings::get( 'auth_billing_match' ) ) {
			$sources['billing_phone'] = false;
		}
		foreach ( $sources as $meta => $trusted ) {
			$ids = self::ids_by_meta( $meta, self::formats( $mobile ) );
			if ( ! $ids ) {
				continue;
			}
			$user = 1 === count( $ids ) ? get_userdata( $ids[0] ) : false;
			if ( ! $user || ( ! $trusted && ( self::privileged( $user ) || '' !== self::of( $user->ID ) ) ) ) {
				return null;
			}
			return $user;
		}
		return null;
	}

	/** True when the number is free or already belongs to this user. */
	public static function available( string $mobile, int $user_id = 0 ): bool {
		return ! array_diff( self::ids_by_meta( self::META, array( $mobile ) ), array( $user_id ) );
	}

	/** Stores a number the user has proven (or an administrator entered). Fills the billing phone when it is empty. */
	public static function assign( int $user_id, string $mobile ): bool {
		if ( ! self::valid( $mobile ) || ! self::available( $mobile, $user_id ) ) {
			return false;
		}
		update_user_meta( $user_id, self::META, $mobile );
		if ( '' === (string) get_user_meta( $user_id, 'billing_phone', true ) ) {
			update_user_meta( $user_id, 'billing_phone', $mobile );
		}
		return true;
	}
}

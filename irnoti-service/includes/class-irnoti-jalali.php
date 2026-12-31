<?php
defined( 'ABSPATH' ) || exit;

/** Gregorian → Jalali (Persian calendar) conversion for SMS variables. */
class IRNoti_Jalali {
	/** @return int[] [year, month, day] */
	public static function convert( int $gy, int $gm, int $gd ): array {
		$days_before = array( 0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334 );
		$gy2         = $gm > 2 ? $gy + 1 : $gy;
		$days        = 355666 + 365 * $gy + intdiv( $gy2 + 3, 4 ) - intdiv( $gy2 + 99, 100 ) + intdiv( $gy2 + 399, 400 ) + $gd + $days_before[ $gm - 1 ];
		$jy          = -1595 + 33 * intdiv( $days, 12053 );
		$days       %= 12053;
		$jy         += 4 * intdiv( $days, 1461 );
		$days       %= 1461;
		if ( $days > 365 ) {
			$jy  += intdiv( $days - 1, 365 );
			$days = ( $days - 1 ) % 365;
		}
		$jm = $days < 186 ? 1 + intdiv( $days, 31 ) : 7 + intdiv( $days - 186, 30 );
		$jd = 1 + ( $days < 186 ? $days % 31 : ( $days - 186 ) % 30 );
		return array( $jy, $jm, $jd );
	}

	/** A timestamp as Y/m/d in the site's time zone: Jalali on Persian sites, Gregorian elsewhere. */
	public static function date( int $timestamp ): string {
		list( $y, $m, $d ) = array_map( 'intval', explode( '-', ( new DateTime( '@' . $timestamp ) )->setTimezone( wp_timezone() )->format( 'Y-n-j' ) ) );
		if ( 0 === strpos( get_locale(), 'fa' ) ) {
			list( $y, $m, $d ) = self::convert( $y, $m, $d );
		}
		return sprintf( '%04d/%02d/%02d', $y, $m, $d );
	}
}

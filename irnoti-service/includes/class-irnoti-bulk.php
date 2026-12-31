<?php
defined( 'ABSPATH' ) || exit;

/** Bulk SMS queue: large sends go out in batches through WP-Cron instead of holding a page request. */
class IRNoti_Bulk {
	const JOBS  = 'irnoti_bulk_jobs';
	const CRON  = 'irnoti_bulk_run';
	const BATCH = 100;

	public static function init(): void {
		add_action( self::CRON, array( __CLASS__, 'run' ) );
	}

	/** Valid, unique mobiles from any mix of separators and formats. */
	public static function parse( string $raw ): array {
		$parts = preg_split( '/[\s,،;]+/u', $raw, -1, PREG_SPLIT_NO_EMPTY );
		return array_values( array_unique( array_filter( array_map( array( 'IRNoti_SMS', 'normalize' ), $parts ), array( 'IRNoti_Mobile', 'valid' ) ) ) );
	}

	public static function jobs(): array {
		return (array) get_option( self::JOBS, array() );
	}

	public static function enqueue( array $numbers, string $text, string $title ): bool {
		if ( ! $numbers || '' === trim( $text ) ) {
			return false;
		}
		$id   = substr( md5( uniqid( '', true ) ), 0, 10 );
		$jobs = self::jobs();
		array_unshift( $jobs, array( 'id' => $id, 'title' => $title, 'text' => $text, 'total' => count( $numbers ), 'done' => 0, 'failed' => 0, 'time' => time() ) );
		foreach ( array_splice( $jobs, 30 ) as $old ) {
			delete_option( 'irnoti_bulk_' . $old['id'] );
		}
		update_option( 'irnoti_bulk_' . $id, array_values( $numbers ), false );
		update_option( self::JOBS, $jobs, false );
		self::schedule();
		return true;
	}

	private static function schedule( int $delay = 0 ): void {
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_single_event( time() + $delay, self::CRON );
		}
	}

	/** One batch of the oldest unfinished job. */
	public static function run(): void {
		if ( get_transient( 'irnoti_bulk_lock' ) ) {
			self::schedule( 60 );
			return;
		}
		set_transient( 'irnoti_bulk_lock', 1, 5 * MINUTE_IN_SECONDS );
		$jobs = self::jobs();
		for ( $i = count( $jobs ) - 1; $i >= 0; $i-- ) {
			if ( $jobs[ $i ]['done'] >= $jobs[ $i ]['total'] ) {
				continue;
			}
			$job   = $jobs[ $i ];
			$batch = array_slice( (array) get_option( 'irnoti_bulk_' . $job['id'], array() ), $job['done'], self::BATCH );
			$res   = $batch ? IRNoti_SMS::send( $batch, $job['text'], 'wp-bulk-' . $job['id'] . '-' . $job['done'] ) : null;
			$jobs  = self::jobs(); // A job may have been added or cancelled while sending.
			foreach ( $jobs as &$j ) {
				if ( $j['id'] === $job['id'] ) {
					$j['done'] += $batch ? count( $batch ) : $j['total'];
					$j['failed'] += is_wp_error( $res ) ? count( $batch ) : 0;
					if ( $j['done'] >= $j['total'] ) {
						delete_option( 'irnoti_bulk_' . $j['id'] ); // Do not keep number lists longer than needed.
					}
				}
			}
			unset( $j );
			update_option( self::JOBS, $jobs, false );
			break;
		}
		delete_transient( 'irnoti_bulk_lock' );
		foreach ( self::jobs() as $j ) {
			if ( $j['done'] < $j['total'] ) {
				self::schedule( 5 );
				break;
			}
		}
	}

	public static function cancel( string $id ): void {
		$jobs = self::jobs();
		foreach ( $jobs as &$j ) {
			if ( $j['id'] === $id ) {
				$j['total'] = $j['done'];
				delete_option( 'irnoti_bulk_' . $id );
			}
		}
		unset( $j );
		update_option( self::JOBS, $jobs, false );
	}

	/**
	 * Recipients for an audience: `users` (every account with a mobile or billing phone, optionally one role),
	 * `buyers` (billing phones of paid orders, optionally containing one product) or `custom`.
	 */
	public static function audience( string $type, string $role = '', int $product_id = 0, string $custom = '' ): array {
		if ( 'custom' === $type ) {
			return self::parse( $custom );
		}
		$raw = array();
		if ( 'buyers' === $type && function_exists( 'wc_get_orders' ) ) {
			for ( $page = 1; $page <= 100; $page++ ) {
				$orders = wc_get_orders( array( 'limit' => 200, 'paged' => $page, 'status' => array( 'processing', 'completed' ), 'type' => 'shop_order' ) );
				if ( ! $orders ) {
					break;
				}
				foreach ( $orders as $o ) {
					foreach ( $product_id ? $o->get_items() : array() as $item ) {
						if ( (int) $item->get_product_id() === $product_id || (int) $item->get_variation_id() === $product_id ) {
							$raw[] = $o->get_billing_phone();
							break;
						}
					}
					if ( ! $product_id ) {
						$raw[] = $o->get_billing_phone();
					}
				}
			}
		} elseif ( 'users' === $type ) {
			foreach ( get_users( array( 'fields' => 'ID', 'role' => $role ) ) as $id ) {
				$raw[] = IRNoti_Mobile::of( (int) $id ) ?: (string) get_user_meta( (int) $id, 'billing_phone', true );
			}
		}
		return self::parse( implode( ',', array_map( static function ( $n ) {
			return preg_replace( '/[^\d۰-۹+]/u', '', (string) $n ); // "0912 123 4567" is one number.
		}, $raw ) ) );
	}
}

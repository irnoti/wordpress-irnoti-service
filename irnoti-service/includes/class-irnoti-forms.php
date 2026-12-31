<?php
defined( 'ABSPATH' ) || exit;

/** SMS rules for form builders: Contact Form 7, Elementor Pro, Gravity Forms and WPForms submissions. */
class IRNoti_Forms {
	public static function init(): void {
		add_action( 'wpcf7_mail_sent', array( __CLASS__, 'cf7' ) );
		add_action( 'elementor_pro/forms/new_record', array( __CLASS__, 'elementor' ) );
		add_action( 'gform_after_submission', array( __CLASS__, 'gravity' ), 10, 2 );
		add_action( 'wpforms_process_complete', array( __CLASS__, 'wpforms' ), 10, 3 );
	}

	public static function cf7( $form ): void {
		$data = class_exists( 'WPCF7_Submission' ) && WPCF7_Submission::get_instance() ? (array) WPCF7_Submission::get_instance()->get_posted_data() : array();
		self::fire( (string) $form->title(), $data );
	}

	public static function elementor( $record ): void {
		$data = array();
		foreach ( (array) $record->get( 'fields' ) as $id => $field ) {
			$data[ $field['title'] ?: $id ] = $field['value'];
		}
		self::fire( (string) $record->get_form_settings( 'form_name' ), $data );
	}

	public static function gravity( $entry, $form ): void {
		$data = array();
		foreach ( (array) $form['fields'] as $field ) {
			$label          = (string) $field->label;
			$data[ $label ] = $field->get_value_export( $entry );
		}
		self::fire( (string) $form['title'], $data );
	}

	public static function wpforms( $fields, $entry, $form_data ): void {
		$data = array();
		foreach ( (array) $fields as $field ) {
			$data[ $field['name'] ] = $field['value'];
		}
		self::fire( (string) ( $form_data['settings']['form_title'] ?? '' ), $data );
	}

	/** Turns submitted data into SMS variables; finds the mobile and name by their values and labels. */
	public static function variables( string $form_name, array $data ): array {
		$phone = $name = $email = '';
		$lines = array();
		foreach ( $data as $key => $value ) {
			$value = sanitize_text_field( is_array( $value ) ? implode( '، ', array_filter( $value, 'is_scalar' ) ) : (string) $value );
			if ( '' === $value || 0 === strpos( (string) $key, '_' ) || preg_match( '/pass|رمز|captcha/iu', (string) $key ) ) {
				continue;
			}
			$mobile = IRNoti_SMS::normalize( $value );
			if ( '' === $phone && preg_match( '/^[\d۰-۹+\s()-]+$/u', $value ) && IRNoti_Mobile::valid( $mobile ) ) {
				$phone = $mobile;
			}
			if ( '' === $email && is_email( $value ) ) {
				$email = $value;
			}
			if ( '' === $name && preg_match( '/name|نام/iu', (string) $key ) ) {
				$name = $value;
			}
			$lines[] = $key . ': ' . $value;
		}
		return array( 'site' => get_bloginfo( 'name' ), 'form_name' => $form_name, 'name' => $name, 'phone' => $phone, 'email' => $email, 'fields' => mb_substr( implode( ' | ', $lines ), 0, 300 ) );
	}

	private static function fire( string $form_name, array $data ): void {
		$vars = self::variables( $form_name, $data );
		// A public form must not become a way to send SMS to any number again and again.
		$to_sender = '' !== $vars['phone'] && IRNoti_OTP::throttle( 'form:' . $vars['phone'], 3, HOUR_IN_SECONDS ) && IRNoti_OTP::throttle( 'formip:' . IRNoti_OTP::ip(), 10, HOUR_IN_SECONDS );
		IRNoti_SMS_Rules::form_event( $vars, $to_sender ? $vars['phone'] : '' );
	}
}

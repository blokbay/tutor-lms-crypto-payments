<?php
/**
 * Gateway class for the payment framework of Tutor LMS (Tutor\PaymentGateways\GatewayBase).
 *
 * @package Blokbay_Tutor
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tells Tutor LMS which payment and config classes to use. The two classes extend the payment library bundled with Tutor LMS, so
 * their file is loaded by get_autoload_file() after the library.
 */
class Blokbay_Tutor_Gateway extends \Tutor\PaymentGateways\GatewayBase {

	/**
	 * Root directory name.
	 *
	 * @return string
	 */
	public function get_root_dir_name(): string {
		return 'Blokbay';
	}

	/**
	 * Payment class.
	 *
	 * @return string
	 */
	public function get_payment_class(): string {
		return 'Blokbay_Tutor_Payment';
	}

	/**
	 * Config class.
	 *
	 * @return string
	 */
	public function get_config_class(): string {
		return 'Blokbay_Tutor_Config';
	}

	/**
	 * Files loaded by GatewayBase before the payment object is built: the payment library of Tutor LMS, then the classes of this plugin.
	 *
	 * @return string[]
	 */
	public static function get_autoload_file() {
		return array(
			tutor()->path . 'ecommerce/PaymentGateways/Paypal/vendor/autoload.php',
			BLOKBAY_TUTOR_DIR . '/includes/class-blokbay-tutor-payment.php',
		);
	}
}

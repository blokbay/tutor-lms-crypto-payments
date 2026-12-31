<?php
/**
 * Registers the Blokbay payment method in the native e-commerce of Tutor LMS and answers the return from the payment page.
 *
 * Tutor LMS keeps the settings of each payment method (Tutor LMS > Settings > Monetization > Payment Methods) and sends the webhooks
 * of its gateways to https://your-site/wp-json/tutor/v1/ecommerce-webhook/blokbay. The return address of this plugin is
 * https://your-site/?blokbay-tutor-return=<order id>&k=<key>, where the key is an HMAC of the order id with a secret of the site.
 *
 * @package Blokbay_Tutor
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plugin bootstrap and helpers shared by the gateway classes.
 */
class Blokbay_Tutor_Plugin {
	const ID        = 'blokbay';
	const Q_RETURN  = 'blokbay-tutor-return';
	const META_PAY  = 'blokbay_payment_id';
	const META_TRY  = 'blokbay_attempts';
	const FEE_RATIO = 0.01;
	const PAGE      = 'blokbay-tutor';

	/**
	 * Hooks, only when the e-commerce of Tutor LMS (3.0 or later) is available.
	 */
	public static function boot() {
		if ( ! class_exists( '\Tutor\PaymentGateways\GatewayBase' ) || ! function_exists( 'tutor' ) ) {
			add_action( 'admin_notices', array( __CLASS__, 'missing_notice' ) );
			return;
		}
		require_once BLOKBAY_TUTOR_DIR . '/includes/class-blokbay-tutor-gateway.php';
		add_filter( 'tutor_payment_gateways', array( __CLASS__, 'admin_gateway' ) );
		add_filter( 'tutor_payment_gateways_with_class', array( __CLASS__, 'gateway_class' ) );
		add_filter( 'tutor_gateways_with_class', array( __CLASS__, 'gateway_class' ) );
		add_filter( 'tutor_payment_method_labels', array( __CLASS__, 'label' ) );
		add_action( 'init', array( __CLASS__, 'listen' ), 30 );
		add_filter( 'allowed_redirect_hosts', array( __CLASS__, 'allowed_hosts' ) );
		add_action( 'init', array( __CLASS__, 'connect_init' ), 2 );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
	}

	/**
	 * Cart and checkout pages of Tutor LMS: the optional chat button never goes over them.
	 *
	 * @param bool $is_checkout Whether the page is already known to be a checkout.
	 * @return bool
	 */
	public static function is_checkout( $is_checkout ) {
		foreach ( array( '\Tutor\Ecommerce\CartController', '\Tutor\Ecommerce\CheckoutController' ) as $controller ) {
			$page = ! $is_checkout && is_callable( array( $controller, 'get_page_id' ) ) ? (int) $controller::get_page_id() : 0;
			if ( $page && is_page( $page ) ) {
				return true;
			}
		}
		return $is_checkout;
	}

	/**
	 * One-click connection to Blokbay and status panel (page Settings > Crypto (Blokbay) for Tutor LMS).
	 */
	public static function connect_init() {
		Blokbay_Tutor_Connect::init(
			array(
				'capability'   => 'manage_options',
				'settings_url' => admin_url( 'options-general.php?page=' . self::PAGE ),
				'webhook_url'  => self::webhook_url(),
				'logo'         => plugins_url( 'assets/images/blokbay-badge-96.png', BLOKBAY_TUTOR_FILE ),
				'get'          => array( __CLASS__, 'connection_settings' ),
				'save'         => array( __CLASS__, 'save_connection' ),
			)
		);
	}

	/**
	 * Address where Tutor LMS receives the webhooks of this payment method.
	 *
	 * @return string
	 */
	public static function webhook_url() {
		return home_url( '/wp-json/tutor/v1/ecommerce-webhook/' . self::ID );
	}

	/**
	 * Keys and API address for the one-click connection (Blokbay_Tutor_Connect).
	 *
	 * @return array
	 */
	public static function connection_settings() {
		return array(
			'secret_key'     => self::setting( 'secret_key' ),
			'public_key'     => self::setting( 'public_key' ),
			'webhook_secret' => self::setting( 'webhook_secret' ),
			'base_url'       => self::base_url(),
		);
	}

	/**
	 * Saves the keys received from the one-click connection in the payment settings of Tutor LMS (where the keys of every payment
	 * method live) and turns the method on. The other payment methods are not touched.
	 *
	 * @param array $keys secret_key, public_key, webhook_secret.
	 */
	public static function save_connection( array $keys ) {
		$settings = \Tutor\Ecommerce\Settings::get_payment_settings();
		$settings = is_array( $settings ) ? $settings : array();
		$methods  = isset( $settings['payment_methods'] ) && is_array( $settings['payment_methods'] ) ? array_values( $settings['payment_methods'] ) : array();
		$index    = null;
		foreach ( $methods as $i => $method ) {
			if ( isset( $method['name'] ) && self::ID === $method['name'] ) {
				$index = $i;
			}
		}
		if ( null === $index ) {
			$own       = self::admin_gateway( array() );
			$methods[] = $own[0];
			$index     = count( $methods ) - 1;
		}
		$fields = array();
		foreach ( array( 'secret_key', 'public_key', 'webhook_secret', 'webhook_url' ) as $name ) {
			$fields[] = array(
				'name'  => $name,
				'value' => isset( $keys[ $name ] ) ? Blokbay_Tutor_API::clean_key( $keys[ $name ] ) : ( 'webhook_url' === $name ? '' : self::setting( $name ) ),
			);
		}
		$methods[ $index ]['fields']    = $fields;
		$methods[ $index ]['is_active'] = true;
		$settings['payment_methods']    = $methods;
		tutor_utils()->update_option( \Tutor\Ecommerce\OptionKeys::PAYMENT_SETTINGS, wp_json_encode( $settings ) );
	}

	/**
	 * Adds the connection page under Settings.
	 */
	public static function menu() {
		add_options_page(
			__( 'Crypto (Blokbay) for Tutor LMS', 'blokbay-crypto-payment-gateway-for-tutor-lms' ),
			__( 'Crypto (Blokbay) for Tutor LMS', 'blokbay-crypto-payment-gateway-for-tutor-lms' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Connection page: status panel and one-click connection. The keys themselves stay in Tutor LMS > Settings > Monetization >
	 * Payment Methods, where they can still be pasted by hand.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<div class="wrap"><h1>' . esc_html__( 'Crypto (Blokbay) for Tutor LMS', 'blokbay-crypto-payment-gateway-for-tutor-lms' ) . '</h1>';
		$top = Blokbay_Tutor_Connect::settings_top( self::api() );
		echo $top; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML built and escaped piece by piece in Blokbay_Tutor_Connect (it contains form fields, which wp_kses_post would remove).
		echo '<p><strong>' . esc_html( Blokbay_Tutor_Connect::advanced_title() ) . '</strong><br>' . esc_html( Blokbay_Tutor_Connect::advanced_note() ) . '</p>';
		echo '<p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=tutor_settings&tab_page=ecommerce_payment' ) ) . '">' . esc_html__( 'Open the payment methods of Tutor LMS', 'blokbay-crypto-payment-gateway-for-tutor-lms' ) . '</a></p>';
		blokbay_tutor_chat_row();
		echo '</div>';
	}

	/**
	 * Notice shown when Tutor LMS 3.0 or later is not active.
	 */
	public static function missing_notice() {
		if ( current_user_can( 'activate_plugins' ) ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'Blokbay Crypto Payment Gateway for Tutor LMS needs Tutor LMS 3.0 or later with its native e-commerce (Monetization: Tutor LMS).', 'blokbay-crypto-payment-gateway-for-tutor-lms' ) . '</p></div>';
		}
	}

	/**
	 * The payment method in the list of Tutor LMS (Settings > Monetization > Payment Methods).
	 *
	 * @param array $gateways Gateways.
	 * @return array
	 */
	public static function admin_gateway( $gateways ) {
		$gateways[] = array(
			'name'                 => self::ID,
			'label'                => __( 'Crypto (Blokbay)', 'blokbay-crypto-payment-gateway-for-tutor-lms' ),
			'is_installed'         => true,
			'is_plugin_active'     => true,
			'is_active'            => false,
			'icon'                 => plugins_url( 'assets/images/blokbay-badge-96.png', BLOKBAY_TUTOR_FILE ),
			'support_subscription' => false,
			'fields'               => array(
				array(
					'name'  => 'secret_key',
					'type'  => 'secret_key',
					'label' => __( 'Secret key (sk_live_...)', 'blokbay-crypto-payment-gateway-for-tutor-lms' ),
					'value' => '',
				),
				array(
					'name'  => 'public_key',
					'type'  => 'text',
					'label' => __( 'Public key (pk_live_...)', 'blokbay-crypto-payment-gateway-for-tutor-lms' ),
					'value' => '',
				),
				array(
					'name'  => 'webhook_secret',
					'type'  => 'secret_key',
					'label' => __( 'Webhook signing secret (whsec_...)', 'blokbay-crypto-payment-gateway-for-tutor-lms' ),
					'value' => '',
				),
				array(
					'name'  => 'webhook_url',
					'type'  => 'webhook_url',
					'label' => __( 'Webhook URL (paste it in the Blokbay dashboard)', 'blokbay-crypto-payment-gateway-for-tutor-lms' ),
					'value' => '',
				),
			),
		);
		return $gateways;
	}

	/**
	 * Gateway and config classes for Tutor LMS.
	 *
	 * @param array $gateways Gateways with classes.
	 * @return array
	 */
	public static function gateway_class( $gateways ) {
		$gateways[ self::ID ] = array(
			'gateway_class' => 'Blokbay_Tutor_Gateway',
			'config_class'  => 'Blokbay_Tutor_Config',
		);
		return $gateways;
	}

	/**
	 * Label of the payment method in orders.
	 *
	 * @param array $labels Labels.
	 * @return array
	 */
	public static function label( $labels ) {
		$labels[ self::ID ] = __( 'Crypto (Blokbay)', 'blokbay-crypto-payment-gateway-for-tutor-lms' );
		return $labels;
	}

	/**
	 * Saved field of the payment method.
	 *
	 * @param string $name Field name.
	 * @return string
	 */
	public static function setting( $name ) {
		$settings = \Tutor\Ecommerce\Settings::get_payment_gateway_settings( self::ID );
		if ( empty( $settings['fields'] ) || ! is_array( $settings['fields'] ) ) {
			return '';
		}
		foreach ( $settings['fields'] as $field ) {
			if ( isset( $field['name'], $field['value'] ) && $name === $field['name'] && is_scalar( $field['value'] ) ) {
				return Blokbay_Tutor_API::clean_key( $field['value'] );
			}
		}
		return '';
	}

	/**
	 * API address: https://blokbay.com, or a local test server set with the blokbay_tutor_api_base filter.
	 *
	 * @return string
	 */
	public static function base_url() {
		return Blokbay_Tutor_API::clean_base_url( apply_filters( 'blokbay_tutor_api_base', Blokbay_Tutor_API::DEFAULT_BASE ) );
	}

	/**
	 * API client with the saved secret key.
	 *
	 * @return Blokbay_Tutor_API
	 */
	public static function api() {
		return new Blokbay_Tutor_API( self::setting( 'secret_key' ), self::base_url() );
	}

	/**
	 * Lets wp_safe_redirect() open the Blokbay payment page.
	 *
	 * @param string[] $hosts Allowed hosts.
	 * @return string[]
	 */
	public static function allowed_hosts( $hosts ) {
		$host = wp_parse_url( self::base_url(), PHP_URL_HOST );
		if ( $host ) {
			$hosts[] = $host;
		}
		return $hosts;
	}

	/**
	 * Currency of the shop.
	 *
	 * @return string
	 */
	public static function currency() {
		return strtoupper( (string) tutor_utils()->get_option( \Tutor\Ecommerce\OptionKeys::CURRENCY_CODE, 'USD' ) );
	}

	/**
	 * Key of the return link of an order.
	 *
	 * @param int $order_id Order id.
	 * @return string
	 */
	public static function key( $order_id ) {
		return substr( hash_hmac( 'sha256', 'blokbay-tutor|' . (int) $order_id, wp_salt( 'auth' ) ), 0, 32 );
	}

	/**
	 * Return link of an order.
	 *
	 * @param int $order_id Order id.
	 * @return string
	 */
	public static function return_link( $order_id ) {
		return add_query_arg(
			array(
				self::Q_RETURN => (int) $order_id,
				'k'            => self::key( $order_id ),
			),
			home_url( '/' )
		);
	}

	/**
	 * Tutor LMS order.
	 *
	 * @param int $order_id Order id.
	 * @return object|null
	 */
	public static function order( $order_id ) {
		$order = ( new \Tutor\Models\OrderModel() )->get_order_by_id( (int) $order_id );
		return $order ? $order : null;
	}

	/**
	 * Fields of the Blokbay payment for a Tutor LMS order (amount with tax, as stored in the order).
	 *
	 * @param object $order Order.
	 * @return array
	 */
	public static function fields( $order ) {
		$currency = self::currency();
		return array(
			'amount'    => Blokbay_Tutor_API::amount( $order->total_price, $currency ),
			'currency'  => $currency,
			'reference' => 'tutor-' . (int) $order->id,
		);
	}

	/**
	 * Order data for the "tutor_order_payment_updated" action of Tutor LMS, from a paid Blokbay payment.
	 *
	 * @param object $order Order.
	 * @param array  $p     Paid payment (clean_payment()).
	 * @return object
	 */
	public static function paid_result( $order, array $p ) {
		$currency = self::currency();
		$total    = (float) Blokbay_Tutor_API::amount( $order->total_price, $currency );
		$fees     = (float) Blokbay_Tutor_API::amount( $total * self::FEE_RATIO, $currency );
		$payload  = array(
			'payment' => $p['id'],
			'coin'    => isset( $p['coin'] ) ? $p['coin'] : '',
			'network' => isset( $p['network'] ) ? $p['network'] : '',
			'tx'      => isset( $p['tx'] ) ? $p['tx'] : '',
		);
		return (object) array(
			'id'              => (int) $order->id,
			'payment_status'  => \Tutor\Models\OrderModel::PAYMENT_PAID,
			'transaction_id'  => ! empty( $p['tx'] ) ? $p['tx'] : $p['id'],
			'payment_method'  => self::ID,
			'payment_payload' => addslashes( wp_json_encode( $payload ) ),
			'fees'            => $fees,
			'earnings'        => $total - $fees,
		);
	}

	/**
	 * True when the order is already paid and completed.
	 *
	 * @param object $order Order.
	 * @return bool
	 */
	public static function is_paid( $order ) {
		return \Tutor\Models\OrderModel::PAYMENT_PAID === $order->payment_status && \Tutor\Models\OrderModel::ORDER_COMPLETED === $order->order_status;
	}

	/**
	 * Return from the payment page: checks the payment with the Blokbay API (the webhook may still be on its way), then shows the
	 * order result page of Tutor LMS.
	 */
	public static function listen() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- the return link is authenticated by the HMAC key of its order.
		if ( ! isset( $_GET[ self::Q_RETURN ] ) ) {
			return;
		}
		nocache_headers();
		$order_id = absint( wp_unslash( $_GET[ self::Q_RETURN ] ) );
		$key      = isset( $_GET['k'] ) ? sanitize_text_field( wp_unslash( $_GET['k'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		if ( ! $order_id || ! hash_equals( self::key( $order_id ), $key ) ) {
			wp_die( esc_html__( 'This link is not valid.', 'blokbay-crypto-payment-gateway-for-tutor-lms' ), '', array( 'response' => 403 ) );
		}
		$order = self::order( $order_id );
		if ( ! $order || self::ID !== $order->payment_method ) {
			wp_die( esc_html__( 'This link is not valid.', 'blokbay-crypto-payment-gateway-for-tutor-lms' ), '', array( 'response' => 404 ) );
		}
		if ( ! self::is_paid( $order ) ) {
			self::check( $order );
		}
		tutor_redirect_after_payment( \Tutor\Models\OrderModel::ORDER_PLACEMENT_SUCCESS, $order_id );
	}

	/**
	 * Asks Blokbay for the status of the last payment of an order and completes the order when it is paid.
	 *
	 * @param object $order Order.
	 * @return string paid, pending, expired or unknown.
	 */
	public static function check( $order ) {
		$id = (string) \Tutor\Models\OrderMetaModel::get_meta_value( (int) $order->id, self::META_PAY, true );
		if ( ! Blokbay_Tutor_API::valid_payment_id( $id ) ) {
			return 'unknown';
		}
		$p = Blokbay_Tutor_API::clean_payment( self::api()->get_payment( $id ) );
		if ( empty( $p['status'] ) ) {
			return 'unknown';
		}
		if ( 'paid' === $p['status'] && Blokbay_Tutor_API::matches( $p, self::fields( $order ) ) ) {
			do_action( 'tutor_order_payment_updated', self::paid_result( $order, $p ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core hook of Tutor LMS: completes the order and enrolls the student, as after a webhook.
			return 'paid';
		}
		return in_array( $p['status'], array( 'pending', 'expired' ), true ) ? $p['status'] : 'unknown';
	}
}

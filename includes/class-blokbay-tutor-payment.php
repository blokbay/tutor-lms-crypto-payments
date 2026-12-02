<?php
/**
 * Config and payment classes for the payment library bundled with Tutor LMS (Ollyo PaymentHub). Loaded by
 * Blokbay_Tutor_Gateway::get_autoload_file() after that library.
 *
 * @package Blokbay_Tutor
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid -- method names are defined by the payment library of Tutor LMS.

/**
 * Settings of the payment method, read from the payment settings of Tutor LMS.
 */
class Blokbay_Tutor_Config extends \Ollyo\PaymentHub\Core\Payment\BaseConfig implements \Ollyo\PaymentHub\Contracts\Payment\ConfigContract {

	use \Tutor\PaymentGateways\Configs\PaymentUrlsTrait;

	/**
	 * Payment method id.
	 *
	 * @var string
	 */
	protected $name = 'blokbay';

	/**
	 * Name of the payment method.
	 *
	 * @return string
	 */
	public function getName(): string {
		return $this->name;
	}

	/**
	 * Secret key.
	 *
	 * @return string
	 */
	public function getSecretKey(): string {
		return Blokbay_Tutor_Plugin::setting( 'secret_key' );
	}

	/**
	 * Public key.
	 *
	 * @return string
	 */
	public function getPublicKey(): string {
		return Blokbay_Tutor_Plugin::setting( 'public_key' );
	}

	/**
	 * Webhook signing secret.
	 *
	 * @return string
	 */
	public function getWebhookSecretKey(): string {
		return Blokbay_Tutor_Plugin::setting( 'webhook_secret' );
	}

	/**
	 * True when the keys needed to take payments are saved.
	 *
	 * @return bool
	 */
	public function is_configured() {
		return '' !== $this->getSecretKey() && '' !== $this->getWebhookSecretKey();
	}
}

/**
 * Creates the Blokbay payment for a Tutor LMS order and reads the signed webhooks.
 */
class Blokbay_Tutor_Payment extends \Ollyo\PaymentHub\Core\Payment\BasePayment {

	/**
	 * Nothing to set up: the API client is built on each call.
	 */
	public function setup(): void {
	}

	/**
	 * True when the payment method is configured.
	 *
	 * @return bool
	 */
	public function check(): bool {
		return $this->getConfigInstance()->is_configured();
	}

	/**
	 * Creates the Blokbay payment for the order in $this->data and sends the student to the payment page.
	 *
	 * @throws \Exception When the payment cannot be created (Tutor LMS shows the message on the order failed page).
	 */
	public function createPayment() {
		$data  = $this->getData();
		$order = Blokbay_Tutor_Plugin::order( isset( $data->order_id ) ? (int) $data->order_id : 0 );
		if ( ! $order ) {
			throw new \Exception( esc_html__( 'Order not found.', 'blokbay-crypto-payment-gateway-for-tutor-lms' ) );
		}
		$currency = Blokbay_Tutor_Plugin::currency();
		if ( ! Blokbay_Tutor_API::supported( $currency ) ) {
			throw new \Exception( esc_html__( 'This currency cannot be paid in crypto. Please contact the site owner.', 'blokbay-crypto-payment-gateway-for-tutor-lms' ) );
		}
		$fields = Blokbay_Tutor_Plugin::fields( $order );
		$names  = array();
		if ( ! empty( $data->items ) ) {
			foreach ( (array) $data->items as $item ) {
				$item = (array) $item;
				if ( isset( $item['item_id'] ) && 'tax' !== $item['item_id'] && ! empty( $item['item_name'] ) ) {
					$names[] = wp_strip_all_tags( (string) $item['item_name'] );
				}
			}
		}
		/* translators: %d: order number. */
		$fields['description'] = substr( $names ? implode( ', ', $names ) : sprintf( __( 'Order %d', 'blokbay-crypto-payment-gateway-for-tutor-lms' ), (int) $order->id ), 0, 200 );
		$fields['url_success'] = Blokbay_Tutor_Plugin::return_link( (int) $order->id );
		$fields['url_cancel']  = $this->getConfigInstance()->getCancelUrl();
		$user                  = get_userdata( (int) $order->user_id );
		if ( $user && is_email( $user->user_email ) ) {
			$fields['customer_email'] = $user->user_email;
		}
		$try = (int) \Tutor\Models\OrderMetaModel::get_meta_value( (int) $order->id, Blokbay_Tutor_Plugin::META_TRY, true ) + 1;
		\Tutor\Models\OrderMetaModel::update_meta( (int) $order->id, Blokbay_Tutor_Plugin::META_TRY, $try );
		$res = Blokbay_Tutor_API::clean_payment( Blokbay_Tutor_Plugin::api()->create_payment( $fields, 'tutor-' . (int) $order->id . '-' . $fields['amount'] . '-' . $try ) );
		$url = isset( $res['url'] ) ? Blokbay_Tutor_API::payment_page_url( $res['url'], Blokbay_Tutor_Plugin::base_url() ) : '';
		if ( empty( $res['id'] ) || '' === $url ) {
			throw new \Exception( esc_html__( 'The crypto payment could not be created. Please try again in a moment.', 'blokbay-crypto-payment-gateway-for-tutor-lms' ) );
		}
		\Tutor\Models\OrderMetaModel::update_meta( (int) $order->id, Blokbay_Tutor_Plugin::META_PAY, $res['id'] );
		wp_safe_redirect( $url, 303 );
		exit;
	}

	/**
	 * Reads a Blokbay webhook (POST to /wp-json/tutor/v1/ecommerce-webhook/blokbay). A request that fails the signature check is
	 * answered with 400 and stops; a paid payment returns the order data that Tutor LMS uses to complete the order and enroll the
	 * student; any other event returns an empty object (nothing to update).
	 *
	 * @param object $payload Request data collected by Tutor LMS (get, post, server, stream).
	 * @return object
	 */
	public function verifyAndCreateOrderData( object $payload ): object {
		$raw    = isset( $payload->stream ) && is_string( $payload->stream ) && strlen( $payload->stream ) <= Blokbay_Tutor_API::MAX_BODY ? $payload->stream : '';
		$header = Blokbay_Tutor_API::signature_header();
		if ( ! Blokbay_Tutor_API::verify_signature( $raw, $header, $this->getConfigInstance()->getWebhookSecretKey() ) ) {
			wp_send_json( array( 'error' => 'bad signature' ), 400 );
		}
		$ev = Blokbay_Tutor_API::decode_event( $raw );
		if ( null === $ev ) {
			wp_send_json( array( 'error' => 'bad payload' ), 400 );
		}
		$pk = $this->getConfigInstance()->getPublicKey();
		if ( '' !== $pk && ! hash_equals( $pk, $ev['account'] ) ) {
			wp_send_json( array( 'error' => 'other account' ), 400 );
		}
		Blokbay_Tutor_Connect::webhook_seen();
		$p = $ev['payment'];
		if ( 'payment.paid' !== $ev['type'] || empty( $p['id'] ) || empty( $p['reference'] ) || ! preg_match( '/^tutor-(\d{1,18})$/', $p['reference'], $m ) ) {
			return new \stdClass(); // Ping, expired payment, or a payment of another plugin on the same Blokbay account.
		}
		$order = Blokbay_Tutor_Plugin::order( (int) $m[1] );
		if ( ! $order || Blokbay_Tutor_Plugin::ID !== $order->payment_method ) {
			return new \stdClass();
		}
		if ( ! Blokbay_Tutor_API::matches( $p, Blokbay_Tutor_Plugin::fields( $order ) ) ) {
			wp_send_json( array( 'error' => 'amount mismatch' ), 400 );
		}
		return Blokbay_Tutor_Plugin::paid_result( $order, $p );
	}
}

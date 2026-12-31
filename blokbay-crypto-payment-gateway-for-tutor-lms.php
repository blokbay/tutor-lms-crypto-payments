<?php
/**
 * Plugin Name:       Blokbay Crypto Payment Gateway for Tutor LMS – Decentralized USDT & USDC
 * Plugin URI:        https://blokbay.com/crypto-payment-gateway
 * Description:       Decentralized Crypto Payment Gateway. Sell online courses in crypto with the native checkout of Tutor LMS: USDT, USDC, ETH, BTC and SOL paid straight to your wallet. Students are enrolled when the payment is confirmed. 1% per payment.
 * Version:           1.2.0
 * Requires at least: 6.7
 * Requires PHP:      7.4
 * Requires Plugins:  tutor
 * Author:            Blokbay
 * Author URI:        https://blokbay.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       blokbay-crypto-payment-gateway-for-tutor-lms
 * Domain Path:       /languages
 *
 * @package Blokbay_Tutor
 */

defined( 'ABSPATH' ) || exit;

define( 'BLOKBAY_TUTOR_VERSION', '1.2.0' );
define( 'BLOKBAY_TUTOR_FILE', __FILE__ );
define( 'BLOKBAY_TUTOR_DIR', __DIR__ );

require_once __DIR__ . '/includes/class-blokbay-tutor-api.php';
require_once __DIR__ . '/includes/class-blokbay-tutor-connect.php';
require_once __DIR__ . '/includes/class-blokbay-tutor-plugin.php';

add_action( 'plugins_loaded', array( 'Blokbay_Tutor_Plugin', 'boot' ), 20 );

/**
 * Optional chat button (Settings > Blokbay Chat), off by default. Never on the cart and checkout pages of Tutor LMS.
 */
function blokbay_tutor_chat_init() {
	if ( ! class_exists( '\Tutor\PaymentGateways\GatewayBase' ) || ! function_exists( 'tutor' ) ) {
		return;
	}
	require_once __DIR__ . '/includes/class-blokbay-tutor-chat.php';
	Blokbay_Tutor_Chat::init( __FILE__, BLOKBAY_TUTOR_VERSION );
	add_filter( 'blokbay_chat_is_checkout', array( 'Blokbay_Tutor_Plugin', 'is_checkout' ) );
}
add_action( 'plugins_loaded', 'blokbay_tutor_chat_init', 20 );

/**
 * One line under the settings of the plugin, with the link to the settings of the optional chat button.
 */
function blokbay_tutor_chat_row() {
	if ( ! current_user_can( Blokbay_Tutor_Chat::CAPABILITY ) ) {
		return;
	}
	echo '<p id="blokbay-chat-row"><strong>' . esc_html__( 'Chat button', 'blokbay-crypto-payment-gateway-for-tutor-lms' ) . ':</strong> ' . esc_html__( 'Give your customers a private way to write to you. It is optional and off until you turn it on.', 'blokbay-crypto-payment-gateway-for-tutor-lms' ) . ' <a href="' . esc_url( Blokbay_Tutor_Chat::settings_url() ) . '">' . esc_html__( 'Set up the chat button', 'blokbay-crypto-payment-gateway-for-tutor-lms' ) . '</a></p>';
}

/**
 * Adds a "Settings" link on the Plugins screen (Tutor LMS > Settings > Monetization > Payment Methods).
 *
 * @param array $links Action links.
 * @return array
 */
function blokbay_tutor_action_links( $links ) {
	$url = admin_url( 'admin.php?page=tutor_settings&tab_page=ecommerce_payment' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'blokbay-crypto-payment-gateway-for-tutor-lms' ) . '</a>' );
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=' . Blokbay_Tutor_Plugin::PAGE ) ) . '">' . esc_html__( 'Connect with Blokbay', 'blokbay-crypto-payment-gateway-for-tutor-lms' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'blokbay_tutor_action_links' );

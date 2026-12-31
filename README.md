<p align="center"><img src=".github/blokbay-logo.png" alt="Blokbay" height="48"></p>

# Blokbay Crypto Payment Gateway for Tutor LMS – Decentralized USDT & USDC

> **Decentralized crypto payment gateway** by [Blokbay](https://blokbay.com/crypto-payment-gateway): non-custodial, each payment is settled on the blockchain and goes straight to your own wallet, never to a Blokbay wallet. The 1% fee is withheld in the same transaction.

**Full guide, FAQ and setup in 16 languages: [Crypto payment gateway for Tutor LMS](https://blokbay.com/crypto-payment-gateway/tutor-lms)**

Crypto payment gateway for Tutor LMS: a WordPress plugin that adds "Crypto (Blokbay)" to the native checkout of Tutor LMS, so course creators, academies and coaches can sell online courses paid in USDT, USDC, ETH, Bitcoin or SOL, straight to their own wallet. Students are enrolled as soon as the payment is confirmed. 1% per payment, no monthly fee. License GPL-2.0-or-later.

## How it works
1. The student adds a course to the cart and chooses **Crypto (Blokbay)** at checkout.
2. Tutor LMS creates the order and the student is sent to the Blokbay payment page, where they choose the coin and the network.
3. When the payment is confirmed, Blokbay sends a signed webhook: Tutor LMS marks the order paid and completed, saves the transaction and enrolls the student.
4. The student comes back to the order confirmation page. If the webhook is still on its way, the return checks the payment status with the Blokbay API first.

## What you get
- A **Crypto (Blokbay)** payment method in Tutor LMS > Settings > Monetization > Payment Methods.
- Courses and bundles bought through the native cart, with coupons and taxes calculated by Tutor LMS.
- The 1% fee recorded on each order, so the Tutor LMS earnings reports show what you received.
- Signed webhooks on the Tutor LMS webhook address, idempotent payment creation, signed return links.
- Works with the free version of Tutor LMS; translations in 16 languages.

## Install
1. Tutor LMS > Settings > Monetization: choose **Tutor LMS** as the e-commerce engine and set the currency.
2. Download `blokbay-crypto-payment-gateway-for-tutor-lms.zip` from [Releases](../../releases/latest) and upload it in Plugins > Add New Plugin > Upload Plugin.
3. Blokbay dashboard > **Payments on your site** (https://blokbay.com/dashboard/gateway): add your wallet addresses, create the **secret key**, copy the **public key** and the **webhook signing secret**.
4. Tutor LMS > Settings > Monetization > Payment Methods > **Crypto (Blokbay)**: paste the three keys, turn it on and press *Save Changes*.
5. Copy the webhook URL shown there (`https://your-site/wp-json/tutor/v1/ecommerce-webhook/blokbay`) into the Blokbay dashboard and press *Send a test event*.
6. Test it: in the Blokbay dashboard, under Payments on your site, turn on Test mode, buy a course and press "Simulate payment" on the payment page: no money moves. While test mode is on, real orders can also be marked as paid and students enrolled without any payment, so turn it off before real sales.

## Test mode

In the Blokbay dashboard ([Payments on your site](https://blokbay.com/dashboard/gateway)) turn on Test mode. It is off by default and turns off on its own after 24 hours. While it is on, the payments your site creates are test payments: the payment page says TEST, shows no address or QR code and has a "Simulate payment" button, which sends your site the usual payment.paid webhook with "test": true. No money moves and no fee is charged.

Warning: while test mode is on, real orders on your site can also be marked as paid and students enrolled without any payment. Turn it off before you go back to real sales.

A real payment of 1 USD with USDC on Polygon or Base also stays available, for a few cents of network fee.

## Facts
| | |
|---|---|
| What it is | WordPress plugin that adds a crypto payment gateway to the native e-commerce of Tutor LMS |
| Coins | USDT, USDC, ETH, BTC, SOL |
| Networks | Ethereum, BNB Smart Chain, Arbitrum, Polygon, Base, Solana, Bitcoin (BTC from the equivalent of 100 USD) |
| Shop currencies | USD, EUR, GBP, CHF, JPY, CAD, AUD, SGD, HKD, AED |
| Fee | 1% per payment, no monthly fee, no setup fee |
| Custody | Non-custodial: each payment goes from the student to your own wallet |
| Documents | None required to start |
| Sells | One-time course and bundle purchases |
| Requirements | WordPress 6.7+, Tutor LMS 3.0+ with its native e-commerce (tested with 4.2.4), PHP 7.4+ |
| License | GPL-2.0-or-later |
| Version | 1.2.0 |

## Optional chat button (since 1.2.0)
Off by default. In **Settings > Blokbay Chat** write your @nickname and turn the button on: your site shows a plain link that opens an end-to-end encrypted chat with you on [Blokbay Chat](https://chat.blokbay.com/). You and your students sign in with a crypto wallet such as MetaMask: no password, no email, no phone number. No script and no request from your site; never on the cart and checkout pages.

## Limits
- **Subscription plans of Tutor LMS Pro are not supported**: a crypto wallet cannot be charged automatically. One-time course purchases work in the free and the Pro version.
- If you sell courses through WooCommerce instead of the native e-commerce, use the [Blokbay Crypto Payment Gateway for WooCommerce](https://wordpress.org/plugins/blokbay-crypto-gateway/).
- There is no refund button: refunds are sent by you from your wallet.

## FAQ
**How do I sell Tutor LMS courses for crypto?**
Use the native e-commerce of Tutor LMS, install this plugin and turn on Crypto (Blokbay) in Tutor LMS > Settings > Monetization > Payment Methods. Students pay in USDT, USDC, ETH, BTC or SOL and are enrolled automatically.

**Does it work with the free version of Tutor LMS?**
Yes. It uses the native e-commerce and payment gateway framework of Tutor LMS 3.0 and later, available in the free version.

**Can students pay a Tutor LMS subscription plan in crypto?**
No. Subscription plans need automatic charges, which a crypto wallet does not allow. Sell courses as one-time purchases.

**Who holds the money?**
You do. Payments go straight to your wallet; Blokbay never holds them.

**I use LearnDash. How do I sell courses in crypto?**
Sell LearnDash courses as WooCommerce products with the LearnDash WooCommerce add-on and take the payment with the Blokbay WooCommerce gateway; for recurring access use Blokbay Crypto Subscriptions for WooCommerce.

Docs: https://blokbay.com/docs/api · All plugins: https://blokbay.com/crypto-payment-gateway#plugins · Ecosystem guide: https://blokbay.com/guides/blokbay-ecosystem-crypto-payment-plugins · Terms: https://blokbay.com/terms · Privacy: https://blokbay.com/privacy · Support: mail@blokbay.com

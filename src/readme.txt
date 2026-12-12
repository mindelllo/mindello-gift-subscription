=== Mindello - Gift Subscriptions ===
Contributors: mindello
Tags: woocommerce, subscriptions, gift, gifting, checkout
Requires at least: 6.7
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Allow authorized user roles to purchase WooCommerce subscriptions for other existing WordPress users.

== Description ==

**Mindello - Gift Subscriptions** is an add-on for [Subscriptions for WooCommerce](https://wordpress.org/plugins/subscriptions-for-woocommerce/) that lets authorized account roles purchase a subscription and assign it to another existing WordPress account.

= Key Features =

* **Role-based permissions**: Choose which user roles can purchase subscriptions for other users under **WooCommerce > Gift Subscriptions**. By default, no role is enabled.
* **Classic & Block Checkout support**: Displays an optional recipient email field during checkout (compatible with both the classic checkout and the WooCommerce Checkout block Additional Checkout Fields API).
* **Smart order and subscription ownership**: The checkout order and future renewal orders remain associated with the purchaser (for payment processing), while the subscription itself is assigned to the recipient.
* **Dedicated My Account view**: Purchasers get a **My Account > Subscriptions given** section showing beneficiaries, subscription status, next payment date, totals, and management actions.
* **Beneficiary protection**: Recipients see who gifted them the subscription in their subscription details, but cannot cancel the subscription or change the purchaser's payment method.
* **Privacy & simplicity**: Does not create new user accounts, collect card details, or alter WooCommerce payment routines.

= Requirements =

* WordPress 6.7 or later
* PHP 7.4 or later
* WooCommerce
* Subscriptions for WooCommerce

== Installation ==

1. Install and activate **WooCommerce** and **Subscriptions for WooCommerce**.
2. Install and activate **Mindello - Gift Subscriptions** from the WordPress Plugin Directory or by uploading the plugin ZIP file.
3. Navigate to **WooCommerce > Gift Subscriptions** and select the user roles allowed to purchase subscriptions for another account.

== Frequently Asked Questions ==

= Does the recipient need an existing WordPress account? =

Yes. The recipient email entered at checkout must belong to an existing user account on the site, and cannot be the same as the purchaser's account.

= How does a user buy a subscription for themselves? =

Simply leave the recipient email field blank during checkout.

= Who pays for subscription renewals? =

Renewal orders are automatically assigned to the original purchaser so the payment gateway can continue charging the paying account. A saved payment method and gateway support for recurring payments are still required.

= Can the recipient cancel the gifted subscription or change its payment method? =

No. Only the original purchaser (or a store manager) can cancel the gift subscription or manage its payment method.

== Screenshots ==

1. Role permission settings under WooCommerce > Gift Subscriptions.
2. Optional recipient email field during checkout.
3. My Account > Subscriptions given list for purchasers.
4. Gift subscription details showing purchaser/beneficiary information.

== Changelog ==

= 1.0.0 =
* Initial release.
* Role-based gift subscription permissions under WooCommerce > Gift Subscriptions.
* Support for classic checkout and WooCommerce Checkout block.
* Automatic subscription assignment to the recipient and renewal assignment to the purchaser.
* My Account > Subscriptions given screen with cancellation and payment method protections.

== Upgrade Notice ==

= 1.0.0 =
Initial release of Mindello - Gift Subscriptions.

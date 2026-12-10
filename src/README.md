# Mindello - Gift Subscriptions

Let your customers give the gift of a recurring subscription. Mindello - Gift Subscriptions adds a simple, controlled way for eligible customers to purchase a subscription for another person using WooCommerce and [Subscriptions for WooCommerce](https://wordpress.org/plugins/subscriptions-for-woocommerce/).

## Give subscriptions as gifts

Eligible customers can enter the recipient's email address during checkout. The recipient must already have an account on your WordPress site; leave the field blank to purchase a subscription for yourself.

The purchaser remains responsible for the order and recurring payments, while the subscription appears in the recipient's account. This keeps the gift recipient's access separate from the purchaser's payment responsibility.

## Key features

- **Choose who can give gifts:** Select eligible account roles in **WooCommerce > Gift Subscriptions**. No roles are allowed by default.
- **A simple checkout experience:** Eligible customers see an optional recipient email field when their cart contains a supported subscription product.
- **Classic and block checkout support:** The recipient field is available in classic checkout and in compatible WooCommerce Checkout block setups.
- **Gift management for purchasers:** Purchasers can view subscriptions they have given and manage available cancellation and payment-method actions.
- **Clear subscription details:** Purchasers and recipients can see who paid for or received the subscription.
- **Recipient safeguards:** A gift can only be assigned to an existing account other than the purchaser. Recipients cannot cancel the gift or change its payment method.
- **Renewal continuity:** Renewal orders remain associated with the original purchaser so supported gateways can use the paying account.

## How it works

1. An administrator chooses which account roles are allowed to purchase subscriptions for other users.
2. An eligible customer adds a subscription product to the cart and enters the recipient's account email at checkout.
3. The order and payment responsibility stay with the purchaser; the subscription is assigned to the recipient.
4. The purchaser can find gifted subscriptions under **My Account > Subscriptions given**. The recipient sees the subscription in the subscriptions area of their account.

## Requirements

- WordPress 6.7 or later
- PHP 7.4 or later
- WooCommerce
- Subscriptions for WooCommerce

The selected payment gateway must support the saved payment method and recurring charges for renewals. This plugin does not process payments, collect card details, or create user accounts.

## License

Licensed under **GPL-3.0**. See the [GNU GPL v3 license text](LICENSE).

## Installation

1. Install and activate WooCommerce and Subscriptions for WooCommerce.
2. Upload the `mindello-gift-subscription.zip` plugin package under **Plugins > Add Plugin > Upload Plugin**.
3. Activate **Mindello - Gift Subscriptions**.
4. Go to **WooCommerce > Gift Subscriptions** and select the roles allowed to purchase gifts.

## Support and contributions

For development instructions, testing, and release information, visit the [project repository](https://github.com/mindelllo/mindello-gift-subscription).

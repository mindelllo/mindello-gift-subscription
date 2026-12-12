# Mindello - Gift Subscriptions

An add-on for the [Subscriptions for WooCommerce](https://wordpress.org/plugins/subscriptions-for-woocommerce/) plugin. It lets authorized account roles purchase a subscription and assign it to another existing WordPress account.

## How it works

- The administrator configures the roles allowed to purchase gifts under **WooCommerce > Gift Subscriptions**. By default, no role can purchase for someone else.
- During classic checkout and Checkout block checkout compatible with WooCommerce's Additional Checkout Fields API, authorized purchasers see an optional field in the contact section to enter the recipient account's email address.
- The recipient must have an existing account and cannot be the purchaser. To subscribe yourself, leave the field blank.
- The checkout order remains associated with the purchaser; the Subscriptions for WooCommerce subscription is assigned to the recipient.
- **My Account > Subscriptions given** lists gifted subscriptions using the same visual pattern as the native **Subscriptions** screen, including the recipient and management actions. The purchaser can also manage cancellations and the payment method for gifted subscriptions when those options are available in the subscriptions plugin.
- The recipient continues to see the subscription in the native subscriptions area, with details showing who gave it. The purchaser sees who received the subscription in its details.
- The recipient cannot cancel the subscription or change the gift's payment method.
- Renewal orders are assigned to the original purchaser so the gateway can continue using the paying account. A saved payment method and support from the selected gateway are still required for recurring charges.
- The plugin does not create user accounts, collect card details, or alter WooCommerce payment routines.
- The field appears only for authorized purchasers and when the cart contains a subscription product recognized by the subscriptions plugin.

## Requirements

- WordPress 6.7 or later
- PHP 7.4 or later
- WooCommerce
- Subscriptions for WooCommerce

## Installation

1. Install and activate WooCommerce and Subscriptions for WooCommerce.
2. Compress the `src` directory as `mindello-gift-subscription.zip` or download the package from a release.
3. Upload the ZIP under **Plugins > Add Plugin > Upload Plugin** and activate it.
4. Under **WooCommerce > Gift Subscriptions**, select the roles allowed to purchase for another account.

## Development with Dev Container

Requirements: Docker and Visual Studio Code with the Dev Containers extension.

1. Open this project in VS Code and select **Reopen in Container**.
2. Wait for WordPress, WooCommerce, and Subscriptions for WooCommerce to be installed.
3. Visit [http://localhost:8080](http://localhost:8080). The development environment uses `admin` / `admin`; do not reuse these credentials in production.
4. Development dependencies are installed through Composer. Run `composer test` to run the test suite.

WordPress and the local database use the Docker volumes `wordpress-files` and `wordpress-db`.

## Tests

```bash
composer install
composer lint
composer test
composer test:coverage
```

The PHPUnit tests use the official WordPress test suite and require a test MySQL/MariaDB database. Continuous integration configures these services automatically.
The coverage report is generated in `coverage/html/` and `coverage/clover.xml`.

Translations are managed through WordPress.org (GlotPress).

## Releases & WordPress.org Deployment

Publish a GitHub release with a `vMAJOR.MINOR.PATCH` tag (for example, `v1.0.1`). The CD workflow runs the CI checks first, then builds and attaches an installable ZIP to the GitHub release and deploys the release to the WordPress.org Plugin Directory SVN repository (when `SVN_USERNAME` and `SVN_PASSWORD` secrets are configured).

WordPress.org visual assets (icons, banners, and screenshots) should be placed in `.wordpress-org/` at the repository root.

## License

This plugin is licensed under **GPL-3.0**. See the [GNU GPL v3 license text](LICENSE).

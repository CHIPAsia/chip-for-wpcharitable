=== CHIP for WP Charitable ===
Contributors: chipasia
Tags: chip
Requires at least: 4.7
Tested up to: 6.7
Stable tag: 1.0.2
Requires PHP: 7.1
License: GPLv3
License URI: http://www.gnu.org/licenses/gpl-3.0.html

CHIP - Digital Finance Platform. Securely accept one-time and subscription payment with CHIP for WP Charitable.

== Description ==

This is an official CHIP plugin for WP Charitable.

CHIP is a comprehensive Digital Finance Platform specifically designed to support and empower Micro, Small and Medium Enterprises (MSMEs). We provide a suite of solutions encompassing payment collection, expense management, risk mitigation, and treasury management.

Our aim is to help businesses streamline their financial processes, reduce operational complexity, and drive growth.

With CHIP, you gain a financial partner committed to simplifying, digitizing, and enhancing your financial operations for ultimate success.

This plugin will enable your Charitable site to be integrated with CHIP as per documented in [API Documentation](https://docs.chip-in.asia).

== Screenshots ==

== Changelog ==

= 1.0.2 - 2026-12-25 =
* Security - Require and verify the per-donation key before receipt status lookup or updates.
* Security - Bind CHIP webhook and receipt payments to the donation by reference, transaction ID, amount, currency, and mode.
* Security - Sanitize donation log values and remove raw request data from logs.
* Security - Restrict donation processing to the donor's session, verified account, or valid per-donation token while preserving guest checkout without a session cookie.
* Security - Render the gateway secret key as a masked password field and keep internal threat-model docs out of release archives.
* Fixed - Non-paid receipt views no longer mark pending donations failed or duplicate status log entries.

= 1.0.1 - 2026-12-16 =
* Added - DuitNow QR (`duitnow_qr` / `dnqr`) support.
* Added - ShopeePay (`shopee_pay`) support, with an in-memory migration from `razer_shopeepay`.
* Added - `crypto_coin` added to the payment method whitelist options.
* Changed - Dropped the "Razer" prefix from payment method labels.
* Fixed - Payment method availability checks now use the order amount (default RM10).
* Security - Gateway API requests now verify the TLS certificate of the remote host.

= 1.0.0 2024-11-19 =
* Added - Initial release

[See changelog for all versions](https://raw.githubusercontent.com/CHIPAsia/chip-for-wpcharitable/main/changelog.txt).

== Installation ==

= Minimum Requirements =

* PHP 7.4 or greater is required (PHP 8.0 or greater is recommended)
* MySQL 5.6 or greater, OR MariaDB version 10.1 or greater, is required

= Automatic installation =

Automatic installation is the easiest option -- WordPress will handle the file transfer, and you won’t need to leave your web browser. To do an automatic install of WooCommerce, log in to your WordPress dashboard, navigate to the Plugins menu, and click “Add New.”

In the search field type “CHIP for WP Charitable,” then click “Search Plugins.” Once you’ve found us,  you can view details about it such as the point release, rating, and description. Most importantly of course, you can install it by! Click “Install Now,” and WordPress will take it from there.

= Manual installation =

Manual installation method requires downloading the CHIP for WP Charitable plugin and uploading it to your web server via your favorite FTP application. The WordPress codex contains [instructions on how to do this here](https://wordpress.org/support/article/managing-plugins/#manual-plugin-installation).

= Updating =

Automatic updates should work smoothly, but we still recommend you back up your site.

== Frequently Asked Questions ==

= Where is the Brand ID and Secret Key located? =

Brand ID and Secret Key available through our merchant dashboard.

= Where can I find documentation? =

You can visit our [API documentation](https://docs.chip-in.asia/) for your reference.

= What CHIP API services used in this plugin? =

This plugin rely on CHIP API ([WC_CHIP_ROOT_URL](https://gate.chip-in.asia)) as follows:

  - **/purchases/**
    - This is for accepting payment
  - **/purchases/<id\>/**
    - This is for getting payment status from CHIP

== Links ==

[CHIP Website](https://www.chip-in.asia)

[Terms of Service](https://www.chip-in.asia/terms-of-service)

[Privacy Policy](https://www.chip-in.asia/privacy-policy)

[API Documentation](https://docs.chip-in.asia/)

[CHIP Merchants & DEV Community](https://www.facebook.com/groups/3210496372558088)
# Threat model: CHIP for WP Charitable
<!-- threat-model-format: 1 -->

## System
CHIP for WP Charitable is a WordPress plugin that registers CHIP as a payment gateway for Charitable donation forms. It runs inside a charity's WordPress site and receives donor input through Charitable's donation form, browser returns to the donation receipt page, and CHIP webhook callbacks. The plugin reads gateway settings from Charitable's `charitable_settings` option and calls the CHIP API with the merchant's secret key. There are no repository build or deploy workflows in this source tree.

## Principals
- P1 Donor / unauthenticated visitor: controls donation form fields and can issue arbitrary public HTTP requests, including to the callback listener and receipt URL.
- P2 CHIP payment gateway: controls signed webhook bodies verified with RSA signature verification; API responses are authenticated by TLS and the bearer secret key. Trusted for payment status, reference, and amount for the configured brand.
- P3 WordPress site administrator / Charitable manager: configures the CHIP gateway settings and default gateway/currency through the admin UI.
- P4 Other users on the same WordPress site (assumed): subscribers, editors, or other plugins; not trusted with the merchant secret key, donor data, or donation status.
- P5 Repository contributor (assumed): changes code outside the deployed site; deployment controls are outside this repository.

## Assets
- A1 CHIP secret key and gateway public key: disclosure of the secret key allows creating or refunding CHIP payments against the merchant's account; the public key verifies webhook signatures.
- A2 Donation payment state: marking an unpaid donation completed can trigger fulfilment, receipts, or campaign totals.
- A3 Donor personal data: names, emails, phone numbers, addresses, and donation notes.
- A4 Charitable settings: gateway credentials, default gateway, currency, and payment-method whitelist.

## Wanted
- W1 An unauthenticated caller marks a donation completed or changes another donation's status without a valid CHIP signature or verified payment status. Where: S2, S3. (assumed)
- W2 An unauthenticated caller reads or changes another donor's or campaign's donation data through public callback, receipt, or AJAX endpoints. Where: S1, S2, S3, S4. (assumed)
- W3 Donor, campaign, or admin input reaches a database query, shell/API request, HTML/script output, or redirect without the required validation, escaping, authorization, or nonce check. Where: S1, S2, S3, S4. (assumed)
- W4 Merchant credentials or donor data are disclosed through output, logs, error messages, or API client behavior. Where: S1, S2, S3, S4. (assumed)
- W5 A race, replay, or failed lock between the webhook and receipt paths causes duplicate or inconsistent donation state. Where: S2, S3. (assumed)

## Not wanted
- N1 None stated by the repository owners for this first draft.

## Validation
- V1 A finding names the lower-trust principal, the request or input they control, the exact file and symbol on the path, the missing or bypassed control, and the concrete donation, credential, or data outcome.
- V2 Source review is read-only. State assumptions where Charitable core, WordPress authorization, a proxy, or deployment settings are outside this repository; do not treat an unverified deployed setting as a fact.
- V3 A donation-state finding must point to the code that changes status and the input that reaches it; a theoretical weakness with no reachable path is a lead, not a confirmed finding.

## Surfaces
### S1 Donation creation and processing
- paths: `charitable-chip.php`, `includes/class-charitable-chip.php`, `includes/gateway/class-charitable-gateway-chip.php`, `includes/gateway/charitable-chip-gateway-hooks.php`
- reached by: P1, P3
- input: Charitable donation form data, donor metadata, campaign data, gateway settings, request parameters, and filters.
- invariants:
  - I1 The gateway requires a MYR currency setting before creating a CHIP purchase; the stored brand ID and secret key are read when the purchase request is built. Enforced: `includes/gateway/class-charitable-gateway-chip.php` `process_donation`, `createRequest`.
  - I2 CHIP gateway settings include a stored public key refreshed when `charitable_settings` is updated with a brand ID and secret key. Enforced: `includes/class-charitable-chip.php` `store_public_key`.
  - I3 Donation processing only starts a CHIP purchase for the current donor session, a verified donor account, or a valid per-donation token. Enforced: `process_donation`, `redirect_to_processing`.
- sinks: CHIP purchase creation, donation log, gateway transaction meta, browser redirect/form output, Charitable donation status.

### S2 Webhook callback listener and signature verification
- paths: `includes/gateway/class-charitable-gateway-chip-callback-listener.php`, `includes/gateway/charitable-chip-gateway-hooks.php`
- reached by: P1 (public `init` listener and query parameters), P2 (signed webhook)
- input: `chip_charitable_id` and `donation_key` query parameters, raw `php://input` JSON, `X-Signature` header, stored CHIP public key, and response transaction/payment-method fields.
- invariants:
  - I1 The callback requires a donation ID and matching donation key before entering the body-processing path, using a timing-safe comparison. Enforced: `Charitable_Gateway_Chip_Callback_Listener::__construct`, `listen`.
  - I2 A callback body must verify against the stored CHIP public key with RSA-SHA256 before the donation status is changed. Enforced: `Charitable_Gateway_Chip_Callback_Listener::listen`.
  - I3 The callback updates a donation to completed only when the verified CHIP purchase status is `paid` and the donation is not already completed. Enforced: `listen`, `update_order_status`.
  - I4 The verified purchase must be bound to the donation: `reference` equals the donation ID, `id` equals the donation gateway transaction ID, total equals the donation amount in cents, and currency/test mode match when present. Enforced: `listen`.
- sinks: donation status update, donation log, database advisory lock.

### S3 Receipt/return processing
- paths: `includes/gateway/class-charitable-gateway-chip.php`
- reached by: P1 (browser return to receipt page with query/form data), P2 (CHIP status API response)
- input: receipt URL `donation_id`/`donation_key` request values, donation gateway transaction ID, stored settings, and CHIP payment response (`reference`, amount, status, payment method).
- invariants:
  - I1 The receipt path requires the supplied donation key to match the donation using a timing-safe comparison; when the key is absent it falls back to `is_from_current_user()`. Both checks run before any CHIP API lookup, log write, or status transition. Enforced: `Charitable_Gateway_Chip::process_response`.
  - I2 The receipt path checks that the CHIP response reference matches the donation and that the response amount matches the donation amount before completing it. Enforced: `process_response`.
  - I3 Completed donations return without repeating the completion transition. Enforced: `process_response`.
- sinks: donation status update, donation log, receipt redirect, error output.

### S4 Admin settings, AJAX handlers, and CHIP API client
- paths: `includes/gateway/class-charitable-gateway-chip.php`, `includes/gateway/charitable-chip-gateway-hooks.php`, `includes/class-charitable-chip.php`, `includes/chip-charitable-api.php`
- reached by: P3 (settings/admin AJAX), P1 (public AJAX hooks if reachable), P4 (same-site users)
- input: `_nonce` and action requests for gateway/currency changes, `charitable_settings` option values, gateway configuration fields, and CHIP API URL/route parameters.
- invariants:
  - I1 Gateway and currency AJAX handlers verify their own nonce before updating Charitable settings. Enforced: `Charitable_Gateway_Chip::change_gateway_to_chip`, `change_currency_to_myr`.
  - I2 The CHIP API client sends the secret key only in the Authorization Bearer header and enables TLS certificate and host verification. Enforced: `Chip_Charitable_API::call`, `request`.
  - I3 Donation log messages never include raw request data; request- or response-derived log values are sanitized. Enforced: `process_response`, `listen`, `update_order_status`.
- sinks: Charitable settings option writes, AJAX JSON responses, outbound CHIP API requests (purchase, payment status, refund, public key, client lookup), plugin action links.

## Global invariants
- G1 Only a CHIP webhook that passes RSA verification, or a receipt path that verifies the CHIP payment response, may mark a donation completed. Enforced: `Charitable_Gateway_Chip_Callback_Listener::listen`, `Charitable_Gateway_Chip::process_response`.
- G2 The merchant secret key is sent only in the CHIP API Authorization header and is not emitted in donation logs, receipts, or AJAX responses; Charitable renders the gateway settings field as a masked password input to administrators. Enforced: `Chip_Charitable_API::call`, `request`, `Charitable_Gateway_Chip::gateway_settings`.

<?php

/**
 * CHIP Gateway class
 *
 * @version     1.0.0
 * @package     Charitable/Classes/Charitable_Gateway_Chip
 */
// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Charitable_Gateway_Chip' ) ) {
	/**
	 * CHIP Gateway
	 *
	 * @since       1.0.0
	 */
	class Charitable_Gateway_Chip extends Charitable_Gateway {

		/**
		 * @var     string
		 */
		const ID = 'chip';

		/**
		 * DuitNow QR group: legacy and modern identifiers are interchangeable.
		 *
		 * @var     array
		 */
		const DUITNOW_GROUP = array( 'duitnow_qr', 'dnqr' );

		/**
		 * ShopeePay group: legacy Razer and modern identifiers are interchangeable.
		 *
		 * @var     array
		 */
		const SHOPEE_GROUP = array( 'razer_shopeepay', 'shopee_pay' );

		/**
		 * Instantiate the gateway class, defining its key values.
		 *
		 * @access  public
		 * @since   1.0.0
		 */
		public function __construct() {
			$this->name = apply_filters( 'charitable_gateway_chip_name', __( 'CHIP', 'chip-for-wpcharitable' ) );

			$this->defaults = array(
				'label' => __( 'CHIP', 'chip-for-wpcharitable' ),
			);

			$this->supports = array(
				'1.3.0',
			);

			/**
			 * Needed for backwards compatibility with Charitable < 1.3
			 */
			$this->credit_card_form = false;
		}

		/**
		 * Returns the current gateway's ID.
		 *
		 * @return  string
		 * @access  public
		 * @static
		 * @since   1.0.3
		 */
		public static function get_gateway_id() {
			return self::ID;
		}

		/**
		 * Register gateway settings.
		 *
		 * @param   array $settings
		 * @return  array
		 * @access  public
		 * @since   1.0.0
		 */
		public function gateway_settings( $settings ) {
			// Checking for MYR - Need to fix change currency button
			if ( 'MYR' != charitable_get_option( 'currency', 'MYR' ) ) {
				$settings['currency_notice'] = array(
					'type' => 'notice',
					'content' => $this->get_currency_notice(),
					'priority' => 1,
					'notice_type' => 'error',
				);
			}

			// Checking if CHIP default gateway
			if ( 'chip' != charitable_get_option( 'default_gateway' ) ) {
				$settings['default_gateway_notice'] = array(
					'type' => 'notice',
					'content' => $this->get_default_gateway_notice(),
					'priority' => 2,
					'notice_type' => 'error'
				);
			}

			$settings['brand_id'] = array(
				'type' => 'text',
				'title' => __( 'Brand ID', 'chip-for-wpcharitable' ),
				'priority' => 6,
				'help' => 'Enter your CHIP Brand ID. Get this key from Developers >> Brands',
				'required' => true,
			);

			$settings['secret_key'] = array(
				'type' => 'password',
				'title' => __( 'Secret Key', 'chip-for-wpcharitable' ),
				'priority' => 6,
				'help' => 'Enter your CHIP Secret Key. Get this key from Developer >> Keys',
				'required' => true,
			);

			$settings['public_key'] = array(
				'type' => 'textarea',
				'title' => __( 'Public Key', 'chip-for-wpcharitable' ),
				'priority' => 6,
				'help' => 'Public Key will be generated once Brand ID and Secret Key are set',
			);

			$settings['payment_method_whitelist'] = array(
				'type' => 'multi-checkbox',
				'title' => __( 'Payment Method Whitelist', 'chip-for-wpcharitable' ),
				'priority' => 6,
				'help' => 'Tick to only allow specified payment method.',
				'options' => array(
					'fpx' => __( 'FPX', 'fpx' ),
					'fpx_b2b1' => __( 'FPX B2B', 'fpx_b2b1' ),
					'mastercard' => __( 'Mastercard', 'mastercard' ),
					'maestro' => __( 'Maestro', 'maestro' ),
					'visa' => __( 'Visa', 'visa' ),
					'razer_atome' => __( 'Atome', 'razer_atome' ),
					'razer_grabpay' => __( 'GrabPay', 'razer_grabpay' ),
					'razer_maybankqr' => __( 'Maybank QR', 'razer_maybankqr' ),
					'shopee_pay' => __( 'ShopeePay', 'shopee_pay' ),
					'razer_tng' => __( "Touch 'n Go", 'razer_tng' ),
				'duitnow_qr' => __( 'DuitNow QR', 'duitnow_qr' ),
				'crypto_coin' => __( 'Crypto Coin', 'crypto_coin' ),
			),
			);

			$settings['due_strict'] = array(
				'type' => 'radio',
				'title' => __( 'Due Strict', 'chip-for-wpcharitable' ),
				'priority' => 6,
				'help' => 'Enforce due strict payment timeframe to block payment after due strict timing is passed',
				'default' => 0,
				'options' => array(
					'1' => __( 'Yes', 'charitable' ),
					'0' => __( 'No', 'charitable' ),
				),
			);

			$settings['due_strict_timing'] = array(
				'type' => 'number',
				'default' => 60,
				'title' => __( 'Due Strict Timing', 'chip-for-wpcharitable' ),
				'priority' => 6,
				'help' => 'Due strict timing in minutes. Default value is: 60.',
			);

			$settings['purchase_send_receipt'] = array(
				'type' => 'radio',
				'title' => __( 'Purchase Send Receipt', 'chip-for-wpcharitable' ),
				'priority' => 6,
				'help' => 'Select Yes to ask CHIP to send receipt upon successful payment. If activated, CHIP will send purchase receipt upon payment completion.',
				'default' => 0,
				'options' => array(
					'1' => __( 'Yes', 'charitable' ),
					'0' => __( 'No', 'charitable' ),
				),
			);

			// $settings['email_fallback'] = array(
			//     'type'      => 'email',
			//     'title'     => __('Email Fallback', 'chip-for-wpcharitable'),
			//     'priority'  => 6,
			//     'help'      => 'When email address is not requested to the customer, use this email address.',
			// );


			return $settings;
		}

		/**
		 * Return the keys to use.
		 *
		 * @return  string[]
		 * @access  public
		 * @since   1.0.0
		 */
		public function get_keys() {
			$keys = [ 
				'brand_id' => trim( $this->get_value( 'brand_id' ) ),
				'secret_key' => trim( $this->get_value( 'secret_key' ) )
			];

			return $keys;
		}

		/**
		 * Resolve the configured payment_method_whitelist against the merchant's
		 * actual /payment_methods/ response, resolving both the DuitNow QR and
		 * ShopeePay groups with a single API call and a single cached response.
		 *
		 * Steps:
		 *   1. Group detection: any group member in the whitelist activates that group.
		 *   2. Short-circuit: if no configured group is active, return untouched (no API call).
		 *   3. Cache key: brand + currency + amount-bucket (round to 100-sen steps).
		 *   4. Try cache. On miss, call /payment_methods/ once.
		 *   5. Fallback: return expanded whitelist unchanged if the API fails.
		 *   6. Resolve each group against available methods (preferred member wins).
		 *   7. Build the final whitelist (original non-group entries + resolved groups).
		 *
		 * @param array  $whitelist Configured payment_method_whitelist.
		 * @param string $currency  Donation currency code (e.g. 'MYR').
		 * @param int    $amount    Donation total in sen (e.g. 12345 = RM 123.45).
		 * @param string $brand_id  CHIP brand id.
		 * @return array            Final whitelist to send to CHIP.
		 */
		private function resolve_duitnow_methods( $whitelist, $currency, $amount, $brand_id ) {
			$whitelist = array_values( (array) $whitelist );

			// 1. Configurable groups: members that are interchangeable, with a preferred member.
			$groups = array(
				'dnqr' => array(
					'members'   => self::DUITNOW_GROUP,
					'preferred' => 'dnqr',
					'drop'      => array( 'duitnow_qr' ),
				),
				'shopee_pay' => array(
					'members'   => self::SHOPEE_GROUP,
					'preferred' => 'shopee_pay',
					'drop'      => array( 'razer_shopeepay' ),
				),
			);

			// 2. Detect which groups are actually configured in the whitelist.
			$active_groups = array();
			foreach ( $groups as $group_key => $group ) {
				if ( count( array_intersect( $whitelist, $group['members'] ) ) > 0 ) {
					$active_groups[ $group_key ] = $group;
				}
			}

			// Short-circuit: a whitelist that does not intersect any group
			// must be returned untouched (no API call, no group injection).
			if ( empty( $active_groups ) ) {
				return $whitelist;
			}

			// 3. Expand: merge all active group members into the whitelist.
			$expanded = $whitelist;
			foreach ( $active_groups as $group ) {
				$expanded = array_merge( $expanded, $group['members'] );
			}
			$expanded = array_values( array_unique( $expanded ) );

			// 4. Cache key: brand + currency + amount-bucket (round to 100-sen steps).
			$cache_key = 'chip_pm_' . md5( $brand_id . '|' . $currency . '|' . intval( $amount / 100 ) );

			// 5. Try cache. If hit, use it. If miss, call /payment_methods/ once.
			$available = get_transient( $cache_key );
			if ( false === $available ) {
				$credentials = array(
					$this->get_value( 'secret_key' ),
					$brand_id
				);
				$chip       = new Chip_Charitable_API( $credentials );
				$response   = $chip->payment_methods( $currency, $amount );

				if ( ! is_array( $response ) || ! isset( $response['available_payment_methods'] ) ) {
					// 6a. Fallback: return expanded whitelist unchanged.
					return $expanded;
				}

				$available = $response['available_payment_methods'];
				set_transient( $cache_key, $available, 30 * MINUTE_IN_SECONDS );
			}

			// 6. Resolve each active group against the merchant's available methods.
			$resolved = array();
			foreach ( $active_groups as $group ) {
				$present = array_values( array_intersect( $group['members'], $available ) );

				// Preferred member wins when the merchant supports it.
				if ( in_array( $group['preferred'], $present, true ) ) {
					$present = array_values( array_diff( $present, $group['drop'] ) );
				}

				$resolved = array_merge( $resolved, $present );
			}

			// 7. Build final whitelist: original entries (with group members stripped) + resolved groups.
			$final = $whitelist;
			foreach ( $active_groups as $group ) {
				$final = array_values( array_diff( $final, $group['members'] ) );
			}
			$final = array_merge( $final, $resolved );

			return $final;
		}

		/**
		 * Process the donation with CHIP.
		 *
		 * @param   Charitable_Donation $donation
		 * @return  void
		 * @access  public
		 * @static
		 * @since   1.0.0
		 */
		public static function redirect_to_processing( $result, $donation_id ) {
			$url      = charitable_get_permalink(
				'donation_processing_page',
				array(
					'donation_id' => $donation_id,
				)
			);
			$donation = charitable_get_donation( $donation_id );

			if ( $donation ) {
				$url = add_query_arg( 'donation_key', $donation->get_donation_key(), $url );
			}

			return array(
				'safe'     => true,
				'redirect' => $url,
			);
		}

		/**
		 * Process the donation with CHIP.
		 *
		 * @param   Charitable_Donation $donation
		 * @return  void
		 * @access  public
		 * @static
		 * @since   1.0.0
		 */
		public static function redirect_to_processing_legacy( $donation_id ) {
			$url      = charitable_get_permalink(
				'donation_processing_page',
				array(
					'donation_id' => $donation_id,
				)
			);
			$donation = charitable_get_donation( $donation_id );

			if ( $donation ) {
				$url = add_query_arg( 'donation_key', $donation->get_donation_key(), $url );
			}

			wp_safe_redirect( $url );
			exit();
		}

		/**
		 * Process the donation with CHIP
		 */
		public static function process_donation( $content, Charitable_Donation $donation ) {

			$is_current_user = method_exists( $donation, 'is_from_current_user' ) && $donation->is_from_current_user();
			$has_valid_key   = isset( $_REQUEST['donation_key'] )
				&& is_string( $_REQUEST['donation_key'] )
				&& hash_equals( (string) $donation->get_donation_key(), sanitize_text_field( wp_unslash( $_REQUEST['donation_key'] ) ) );

			// Only the donor's own session, a verified donor account, or the per-donation token may start payment.
			if ( ! $is_current_user && ! $has_valid_key ) {
				return $content;
			}

			// new Charitable_Gateway_Chip
			$gateway = new Charitable_Gateway_Chip();

			// Check for currency MYR
			if ( charitable_get_option( 'currency' ) != "MYR" ) {
				$method_data['errors'][] = "CHIP only accept payments in Ringgit Malaysia (RM)";
			} else {
				$method_data = $gateway->createRequest( $donation, $gateway );
			}

			// If method_data['action] set
			if ( isset( $method_data['action'] ) ) {
				// echo $content;
				echo ( "<form method='get'
	               action='" . $method_data['action'] . "'	id='chip-form'></form>
                   <script type='text/javascript'>        
                       function charitable_submit_chip_form() {
                            var form = document.getElementById('chip-form');
                            form.submit();
	                   }
	
	                   window.onload = charitable_submit_chip_form();
	               </script>" );
			} else if ( isset( $method_data['errors'] ) ) {
				echo ( "<div class='charitable-notice charitable-form-errors'>Error:" );
				echo '<div class="error-message">' . print_r( $method_data['errors'], true ) . '</div>';
				echo ( "<a href=" . $gateway->getCancelUrl( $donation ) . ">Go Back</a></div>" );
			}

			$content = ob_get_clean();
			return $content;
		}

		/**
		 * Create request for donation and gateway API
		 */
		private function createRequest( $donation, $gateway ) {

			$campaign_donations = $donation->get_campaign_donations();

			foreach ( $campaign_donations as $key => $value ) {
				if ( ! empty( $value->campaign_id ) ) {
					$post_id = $value->campaign_id;
					$campaign_name = $value->campaign_name;
					$post = get_post( (int)$post_id );
					$campaign = new Charitable_Campaign( $post );
					break;
				}
			}

			$donor = $donation->get_donor();

			$first_name = $donor->get_donor_meta( 'first_name' );
			$last_name = $donor->get_donor_meta( 'last_name' );

			$email = $donor->get_donor_meta( 'email' );
			$phone = $donor->get_donor_meta( 'phone' ) ?? '';
			$amount = $donation->get_total_donation_amount( true );
			$address = rtrim( $donor->get_donor_meta( 'address' ), "," ) . ',' . rtrim( $donor->get_donor_meta( 'address_2' ), "," );
			$city = $donor->get_donor_meta( 'city' );
			$state = $donor->get_donor_meta( 'state' );
			$postcode = $donor->get_donor_meta( 'postcode' );
			$country = $donor->get_donor_meta( 'country' );

			$donation_key = $donation->get_donation_key();

			$keys = $gateway->get_keys();

			$brand_id = apply_filters( 'charitable_gateway_chip_brand_id', $keys['brand_id'], $post, $campaign );
			$secret_key = apply_filters( 'charitable_gateway_chip_secret_key', $keys['secret_key'], $post, $campaign );
			$callback_url = Charitable_Gateway_Chip_Callback_Listener::get_listener_url( $donation );

			// Response URL
			$success_url = charitable_get_permalink( 'donation_receipt_page', array( 'donation_id' => $donation->ID ) );
			$success_url = add_query_arg( 'donation_key', $donation_key, $success_url );
			$cancel_url = charitable_get_permalink( 'donation_cancellation', array( 'donation_id' => $donation->ID ) );

			$chip_option = charitable_get_option( 'gateways_chip' );

			// Set purchase send receipt 
			if ( isset( $chip_option['purchase_send_receipt'] ) ) {
				$purchase_send_receipt = (bool)( $chip_option['purchase_send_receipt'] );
			} else {
				$purchase_send_receipt = false;
			}

			// Email fallback: see the charitable_gateway_chip_create_purchase_params filter for customization.

			// Set Params
			$purchase_params = array(
				'client' => array(
					'email' => $email,
					'full_name' => substr( preg_replace( '/[^A-Za-z0-9\@\/\\\(\)\.\-\_\,\&\']\ /', '', str_replace( '’', '\'', $first_name . ' ' . $last_name ) ), 0, 128 ),
					'phone' => $phone,
					'street_address' => rtrim( $address, "," ),
					'country' => $country,
					'city' => $city,
					'zip_code' => $postcode,
					'state' => $state,
				),
				'success_redirect' => $success_url, // the donation receipt url page
				'failure_redirect' => $cancel_url,
				'cancel_redirect' => $cancel_url, // donation cancel page
				'success_callback' => $callback_url, // callback 
				'creator_agent' => 'WP Charitable ' . Charitable_Chip::VERSION,
				'reference' => $donation->ID,
				'platform' => 'api', // 'charitable'
				'send_receipt' => $purchase_send_receipt, // charitable_get_option('gateways_chip')['purchase_send_receipt'] == 1,
				'brand_id' => $brand_id,
				'purchase' => array(
					'timezone' => 'Asia/Kuala_Lumpur',
					'currency' => charitable_get_option( 'currency' ),
					'products' => array( [ 
						'name' => substr( $campaign_name, 0, 256 ),
						'price' => round( $amount * 100 ),
					] ),
				),
			);

			if ( isset( $chip_option['due_strict'] ) and $chip_option['due_strict'] == 1 ) {
				$purchase_params['purchase']['due_strict'] = true;
				if ( ! empty( $chip_option['due_strict_timing'] ) ) {
					$purchase_params['due'] = time() + absint( $chip_option['due_strict_timing'] ) * 60;
				}
			}

			// Set payment method whitelist
			if ( isset( $chip_option['payment_method_whitelist'] ) ) {
				$payment_method_whitelist = $chip_option['payment_method_whitelist'];

				// In-memory migration: legacy 'razer_shopeepay' -> modern 'shopee_pay'.
				// Backward-compatible so existing merchant configs keep working without
				// a manual re-save. DuitNow QR is intentionally left untouched.
				if ( is_array( $payment_method_whitelist ) ) {
					if ( in_array( 'razer_shopeepay', $payment_method_whitelist, true ) && ! in_array( 'shopee_pay', $payment_method_whitelist, true ) ) {
						$payment_method_whitelist = array_map(
							function ( $method ) {
								return 'razer_shopeepay' === $method ? 'shopee_pay' : $method;
							},
							$payment_method_whitelist
						);
					}
				}

				if ( ! empty( $payment_method_whitelist ) ) {
					$purchase_params['payment_method_whitelist'] = $this->resolve_duitnow_methods(
						$payment_method_whitelist,
						charitable_get_option( 'currency' ),
						(int) round( $amount * 100 ),
						$brand_id
					);
				}
			}

			// Unset empty params for client
			foreach ( $purchase_params['client'] as $key => $value ) {
				if ( empty( $value ) ) {
					unset( $purchase_params['client'][ $key ] );
				}
			}

			$purchase_params = apply_filters( 'charitable_gateway_chip_create_purchase_params', $purchase_params, $donation, $gateway );

			// Check first if brand ID and secret key configured
			$credentials = array(
				$secret_key,
				$brand_id
			);
			$chip = new Chip_Charitable_API( $credentials );

			$response = apply_filters( 'charitable_gateway_chip_purchase_response', $chip->create_payment( $purchase_params ) );

			// Check if have response from CHIP
			if ( isset( $response['id'] ) ) {
				$method_data['action'] = $response['checkout_url'];

				// Set Charitable CHIP Gateway transaction ID
				$donation->set_gateway_transaction_id( $response['id'] );

				// Set test mode status
				update_post_meta( $donation->ID, 'test_mode', $response['is_test'] );

				// Update donation log
				self::update_donation_log( $donation, 'Checkout Link: ' . sanitize_text_field( (string) $response['checkout_url'] ) );
			} else {
				$method_data['errors'] = $response;
			}

			return $method_data;
		}

		/**
		 * Get cancel URL 
		 */
		private function getCancelUrl( $donation ) {
			$cancel_url = charitable_get_permalink(
				'donation_cancel_page',
				array(
					'donation_id' => $donation->ID
				)
			);

			if ( ! $cancel_url ) {
				$cancel_url = esc_url(
					add_query_arg(
						array(
							'donation_id' => $donation->ID,
							'cancel' => true
						),
						wp_get_referer()
					)
				);
			}
			return $cancel_url;
		}

		/**
		 * Update Charitable Donation Log 
		 */
		public static function update_donation_log( $donation, $message ) {
			// Check the version
			if ( version_compare( charitable()->get_version(), '1.4.0', '<' ) ) {
				return Charitable_Donation::update_donation_log( $donation->ID, $message );
			}

			return $donation->update_donation_log( $message );
		}

		/**
		 *
		 * @param   Charitable_Donation $donation
		 * @return  void
		 * @access  public
		 * @static
		 * @since   1.0.0
		 */
		public static function process_response( Charitable_Donation $donation ) {

			// Check if the donation status is complete
			if ( get_post_status( $donation->ID ) == 'charitable-completed' ) {
				return;
			}

			// Require the per-donation key, or a current donor session, before any API lookup, log write, or status change.
			$has_request_key = isset( $_REQUEST['donation_key'] );

			if ( $has_request_key ) {
				if ( ! is_string( $_REQUEST['donation_key'] ) ) {
					return;
				}

				$donation_key = sanitize_text_field( wp_unslash( $_REQUEST['donation_key'] ) );

				if ( ! hash_equals( (string) $donation->get_donation_key(), $donation_key ) ) {
					return;
				}
			} elseif ( ! ( method_exists( $donation, 'is_from_current_user' ) && $donation->is_from_current_user() ) ) {
				return;
			}

			// Set the variables
			$transaction_id = $donation->get_gateway_transaction_id();

			// Check if empty
			$secret_key = charitable_get_option( 'gateways_chip' )['secret_key'];
			$brand_id = charitable_get_option( 'gateways_chip' )['brand_id'];

			$credentials = array(
				$secret_key,
				$brand_id
			);

			// CHIP API (Checking for transaction status)
			$chip = new Chip_Charitable_API( $credentials );
			$response = $chip->get_payment( $transaction_id );    // check if transaction_id exist

			// Check if CHIP transaction is paid
			if ( isset( $response['id'] ) ) {
				if ( ! isset( $response['reference'], $response['purchase']['total'], $response['status'] ) ) {
					return;
				}

				// Check if donation ID same
				$donation_id = $response['reference'];
				$amount = $response['purchase']['total'];
				$payment_method = isset( $response['transaction_data']['payment_method'] )
					? sanitize_text_field( (string) $response['transaction_data']['payment_method'] )
					: '';

				// Check if donation_id from reference same
				if ( (string) $donation_id !== (string) $donation->ID ) {
					return;
				}

				if ( isset( $response['purchase']['currency'] ) && (string) $response['purchase']['currency'] !== (string) charitable_get_option( 'currency' ) ) {
					return;
				}

				$stored_test_mode = get_post_meta( $donation->ID, 'test_mode', true );

				if ( isset( $response['is_test'] ) && (bool) $response['is_test'] !== (bool) $stored_test_mode ) {
					return;
				}

				// Lock the row
				self::lock( $donation_id );

				// Remove cache of donation
				wp_cache_delete( $donation_id, 'charitable_donation' );

				$donation = new Charitable_Donation( $donation->ID );

				// Check if donation status is completed
				if ( $donation->post_status == 'charitable-completed' ) {

					// Redirect to donation receipt page
					wp_safe_redirect(
						charitable_get_permalink(
							'donation_receipt_page',
							array(
								'donation_id' => $donation_id
							)
						)
					);
					exit;
				}

				// Check if donation response is paid
				if ( 'paid' === (string) $response['status'] ) {
					// Verify the amount of donation with API
					if ( (int) $amount !== (int) round( $donation->get_total_donation_amount() * 100 ) ) {
						$message = __( 'The amount in the response does not match the expected donation amount.', 'chip-for-wpcharitable' );
						self::update_donation_log( $donation, $message );
						$donation->update_status( 'charitable-failed' );
						return;
					}

					// Donation status is paid
					$message = sprintf(
						__( 'CHIP Transaction ID: %s and Payment Method: %s', 'chip-for-wpcharitable' ),
						sanitize_text_field( (string) $transaction_id ),
						$payment_method
					);
					self::update_donation_log( $donation, $message );

					// Update donation status to complete
					$donation->update_status( 'charitable-completed' );

					return;
				} else {
					$payment_status      = isset( $response['status'] ) ? sanitize_text_field( (string) $response['status'] ) : '';
					$last_payment_status = get_post_meta( $donation->ID, '_chip_last_payment_status', true );

					if ( $last_payment_status !== $payment_status ) {
						$message = sprintf(
							__( 'CHIP payment status: %s', 'chip-for-wpcharitable' ),
							$payment_status
						);
						self::update_donation_log( $donation, $message );
						update_post_meta( $donation->ID, '_chip_last_payment_status', $payment_status );
					}

					if ( in_array( $payment_status, array( 'failed', 'cancelled' ), true ) ) {
						$donation->update_status( 'charitable-failed' );
					}

					return;
				}
			} else {
				$response_data = wp_json_encode( $response );
				$message       = sprintf(
					__(
						'Error. Response data: %s',
						'chip-for-wpcharitable'
					),
					is_string( $response_data ) ? sanitize_text_field( $response_data ) : ''
				);
				self::update_donation_log( $donation, $message );
				$donation->update_status( 'charitable-failed' );
				return;
			}
		}

		/**
		 * Get the Gateway Notice
		 */
		public function get_default_gateway_notice() {
			ob_start();

			printf(
				__( 'CHIP is not set as default payment gateway. %sSet as Default%s', 'chip-for-wpcharitable' ),
				'<a href="#" class="button" data-change-default-gateway>',
				'</a>'
			) ?>

			<script>
				(function ($) {
					$('[data-change-default-gateway]').on('click', function () {
						var $this = $(this);

						$.ajax({
							type: "POST",
							data: {
								action: 'charitable_change_gateway_to_chip',
								_nonce: "<?php echo wp_create_nonce( 'chip_gateway_change' ) ?>"
							},

							url: ajaxurl,
							success: function (response) {
								// console.log(response);
								if (response.success) {
									$this.parents('.notice').first().slideUp();
								}
							},
							error: function (response) {
								// console.log(response);
							}
						});
					})
				})(jQuery);
			</script>

			<?php
			return ob_get_clean();
		}

		/**
		 * Change the default gateway to CHIP
		 */
		public static function change_gateway_to_chip() {
			if ( ! wp_verify_nonce( $_REQUEST['_nonce'], 'chip_gateway_change' ) ) {
				wp_send_json_error();
			}

			$settings = get_option( 'charitable_settings' );
			$settings['default_gateway'] = "chip";
			$updated = update_option( 'charitable_settings', $settings );

			wp_send_json( array( 'success' => $updated ) );
			wp_die();
		}

		/**
		 * Return the HTML for the currency notice.
		 *
		 * @return  string
		 * @access  public
		 * @since   1.0.0
		 */
		public function get_currency_notice() {
			ob_start();

			?>
			<?php
			printf(
				__( 'CHIP only accepts payments in Malaysian Ringgit. %sChange Now%s', 'chip-for-wpcharitable' ),
				'<a href="#" class="button" data-change-currency-to-myr>',
				'</a>'
			)

				?>
			<script>
				(function ($) {
					$('[data-change-currency-to-myr]').on('click', function () {
						var $this = $(this);

						$.ajax({
							type: "POST",
							data: {
								action: 'charitable_change_currency_to_myr',
								_nonce: "<?php echo wp_create_nonce( 'chip_currency_change' ) ?>"
							},
							url: ajaxurl,
							success: function (response) {
								// console.log(response);

								if (response.success) {
									$this.parents('.notice').first().slideUp();
								}
							},
							error: function (response) {
								// console.log(response);
							}
						});
					})
				})(jQuery);
			</script>
			<?php
			return ob_get_clean();
		}

		/**
		 * Change the currency to MYR.
		 *
		 * @return  void
		 * @access  public
		 * @static
		 * @since   1.0.0
		 */
		public static function change_currency_to_myr() {
			if ( ! wp_verify_nonce( $_REQUEST['_nonce'], 'chip_currency_change' ) ) {
				wp_send_json_error();
			}

			$settings = get_option( 'charitable_settings' );
			$settings['currency'] = 'MYR';
			$updated = update_option( 'charitable_settings', $settings );

			wp_send_json( array( 'success' => $updated ) );
			wp_die();
		}
		/*
		 * Listen to CHIP Callback & Return
		 */

		public static function callback_listener() {
			new Charitable_Gateway_Chip_Callback_Listener;
		}

		/**
		 * Set email field as required
		 */
		public static function set_email_field_required( $fields ) {
			$fields['email']['required'] = true;
			return $fields;
		}

		/**
		 *  Lock row
		 */
		public static function lock( $donation_id ) {
			$GLOBALS['wpdb']->get_results( "SELECT GET_LOCK('charitable_chip_payment_$donation_id', 5);" );
		}
	}
} // End class_exists check

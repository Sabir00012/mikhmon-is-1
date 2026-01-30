<?php
/*
 * Plugin Name: Sector71 Payment Gateway
 * Plugin URI: https://sector71.codes/
 * Description: Accept payments from bKash, Nagad, Rocket and all BD payment methods via Sector71.
 * Author: Sector71
 * Author URI: https://sector71.codes/
 * Version: 1.2.0
 * Requires at least: 5.2
 * Requires PHP: 7.2
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: sector71pay
 */

/*
 * This action hook registers our PHP class as a WooCommerce payment gateway
 */
add_action('plugins_loaded', 'sector71_init_gateway_class');

function sector71_init_gateway_class()
{
    if (!class_exists('WC_Payment_Gateway')) return;

    class WC_Sector71_Gateway extends WC_Payment_Gateway
    {
        public function __construct()
        {
            $this->id = 'sector71';
            $this->icon = 'https://sector71.codes/public/assets/img/logo.png';
            $this->has_fields = false;
            $this->method_title = __('Sector71 Payment', 'sector71pay');
            $this->method_description = __('Accept payments via Sector71 - bKash, Nagad, Rocket & more', 'sector71pay');

            $this->supports = array('products');

            $this->init_form_fields();
            $this->init_settings();

            $this->title = $this->get_option('title');
            $this->description = $this->get_option('description');
            $this->enabled = $this->get_option('enabled');

            add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
            add_action('woocommerce_api_' . strtolower(get_class($this)), array($this, 'handle_webhook'));
        }

        public function init_form_fields()
{
    $this->form_fields = array(
        'enabled' => array(
            'title'       => 'Enable/Disable',
            'label'       => 'Enable Sector71 Payment',
            'type'        => 'checkbox',
            'description' => '',
            'default'     => 'no'
        ),
        'title' => array(
            'title'       => 'Title',
            'type'        => 'text',
            'description' => 'This controls the title which the user sees during checkout.',
            'default'     => 'Sector71 Payment',
            'desc_tip'    => true,
        ),
        'apikeys' => array(
            'title'       => 'API Key',
            'type'        => 'text',
            'description' => 'Enter your Sector71 API Key from API credentials',
            'default'     => '',
            'desc_tip'    => true,
        ),
        'secret_key' => array(
            'title'       => 'Secret Key',
            'type'        => 'text',
            'description' => 'Enter your Sector71 Secret Key from API credentials',
            'default'     => '',
            'desc_tip'    => true,
        ),
        'brand_key' => array(
            'title'       => 'Brand Key',
            'type'        => 'text',
            'description' => 'Enter your Sector71 Brand Key from Brands',
            'default'     => '',
            'desc_tip'    => true,
        ),
        'currency_rate' => array(
            'title'       => 'USD to BDT Rate',
            'type'        => 'number',
            'description' => 'Conversion rate if your store uses USD',
            'default'     => '110',
            'desc_tip'    => true,
        ),
        'is_digital' => array(
            'title'       => 'Enable/Disable Digital product',
            'label'       => 'Enable Digital product auto-completion',
            'type'        => 'checkbox',
            'description' => 'Mark orders as completed immediately for digital products',
            'default'     => 'no'
        ),
        'payment_site' => array(
            'title'             => 'Payment Site URL',
            'type'              => 'text',
            'description'       => 'Sector71 payment gateway URL',
            'default'           => 'https://pay.sector71.codes/',
            'desc_tip'          => true,
            'custom_attributes' => array(
                'readonly' => 'readonly'
            ),
        ),
    );
}


        public function process_payment($order_id)
        {
            global $woocommerce;
            $order = wc_get_order($order_id);
            $current_user = wp_get_current_user();

            $subtotal = WC()->cart->subtotal;
            $shipping_total = WC()->cart->get_shipping_total();
            $fees = WC()->cart->get_fee_total();
            $discount_excl_tax_total = WC()->cart->get_cart_discount_total();
            $discount_tax_total = WC()->cart->get_cart_discount_tax_total();
            $discount_total = $discount_excl_tax_total + $discount_tax_total;
            $total = $subtotal + $shipping_total + $fees - $discount_total;

            if ($order->get_currency() == 'USD') {
                $total = $total * $this->get_option('currency_rate');
            }

            if ($order->get_status() != 'completed') {
                $order->update_status('pending', __('Customer is being redirected to Sector71 Payment', 'sector71pay'));
            }

            $data = array(
                "cus_name"    => $current_user->user_firstname . ' ' . $current_user->user_lastname,
                "cus_email"   => $current_user->user_email,
                "amount"      => number_format($total, 2, '.', ''),
                "success_url" => $this->get_return_url($order) . '&order_id=' . $order->get_id(),
                "cancel_url"  => wc_get_checkout_url(),
                "metadata"    => json_encode(array(
                    "order_id" => $order->get_id(),
                    "phone"    => $order->get_billing_phone()
                ))
            );

            $header = array(
                "api" => $this->get_option('apikeys'),
                "secret" => $this->get_option('secret_key'),
                "brand" => $this->get_option('brand_key'),
                "url" => $this->get_option('payment_site') . "api/payment/create"
            );

            $response = $this->create_payment($data, $header);

            $data = json_decode($response, true);

            if (isset($data['status']) && $data['status'] === false) {
                wc_add_notice(__('Payment Error: ', 'sector71pay') . $data['message'], 'error');
                return;
            }

            return array(
                'result'   => 'success',
                'redirect' => $data['payment_url']
            );
        }

        public function create_payment($data = "", $header = '')
        {
            $headers = array(
                'Content-Type: application/json',
                'API-KEY: ' . $header['api'],
                'SECRET-KEY: ' . $header['secret'],
                'BRAND-KEY: ' . $header['brand']
            );
            $url = $header['url'];
            $curl = curl_init();
            $data = json_encode($data);

            curl_setopt_array($curl, array(
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => $data,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_VERBOSE => true
            ));
            curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);

            $response = curl_exec($curl);
            curl_close($curl);
            return $response;
        }

        public function update_order_status($order)
        {
            $transactionId = $_REQUEST['transactionId'];
            $data = array(
                "transaction_id" => $transactionId,
            );
            $header = array(
                "api" => $this->get_option('apikeys'),
                "secret" => $this->get_option('secret_key'),
                "brand" => $this->get_option('brand_key'),
                "url" => $this->get_option('payment_site') . "api/payment/verify"
            );

            $response = $this->create_payment($data, $header);
            $data = json_decode($response, true);

            if ($order->get_status() != 'completed') {
                if (isset($data['status']) && $data['status'] == "COMPLETED") {
                    $transaction_id = $data['transaction_id'];
                    $amount = $data['amount'];
                    $payment_method = isset($data['payment_method']) ? $data['payment_method'] : 'sector71';
                    $cus_email = $data['cus_email'];

                    if ($this->get_option('is_digital') === 'yes') {
                        $order->update_status('completed', __("Sector71 payment successfully completed. Method: {$payment_method}, Amount: {$amount}, Transaction ID: {$transaction_id}, Email: {$cus_email}", 'sector71pay'));
                        $order->reduce_order_stock();
                        $order->add_order_note(__('Payment completed via Sector71. Transaction ID: ' . $transaction_id, 'sector71pay'));
                        $order->payment_complete($transaction_id);
                    } else {
                        $order->update_status('processing', __("Sector71 payment successfully processed. Method: {$payment_method}, Amount: {$amount}, Transaction ID: {$transaction_id}, Email: {$cus_email}", 'sector71pay'));
                        $order->reduce_order_stock();
                        $order->payment_complete($transaction_id);
                    }
                    return true;
                } elseif (isset($data['status']) && $data['status'] == "PENDING") {
                    $order->update_status('on-hold', __('Sector71 payment is pending. Please check manually.', 'sector71pay'));
                    return true;
                } else {
                    $order->update_status('failed', __('Sector71 payment failed or transaction not found. Please check manually.', 'sector71pay'));
                    return true;
                }
            }
        }

        public function handle_webhook()
        {
            $order_id = isset($_GET['order_id']) ? $_GET['order_id'] : null;
            
            if (!$order_id && isset($_REQUEST['transactionId'])) {
                // Try to get order_id from metadata if available
                $transactionId = $_REQUEST['transactionId'];
                $data = array("transaction_id" => $transactionId);
                $header = array(
                    "api" => $this->get_option('apikeys'),
                    "secret" => $this->get_option('secret_key'),
                    "brand" => $this->get_option('brand_key'),
                    "url" => $this->get_option('payment_site') . "api/payment/verify"
                );
                
                $response = $this->create_payment($data, $header);
                $result = json_decode($response, true);
                
                if (isset($result['metadata'])) {
                    $metadata = json_decode($result['metadata'], true);
                    $order_id = isset($metadata['order_id']) ? $metadata['order_id'] : null;
                }
            }
            
            if ($order_id) {
                $order = wc_get_order($order_id);
                if ($order) {
                    $this->update_order_status($order);
                }
            }

            status_header(200);
            echo json_encode(['message' => 'Webhook received and processed.']);
            exit();
        }
    }

    function sector71_add_gateway_class($gateways)
    {
        $gateways[] = 'WC_Sector71_Gateway';
        return $gateways;
    }
    add_filter('woocommerce_payment_gateways', 'sector71_add_gateway_class');
}

function sector71_handle_webhook()
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $transactionId = $_REQUEST['transactionId'];
        $data = array(
            "transaction_id" => $transactionId,
        );
        $header = array(
            "api" => get_option('woocommerce_sector71_settings')['apikeys'],
            "secret" => get_option('woocommerce_sector71_settings')['secret_key'],
            "brand" => get_option('woocommerce_sector71_settings')['brand_key'],
            "url" => get_option('woocommerce_sector71_settings')['payment_site'] . "api/payment/verify"
        );

        $response = create_payment($data, $header);
        $data = json_decode($response, true);

        if (isset($_GET['success1']) && isset($data['status']) && $data['status'] == "COMPLETED") {
            $order_id = $_GET['success1'];
            $order = wc_get_order($order_id);

            if ($order) {
                $order->update_status('completed', __('Payment confirmed via webhook.', 'sector71pay'));
                $order->reduce_order_stock();
                $order->payment_complete($data['transaction_id']);
            }
        }
    }

    status_header(200);
    echo json_encode(['message' => 'Webhook received and processed.']);
    exit();
}

add_action('rest_api_init', function () {
    register_rest_route('sector71/v1', '/webhook', array(
        'methods' => 'POST',
        'callback' => 'sector71_handle_webhook',
        'permission_callback' => '__return_true'
    ));
});

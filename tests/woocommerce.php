<?php

define('ABSPATH', __DIR__);

#[AllowDynamicProperties]
class WC_Payment_Gateway
{
    public function init_settings() {}
    public function get_option($key, $default = '') { return $key === 'api_key' ? 'fixture' : $default; }
    public function get_return_url($order) { return 'https://example.org/return'; }
}

function add_action(...$args) {}
function wc_add_notice(...$args) {}
function wc_get_order($id) { return $GLOBALS['order']; }
function sanitize_text_field($value) { return strip_tags($value); }
function WC() { return new class { public function api_request_url($endpoint) { return 'https://example.org/wc-api/' . $endpoint; } }; }
function wp_json_encode($value) { return json_encode($value); }
function is_wp_error($value) { return false; }
function wp_remote_retrieve_response_code($value) { return $value[0]; }
function wp_remote_retrieve_body($value) { return json_encode($value[1]); }
function wp_remote_request($url, $args)
{
    $GLOBALS['requests'][] = [$url, $args];
    return array_shift($GLOBALS['responses']);
}
class WP_Error
{
    public function __construct(public $code, public $message) {}
}

require __DIR__ . '/../shared/Checkout.php';
require __DIR__ . '/../woocommerce/paysum-woocommerce/Gateway.php';

$wpdb = new class {
    public $prefix = 'test';
    public function prepare(...$args) { return $args[0]; }
    public function get_var($sql) { return 1; }
};
$order = new class {
    public $session = '';
    public $paid = false;
    public function needs_payment() { return !$this->paid; }
    public function get_payment_method() { return 'paysum'; }
    public function get_id() { return 12; }
    public function get_meta($name) { return $this->session; }
    public function get_currency() { return 'USD'; }
    public function get_total() { return '29.90'; }
    public function get_transaction_id() { return $this->paid ? $this->session : ''; }
    public function get_refunds()
    {
        return [
            new class {
                public function get_refunded_payment() { return true; }
                public function get_amount() { return '5.00'; }
            },
            new class {
                public function get_refunded_payment() { return false; }
                public function get_amount() { return '3.00'; }
            },
        ];
    }
    public function get_order_number() { return '12'; }
    public function get_checkout_payment_url() { return 'https://example.org/pay'; }
    public function add_meta_data($key, $value) {}
    public function update_meta_data($key, $value) { $this->session = $value; }
    public function save() {}
    public function payment_complete($id) { return $this->paid = $id === $this->session; }
};
$id = 'cs_' . str_repeat('b', 32);
$fixture = ['id' => $id, 'url' => "https://demo.mypaysum.io/checkout?session=$id", 'currency' => 'USD', 'total_amount' => '29.90'];
$responses = [
    [201, $fixture],
    [200, $fixture + ['status' => 'pending', 'client_reference_id' => 'woo:12']],
    [200, $fixture + ['status' => 'completed', 'client_reference_id' => 'woo:12']],
];
$gateway = new \Paysum\WooCommerce\Gateway();
if (!in_array('refunds', $gateway->supports, true) || !($gateway->process_refund(12, 1) instanceof WP_Error) || !empty($requests)) {
    throw new RuntimeException('An unpaid order must never reach the refund endpoint.');
}
$first = $gateway->process_payment(12);
$second = $gateway->process_payment(12);
$third = $gateway->process_payment(12);
$request = json_decode($requests[0][1]['body'], true);
if ($first !== ['result' => 'success', 'redirect' => $fixture['url']] || $second !== $first
    || !$order->paid || $third['redirect'] !== 'https://example.org/return'
    || $request['line_items'][0]['price'] !== 29.9 || !$request['disable_coupons']
    || array_column(array_column($requests, 1), 'method') !== ['POST', 'GET', 'GET']) {
    throw new RuntimeException('WooCommerce checkout check failed.');
}
echo "WooCommerce checkout checks passed.\n";
$responses = [
    [200, ['id' => 're_test', 'status' => 'succeeded', 'amount' => 3, 'currency' => 'USD']],
    [409, ['message' => 'Check this refund in Stripe before retrying.']],
];
$success = $gateway->process_refund(12, '3.00');
$pending = $gateway->process_refund(12, '3.00');
$refundRequest = json_decode($requests[3][1]['body'], true);
if ($success !== true || !($pending instanceof WP_Error)
    || $pending->message !== 'Check this refund in Stripe before retrying.'
    || !str_ends_with($requests[3][0], "/$id/refund")
    || $refundRequest !== ['amount' => '3.00', 'previous_amount' => '5.00', 'currency' => 'USD', 'client_reference_id' => 'woo:12']) {
    throw new RuntimeException('WooCommerce refund check failed.');
}
foreach ([0, -1, '3.009', 'bad', INF] as $invalid) {
    if (!($gateway->process_refund(12, $invalid) instanceof WP_Error) || count($requests) !== 5) {
        throw new RuntimeException('The gateway must not silently round or submit an invalid amount.');
    }
}
$receipt = ['id' => 're_full', 'status' => 'succeeded', 'amount' => 24.9, 'currency' => 'USD'];
$responses = [[200, $receipt]];
if ($gateway->process_refund(12) !== true || json_decode($requests[5][1]['body'], true)['amount'] !== '24.90') {
    throw new RuntimeException('Full refund must exclude prior payment refunds.');
}
foreach ([['id' => 're_'], ['status' => 'pending'], ['amount' => 24], ['amount' => '24.90usd'], ['currency' => 'EUR']] as $mismatch) {
    $responses = [[200, $mismatch + $receipt]];
    if (!($gateway->process_refund(12) instanceof WP_Error)) {
        throw new RuntimeException('A mismatched receipt must not confirm a refund.');
    }
}
echo "WooCommerce refund checks passed.\n";

// The initial session may exist even though WooCommerce saw a timeout.
$order->paid = false;
$order->session = '';
$requests = [];
$nextId = 'cs_' . str_repeat('c', 32);
$responses = [
    [504, []],
    [200, $fixture + ['status' => 'pending']],
    [200, $fixture + ['status' => 'expired', 'client_reference_id' => 'woo:12']],
    [201, ['id' => $nextId, 'url' => "https://demo.mypaysum.io/checkout?session=$nextId", 'status' => 'pending'] + $fixture],
];
$lost = $gateway->process_payment(12);
$retried = $gateway->process_payment(12);
$replacement = $gateway->process_payment(12);
$attempt = $requests[0][1]['headers']['Idempotency-Key'] ?? '';
if ($lost['result'] !== 'failure' || $retried !== ['result' => 'success', 'redirect' => $fixture['url']]
    || $attempt === '' || $attempt !== ($requests[1][1]['headers']['Idempotency-Key'] ?? null)
    || isset($requests[2][1]['headers']['Idempotency-Key'])
    || $attempt === ($requests[3][1]['headers']['Idempotency-Key'] ?? $attempt)
    || $replacement['result'] !== 'success' || $order->session !== $nextId || $responses) {
    throw new RuntimeException('An uncertain checkout should reuse its key until expiry or cancellation.');
}
echo "WooCommerce timeout, replay and replacement passed.\n";

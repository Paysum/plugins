<?php

namespace Paysum\WooCommerce;

use Paysum\Checkout\Checkout;

defined('ABSPATH') || exit;

final class Gateway extends \WC_Payment_Gateway
{
    public function __construct()
    {
        $this->id = 'paysum';
        $this->method_title = 'Paysum';
        $this->method_description = 'Send customers to Paysum to pay for their order.';
        $this->supports = ['products', 'refunds'];
        $this->form_fields = [
            'enabled' => ['title' => 'Enable Paysum', 'type' => 'checkbox', 'default' => 'no'],
            'title' => ['title' => 'Title', 'type' => 'text', 'default' => 'Pay with Paysum'],
            'api_key' => ['title' => 'Store API key', 'type' => 'password'],
            'webhook_secret' => ['title' => 'Webhook signing secret', 'type' => 'password'],
        ];
        $this->init_settings();
        $this->enabled = $this->get_option('enabled', 'no');
        $this->title = $this->get_option('title', 'Pay with Paysum');
        add_action('woocommerce_update_options_payment_gateways_paysum', [$this, 'process_admin_options']);
    }

    public function is_available()
    {
        return parent::is_available() && $this->get_option('api_key') && $this->get_option('webhook_secret');
    }

    private function request(string $method, string $id = '', array $body = [], int $expected = 0, string $attempt = ''): array
    {
        $args = [
            'method' => $method, 'timeout' => 15, 'redirection' => 0,
            'headers' => ['Authorization' => 'Bearer ' . $this->get_option('api_key'), 'Content-Type' => 'application/json'],
        ];
        if ($attempt !== '') {
            $args['headers']['Idempotency-Key'] = $attempt;
        }
        if ($body) {
            $args['body'] = wp_json_encode($body);
        }
        $result = wp_remote_request(Checkout::ENDPOINT . ($id === '' ? '' : '/' . $id), $args);
        if (is_wp_error($result)) {
            throw new \RuntimeException('Paysum did not accept the request.');
        }
        $data = json_decode(wp_remote_retrieve_body($result), true);
        $status = wp_remote_retrieve_response_code($result);
        if ($status !== ($expected ?: ($method === 'POST' ? 201 : 200)) && !($attempt !== '' && $status === 200)) {
            $message = $expected && is_array($data) && is_string($data['message'] ?? null)
                ? sanitize_text_field($data['message']) : 'Paysum did not accept the request.';
            throw new \RuntimeException($message);
        }
        if (!is_array($data)) {
            throw new \RuntimeException('Paysum returned an invalid response.');
        }
        return $data;
    }

    private function locked(int $id, callable $action)
    {
        global $wpdb;
        $lock = 'paysum:' . substr(hash('sha256', $wpdb->prefix . ':' . $id), 0, 40);
        if ((int) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, %d)', $lock, 5)) !== 1) {
            throw new \RuntimeException('Order is in use.');
        }
        try {
            return $action();
        } finally {
            $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
        }
    }

    public function process_payment($order_id)
    {
        try {
            return $this->locked((int) $order_id, function () use ($order_id) {
                $order = wc_get_order($order_id);
                if (!$order || !$order->needs_payment() || $order->get_payment_method() !== $this->id) {
                    throw new \RuntimeException('Order is not payable.');
                }
                $ref = 'woo:' . $order->get_id();
                $id = $order->get_meta('_paysum_session');
                if (Checkout::sessionId($id)) {
                    $session = $this->request('GET', $id);
                    $status = $session['status'] ?? '';
                    $matches = ($session['id'] ?? '') === $id
                        && Checkout::matches($session, $ref, $order->get_currency(), $order->get_total());
                    if ($status === 'completed' && $matches && $order->payment_complete($id)) {
                        return ['result' => 'success', 'redirect' => $this->get_return_url($order)];
                    }
                    if ($status === 'pending' && $matches
                        && Checkout::url($session['url'] ?? null, $id)) {
                        return ['result' => 'success', 'redirect' => $session['url']];
                    }
                    if (!$matches || !in_array($status, ['expired', 'cancelled'], true)) {
                        throw new \RuntimeException('The existing checkout must be reconciled before retrying.');
                    }
                }
                if ((float) $order->get_total() <= 0) {
                    throw new \RuntimeException('Order total must be positive.');
                }
                $callback = WC()->api_request_url('paysum');
                $attempt = Checkout::attemptKey($callback, $ref, Checkout::sessionId($id) ? $id : '');
                $session = $this->request('POST', '', [
                    'line_items' => [['name' => 'Order #' . $order->get_order_number(), 'price' => (float) $order->get_total(), 'quantity' => 1]],
                    'client_reference_id' => $ref,
                    'success_url' => $this->get_return_url($order),
                    'cancel_url' => $order->get_checkout_payment_url(),
                    'webhook_url' => $callback,
                    'disable_coupons' => true,
                    'disable_gift_cards' => true,
                ], 0, $attempt);
                $previous = $id;
                $id = $session['id'] ?? '';
                if (!Checkout::url($session['url'] ?? null, $id)
                    || !Checkout::matches($session + ['client_reference_id' => $ref], $ref, $order->get_currency(), $order->get_total())) {
                    throw new \RuntimeException('The Paysum store currency must match the order currency.');
                }
                if (Checkout::sessionId($previous)) {
                    $order->add_meta_data('_paysum_previous_session', $previous);
                }
                $order->update_meta_data('_paysum_session', $id);
                $order->save();
                if (($session['status'] ?? 'pending') !== 'pending') {
                    // Keep the ID for the normal verified GET path on the next attempt.
                    throw new \RuntimeException('Reconcile this checkout before retrying.');
                }
                return ['result' => 'success', 'redirect' => $session['url']];
            });
        } catch (\RuntimeException $e) {
            wc_add_notice('Paysum could not open checkout. Check the payment status before trying again.', 'error');
            return ['result' => 'failure'];
        }
    }

    public function process_refund($order_id, $amount = null, $reason = '')
    {
        try {
            return $this->locked((int) $order_id, function () use ($order_id, $amount) {
                $order = wc_get_order($order_id);
                $id = $order ? $order->get_transaction_id() : '';
                if (!$order || $order->get_payment_method() !== $this->id || !Checkout::sessionId($id)) {
                    throw new \RuntimeException('This order has no completed Paysum checkout.');
                }
                $previous = 0.0;
                foreach ($order->get_refunds() as $refund) {
                    if ($refund->get_refunded_payment()) {
                        $previous += (float) $refund->get_amount();
                    }
                }
                $amount = $amount ?? ((float) $order->get_total() - $previous);
                if (!is_numeric($amount) || !is_finite((float) $amount) || (float) $amount <= 0) {
                    throw new \RuntimeException('Enter a positive refund amount.');
                }
                $currency = $order->get_currency();
                $digits = $currency === 'JPY' ? 0 : 2;
                foreach ([$previous, (float) $amount] as $value) {
                    if (abs(round($value, $digits) - $value) > 0.0000001) {
                        throw new \RuntimeException('Check the amount and decimal places for the order currency.');
                    }
                }
                $result = $this->request('POST', $id . '/refund', [
                    'amount' => number_format((float) $amount, 2, '.', ''),
                    'previous_amount' => number_format($previous, 2, '.', ''),
                    'currency' => $currency,
                    'client_reference_id' => 'woo:' . $order->get_id(),
                ], 200);
                if (($result['status'] ?? '') !== 'succeeded' || ($result['currency'] ?? '') !== $currency
                    || !is_numeric($result['amount'] ?? null) || abs((float) $result['amount'] - (float) $amount) > 0.0000001
                    || !is_string($result['id'] ?? null) || !preg_match('/^re_[A-Za-z0-9]+$/D', $result['id'])) {
                    throw new \RuntimeException('Paysum could not confirm the Stripe refund. Check Stripe before retrying.');
                }
                return true;
            });
        } catch (\RuntimeException $error) {
            return new \WP_Error('paysum_refund_failed', $error->getMessage());
        }
    }

    public function webhook(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            wp_send_json([], 405);
        }
        $secret = (string) $this->get_option('webhook_secret');
        $event = Checkout::event(file_get_contents('php://input', false, null, 0, 262145) ?: '', (string) ($_SERVER['HTTP_X_WEBHOOK_SIGNATURE'] ?? ''), $secret);
        if (!$event) {
            wp_send_json([], 401);
        }
        $id = $event['data']['id'] ?? '';
        $ref = $event['data']['client_reference_id'] ?? '';
        if (($event['event'] ?? '') !== 'checkout.session.completed' || !Checkout::sessionId($id)
            || !is_string($ref) || !preg_match('/^woo:([1-9][0-9]{0,17})$/D', $ref, $m)) {
            wp_send_json([], 200);
        }
        try {
            $status = $this->locked((int) $m[1], function () use ($m, $id, $ref) {
                $order = wc_get_order((int) $m[1]);
                if (!$order || $order->get_payment_method() !== $this->id) {
                    return 404;
                }
                $previous = array_map(static function ($meta) {
                    return $meta->get_data()['value'];
                }, (array) $order->get_meta('_paysum_previous_session', false));
                if ($order->get_meta('_paysum_session') !== $id && !in_array($id, $previous, true)) {
                    return 404;
                }
                if ($order->is_paid()) {
                    if ($order->get_transaction_id() !== $id) {
                        return 409;
                    }
                    return 200;
                }
                if (!$order->needs_payment()) {
                    return 409;
                }
                $session = $this->request('GET', $id);
                if (($session['id'] ?? '') !== $id || ($session['status'] ?? '') !== 'completed'
                    || !Checkout::matches($session, $ref, $order->get_currency(), $order->get_total())) {
                    return 409;
                }
                return $order->payment_complete($id) ? 200 : 503;
            });
        } catch (\RuntimeException $e) {
            $status = 503;
        }
        wp_send_json([], $status);
    }
}

<?php
/**
 * GoPapss Payment Gateway Processor
 * Developer: Oakwood Advansio (www.oakwoodadvansio.com)
 *
 * This single file handles both:
 *   1. Payment initiation - when the customer places an order at checkout
 *   2. Payment callback   - when GoPapss POSTs the result back to the store
 *
 * This is the correct CS-Cart pattern. Both contexts live in one file.
 * CS-Cart sets the PAYMENT_NOTIFICATION constant for the callback context.
 *
 * -----------------------------------------------------------------------
 * PLACEHOLDERS - replace these when you receive GoPapss API details
 * -----------------------------------------------------------------------
 *   GOPAPSS_API_BASE_URL   - Live API base URL from GoPapss
 *   GOPAPSS_SANDBOX_URL    - Sandbox/test API base URL from GoPapss
 *   GOPAPSS_INITIATE_PATH  - Endpoint path to create/initiate a payment
 *   GOPAPSS_VERIFY_PATH    - Endpoint path to verify payment status
 * -----------------------------------------------------------------------
 */

if (!defined('BOOTSTRAP')) { die('Access denied'); }

// -----------------------------------------------------------------------
// PLACEHOLDERS: Replace with real GoPapss API URLs when available
// -----------------------------------------------------------------------
if (!defined('GOPAPSS_LIVE_URL')) {
    define('GOPAPSS_LIVE_URL', 'https://GOPAPSS_API_BASE_URL');
}
if (!defined('GOPAPSS_SANDBOX_URL')) {
    define('GOPAPSS_SANDBOX_URL', 'https://GOPAPSS_SANDBOX_URL');
}
if (!defined('GOPAPSS_INITIATE_PATH')) {
    define('GOPAPSS_INITIATE_PATH', '/GOPAPSS_INITIATE_PATH');
}
if (!defined('GOPAPSS_VERIFY_PATH')) {
    define('GOPAPSS_VERIFY_PATH', '/GOPAPSS_VERIFY_PATH');
}
// -----------------------------------------------------------------------


// ===================================================================
// CALLBACK CONTEXT
// GoPapss POSTs to this file after payment is completed.
// CS-Cart sets PAYMENT_NOTIFICATION when routing a callback here.
// ===================================================================
if (defined('PAYMENT_NOTIFICATION')) {

    $raw_body      = file_get_contents('php://input');
    $callback_data = json_decode($raw_body, true);

    // Fallback: if GoPapss sends form POST instead of JSON
    if (empty($callback_data) || !is_array($callback_data)) {
        $callback_data = $_POST;
        $raw_body      = http_build_query($_POST);
    }

    // Log the raw callback for debugging
    fn_log_event('orders', 'status', array(
        'order_id' => 0,
        'status'   => 'gopapss_callback_received: ' . substr($raw_body, 0, 300),
    ));

    // $processor_data is available in this scope, provided by CS-Cart
    $secret_key = !empty($processor_data['params']['secret_key'])
                    ? $processor_data['params']['secret_key']
                    : '';

    if (empty($secret_key)) {
        header('HTTP/1.1 500 Internal Server Error');
        exit('Secret key not configured');
    }

    // -----------------------------------------------------------------------
    // PLACEHOLDER: Replace 'signature' with the real field name GoPapss sends.
    // Replace hash_hmac logic with the real verification method from GoPapss docs.
    // -----------------------------------------------------------------------
    $received_signature = !empty($callback_data['signature'])
                            ? $callback_data['signature']
                            : '';

    $expected_signature = hash_hmac('sha256', $raw_body, $secret_key);

    if (!hash_equals($expected_signature, $received_signature)) {
        fn_log_event('orders', 'status', array(
            'order_id' => 0,
            'status'   => 'gopapss_callback: signature verification failed',
        ));
        header('HTTP/1.1 400 Bad Request');
        exit('Invalid signature');
    }
    // -----------------------------------------------------------------------

    // -----------------------------------------------------------------------
    // PLACEHOLDER: Replace the field names below with the real ones from GoPapss.
    // -----------------------------------------------------------------------
    $order_id       = !empty($callback_data['order_id'])       ? (int) $callback_data['order_id']  : 0;
    $payment_status = !empty($callback_data['status'])         ? $callback_data['status']           : '';
    $transaction_id = !empty($callback_data['transaction_id']) ? $callback_data['transaction_id']   : '';
    // -----------------------------------------------------------------------

    if (empty($order_id)) {
        header('HTTP/1.1 400 Bad Request');
        exit('Missing order ID');
    }

    $order_info = fn_get_order_info($order_id);

    if (empty($order_info)) {
        fn_log_event('orders', 'status', array(
            'order_id' => $order_id,
            'status'   => 'gopapss_callback: order not found',
        ));
        header('HTTP/1.1 404 Not Found');
        exit('Order not found');
    }

    // -----------------------------------------------------------------------
    // PLACEHOLDER: Replace 'success' and 'completed' with real status strings
    // that GoPapss sends in their callback payload.
    // -----------------------------------------------------------------------
    if ($payment_status === 'success' || $payment_status === 'completed') {

        fn_change_order_status($order_id, 'P');

        if (!empty($transaction_id)) {
            db_query(
                "UPDATE ?:orders SET payment_info = ?s WHERE order_id = ?i",
                serialize(array('transaction_id' => $transaction_id)),
                $order_id
            );
        }

        fn_log_event('orders', 'status', array(
            'order_id' => $order_id,
            'status'   => 'gopapss_paid, transaction: ' . $transaction_id,
        ));

    } else {

        fn_change_order_status($order_id, 'F');

        fn_log_event('orders', 'status', array(
            'order_id' => $order_id,
            'status'   => 'gopapss_failed, raw_status: ' . $payment_status,
        ));
    }
    // -----------------------------------------------------------------------

    header('HTTP/1.1 200 OK');
    header('Content-Type: application/json');
    exit(json_encode(array('status' => 'OK')));


// ===================================================================
// PAYMENT INITIATION CONTEXT
// Runs when the customer clicks "Place Order" at checkout.
// $order_info and $processor_data are provided by CS-Cart.
// ===================================================================
} else {

    try {

        $mode       = !empty($processor_data['params']['mode'])       ? $processor_data['params']['mode']       : 'test';
        $api_key    = !empty($processor_data['params']['api_key'])    ? $processor_data['params']['api_key']    : '';
        $secret_key = !empty($processor_data['params']['secret_key']) ? $processor_data['params']['secret_key'] : '';

        if (empty($api_key) || empty($secret_key)) {
            throw new Exception(__('gopapss.error_missing_credentials'));
        }

        $base_url = ($mode === 'live') ? GOPAPSS_LIVE_URL : GOPAPSS_SANDBOX_URL;

        // Guard: stop if URL is still a placeholder
        if (strpos($base_url, 'GOPAPSS_') !== false) {
            throw new Exception(__('gopapss.error_api_not_configured'));
        }

        $order_id       = (int) $order_info['order_id'];
        $amount         = $order_info['total'];
        $currency       = CART_PRIMARY_CURRENCY;
        $customer_email = $order_info['email'];

        $callback_url = fn_url(
            'payment_notification.notify?payment=gopapss_payment',
            AREA,
            'current'
        );
        $return_url = fn_url('checkout.complete', AREA, 'current');

        // -----------------------------------------------------------------------
        // PLACEHOLDER: Adjust field names in $payload to match GoPapss API docs.
        // -----------------------------------------------------------------------
        $payload = array(
            'order_id'     => $order_id,
            'amount'       => $amount,
            'currency'     => $currency,
            'email'        => $customer_email,
            'callback_url' => $callback_url,
            'return_url'   => $return_url,
        );
        // -----------------------------------------------------------------------

        fn_log_event('orders', 'status', array(
            'order_id' => $order_id,
            'status'   => 'gopapss_initiate, amount: ' . $amount . ' ' . $currency,
        ));

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL,            $base_url . GOPAPSS_INITIATE_PATH);
        curl_setopt($ch, CURLOPT_POST,           true);
        curl_setopt($ch, CURLOPT_POSTFIELDS,     json_encode($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT,        30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/json',
            // -----------------------------------------------------------------------
            // PLACEHOLDER: Update auth header to match GoPapss requirements.
            // May be Bearer token, Basic auth, or a custom header like X-Api-Key.
            // -----------------------------------------------------------------------
            'Authorization: Bearer ' . $api_key,
        ));

        $response    = curl_exec($ch);
        $http_status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error  = curl_error($ch);
        curl_close($ch);

        if ($curl_error) {
            throw new Exception('Connection error: ' . $curl_error);
        }

        fn_log_event('orders', 'status', array(
            'order_id' => $order_id,
            'status'   => 'gopapss_api_response, http: ' . $http_status
                            . ', body: ' . substr($response, 0, 300),
        ));

        $response_data = json_decode($response, true);

        // -----------------------------------------------------------------------
        // PLACEHOLDER: Replace 200 with real success HTTP code if different.
        // Replace 'redirect_url' with the real field name GoPapss returns.
        // -----------------------------------------------------------------------
        if ($http_status === 200 && !empty($response_data['redirect_url'])) {
            fn_redirect($response_data['redirect_url']);
        } else {
            throw new Exception('API error. HTTP status: ' . $http_status);
        }
        // -----------------------------------------------------------------------

    } catch (Exception $e) {

        fn_log_event('orders', 'status', array(
            'order_id' => isset($order_id) ? $order_id : 0,
            'status'   => 'gopapss_error: ' . $e->getMessage(),
        ));

        fn_set_notification('E', __('error'), __('gopapss.payment_failed'));
        fn_redirect(fn_url('checkout.cart'));
    }
}

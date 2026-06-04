<?php
/**
 * GoPapss Payment Gateway - Add-on Functions
 * Developer: Oakwood Advansio (www.oakwoodadvansio.com)
 *
 * Registers and removes the GoPapss payment processor in CS-Cart.
 *
 * IMPORTANT NOTES on the payment_processors table fields:
 *
 * processor_script  - filename only (e.g. gopapss_payment.php)
 *                     CS-Cart loads it from app/addons/{addon}/payments/
 *                     when the addon field is set correctly.
 *
 * processor_template - relative path from design/themes/{theme}/templates/
 *                      This is the CHECKOUT template shown to the customer.
 *                      For redirect-based gateways with no customer form,
 *                      use the built-in empty template.
 *
 * admin_template    - filename only (e.g. gopapss_payment.tpl)
 *                     CS-Cart loads it from:
 *                     design/backend/templates/addons/{addon}/views/payments/components/cc_processors/
 *                     when the addon field is set correctly.
 *
 * callback          - Y means this processor handles webhook callbacks.
 *
 * type              - P = redirect-based (Payment page outside the store).
 *
 * addon             - must exactly match the addon id in addon.xml.
 */

if (!defined('BOOTSTRAP')) { die('Access denied'); }

function fn_gopapss_payment_install()
{
    $existing = db_get_field(
        "SELECT processor_id FROM ?:payment_processors WHERE processor_script = ?s",
        'gopapss_payment.php'
    );

    if (!$existing) {
        $data = array(
            'processor'          => 'GoPapss Payment Gateway',
            'processor_script'   => 'gopapss_payment.php',
            'processor_template' => 'views/orders/components/payments/emptypayment.tpl',
            'admin_template'     => 'gopapss_payment.tpl',
            'callback'           => 'Y',
            'type'               => 'P',
            'addon'              => 'gopapss_payment',
        );

        db_query('INSERT INTO ?:payment_processors ?e', $data);
    }
}

function fn_gopapss_payment_uninstall()
{
    db_query(
        "DELETE FROM ?:payment_processors WHERE processor_script = ?s",
        'gopapss_payment.php'
    );
}

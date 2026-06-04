{**
 * GoPapss Payment Gateway - Admin Configuration Template
 * Developer: Oakwood Advansio (www.oakwoodadvansio.com)
 *
 * Shown in: Admin Panel > Administration > Payment Methods > GoPapss > Configure tab
 *
 * CS-Cart loads this file from:
 * design/backend/templates/addons/gopapss_payment/views/payments/components/cc_processors/
 *
 * $processor_params holds the saved values for this payment method.
 * All input names must use payment_data[params][...] for CS-Cart to save them.
 *}

<tr>
    <td class="table-left-column">
        {__("gopapss.mode")}
        <br /><span class="cm-hint">{__("gopapss.mode_tooltip")}</span>
    </td>
    <td class="table-right-column">
        <select name="payment_data[params][mode]" class="input-select">
            <option value="test" {if (!$processor_params.mode || $processor_params.mode == 'test')}selected="selected"{/if}>
                {__("gopapss.mode_test")}
            </option>
            <option value="live" {if $processor_params.mode == 'live'}selected="selected"{/if}>
                {__("gopapss.mode_live")}
            </option>
        </select>
    </td>
</tr>

<tr>
    <td class="table-left-column">
        {__("gopapss.api_key")}
        <br /><span class="cm-hint">{__("gopapss.api_key_tooltip")}</span>
    </td>
    <td class="table-right-column">
        <input type="text"
               name="payment_data[params][api_key]"
               value="{$processor_params.api_key|default:''|escape:'html'}"
               class="input-text"
               autocomplete="off"
               placeholder="{__('gopapss.api_key_placeholder')}" />
    </td>
</tr>

<tr>
    <td class="table-left-column">
        {__("gopapss.secret_key")}
        <br /><span class="cm-hint">{__("gopapss.secret_key_tooltip")}</span>
    </td>
    <td class="table-right-column">
        <input type="password"
               name="payment_data[params][secret_key]"
               value="{$processor_params.secret_key|default:''|escape:'html'}"
               class="input-text"
               autocomplete="off"
               placeholder="{__('gopapss.secret_key_placeholder')}" />
    </td>
</tr>

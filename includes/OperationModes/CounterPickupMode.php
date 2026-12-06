<?php
namespace RMM\OperationModes;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Online-paid counter pickup checkout.
 *
 * Customer authentication is delegated to WooCommerce/My Account so existing
 * SMS login integrations continue to work without a second authentication flow.
 */
class CounterPickupMode {

    const ORDER_TYPE = 'counter_pickup';
    const LOGIN_RETURN_SESSION_KEY = 'rmm_counter_pickup_login_return';

    public function __construct() {
        add_action('template_redirect', [$this, 'redirect_guest_to_account'], 5);
        add_filter('woocommerce_login_redirect', [$this, 'restore_checkout_after_login'], 20, 2);
        add_filter('woocommerce_checkout_fields', [$this, 'filter_checkout_fields'], 30);
        add_filter('woocommerce_cart_needs_shipping', [$this, 'disable_shipping'], 100);
        add_filter('woocommerce_cart_needs_shipping_address', [$this, 'disable_shipping'], 100);
        add_filter('woocommerce_checkout_get_value', [$this, 'prefill_checkout_value'], 20, 2);
        add_filter('woocommerce_available_payment_gateways', [$this, 'filter_payment_gateways'], 100);
        add_action('woocommerce_checkout_process', [$this, 'validate_customer_profile']);
        add_action('woocommerce_checkout_create_order', [$this, 'populate_classic_order'], 20, 2);
        add_action('woocommerce_store_api_checkout_update_order_from_request', [$this, 'populate_store_api_order'], 20, 2);
        add_filter('rest_pre_dispatch', [$this, 'guard_store_api_checkout'], 10, 3);
        add_filter('woocommerce_default_address_fields', [$this, 'relax_default_address_fields'], 30);
        add_filter('woocommerce_get_country_locale', [$this, 'relax_country_locale'], 30);
        add_action('woocommerce_admin_order_data_after_billing_address', [$this, 'display_order_type_in_admin']);
    }

    public static function is_active() {
        return \RMM\OperationModes\ModeManager::get_current_mode() === self::ORDER_TYPE;
    }

    private function is_checkout_page() {
        return function_exists('is_checkout') && is_checkout();
    }

    /**
     * Keep checkout behind the site's existing WooCommerce account/login page.
     */
    public function redirect_guest_to_account() {
        if (!self::is_active() || !is_checkout() || is_order_received_page() || is_user_logged_in()) {
            return;
        }

        $checkout_url = wc_get_checkout_url();
        if (function_exists('WC') && WC()->session) {
            WC()->session->set(self::LOGIN_RETURN_SESSION_KEY, $checkout_url);
        }

        $account_url = wc_get_page_permalink('myaccount');
        if (!$account_url) {
            $account_url = wp_login_url($checkout_url);
        }

        $account_url = add_query_arg([
            'redirect'    => $checkout_url,
            'redirect_to' => $checkout_url,
        ], $account_url);
        wp_safe_redirect($account_url);
        exit;
    }

    public function restore_checkout_after_login($redirect, $user) {
        if (!function_exists('WC') || !WC()->session) {
            return $redirect;
        }

        $return_url = WC()->session->get(self::LOGIN_RETURN_SESSION_KEY);
        if (!$return_url) {
            return $redirect;
        }

        WC()->session->__unset(self::LOGIN_RETURN_SESSION_KEY);
        return wp_validate_redirect($return_url, $redirect);
    }

    /**
     * Show only the customer's name and phone in classic checkout.
     * Email and saved billing details are copied from the account for gateways.
     */
    public function disable_shipping($needs_shipping) {
        return self::is_active() ? false : $needs_shipping;
    }

    public function filter_checkout_fields($fields) {
        if (!self::is_active() || !is_user_logged_in()) {
            return $fields;
        }

        $keep = ['billing_first_name', 'billing_phone'];
        foreach (array_keys($fields['billing'] ?? []) as $key) {
            if (!in_array($key, $keep, true)) {
                unset($fields['billing'][$key]);
            }
        }

        $fields['billing']['billing_first_name'] = [
            'type'        => 'text',
            'label'       => __('نام و نام خانوادگی', 'fondogh-online-menu'),
            'required'    => true,
            'class'       => ['form-row-wide'],
            'priority'    => 10,
        ];
        $fields['billing']['billing_phone'] = [
            'type'        => 'tel',
            'label'       => __('شماره تلفن همراه', 'fondogh-online-menu'),
            'required'    => true,
            'class'       => ['form-row-wide'],
            'priority'    => 20,
        ];

        unset($fields['shipping']);
        return $fields;
    }

    public function prefill_checkout_value($value, $input) {
        if (!self::is_active() || !is_user_logged_in()) {
            return $value;
        }

        $user_id = get_current_user_id();
        if ($input === 'billing_first_name') {
            $first = get_user_meta($user_id, 'billing_first_name', true);
            $last  = get_user_meta($user_id, 'billing_last_name', true);
            $name  = trim($first . ' ' . $last);
            $user = get_userdata($user_id);
            return $name !== '' ? $name : ($user ? $user->display_name : $value);
        }

        if ($input === 'billing_phone') {
            return get_user_meta($user_id, 'billing_phone', true) ?: $value;
        }

        return $value;
    }

    /**
     * Exclude WooCommerce's standard offline methods, while leaving all other
     * active gateways available. Integrations can add custom offline IDs.
     */
    public function filter_payment_gateways($gateways) {
        if (!self::is_active() || !is_array($gateways)) {
            return $gateways;
        }

        $excluded = apply_filters('rmm_counter_pickup_excluded_payment_gateways', [
            'cod',
            'bacs',
            'cheque',
        ]);

        foreach ((array) $excluded as $gateway_id) {
            unset($gateways[$gateway_id]);
        }

        return $gateways;
    }

    public function validate_customer_profile() {
        if (!self::is_active()) {
            return;
        }

        if (!is_user_logged_in()) {
            wc_add_notice(__('برای ثبت سفارش دریافت از کانتر ابتدا وارد حساب کاربری خود شوید.', 'fondogh-online-menu'), 'error');
            return;
        }

        $profile = $this->get_customer_profile();
        if ($profile['name'] === '' || $profile['phone'] === '') {
            wc_add_notice(__('برای ادامه، نام و شماره تلفن همراه را در اطلاعات حساب کاربری خود تکمیل کنید.', 'fondogh-online-menu'), 'error');
        }
    }

    private function get_customer_profile() {
        $user_id = get_current_user_id();
        $user = $user_id ? get_userdata($user_id) : false;

        $first = $user_id ? get_user_meta($user_id, 'billing_first_name', true) : '';
        $last  = $user_id ? get_user_meta($user_id, 'billing_last_name', true) : '';
        $name  = trim($first . ' ' . $last);

        if ($name === '' && $user) {
            $name = trim((string) $user->display_name);
        }

        $phone = $user_id ? get_user_meta($user_id, 'billing_phone', true) : '';
        $email = $user ? $user->user_email : '';
        $country = $user_id ? get_user_meta($user_id, 'billing_country', true) : '';
        $state = $user_id ? get_user_meta($user_id, 'billing_state', true) : '';
        $city = $user_id ? get_user_meta($user_id, 'billing_city', true) : '';
        $address = $user_id ? get_user_meta($user_id, 'billing_address_1', true) : '';
        $postcode = $user_id ? get_user_meta($user_id, 'billing_postcode', true) : '';

        if (function_exists('wc_get_base_location')) {
            $base = wc_get_base_location();
            $country = $country ?: ($base['country'] ?? '');
            $state = $state ?: ($base['state'] ?? '');
        }

        return [
            'name'     => $name,
            'first'    => $first ?: $name,
            'last'     => $last,
            'phone'    => $phone,
            'email'    => $email,
            'country'  => $country,
            'state'    => $state,
            'city'     => $city,
            'address'  => $address,
            'postcode' => $postcode,
        ];
    }

    private function apply_profile_to_order($order) {
        if (!is_object($order) || !method_exists($order, 'update_meta_data') || !is_user_logged_in()) {
            return;
        }

        $profile = $this->get_customer_profile();
        $order->set_customer_id(get_current_user_id());
        $order->set_billing_first_name($profile['first']);
        $order->set_billing_last_name($profile['last']);
        $order->set_billing_phone($profile['phone']);
        $order->set_billing_email($profile['email']);
        $order->set_billing_country($profile['country']);

        // Preserve saved billing data privately for gateways that require it,
        // without asking the customer to re-enter delivery/address fields.
        if ($profile['address'] !== '') {
            $order->set_billing_address_1($profile['address']);
        }
        if ($profile['city'] !== '') {
            $order->set_billing_city($profile['city']);
        }
        if ($profile['state'] !== '') {
            $order->set_billing_state($profile['state']);
        }
        if ($profile['postcode'] !== '') {
            $order->set_billing_postcode($profile['postcode']);
        }

        $order->update_meta_data('_rmm_order_type', self::ORDER_TYPE);
        $order->delete_meta_data('_rmm_table_number');
    }

    public function populate_classic_order($order, $data) {
        if (self::is_active()) {
            $this->apply_profile_to_order($order);
        }
    }

    public function populate_store_api_order($order, $request) {
        if (self::is_active()) {
            if (!is_user_logged_in()) {
                $this->throw_store_api_login_error();
            }
            $profile = $this->get_customer_profile();
            if ($profile['name'] === '' || $profile['phone'] === '') {
                $this->throw_store_api_profile_error();
            }
            $this->apply_profile_to_order($order);
        }
    }

    public function guard_store_api_checkout($result, $server, $request) {
        if (!self::is_active() || !is_object($request) || !method_exists($request, 'get_route')) {
            return $result;
        }

        if (strpos($request->get_route(), '/wc/store/v1/checkout') === 0 && !is_user_logged_in()) {
            return new \WP_Error(
                'rmm_counter_pickup_login_required',
                __('برای ثبت سفارش دریافت از کانتر ابتدا وارد حساب کاربری شوید.', 'fondogh-online-menu'),
                ['status' => 401]
            );
        }

        return $result;
    }

    private function throw_store_api_login_error() {
        $exception_class = '\\Automattic\\WooCommerce\\StoreApi\\Exceptions\\RouteException';
        if (class_exists($exception_class)) {
            throw new $exception_class(
                'rmm_counter_pickup_login_required',
                __('برای ثبت سفارش دریافت از کانتر ابتدا وارد حساب کاربری شوید.', 'fondogh-online-menu'),
                401
            );
        }
    }

    private function throw_store_api_profile_error() {
        $exception_class = '\\Automattic\\WooCommerce\\StoreApi\\Exceptions\\RouteException';
        $message = __('برای ادامه، نام و شماره تلفن همراه را در اطلاعات حساب کاربری خود تکمیل کنید.', 'fondogh-online-menu');
        if (class_exists($exception_class)) {
            throw new $exception_class('rmm_counter_pickup_profile_required', $message, 400);
        }
    }

    public function relax_default_address_fields($fields) {
        if (!self::is_active() || !$this->is_checkout_page()) {
            return $fields;
        }

        foreach (['company', 'address_1', 'address_2', 'city', 'state', 'postcode'] as $key) {
            if (isset($fields[$key])) {
                $fields[$key]['required'] = false;
                $fields[$key]['hidden'] = true;
            }
        }

        return $fields;
    }

    public function relax_country_locale($locale) {
        if (!self::is_active() || !$this->is_checkout_page() || !is_array($locale)) {
            return $locale;
        }

        foreach ($locale as $country => $fields) {
            foreach (['company', 'address_1', 'address_2', 'city', 'state', 'postcode'] as $key) {
                if (isset($locale[$country][$key])) {
                    $locale[$country][$key]['required'] = false;
                    $locale[$country][$key]['hidden'] = true;
                }
            }
        }

        return $locale;
    }

    public function display_order_type_in_admin($order) {
        if (!$order || $order->get_meta('_rmm_order_type') !== self::ORDER_TYPE) {
            return;
        }

        echo '<p><strong>' . esc_html__('نوع سفارش:', 'fondogh-online-menu') . '</strong> ';
        echo esc_html__('دریافت از کانتر (پرداخت آنلاین)', 'fondogh-online-menu') . '</p>';
    }
}

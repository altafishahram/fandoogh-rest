<?php
namespace RMM\OperationModes;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Expire WooCommerce carts after one hour without cart activity.
 *
 * WooCommerce sessions are used for both guests and authenticated customers,
 * so the same timeout applies to both user types.
 */
class CartExpirationManager {

    const SESSION_KEY = 'rmm_cart_last_activity';
    const TTL = 3600;

    public function __construct() {
        // WooCommerce restores its cart during wp_loaded; run after that.
        add_action('wp_loaded', [$this, 'maybe_expire_cart'], 30);

        add_action('woocommerce_add_to_cart', [$this, 'mark_activity'], 10, 6);
        add_action('woocommerce_cart_item_removed', [$this, 'mark_activity'], 10, 2);
        add_action('woocommerce_after_cart_item_quantity_update', [$this, 'mark_activity'], 10, 4);
        add_action('woocommerce_cart_updated', [$this, 'mark_activity']);
        add_action('woocommerce_applied_coupon', [$this, 'mark_activity']);
        add_action('woocommerce_removed_coupon', [$this, 'mark_activity']);
        add_action('woocommerce_cart_emptied', [$this, 'clear_activity']);

        // Opening the cart or checkout is also meaningful cart activity.
        add_action('wp', [$this, 'mark_page_activity']);
    }

    /**
     * Remove an expired cart before it can be used or checked out.
     */
    public function maybe_expire_cart() {
        if ((is_admin() && !wp_doing_ajax()) || !function_exists('WC') || !WC()->session || !WC()->cart) {
            return;
        }

        $session = WC()->session;
        $cart = WC()->cart;

        if ($cart->is_empty()) {
            $session->__unset(self::SESSION_KEY);
            return;
        }

        $last_activity = absint($session->get(self::SESSION_KEY, 0));

        // Give carts created before this feature a fresh one-hour window.
        if (!$last_activity) {
            $session->set(self::SESSION_KEY, time());
            return;
        }

        if ((time() - $last_activity) >= self::TTL) {
            $cart->empty_cart(true);
            $session->__unset(self::SESSION_KEY);
            $session->save_data();
        }
    }

    /**
     * Refresh the inactivity timer after a cart mutation.
     */
    public function mark_activity() {
        if (!function_exists('WC') || !WC()->session || !WC()->cart) {
            return;
        }

        if (WC()->cart->is_empty()) {
            WC()->session->__unset(self::SESSION_KEY);
            return;
        }

        WC()->session->set(self::SESSION_KEY, time());
    }

    /**
     * Refresh the timer when the customer actively opens cart or checkout.
     */
    public function mark_page_activity() {
        if ((function_exists('is_cart') && is_cart())
            || (function_exists('is_checkout') && is_checkout() && !is_order_received_page())) {
            $this->mark_activity();
        }
    }

    /**
     * Remove the timer when the cart is manually emptied.
     */
    public function clear_activity() {
        if (function_exists('WC') && WC()->session) {
            WC()->session->__unset(self::SESSION_KEY);
        }
    }
}

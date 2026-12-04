<?php
namespace RMM\Menu;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Stores a product's display priority independently for each product category.
 */
class FoodOrder {

    const META_PREFIX = '_rmm_category_priority_';

    public function __construct() {
        add_action('set_object_terms', [$this, 'initialize_assigned_category_priorities'], 10, 6);
    }

    public static function meta_key($category_id) {
        return self::META_PREFIX . absint($category_id);
    }

    /**
     * Give products without an explicit priority a stable position after saved items.
     *
     * @param int $category_id
     * @return array Product IDs ordered by category priority.
     */
    public static function get_ordered_product_ids($category_id) {
        $category_id = absint($category_id);
        if (!$category_id || !term_exists($category_id, 'product_cat')) {
            return [];
        }

        $ids = get_posts([
            'post_type'              => 'product',
            'post_status'            => 'publish',
            'posts_per_page'         => -1,
            'fields'                 => 'ids',
            'orderby'                => ['menu_order' => 'ASC', 'title' => 'ASC'],
            'order'                  => 'ASC',
            'tax_query'              => [[
                'taxonomy' => 'product_cat',
                'field'    => 'term_id',
                'terms'    => $category_id,
            ]],
            'update_post_meta_cache' => true,
            'no_found_rows'          => true,
        ]);

        if (empty($ids)) {
            return [];
        }

        $meta_key = self::meta_key($category_id);
        $max_priority = 0;
        foreach ($ids as $product_id) {
            $saved = get_post_meta($product_id, $meta_key, true);
            if ($saved !== '' && is_numeric($saved)) {
                $max_priority = max($max_priority, absint($saved));
            }
        }

        foreach ($ids as $product_id) {
            $saved = get_post_meta($product_id, $meta_key, true);
            if ($saved === '' || !is_numeric($saved) || absint($saved) < 1) {
                update_post_meta($product_id, $meta_key, ++$max_priority);
            }
        }

        return self::sort_product_ids($ids, $category_id);
    }

    /**
     * Save a complete category-specific product order.
     *
     * @param int   $category_id
     * @param array $product_ids
     * @return bool
     */
    public static function save_category_order($category_id, array $product_ids) {
        $category_id = absint($category_id);
        if (!$category_id || !term_exists($category_id, 'product_cat')) {
            return false;
        }

        $meta_key = self::meta_key($category_id);
        foreach (array_values($product_ids) as $index => $product_id) {
            update_post_meta(absint($product_id), $meta_key, $index + 1);
        }

        return true;
    }

    /**
     * Sort an already-fetched product array for one category.
     *
     * @param array $products WC_Product objects or product IDs.
     * @param int   $category_id
     * @return array
     */
    public static function sort_products(array $products, $category_id) {
        $category_id = absint($category_id);
        if (!$category_id || count($products) < 2) {
            return $products;
        }

        $meta_key = self::meta_key($category_id);
        $priorities = [];
        foreach ($products as $product) {
            $product_id = is_object($product) && method_exists($product, 'get_id')
                ? absint($product->get_id())
                : absint($product);
            $priority = get_post_meta($product_id, $meta_key, true);
            $priorities[$product_id] = ($priority !== '' && is_numeric($priority)) ? absint($priority) : PHP_INT_MAX;
        }

        $positions = [];
        foreach ($products as $index => $product) {
            $product_id = is_object($product) && method_exists($product, 'get_id')
                ? absint($product->get_id())
                : absint($product);
            $positions[$product_id] = $index;
        }

        usort($products, function ($a, $b) use ($priorities, $positions) {
            $id_a = is_object($a) && method_exists($a, 'get_id') ? absint($a->get_id()) : absint($a);
            $id_b = is_object($b) && method_exists($b, 'get_id') ? absint($b->get_id()) : absint($b);
            $priority_diff = ($priorities[$id_a] ?? PHP_INT_MAX) <=> ($priorities[$id_b] ?? PHP_INT_MAX);
            return $priority_diff !== 0 ? $priority_diff : (($positions[$id_a] ?? 0) <=> ($positions[$id_b] ?? 0));
        });

        return $products;
    }

    /**
     * Keep new category assignments at the end without changing existing priorities.
     */
    public function initialize_assigned_category_priorities($object_id, $terms, $tt_ids, $taxonomy, $append, $old_tt_ids) {
        if ($taxonomy !== 'product_cat' || get_post_type($object_id) !== 'product') {
            return;
        }

        $assigned_term_ids = wp_get_object_terms($object_id, 'product_cat', ['fields' => 'ids']);
        if (is_wp_error($assigned_term_ids) || empty($assigned_term_ids)) {
            return;
        }

        foreach ((array) $assigned_term_ids as $term_id) {
            $term_id = absint($term_id);
            if (!$term_id || !term_exists($term_id, 'product_cat')) {
                continue;
            }

            $meta_key = self::meta_key($term_id);
            $existing = get_post_meta($object_id, $meta_key, true);
            if ($existing !== '') {
                continue;
            }

            $category_product_ids = get_posts([
                'post_type'      => 'product',
                'post_status'    => ['publish', 'private', 'draft', 'pending'],
                'posts_per_page' => -1,
                'fields'         => 'ids',
                'orderby'        => ['menu_order' => 'ASC', 'title' => 'ASC'],
                'order'          => 'ASC',
                'tax_query'      => [[
                    'taxonomy' => 'product_cat',
                    'field'    => 'term_id',
                    'terms'    => $term_id,
                ]],
                'no_found_rows'  => true,
            ]);

            $max = 0;
            foreach ($category_product_ids as $category_product_id) {
                if (absint($category_product_id) === absint($object_id)) {
                    continue;
                }

                $saved_priority = get_post_meta($category_product_id, $meta_key, true);
                if ($saved_priority !== '' && is_numeric($saved_priority)) {
                    $max = max($max, absint($saved_priority));
                }
            }

            // Initialize legacy items first, then append the newly assigned item.
            foreach ($category_product_ids as $category_product_id) {
                if (absint($category_product_id) === absint($object_id)) {
                    continue;
                }

                $saved_priority = get_post_meta($category_product_id, $meta_key, true);
                if ($saved_priority === '' || !is_numeric($saved_priority) || absint($saved_priority) < 1) {
                    update_post_meta($category_product_id, $meta_key, ++$max);
                }
            }

            update_post_meta($object_id, $meta_key, $max + 1);
        }
    }

    private static function sort_product_ids(array $ids, $category_id) {
        return self::sort_products($ids, $category_id);
    }
}

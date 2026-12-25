<?php
namespace RMM\Menu;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class CategoryOrder
 * 
 * Manages category ordering and prioritization across the restaurant menu,
 * PWA management portal, and Elementor widgets.
 */
class CategoryOrder {

    const OPTION_KEY = 'rmm_category_order';
    const BRANCH_META_KEY = '_rmm_category_order';

    /** @var array<int, array<int>> Per-request branch category ID cache. */
    private static $branch_category_ids_cache = [];

    /**
     * Get all product categories sorted by priority order
     *
     * @param array $args
     * @return array Array of \WP_Term objects
     */
    public static function get_ordered_categories(array $args = [], $branch_id = 0) {
        $defaults = [
            'taxonomy'   => 'product_cat',
            'hide_empty' => false,
        ];
        $parsed_args = wp_parse_args($args, $defaults);

        $terms = get_terms($parsed_args);
        if (empty($terms) || is_wp_error($terms)) {
            return [];
        }

        $saved_order = self::get_saved_order($branch_id);

        usort($terms, function ($a, $b) use ($saved_order) {
            $pos_a = array_search(intval($a->term_id), $saved_order, true);
            $pos_b = array_search(intval($b->term_id), $saved_order, true);

            // Both found in saved explicit order
            if ($pos_a !== false && $pos_b !== false) {
                return $pos_a <=> $pos_b;
            }
            if ($pos_a !== false) {
                return -1;
            }
            if ($pos_b !== false) {
                return 1;
            }

            // Fallback to WooCommerce native term meta 'order'
            $order_a = get_term_meta($a->term_id, 'order', true);
            $order_b = get_term_meta($b->term_id, 'order', true);
            if ($order_a !== '' && $order_b !== '') {
                $diff = intval($order_a) <=> intval($order_b);
                if ($diff !== 0) {
                    return $diff;
                }
            } elseif ($order_a !== '') {
                return -1;
            } elseif ($order_b !== '') {
                return 1;
            }

            // Fallback to name alphabetical
            return strcasecmp($a->name, $b->name);
        });

        return $terms;
    }


    /**
     * Get ordered product categories that contain at least one product
     * available to the currently selected branch.
     *
     * Products without an explicit branch assignment remain shared across
     * branches, matching the Food Menu widget's branch visibility rules.
     *
     * @param array $args
     * @return array
     */
    public static function get_ordered_categories_for_active_branch(array $args = []) {
        $branch_id = class_exists('\\RMM\\Branches\\BranchContext')
            ? absint(\RMM\Branches\BranchContext::get_active_branch_id())
            : 0;

        if (!$branch_id || !taxonomy_exists('rmm_branch')) {
            return self::get_ordered_categories($args);
        }

        // Do not trust the global term count for branch visibility. Build the
        // actual branch category set from published products instead.
        $args['hide_empty'] = false;
        $categories = self::get_ordered_categories($args, $branch_id);
        if (empty($categories)) {
            return [];
        }

        $available_ids = self::get_active_branch_category_ids($branch_id);
        if (empty($available_ids)) {
            return [];
        }

        $available_lookup = array_fill_keys(array_map('intval', $available_ids), true);

        return array_values(array_filter($categories, static function ($category) use ($available_lookup) {
            return isset($available_lookup[(int) $category->term_id]);
        }));
    }

    /**
     * Query product_cat terms assigned to published products visible in a branch.
     *
     * The branch matching logic intentionally mirrors FoodMenuWidget:
     * explicitly assigned products are branch-specific, while unassigned
     * products are shared and remain visible in every branch.
     *
     * @param int $branch_id
     * @return array
     */
    private static function get_active_branch_category_ids($branch_id) {
        global $wpdb;

        $branch_id = absint($branch_id);
        if (!$branch_id) {
            return [];
        }
        if (array_key_exists($branch_id, self::$branch_category_ids_cache)) {
            return self::$branch_category_ids_cache[$branch_id];
        }

        // Keep all placeholders in one prepare() call. The serialized branch
        // patterns contain percent signs (%i / %s), which would be mistaken
        // for placeholders if already-prepared SQL fragments were nested.
        $sql = $wpdb->prepare(
            "SELECT DISTINCT rmm_cat_tt.term_id
             FROM {$wpdb->posts}
             INNER JOIN {$wpdb->term_relationships} rmm_cat_rel
                 ON rmm_cat_rel.object_id = {$wpdb->posts}.ID
             INNER JOIN {$wpdb->term_taxonomy} rmm_cat_tt
                 ON rmm_cat_tt.term_taxonomy_id = rmm_cat_rel.term_taxonomy_id
                AND rmm_cat_tt.taxonomy = %s
             WHERE {$wpdb->posts}.post_type = %s
               AND {$wpdb->posts}.post_status = %s
               AND (
                   (
                       NOT EXISTS (
                           SELECT 1
                           FROM {$wpdb->postmeta} rmm_cat_branch_pm_assigned
                           WHERE rmm_cat_branch_pm_assigned.post_id = {$wpdb->posts}.ID
                             AND rmm_cat_branch_pm_assigned.meta_key = %s
                             AND rmm_cat_branch_pm_assigned.meta_value NOT IN ('', 'a:0:{}', '0')
                       )
                       AND NOT EXISTS (
                           SELECT 1
                           FROM {$wpdb->term_relationships} rmm_cat_branch_tr
                           INNER JOIN {$wpdb->term_taxonomy} rmm_cat_branch_tt
                               ON rmm_cat_branch_tt.term_taxonomy_id = rmm_cat_branch_tr.term_taxonomy_id
                           WHERE rmm_cat_branch_tr.object_id = {$wpdb->posts}.ID
                             AND rmm_cat_branch_tt.taxonomy = %s
                       )
                   )
                   OR EXISTS (
                       SELECT 1
                       FROM {$wpdb->postmeta} rmm_cat_branch_pm_match
                       WHERE rmm_cat_branch_pm_match.post_id = {$wpdb->posts}.ID
                         AND rmm_cat_branch_pm_match.meta_key = %s
                         AND (
                             rmm_cat_branch_pm_match.meta_value LIKE %s
                             OR rmm_cat_branch_pm_match.meta_value LIKE %s
                             OR rmm_cat_branch_pm_match.meta_value = %s
                         )
                   )
                   OR EXISTS (
                       SELECT 1
                       FROM {$wpdb->term_relationships} rmm_cat_branch_tr_match
                       INNER JOIN {$wpdb->term_taxonomy} rmm_cat_branch_tt_match
                           ON rmm_cat_branch_tt_match.term_taxonomy_id = rmm_cat_branch_tr_match.term_taxonomy_id
                       WHERE rmm_cat_branch_tr_match.object_id = {$wpdb->posts}.ID
                         AND rmm_cat_branch_tt_match.taxonomy = %s
                         AND rmm_cat_branch_tt_match.term_id = %d
                   )
               )",
            'product_cat',
            'product',
            'publish',
            '_rmm_branches',
            'rmm_branch',
            '_rmm_branches',
            '%i:' . $branch_id . ';%',
            '%s:' . strlen((string) $branch_id) . ':"' . $branch_id . '";%',
            (string) $branch_id,
            'rmm_branch',
            $branch_id
        );

        $category_ids = $wpdb->get_col($sql);
        self::$branch_category_ids_cache[$branch_id] = is_array($category_ids)
            ? array_values(array_unique(array_map('intval', $category_ids)))
            : [];

        return self::$branch_category_ids_cache[$branch_id];
    }

    /**
     * Save category order list
     *
     * @param array $category_ids List of integer term IDs in order
     * @return bool
     */
    public static function save_category_order(array $category_ids, $branch_id = 0) {
        $sanitized_ids = [];
        foreach ($category_ids as $id) {
            $id = absint($id);
            if ($id > 0 && term_exists($id, 'product_cat') && !in_array($id, $sanitized_ids, true)) {
                $sanitized_ids[] = $id;
            }
        }

        $branch_id = absint($branch_id);
        if ($branch_id > 0 && taxonomy_exists('rmm_branch') && term_exists($branch_id, 'rmm_branch')) {
            // Branch order is stored on the branch term; never mutate shared product_cat order meta.
            update_term_meta($branch_id, self::BRANCH_META_KEY, $sanitized_ids);
        } else {
            // Preserve the existing global order as the fallback for branches without an override.
            update_option(self::OPTION_KEY, $sanitized_ids, false);

            // Keep WooCommerce's native term order synchronized only for global ordering.
            foreach ($sanitized_ids as $index => $term_id) {
                update_term_meta($term_id, 'order', $index + 1);
            }
        }

        if (function_exists('clean_term_cache')) {
            clean_term_cache($sanitized_ids, 'product_cat');
        }

        return true;
    }

    /**
     * Get saved order array of term IDs
     *
     * @return array
     */
    public static function get_saved_order($branch_id = 0) {
        $branch_id = absint($branch_id);
        if ($branch_id > 0 && taxonomy_exists('rmm_branch') && term_exists($branch_id, 'rmm_branch')) {
            $branch_saved = get_term_meta($branch_id, self::BRANCH_META_KEY, true);
            if (is_array($branch_saved)) {
                return array_values(array_unique(array_filter(array_map('absint', $branch_saved))));
            }
        }

        $saved = get_option(self::OPTION_KEY, []);
        if (!is_array($saved)) {
            return [];
        }
        return array_values(array_unique(array_filter(array_map('absint', $saved))));
    }

    /**
     * Get priority of a specific category (1-based index)
     *
     * @param int $term_id
     * @return int
     */
    public static function get_category_priority($term_id, $branch_id = 0) {
        $saved = self::get_saved_order($branch_id);
        $pos = array_search(intval($term_id), $saved, true);
        if ($pos !== false) {
            return $pos + 1;
        }

        $order_meta = get_term_meta($term_id, 'order', true);
        if ($order_meta !== '') {
            return intval($order_meta);
        }

        return 999;
    }
}

<?php

use PHPUnit\\Framework\\TestCase;
use RMM\\Menu\\CategoryOrder;

if (!function_exists('wp_parse_args')) {
    function wp_parse_args($args, $defaults = []) {
        return array_merge($defaults, is_array($args) ? $args : []);
    }
}
if (!function_exists('taxonomy_exists')) {
    function taxonomy_exists($taxonomy) {
        return $taxonomy === 'rmm_branch' || $taxonomy === 'product_cat';
    }
}
if (!function_exists('term_exists')) {
    function term_exists($term, $taxonomy = '') {
        $term_id = is_object($term) ? absint($term->term_id ?? 0) : absint($term);
        if ($taxonomy === 'rmm_branch') {
            return in_array($term_id, $GLOBALS['rmm_test_branch_ids'] ?? [], true) ? $term_id : 0;
        }
        foreach (($GLOBALS['rmm_test_terms'] ?? []) as $item) {
            if (absint($item->term_id ?? 0) === $term_id) {
                return $term_id;
            }
        }
        return 0;
    }
}
if (!function_exists('get_term_meta')) {
    function get_term_meta($term_id, $key, $single = true) {
        return $GLOBALS['rmm_test_term_meta'][$term_id][$key] ?? '';
    }
}
if (!function_exists('update_term_meta')) {
    function update_term_meta($term_id, $key, $value) {
        $GLOBALS['rmm_test_term_meta'][$term_id][$key] = $value;
        return true;
    }
}
if (!function_exists('get_option')) {
    function get_option($key, $default = false) {
        return $GLOBALS['rmm_test_options'][$key] ?? $default;
    }
}
if (!function_exists('update_option')) {
    function update_option($key, $value, $autoload = null) {
        $GLOBALS['rmm_test_options'][$key] = $value;
        return true;
    }
}

require_once dirname(__DIR__, 2) . '/includes/Menu/CategoryOrder.php';

class CategoryOrderTest extends TestCase {

    protected function setUp(): void {
        $GLOBALS['rmm_test_terms'] = [
            (object) ['term_id' => 1, 'name' => 'Alpha'],
            (object) ['term_id' => 2, 'name' => 'Bravo'],
            (object) ['term_id' => 3, 'name' => 'Charlie'],
        ];
        $GLOBALS['rmm_test_branch_ids'] = [101, 102];
        $GLOBALS['rmm_test_term_meta'] = [
            1 => ['order' => 1],
            2 => ['order' => 2],
            3 => ['order' => 3],
        ];
        $GLOBALS['rmm_test_options'] = [];
    }

    public function test_branch_order_is_saved_without_changing_global_order_or_shared_term_meta() {
        CategoryOrder::save_category_order([1, 2, 3]);
        CategoryOrder::save_category_order([3, 1, 2], 101);

        $this->assertSame([1, 2, 3], CategoryOrder::get_saved_order());
        $this->assertSame([3, 1, 2], CategoryOrder::get_saved_order(101));
        $this->assertSame(1, get_term_meta(1, 'order', true));
        $this->assertSame(2, get_term_meta(2, 'order', true));
        $this->assertSame(3, get_term_meta(3, 'order', true));
    }

    public function test_branch_without_custom_order_inherits_global_order() {
        CategoryOrder::save_category_order([2, 3, 1]);

        $this->assertSame([2, 3, 1], CategoryOrder::get_saved_order(102));
    }

    public function test_ordered_categories_use_the_selected_branch_override() {
        CategoryOrder::save_category_order([1, 2, 3]);
        CategoryOrder::save_category_order([3, 1, 2], 101);

        $ordered = CategoryOrder::get_ordered_categories(['hide_empty' => false], 101);
        $this->assertSame([3, 1, 2], array_map(static function ($term) {
            return (int) $term->term_id;
        }, $ordered));

        $global = CategoryOrder::get_ordered_categories(['hide_empty' => false]);
        $this->assertSame([1, 2, 3], array_map(static function ($term) {
            return (int) $term->term_id;
        }, $global));
    }
}

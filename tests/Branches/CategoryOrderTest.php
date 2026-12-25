<?php

namespace RMM\\Menu {
    function wp_parse_args($args, $defaults = []) {
        return array_merge($defaults, is_array($args) ? $args : []);
    }

    function taxonomy_exists($taxonomy) {
        return !empty($GLOBALS['rmm_test_taxonomies'][$taxonomy]);
    }

    function get_term_meta($term_id, $key, $single = true) {
        return $GLOBALS['rmm_test_term_meta'][$term_id][$key] ?? '';
    }

    function update_term_meta($term_id, $key, $value) {
        $GLOBALS['rmm_test_term_meta'][$term_id][$key] = $value;
        return true;
    }

    function get_option($key, $default = false) {
        return $GLOBALS['rmm_test_options'][$key] ?? $default;
    }

    function update_option($key, $value, $autoload = null) {
        $GLOBALS['rmm_test_options'][$key] = $value;
        return true;
    }
}

namespace {
    use PHPUnit\\Framework\\TestCase;
    use RMM\\Menu\\CategoryOrder;

    require_once dirname(__DIR__, 2) . '/includes/Menu/CategoryOrder.php';

    class CategoryOrderTest extends TestCase {

        protected function setUp(): void {
            $GLOBALS['rmm_test_terms'] = [
                (object) ['term_id' => 1, 'name' => 'Alpha'],
                (object) ['term_id' => 2, 'name' => 'Bravo'],
                (object) ['term_id' => 3, 'name' => 'Charlie'],
            ];
            $GLOBALS['rmm_test_taxonomies'] = ['rmm_branch' => true, 'product_cat' => true];
            $GLOBALS['rmm_test_term_meta'] = [
                1 => ['order' => 1],
                2 => ['order' => 2],
                3 => ['order' => 3],
            ];
            $GLOBALS['rmm_test_options'] = [];
        }

        protected function tearDown(): void {
            $GLOBALS['rmm_test_taxonomies'] = [];
            $GLOBALS['rmm_test_terms'] = [];
            $GLOBALS['rmm_test_term_meta'] = [];
            $GLOBALS['rmm_test_options'] = [];
        }

        public function test_branch_order_is_saved_without_changing_global_order_or_shared_term_meta() {
            CategoryOrder::save_category_order([1, 2, 3]);
            CategoryOrder::save_category_order([3, 1, 2], 101);

            $this->assertSame([1, 2, 3], CategoryOrder::get_saved_order());
            $this->assertSame([3, 1, 2], CategoryOrder::get_saved_order(101));
            $this->assertSame(1, CategoryOrder::get_term_meta_for_test(1, 'order'));
            $this->assertSame(2, CategoryOrder::get_term_meta_for_test(2, 'order'));
            $this->assertSame(3, CategoryOrder::get_term_meta_for_test(3, 'order'));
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
}

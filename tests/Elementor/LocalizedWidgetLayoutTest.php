<?php

use PHPUnit\\Framework\\TestCase;

class LocalizedWidgetLayoutTest extends TestCase {

    public function test_category_sheet_uses_language_dictionary_for_default_titles() {
        $widget = file_get_contents(dirname(__DIR__, 2) . '/includes/Elementor/Widgets/CategorySheetWidget.php');
        $dictionary = file_get_contents(dirname(__DIR__, 2) . '/includes/I18n/MultiLangManager.php');

        $this->assertNotFalse($widget);
        $this->assertNotFalse($dictionary);
        $this->assertStringContainsString("get_ui_string('categories_title', \$active_lang)", $widget);
        $this->assertStringContainsString("get_ui_string('all_categories', \$active_lang)", $widget);
        $this->assertStringContainsString("'categories_title'   => 'Categories'", $dictionary);
        $this->assertStringContainsString("'categories_title'   => 'الفئات'", $dictionary);
    }

    public function test_view_switcher_uses_translated_labels_when_custom_labels_are_not_set() {
        $widget = file_get_contents(dirname(__DIR__, 2) . '/includes/Elementor/Widgets/ViewSwitcherWidget.php');
        $dictionary = file_get_contents(dirname(__DIR__, 2) . '/includes/I18n/MultiLangManager.php');

        $this->assertNotFalse($widget);
        $this->assertNotFalse($dictionary);
        $this->assertStringContainsString("get_ui_string('grid_view')", $widget);
        $this->assertStringContainsString("get_ui_string('list_view')", $widget);
        $this->assertStringContainsString("'grid_view'         => 'Grid View'", $dictionary);
        $this->assertStringContainsString("'list_view'         => 'عرض طولي'", $dictionary);
    }

    public function test_list_product_titles_are_clamped_to_two_lines_and_prices_can_wrap() {
        $css = file_get_contents(dirname(__DIR__, 2) . '/assets/css/frontend-menu-modern.css');

        $this->assertNotFalse($css);
        $this->assertStringContainsString('-webkit-line-clamp: 2;', $css);
        $this->assertStringContainsString('overflow-wrap: anywhere;', $css);
        $this->assertStringContainsString('.rmm-view-list .rmm-card-price-badge-row', $css);
        $this->assertStringContainsString('flex-wrap: wrap;', $css);
    }

    public function test_frontend_widgets_follow_the_active_language_direction() {
        $css = file_get_contents(dirname(__DIR__, 2) . '/assets/css/frontend-menu-modern.css');
        $manager = file_get_contents(dirname(__DIR__, 2) . '/includes/I18n/MultiLangManager.php');

        $this->assertNotFalse($css);
        $this->assertNotFalse($manager);
        $this->assertStringContainsString("body.rmm-rtl", $css);
        $this->assertStringContainsString("body.rmm-ltr", $css);
        $this->assertStringContainsString("'fa' => [", $manager);
        $this->assertStringContainsString("'ar' => [", $manager);
        $this->assertStringContainsString("'direction' => 'rtl'", $manager);
        $this->assertStringContainsString("'direction' => 'ltr'", $manager);
    }

    public function test_food_menu_exposes_responsive_controls_for_inner_card_spacing() {
        $widget = file_get_contents(dirname(__DIR__, 2) . '/includes/Elementor/Widgets/FoodMenuWidget.php');

        $this->assertNotFalse($widget);
        $this->assertStringContainsString("'food_title_margin'", $widget);
        $this->assertStringContainsString("'food_price_padding'", $widget);
        $this->assertStringContainsString("'food_price_row_gap'", $widget);
    }
}

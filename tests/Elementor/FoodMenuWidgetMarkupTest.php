<?php

use PHPUnit\Framework\TestCase;

class FoodMenuWidgetMarkupTest extends TestCase {

    public function test_widget_does_not_emit_a_duplicate_global_modifiers_modal() {
        $source = file_get_contents(dirname(__DIR__, 2) . '/includes/Elementor/Widgets/FoodMenuWidget.php');

        $this->assertNotFalse($source);
        $this->assertStringNotContainsString('id="rmm-modifiers-modal"', $source);
        $this->assertStringNotContainsString('id="rmm-modal-content"', $source);
    }

    public function test_theme_toggle_uses_a_reusable_class_not_a_duplicate_id() {
        $source = file_get_contents(dirname(__DIR__, 2) . '/includes/Elementor/Widgets/FoodMenuWidget.php');

        $this->assertNotFalse($source);
        $this->assertStringNotContainsString('id="theme-toggle-btn"', $source);
        $this->assertStringContainsString('class="rmm-theme-toggle-btn"', $source);
    }

    public function test_live_view_switcher_updates_every_category_container() {
        $source = file_get_contents(dirname(__DIR__, 2) . '/assets/js/frontend-menu.js');

        $this->assertNotFalse($source);
        $this->assertStringContainsString('$containers.each(function ()', $source);
        $this->assertStringNotContainsString(".find('.rmm-menu-container').first()", $source);
    }

    public function test_modal_quantity_controls_reuse_catalog_list_stepper_classes() {
        $source = file_get_contents(dirname(__DIR__, 2) . '/assets/js/frontend-menu.js');

        $this->assertNotFalse($source);
        $this->assertStringContainsString('rmm-qty-controls rmm-catalog-item-qty', $source);
        $this->assertStringContainsString('rmm-cat-qty-btn rmm-cat-qty-plus', $source);
        $this->assertStringContainsString('rmm-qty-val rmm-cat-qty-num', $source);
    }

    public function test_food_menu_card_image_controls_target_existing_image_markup() {
        $source = file_get_contents(dirname(__DIR__, 2) . '/includes/Elementor/Widgets/FoodMenuWidget.php');

        $this->assertNotFalse($source);
        $this->assertStringContainsString('card_image_object_fit', $source);
        $this->assertStringContainsString('card_image_object_position', $source);
        $this->assertStringContainsString('.rmm-card-image-wrap .rmm-card-img', $source);
        $this->assertStringContainsString('padding-top: 0;', $source);
        $this->assertStringContainsString("'class' => 'rmm-card-img'", $source);
        $styles = file_get_contents(dirname(__DIR__, 2) . '/assets/css/frontend-menu-modern.css');
        $this->assertNotFalse($styles);
        $this->assertStringContainsString('.rmm-view-list .rmm-card-image-wrap {', $styles);
        $this->assertStringContainsString('padding-top: 0;', $styles);
    }

    public function test_admin_settings_have_mobile_overflow_guards() {
        $source = file_get_contents(dirname(__DIR__, 2) . '/assets/css/admin-ui.css');

        $this->assertNotFalse($source);
        $this->assertStringContainsString('@media (max-width: 782px)', $source);
        $this->assertStringContainsString('min-width: 0;', $source);
        $this->assertStringContainsString('overflow-wrap: anywhere;', $source);
    }

    public function test_interactive_menu_controls_have_keyboard_focus_styles() {
        $root = dirname(__DIR__, 2);
        $widget = file_get_contents($root . '/includes/Elementor/Widgets/FoodMenuWidget.php');
        $styles = file_get_contents($root . '/assets/css/frontend-menu-modern.css');

        $this->assertNotFalse($widget);
        $this->assertNotFalse($styles);
        $this->assertStringContainsString("'btn_focus_ring_color'", $widget);
        $this->assertStringContainsString("'theme_toggle_focus_ring_color'", $widget);
        $this->assertStringContainsString('.rmm-btn-order:focus-visible', $styles);
        $this->assertStringContainsString('.rmm-theme-toggle-btn:not(.rmm-theme-toggle-widget-btn):focus-visible', $styles);
    }

    public function test_body_mounted_food_menu_popups_keep_the_originating_elementor_widget_scope() {
        $root = dirname(__DIR__, 2);
        $widget = file_get_contents($root . '/includes/Elementor/Widgets/FoodMenuWidget.php');
        $script = file_get_contents($root . '/assets/js/frontend-menu.js');

        $this->assertNotFalse($widget);
        $this->assertNotFalse($script);

        $start = strpos($widget, "'section_style_modal'");
        $end = strpos($widget, "'section_style_cat_headers'", $start);
        $this->assertNotFalse($start);
        $this->assertNotFalse($end);

        $popupStyles = substr($widget, $start, $end - $start);

        // Elementor controls must remain scoped to the widget instance. The JS
        // portal wrappers restore that same page/widget scope around body-level overlays.
        $this->assertStringContainsString('body.light-theme {{WRAPPER}} .rmm-modal-backdrop', $popupStyles);
        $this->assertStringContainsString('{{WRAPPER}} .rmm-modal-box', $popupStyles);
        $this->assertStringContainsString('{{WRAPPER}} .rmm-qty-btn', $popupStyles);
        $this->assertStringContainsString('body.light-theme {{WRAPPER}} .rmm-catalog-drawer-backdrop', $popupStyles);
        $this->assertStringContainsString('{{WRAPPER}} .rmm-catalog-drawer-backdrop .rmm-catalog-item-card', $popupStyles);

        $this->assertStringContainsString('applyModalElementorContext($m);', $script);
        $this->assertStringContainsString('applyCatalogElementorContext($drawer);', $script);
        $this->assertStringContainsString('rmm-modal-elementor-scope', $script);
        $this->assertStringContainsString('rmm-catalog-drawer-scope', $script);

        // Confirm that the controls target the classes emitted by the live
        // JavaScript-generated food-details modal.
        foreach ([
            '.rmm-modal-food-title',
            '.rmm-modal-food-price',
            '.rmm-modal-desc-text',
            '.rmm-qty-controls',
            '.rmm-qty-btn',
            '.rmm-modal-btn-submit',
        ] as $selector) {
            $this->assertStringContainsString($selector, $popupStyles);
            $this->assertStringContainsString('class="' . ltrim($selector, '.') , $script);
        }
    }

}

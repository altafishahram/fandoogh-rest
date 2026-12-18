<?php

use PHPUnit\Framework\TestCase;

class PopupElementorScopeTest extends TestCase {

    public function test_body_portaled_food_popups_restore_the_originating_elementor_scope() {
        $root = dirname(__DIR__, 2);
        $script = file_get_contents($root . '/assets/js/frontend-menu.js');

        $this->assertNotFalse($script);

        // The food details modal and fullscreen image lightbox are both moved
        // to document.body, so each must receive the active menu widget scope.
        $this->assertStringContainsString('applyModalElementorContext($m);', $script);
        $this->assertStringContainsString('applyModalElementorContext($lb);', $script);

        // The catalog drawer has its own existing Elementor portal scope.
        $this->assertStringContainsString('applyCatalogElementorContext($drawer);', $script);
        $this->assertStringContainsString('rmm-catalog-drawer-scope', $script);
        $this->assertStringContainsString('applyElementorPortalContext($bar, \'rmm-catalog-floating-scope\')', $script);
        $this->assertStringContainsString('rmm-modal-elementor-scope', $script);
        $this->assertStringContainsString('.elementor-element[data-widget_type^="rmm_"]', $script);
        $this->assertStringContainsString('function applyElementorPortalContext($portal, scopeClass)', $script);
        $this->assertStringContainsString('$(\'<div></div>\').addClass(pageClass)', $script);
        $this->assertStringContainsString('$page.children(widgetSelector)', $script);
        $this->assertStringContainsString('$portal.parent()[0] !== $widget[0]', $script);
        $this->assertStringContainsString(".split(/\\s+/)", $script);
    }

    public function test_inline_popup_widgets_keep_their_own_elementor_wrapper() {
        $root = dirname(__DIR__, 2);
        $foodModal = file_get_contents($root . '/includes/Elementor/Widgets/FoodModalWidget.php');
        $categorySheet = file_get_contents($root . '/includes/Elementor/Widgets/CategorySheetWidget.php');

        $this->assertNotFalse($foodModal);
        $this->assertNotFalse($categorySheet);

        $this->assertStringContainsString('rmm-food-details-modal', $foodModal);
        $this->assertStringContainsString('rmm-catsheet-overlay', $categorySheet);
        $this->assertStringContainsString('data-catsheet-root', $categorySheet);
    }

    public function test_food_menu_widget_exposes_missing_modal_and_list_style_controls() {
        $root = dirname(__DIR__, 2);
        $widget = file_get_contents($root . '/includes/Elementor/Widgets/FoodMenuWidget.php');

        $this->assertNotFalse($widget);

        foreach ([
            'modal_close_width',
            'modal_close_height',
            'modal_close_padding',
            'modal_close_border',
            'modal_qty_container_bg',
            'modal_qty_label_color',
            'modal_qty_label_typography',
            'modal_ingredients_bg',
            'dark_modal_ingredients_bg',
            'modal_ingredients_label_color',
            'modal_image_frame_bg',
            'modal_image_fit',
            'modal_image_position',
            'list_card_align_items',
            'catalog_drawer_footer_bg',
            'dark_catalog_drawer_footer_bg',
            'catalog_floating_width',
        ] as $control) {
            $this->assertStringContainsString("'" . $control . "'", $widget, 'Missing Elementor control: ' . $control);
        }

        $this->assertStringContainsString('.rmm-modal-qty-container', $widget);
        $this->assertStringContainsString('.rmm-modal-ingredients-box', $widget);
        $this->assertStringContainsString('.rmm-modal-hero-wrap img', $widget);
        $this->assertStringContainsString('.rmm-menu-container.rmm-view-list .rmm-food-card', $widget);
        $this->assertStringContainsString('.rmm-catalog-drawer-footer', $widget);
        $this->assertStringContainsString('.rmm-floating-cart-btn.rmm-catalog-floating-btn', $widget);
        $this->assertStringContainsString('max-width: 100%; box-sizing: border-box;', $widget);
    }

}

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
}

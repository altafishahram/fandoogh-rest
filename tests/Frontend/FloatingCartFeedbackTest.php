<?php

use PHPUnit\\Framework\\TestCase;

class FloatingCartFeedbackTest extends TestCase {

    public function test_hidden_cart_is_fully_translated_offscreen_and_mobile_width_is_full() {
        $root = dirname(__DIR__, 2);
        $styles = file_get_contents($root . '/assets/css/frontend-menu-base.css');

        $this->assertNotFalse($styles);
        $this->assertStringContainsString('transform: translateY(200%);', $styles);
        $this->assertStringContainsString('width: 100%;', $styles);
        $this->assertStringContainsString('@media (max-width: 767px)', $styles);
    }

    public function test_catalog_add_action_shows_accessible_success_feedback() {
        $root = dirname(__DIR__, 2);
        $script = file_get_contents($root . '/assets/js/frontend-menu.js');

        $this->assertNotFalse($script);
        $this->assertStringContainsString('function showCatalogAddedToast(item)', $script);
        $this->assertStringContainsString('showCatalogAddedToast(item);', $script);
        $this->assertStringContainsString("'aria-live': 'polite'", $script);
    }
}

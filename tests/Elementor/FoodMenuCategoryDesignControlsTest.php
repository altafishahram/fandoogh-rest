<?php

use PHPUnit\Framework\TestCase;

class FoodMenuCategoryDesignControlsTest extends TestCase {

    public function test_category_header_controls_target_existing_markup_elements() {
        $source = file_get_contents(dirname(__DIR__, 2) . '/includes/Elementor/Widgets/FoodMenuWidget.php');

        $this->assertNotFalse($source);

        $selectors = [
            '.rmm-category-header',
            '.rmm-category-title',
            '.rmm-category-desc',
            '.rmm-cat-header-main',
            '.rmm-cat-header-thumb-wrap',
            '.rmm-cat-count-badge',
            '.rmm-cat-header-divider',
            '.rmm-cat-divider-ornament',
        ];

        foreach ($selectors as $selector) {
            $this->assertStringContainsString($selector, $source, 'Missing Elementor selector: ' . $selector);
        }

        $this->assertStringContainsString('cat_desc_typography', $source);
        $this->assertStringContainsString('cat_header_border', $source);
        $this->assertStringContainsString('cat_header_shadow', $source);
        $this->assertStringContainsString('cat_thumb_size', $source);
        $this->assertStringContainsString('cat_badge_typography', $source);
    }

    public function test_category_header_markup_keeps_name_description_and_optional_thumbnail() {
        $source = file_get_contents(dirname(__DIR__, 2) . '/includes/Elementor/Widgets/FoodMenuWidget.php');

        $this->assertNotFalse($source);
        $this->assertStringContainsString('class="rmm-category-title"', $source);
        $this->assertStringContainsString('class="rmm-category-desc"', $source);
        $this->assertStringContainsString('class="rmm-cat-header-thumb"', $source);
        $this->assertStringContainsString('class="rmm-cat-count-badge"', $source);
    }
}

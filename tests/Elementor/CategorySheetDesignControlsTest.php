<?php

use PHPUnit\\Framework\\TestCase;

class CategorySheetDesignControlsTest extends TestCase {

    public function test_category_sheet_controls_target_existing_presentation_markup() {
        $root = dirname(__DIR__, 2);
        $widget = file_get_contents($root . '/includes/Elementor/Widgets/CategorySheetWidget.php');
        $styles = file_get_contents($root . '/assets/css/category-sheet.css');

        $this->assertNotFalse($widget);
        $this->assertNotFalse($styles);

        foreach ([
            'panel_border',
            'card_content_gap',
            'media_object_fit',
            'card_shadow',
            'card_hover_bg',
            'card_hover_text',
            'card_focus_bg',
            'card_focus_text',
        ] as $control) {
            $this->assertStringContainsString("'" . $control . "'", $widget);
        }

        $this->assertStringContainsString("class=\"rmm-catsheet-panel\"", $widget);
        $this->assertStringContainsString("class=\"rmm-catsheet-grid\"", $widget);
        $this->assertStringContainsString("class=\"rmm-catsheet-card", $widget);
        $this->assertStringContainsString("class=\"rmm-catsheet-media", $widget);
        $this->assertStringContainsString('.rmm-catsheet-media img', $styles);
        $this->assertStringContainsString('.rmm-catsheet-card:focus-visible', $styles);
    }
}

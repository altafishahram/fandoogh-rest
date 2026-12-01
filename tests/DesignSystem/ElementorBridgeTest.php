<?php

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/includes/DesignSystem/TokenSchema.php';
require_once dirname(__DIR__, 2) . '/includes/DesignSystem/ElementorBridge.php';

class ElementorBridgeTest extends TestCase {

    public function test_global_color_mapping_updates_only_the_four_system_ids() {
        $existing = [
            ['_id' => 'primary', 'title' => 'Main brand', 'color' => '#000000'],
            ['_id' => 'custom123', 'title' => 'Brand Custom', 'color' => '#abcdef'],
        ];
        $mapped = RMM\DesignSystem\ElementorBridge::map_colors($existing, [
            'primary' => '#0369a1',
            'text_secondary' => '#475569',
            'text' => '#0f172a',
            'primary_hover' => '#075985',
        ]);

        $by_id = [];
        foreach ($mapped as $row) {
            $by_id[$row['_id']] = $row;
        }

        $this->assertSame('#0369a1', $by_id['primary']['color']);
        $this->assertSame('Main brand', $by_id['primary']['title']);
        $this->assertSame('#475569', $by_id['secondary']['color']);
        $this->assertSame('#0f172a', $by_id['text']['color']);
        $this->assertSame('#075985', $by_id['accent']['color']);
        $this->assertSame('#abcdef', $by_id['custom123']['color']);
    }

    public function test_global_typography_mapping_preserves_custom_styles() {
        $existing = [
            ['_id' => 'custom-font', 'title' => 'Brand Font', 'typography_font_family' => 'Custom'],
        ];
        $mapped = RMM\DesignSystem\ElementorBridge::map_typography($existing, [
            'font_family' => "'Vazirmatn', Tahoma, sans-serif",
            'title_size' => '18px',
            'desc_size' => '14px',
            'price_size' => '16px',
            'font_weight' => '700',
            'line_height' => '1.7em',
            'letter_spacing' => '0px',
        ]);

        $by_id = [];
        foreach ($mapped as $row) {
            $by_id[$row['_id']] = $row;
        }

        $this->assertSame('Vazirmatn', $by_id['primary']['typography_font_family']);
        $this->assertSame(18.0, $by_id['primary']['typography_font_size']['size']);
        $this->assertSame('Custom', $by_id['custom-font']['typography_font_family']);
        $this->assertSame('400', $by_id['text']['typography_font_weight']);
        $this->assertSame(['unit' => 'em', 'size' => 1.7], $by_id['primary']['typography_line_height']);
        $this->assertSame(['unit' => 'px', 'size' => 0.0], $by_id['primary']['typography_letter_spacing']);
        $this->assertSame('Brand Font', $by_id['custom-font']['title']);
    }
}

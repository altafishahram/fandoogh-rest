<?php

use PHPUnit\Framework\TestCase;

class LanguageSwitcherDesignControlsTest extends TestCase {

    public function test_language_switcher_controls_cover_dropdown_and_pills_markup() {
        $root = dirname(__DIR__, 2);
        $widget = file_get_contents($root . '/includes/Elementor/Widgets/LanguageSwitcherWidget.php');
        $styles = file_get_contents($root . '/assets/css/frontend-menu-widgets.css');

        $this->assertNotFalse($widget);
        $this->assertNotFalse($styles);

        foreach ([
            'button_hover_bg',
            'button_hover_color',
            'button_focus_ring',
            'button_content_gap',
            'dropdown_item_typography',
            'dropdown_panel_padding',
            'dropdown_item_padding',
            'dropdown_item_gap',
            'dropdown_item_radius',
            'item_focus_bg',
            'item_focus_color',
            'pill_typography',
            'pills_gap',
            'pill_padding',
            'pill_radius',
            'pill_bg',
            'pill_text_color',
            'pill_hover_bg',
            'pill_hover_color',
            'pill_active_bg',
            'pill_active_color',
            'pill_focus_ring',
            'pill_border',
            'globe_icon_position',
            'flag_icon_position',
            'arrow_icon_position',
            'globe_icon_size',
            'flag_icon_size',
            'arrow_icon_size',
            'globe_icon_color',
            'dark_globe_icon_color',
            'flag_icon_color',
            'dark_flag_icon_color',
            'arrow_icon_color',
            'dark_arrow_icon_color',
            'globe_icon_hover_color',
            'dark_globe_icon_hover_color',
            'flag_icon_hover_color',
            'dark_flag_icon_hover_color',
            'arrow_icon_hover_color',
            'dark_arrow_icon_hover_color',
        ] as $control) {
            $this->assertStringContainsString("'" . $control . "'", $widget);
        }

        $this->assertStringContainsString('.rmm-lang-trigger-btn:focus-visible', $styles);
        $this->assertStringContainsString('flex-direction: row', $styles);
        $this->assertStringContainsString("'{{WRAPPER}} .rmm-lang-icon-globe'", $widget);
        $this->assertStringContainsString("'{{WRAPPER}} .rmm-lang-chevron'", $widget);
        $this->assertStringContainsString('.rmm-lang-dropdown-item:focus-visible', $styles);
        $this->assertStringContainsString('.rmm-lang-pill-item:focus-visible', $styles);

        foreach ([
            'rmm-lang-trigger-btn',
            'rmm-lang-dropdown-panel',
            'rmm-lang-dropdown-item',
            'rmm-lang-pills-component',
            'rmm-lang-pill-item',
        ] as $selector) {
            $this->assertStringContainsString($selector, $widget);
            $this->assertStringContainsString('.' . $selector, $styles);
        }
    }
    public function test_entrance_language_popup_uses_english_and_chinese_copy_and_hides_arabic_only_there() {
        $root = dirname(__DIR__, 2);
        $manager = file_get_contents($root . '/includes/I18n/MultiLangManager.php');
        $this->assertNotFalse($manager);

        $this->assertStringContainsString("array_diff_key(self::get_enabled_languages(), ['ar' => true])", $manager);
        $this->assertStringContainsString('Choose your language', $manager);
        $this->assertStringContainsString('请选择语言', $manager);
        $this->assertStringContainsString('Remember my choice', $manager);
        $this->assertStringContainsString('记住我的选择', $manager);
        $this->assertStringNotContainsString('Select your preferred language / اختر لغتك المفضلة', $manager);
        $this->assertStringNotContainsString('Remember choice)', $manager);
    }

}
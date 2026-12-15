<?php

use PHPUnit\Framework\TestCase;

class SelectiveLanguageDirectionAndAdminGuideTest extends TestCase {
    public function test_only_tagged_external_elements_receive_active_language_direction() {
        $root = dirname(__DIR__, 2);
        $assets = file_get_contents($root . '/includes/Core/Assets.php');
        $script = file_get_contents($root . '/assets/js/frontend-menu.js');
        $styles = file_get_contents($root . '/assets/css/frontend-menu-base.css');

        $this->assertStringContainsString("'active_direction'", $assets);
        $this->assertStringContainsString("document.querySelectorAll('.custom-language-direction')", $script);
        $this->assertStringContainsString("element.setAttribute('dir', direction)", $script);
        $this->assertStringContainsString("new MutationObserver", $script);
        $this->assertStringContainsString("pageshow", $script);
        $this->assertStringContainsString("rmm:language-changed", $script);
        $this->assertStringContainsString(".custom-language-direction[dir=\"rtl\"]", $styles);
        $this->assertStringContainsString(".custom-language-direction[dir=\"ltr\"]", $styles);
        $this->assertStringNotContainsString("document.documentElement.setAttribute('dir'", $script);
        $this->assertStringNotContainsString("document.body.setAttribute('dir'", $script);
    }

    public function test_search_icons_padding_and_clear_button_follow_logical_direction() {
        $root = dirname(__DIR__, 2);
        $styles = file_get_contents($root . '/assets/css/frontend-menu-base.css');
        $widget = file_get_contents($root . '/includes/Elementor/Widgets/SearchBarWidget.php');

        $this->assertStringContainsString('inset-inline-start: 14px', $styles);
        $this->assertStringContainsString('inset-inline-end: 12px', $styles);
        $this->assertStringContainsString('padding-inline-start: 42px', $styles);
        $this->assertStringContainsString('inset-inline-start: {{SIZE}}{{UNIT}};', $widget);
        $this->assertStringNotContainsString("'right: {{SIZE}}{{UNIT}};'", $widget);
    }

    public function test_admin_settings_document_selective_direction_and_registered_shortcodes() {
        $root = dirname(__DIR__, 2);
        $settings = file_get_contents($root . '/includes/Core/Settings.php');

        foreach ([
            'custom-language-direction',
            '[rmm_branch_info]',
            '[fondogh_portal]',
            '[restaurant_dashboard]',
            'branch_style',
            'short_description',
        ] as $documentedItem) {
            $this->assertStringContainsString($documentedItem, $settings);
        }
    }
}

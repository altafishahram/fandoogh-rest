<?php

use PHPUnit\Framework\TestCase;

class ElementorThemeModeColorControlsTest extends TestCase {

    public function test_every_elementor_widget_color_control_has_day_and_night_variants() {
        $root = dirname(__DIR__, 2);
        $widgets = [
            'BranchSelectorWidget',
            'CategoryBarWidget',
            'CategorySheetWidget',
            'FloatingCartWidget',
            'FoodCardWidget',
            'FoodLoopWidget',
            'FoodMenuWidget',
            'FoodModalWidget',
            'LanguageSwitcherWidget',
            'SearchBarWidget',
            'ThemeToggleWidget',
            'ViewSwitcherWidget',
        ];

        foreach ($widgets as $widget_name) {
            $source = file_get_contents($root . '/includes/Elementor/Widgets/' . $widget_name . '.php');
            $this->assertNotFalse($source, $widget_name . ' source is missing.');

            preg_match_all(
                '/add_control\\(\\s*[\'"]([^\'"]+)[\'"]\\s*,\\s*\\[(.*?)\\n\\s*\\]\\s*\\);/s',
                $source,
                $matches,
                PREG_SET_ORDER
            );

            $ids = [];
            $colors = [];
            foreach ($matches as $match) {
                $id = $match[1];
                $ids[] = $id;

                if (strpos($match[2], 'Controls_Manager::COLOR') === false) {
                    continue;
                }

                $colors[$id] = $match[2];
                preg_match('/[\'"]selectors[\'"]\\s*=>\\s*\\[([\\s\\S]*?)\\]/', $match[2], $selector_match);
                $this->assertNotEmpty($selector_match[1] ?? '', $widget_name . ' / ' . $id . ' has no CSS selector.');
                $this->assertTrue(
                    strpos($selector_match[1], 'body.light-theme') !== false
                    || strpos($selector_match[1], 'body:not(.light-theme)') !== false
                    || strpos($selector_match[1], 'body.dark-theme') !== false,
                    $widget_name . ' / ' . $id . ' is not scoped to a theme mode.'
                );
            }

            $this->assertSame(count($ids), count(array_unique($ids)), $widget_name . ' contains duplicate Elementor control IDs.');

            foreach ($colors as $id => $config) {
                if (strpos($id, 'dark_') === 0) {
                    $suffix = substr($id, 5);
                    $partner = isset($colors['light_' . $suffix]) ? 'light_' . $suffix : $suffix;
                } elseif (strpos($id, 'light_') === 0) {
                    $partner = 'dark_' . substr($id, 6);
                } elseif (strpos($id, '_dark_') !== false) {
                    $partner = str_replace('_dark_', '_light_', $id);
                } elseif (strpos($id, '_light_') !== false) {
                    $partner = str_replace('_light_', '_dark_', $id);
                } else {
                    $partner = 'dark_' . $id;
                }

                $this->assertArrayHasKey($partner, $colors, $widget_name . ' / ' . $id . ' is missing its day/night color partner.');
            }
        }
    }

    public function test_food_modal_has_only_mode_specific_modal_border_and_shadow_controls() {
        $root = dirname(__DIR__, 2);
        $source = file_get_contents($root . '/includes/Elementor/Widgets/FoodModalWidget.php');

        $this->assertNotFalse($source);
        $this->assertStringNotContainsString("'name'     => 'modal_box_border'", $source);
        $this->assertStringNotContainsString("'name'     => 'modal_box_shadow'", $source);
        $this->assertStringContainsString("'name'     => 'light_box_border'", $source);
        $this->assertStringContainsString("'name'     => 'dark_box_border'", $source);
        $this->assertStringContainsString("'name'     => 'light_box_shadow'", $source);
        $this->assertStringContainsString("'name'     => 'dark_box_shadow'", $source);
    }

    public function test_shared_border_group_controls_use_one_geometry_control_and_day_night_color_overrides() {
        $root = dirname(__DIR__, 2);
        $widgets = [
            'BranchSelectorWidget',
            'CategoryBarWidget',
            'CategorySheetWidget',
            'FloatingCartWidget',
            'FoodCardWidget',
            'FoodLoopWidget',
            'FoodMenuWidget',
            'FoodModalWidget',
            'LanguageSwitcherWidget',
            'SearchBarWidget',
            'ThemeToggleWidget',
            'ViewSwitcherWidget',
        ];

        foreach ($widgets as $widget_name) {
            $source = file_get_contents($root . '/includes/Elementor/Widgets/' . $widget_name . '.php');
            $this->assertNotFalse($source);

            preg_match_all(
                '/add_group_control\\(\\s*(?:\\\\Elementor\\\\)?Group_Control_Border::get_type\\(\\)\\s*,\\s*\\[(.*?)\\]\\s*\\);/s',
                $source,
                $matches,
                PREG_SET_ORDER
            );

            foreach ($matches as $match) {
                $block = $match[1];
                if (strpos($block, "'name' => $mode . '_border'") !== false) {
                    $this->assertStringContainsString('$this->add_control($mode . \'_border_color\'', $source);
                    $this->assertStringContainsString('$this->add_control(\'dark_\' . $mode . \'_border_color\'', $source);
                    continue;
                }

                $name = null;
                if (preg_match("/'name'\\s*=>\\s*'([^']+)'/", $block, $name_match)) {
                    $name = $name_match[1];
                }

                if (!$name || strpos($block, 'body.light-theme') !== false || strpos($block, 'body:not(.light-theme)') !== false || preg_match('/(^|_)(light|dark)(_|$)/', $name)) {
                    continue;
                }

                $this->assertStringContainsString("'exclude'   => ['color']", $block, $widget_name . ' / ' . $name . ' still exposes a shared border color.');
                $this->assertStringContainsString("'" . $name . "_color'", $source, $widget_name . ' / ' . $name . ' has no day border color.');
                $this->assertStringContainsString("'dark_" . $name . "_color'", $source, $widget_name . ' / ' . $name . ' has no night border color.');
            }
        }
    }
}

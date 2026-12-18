<?php

use PHPUnit\Framework\TestCase;

class ElementorNativeDesignControlsTest extends TestCase {

    public function test_design_system_is_not_booted_or_enqueued() {
        $root = dirname(__DIR__, 2);
        $plugin = file_get_contents($root . '/includes/Plugin.php');
        $assets = file_get_contents($root . '/includes/Core/Assets.php');

        $this->assertNotFalse($plugin);
        $this->assertNotFalse($assets);
        $this->assertStringNotContainsString('DesignSystem\\\\DesignSystem', $plugin);
        $this->assertStringNotContainsString('DesignSystem\\\\SettingsPage', $assets);
        $this->assertStringContainsString('ElementorSettings::get_default_theme()', $assets);
        $this->assertStringNotContainsString('assets/css/elementor-defaults.css', $assets, 'Legacy visual defaults must not be enqueued.');
    }


    public function test_frontend_styles_do_not_define_or_consume_legacy_design_tokens() {
        $root = dirname(__DIR__, 2);
        $assets = file_get_contents($root . '/includes/Core/Assets.php');
        $styles = [
            'frontend-menu-base.css',
            'frontend-menu-widgets.css',
            'frontend-menu-modern.css',
            'category-sheet.css',
        ];

        $this->assertNotFalse($assets);
        $this->assertStringNotContainsString('rmm-elementor-defaults', $assets);

        foreach ($styles as $style) {
            $css = file_get_contents($root . '/assets/css/' . $style);
            $this->assertNotFalse($css, $style . ' is missing.');
            $this->assertStringNotContainsString('--rmm-ds-', $css, $style . ' still consumes legacy design tokens.');
        }
    }

    public function test_tastymenu_grid_has_scoped_light_and_dark_fallbacks_and_loads_them_after_layout_styles() {
        $root = dirname(__DIR__, 2);
        $assets = file_get_contents($root . '/includes/Core/Assets.php');
        $theme_css = file_get_contents($root . '/assets/css/tastymenu-grid-theme.css');
        $menu_widget = file_get_contents($root . '/includes/Elementor/Widgets/FoodMenuWidget.php');

        $this->assertNotFalse($assets);
        $this->assertNotFalse($theme_css);
        $this->assertNotFalse($menu_widget);
        $this->assertStringContainsString('rmm-tastymenu-grid-theme', $assets);
        $this->assertStringContainsString("['rmm-frontend-menu']", $assets);
        $this->assertStringContainsString("wp_enqueue_style('rmm-tastymenu-grid-theme')", $assets);
        $this->assertStringContainsString(':where(body.light-theme)', $theme_css);
        $this->assertStringContainsString(':where(body.dark-theme)', $theme_css);
        $this->assertStringContainsString('.rmm-food-card', $theme_css);
        $this->assertStringContainsString('.rmm-food-title', $theme_css);
        $this->assertStringContainsString('.rmm-food-price', $theme_css);
        $this->assertStringContainsString('.rmm-card-badge', $theme_css);
        $this->assertStringNotContainsString('--rmm-ds-', $theme_css);
        $this->assertStringNotContainsString("'layout_style'", $menu_widget, 'The single-option, unused layout selector must not remain in the widget.');
        $this->assertSame(3, substr_count($menu_widget, 'echo \\Elementor\\Icons_Manager::render_icon($settings[\'classic_add_icon\']'));
        $this->assertStringContainsString("'badge_bg_color'", $menu_widget);
        $this->assertStringContainsString("'dark_badge_bg_color'", $menu_widget);
        $this->assertStringContainsString("'badge_text_color'", $menu_widget);
        $this->assertStringContainsString("'dark_badge_text_color'", $menu_widget);
        $this->assertStringContainsString("'card_hover_box_shadow'", $menu_widget);
        $this->assertStringContainsString("'card_hover_lift'", $menu_widget);
        $this->assertStringContainsString("'card_image_hover_scale'", $menu_widget);
        $this->assertStringContainsString("'card_image_transition_duration'", $menu_widget);
        $this->assertStringContainsString("'out_of_stock_typography'", $menu_widget);
        $this->assertStringContainsString("'out_of_stock_padding'", $menu_widget);
        $this->assertStringContainsString('.rmm-btn-order:not(.whatsapp):not(.call)', $menu_widget);
        $this->assertSame(0, substr_count($menu_widget, '.rmm-card-preset-modern .rmm-btn-order\' =>'));
        
        $view_switcher = file_get_contents($root . '/includes/Elementor/Widgets/ViewSwitcherWidget.php');
        $this->assertNotFalse($view_switcher);
        $this->assertStringContainsString('get_clean_icon_markup($grid_icon)', $view_switcher);
        $this->assertStringContainsString('get_clean_icon_markup($list_icon)', $view_switcher);
        $this->assertSame(2, substr_count($view_switcher, 'echo $this->get_clean_icon_markup('));
        $this->assertStringContainsString("'dark_' . \$mode . '_text_color'", $view_switcher);
        $this->assertStringContainsString("'dark_' . \$mode . '_background'", $view_switcher);
        $this->assertStringContainsString("'dark_' . \$mode . '_icon_color'", $view_switcher);
        $this->assertStringContainsString('.rmm-view-btn.is-active', $theme_css);
    }

    public function test_portaled_food_modal_and_catalog_drawer_have_dark_theme_defaults() {
        $root = dirname(__DIR__, 2);
        $theme_css = file_get_contents($root . '/assets/css/tastymenu-grid-theme.css');
        $script = file_get_contents($root . '/assets/js/frontend-menu.js');

        $this->assertNotFalse($theme_css);
        $this->assertNotFalse($script);
        $this->assertStringContainsString('function applyModalElementorContext', $script);
        $this->assertStringContainsString('function applyCatalogElementorContext', $script);
        $this->assertStringContainsString(':where(body.dark-theme) .rmm-modal-box', $theme_css);
        $this->assertStringContainsString(':where(body.dark-theme) .rmm-modal-ingredients-box', $theme_css);
        $this->assertStringContainsString(':where(body.dark-theme) .rmm-modal-btn-submit', $theme_css);
        $this->assertStringContainsString(':where(body.dark-theme) .rmm-catalog-drawer', $theme_css);
        $this->assertStringContainsString(':where(body.dark-theme) .rmm-catalog-item-card', $theme_css);
        $this->assertStringContainsString(':where(body.dark-theme) .rmm-catalog-grand-total-row', $theme_css);
    }

    public function test_every_registered_widget_exposes_elementor_style_controls_and_global_tokens() {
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
            $this->assertStringContainsString('TAB_STYLE', $source, $widget_name . ' has no Style tab.');
            $this->assertStringNotContainsString("'global' => []", $source, $widget_name . ' disables Elementor global styles.');
        }
    }

    public function test_elementor_defaults_page_contains_only_theme_and_language_defaults() {
        $root = dirname(__DIR__, 2);
        $settings = file_get_contents($root . '/includes/Elementor/ElementorSettings.php');
        $assets = file_get_contents($root . '/assets/css/elementor-defaults.css');

        $this->assertNotFalse($settings);
        $this->assertNotFalse($assets);
        $this->assertStringContainsString("'default_theme'", $settings);
        $this->assertStringContainsString("'default_language'", $settings);
        $this->assertStringNotContainsString('TokenSchema', $settings);
        $this->assertStringNotContainsString('CssCompiler', $settings);
        $this->assertStringContainsString('[data-theme="dark"]', $assets);
    }

    public function test_widgets_expose_controls_for_their_remaining_interface_icons() {
        $root = dirname(__DIR__, 2);
        $required = [
            'BranchSelectorWidget.php' => ['branch_icon', 'table_icon', 'show_branch_icon', 'show_table_icon'],
            'FloatingCartWidget.php' => ['cart_arrow_icon', 'show_cart_arrow', 'cart_arrow_size', 'cart_arrow_color'],
            'LanguageSwitcherWidget.php' => ['globe_icon', 'arrow_icon'],
            'FoodCardWidget.php' => ['placeholder_icon', 'chef_badge_icon', 'calorie_icon'],
            'FoodLoopWidget.php' => ['placeholder_icon'],
            'FoodModalWidget.php' => ['placeholder_icon'],
            'FoodMenuWidget.php' => ['modern_add_icon', 'classic_add_icon'],
        ];

        foreach ($required as $file => $controls) {
            $source = file_get_contents($root . '/includes/Elementor/Widgets/' . $file);
            $this->assertNotFalse($source);
            foreach ($controls as $control) {
                $this->assertStringContainsString("'" . $control . "'", $source, $file . ' is missing icon control ' . $control . '.');
            }
        }
    }

    public function test_clearing_an_elementor_icon_does_not_restore_a_hardcoded_fallback() {
        $root = dirname(__DIR__, 2);
        $checks = [
            'CategoryBarWidget.php' => ["echo '<i class=\"fas fa-utensils\"", "<i class=\"fas fa-bowl-food\""],
            'CategorySheetWidget.php' => ["echo '<i class=\"fas fa-utensils\"", "<i class=\"fas fa-bowl-food\""],
            'FoodCardWidget.php' => ["echo '<i class=\"fas fa-eye\""],
            'FoodLoopWidget.php' => ["echo '<i class=\"fas fa-eye\""],
            'FoodModalWidget.php' => ["echo '&times;'"],
            'SearchBarWidget.php' => ["echo '<i class=\"fas fa-search\""],
            'ViewSwitcherWidget.php' => ["echo '⊞'", "echo '☰'"],
        ];

        foreach ($checks as $file => $forbidden) {
            $source = file_get_contents($root . '/includes/Elementor/Widgets/' . $file);
            $this->assertNotFalse($source);
            foreach ($forbidden as $fragment) {
                $this->assertStringNotContainsString($fragment, $source, $file . ' restores a hardcoded icon after the Elementor icon is cleared.');
            }
        }
    }

    public function test_language_switcher_supports_a_fixed_trigger_label_and_keeps_dynamic_fallback() {
        $root = dirname(__DIR__, 2);
        $language_widget = file_get_contents($root . '/includes/Elementor/Widgets/LanguageSwitcherWidget.php');
        $theme_widget = file_get_contents($root . '/includes/Elementor/Widgets/ThemeToggleWidget.php');
        $script = file_get_contents($root . '/assets/js/frontend-menu.js');

        $this->assertNotFalse($language_widget);
        $this->assertNotFalse($theme_widget);
        $this->assertNotFalse($script);
        $this->assertStringContainsString("'static_label'", $language_widget);
        $this->assertStringContainsString('$trigger_label = ($static_label !== \'\') ? $static_label : $curr_label;', $language_widget);
        $this->assertStringContainsString('esc_html($trigger_label)', $language_widget);
        $this->assertStringNotContainsString("'static_label'", $theme_widget);
        $this->assertStringContainsString('hasElementorStateIcons', $script);
        $this->assertStringContainsString('if ($icon.length && !hasElementorStateIcons)', $script);
    }
}

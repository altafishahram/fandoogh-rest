<?php

use PHPUnit\Framework\TestCase;

class SearchBarLanguageDirectionTest extends TestCase {
    public function test_search_placeholder_and_direction_are_language_aware() {
        $root = dirname(__DIR__, 2);
        $searchWidget = file_get_contents($root . '/includes/Elementor/Widgets/SearchBarWidget.php');
        $languageManager = file_get_contents($root . '/includes/I18n/MultiLangManager.php');
        $searchStyles = file_get_contents($root . '/assets/css/frontend-menu-base.css');

        $this->assertStringContainsString('dir="<?php echo in_array', $searchWidget);
        $this->assertStringContainsString("'search_placeholder'=> 'Search dishes...'", $languageManager);
        $this->assertStringContainsString("'search_placeholder'=> '搜索菜品...'", $languageManager);
        $this->assertStringContainsString('margin-bottom: 0;', $searchStyles);
        $this->assertStringContainsString('inset-inline-start: 14px', $searchStyles);
        $this->assertStringContainsString('inset-inline-end: 12px', $searchStyles);
        $this->assertStringContainsString('padding-inline-start: 42px', $searchStyles);
        $this->assertStringContainsString('inset-inline-start: {{SIZE}}{{UNIT}};', $searchWidget);
    }
}

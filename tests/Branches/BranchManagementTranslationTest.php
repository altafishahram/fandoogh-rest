<?php

use PHPUnit\Framework\TestCase;

class BranchManagementTranslationTest extends TestCase {

    public function test_branch_management_supports_translatable_notes_end_to_end() {
        $root = dirname(__DIR__, 2);
        $rest = file_get_contents($root . '/includes/FrontendDashboard/RestApiController.php');
        $view = file_get_contents($root . '/includes/FrontendDashboard/Views/portal-app.php');
        $script = file_get_contents($root . '/assets/js/portal-pwa.js');
        $language = file_get_contents($root . '/includes/I18n/MultiLangManager.php');
        $sync = file_get_contents($root . '/includes/Branches/BranchContext.php');

        foreach ([$rest, $view, $script, $language, $sync] as $source) {
            $this->assertNotFalse($source);
            $this->assertStringContainsString('branch_style', $source);
            $this->assertStringContainsString('short_description', $source);
        }

        $this->assertStringContainsString("'branch_style'      => sanitize_textarea_field", $rest);
        $this->assertStringContainsString("'short_description' => sanitize_textarea_field", $rest);
        $this->assertStringContainsString("get_branch_translation", $sync);
        $this->assertStringContainsString("['name', 'address', 'hours', 'branch_style', 'short_description']", $script);
    }

    public function test_branch_info_shortcode_supports_current_and_explicit_branch_ids() {
        $root = dirname(__DIR__, 2);
        $shortcode = file_get_contents($root . '/includes/Branches/BranchInfoShortcode.php');

        $this->assertNotFalse($shortcode);
        $this->assertStringContainsString("add_shortcode('rmm_branch_info'", $shortcode);
        $this->assertStringContainsString("BranchContext::get_active_branch_id()", $shortcode);
        $this->assertStringContainsString("get_current_language()", $shortcode);
        $this->assertStringContainsString("short_description", $shortcode);
        $this->assertStringContainsString("'fields'    => 'name,phone,address,hours,branch_style,short_description'", $shortcode);
    }
}

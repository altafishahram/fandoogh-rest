<?php

use PHPUnit\Framework\TestCase;

class ModalPlaceholderCacheTest extends TestCase {

    public function test_modal_uses_branded_placeholder_and_bypasses_legacy_cached_urls() {
        $root = dirname(__DIR__, 2);
        $source = file_get_contents($root . '/includes/Menu/ModifiersEngine.php');

        $this->assertNotFalse($source);
        $this->assertStringContainsString("rmm_m_v2_", $source);
        $this->assertStringContainsString("RMM_PLUGIN_PATH . 'rmm-image-placeholder.webp'", $source);
        $this->assertStringContainsString("RMM_PLUGIN_URL . 'rmm-image-placeholder.webp'", $source);
    }
}

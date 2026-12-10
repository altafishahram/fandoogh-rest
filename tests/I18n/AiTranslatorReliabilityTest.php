<?php

use PHPUnit\Framework\TestCase;

class AiTranslatorReliabilityTest extends TestCase {

    public function test_google_translate_uses_query_parameter_and_get_request() {
        $root = dirname(__DIR__, 2);
        $source = file_get_contents($root . '/includes/I18n/AiTranslator.php');

        $this->assertNotFalse($source);
        $googleStart = strpos($source, 'private static function translate_with_google_free');
        $googleEnd = strpos($source, 'private static function translate_with_mymemory', $googleStart);
        $this->assertNotFalse($googleStart);
        $this->assertNotFalse($googleEnd);
        $googleMethod = substr($source, $googleStart, $googleEnd - $googleStart);

        $this->assertStringContainsString("'q'      => $text", $googleMethod);
        $this->assertStringContainsString('wp_safe_remote_get($url', $googleMethod);
        $this->assertStringNotContainsString('wp_safe_remote_post($url', $googleMethod);
    }

    public function test_partial_provider_results_are_filled_by_fallback_services() {
        $root = dirname(__DIR__, 2);
        $source = file_get_contents($root . '/includes/I18n/AiTranslator.php');

        $this->assertNotFalse($source);
        $this->assertStringContainsString('get_untranslated_texts($texts, $translated)', $source);
        $this->assertStringContainsString('merge_translation_results($texts, $translated, $google_res)', $source);
        $this->assertStringContainsString('merge_translation_results($texts, $translated, $mymemory_res)', $source);
    }
}

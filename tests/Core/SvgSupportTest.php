<?php

use PHPUnit\Framework\TestCase;
use RMM\Core\SvgSupport;

class SvgSupportTest extends TestCase {

    protected function setUp(): void {
        if (!class_exists('DOMDocument')) {
            $this->markTestSkipped('The DOM extension is required for SVG sanitization tests.');
        }
    }

    public function test_removes_inline_styles_and_style_elements(): void {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><style>.x{fill:url(https://evil.example/a)}</style><path class="x" style="fill:url(https://evil.example/b)" d="M0 0L1 1" fill="#123456"/></svg>';
        $clean = SvgSupport::sanitize($svg);
        $this->assertIsString($clean);
        $this->assertStringNotContainsString('<style', $clean);
        $this->assertStringNotContainsString('style=', $clean);
        $this->assertStringContainsString('fill="#123456"', $clean);
        $this->assertStringContainsString('d="M0 0L1 1"', $clean);
    }

    public function test_keeps_only_local_fragment_references(): void {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><defs><clipPath id="safe"><path d="M0 0"/></clipPath></defs><path clip-path="url(#safe)" fill="url(https://evil.example/payload.svg#x)" d="M0 0L1 1"/><use href="https://evil.example/external.svg#icon"/></svg>';
        $clean = SvgSupport::sanitize($svg);
        $this->assertIsString($clean);
        $this->assertStringContainsString('clip-path="url(#safe)"', $clean);
        $this->assertStringNotContainsString('https://evil.example', $clean);
        $this->assertStringNotContainsString('fill="url(', $clean);
        $this->assertStringNotContainsString('href="https://', $clean);
    }

    public function test_rejects_escaped_and_external_url_references(): void {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><path fill="u&#92;72l(https://evil.example/a)" stroke="url(//evil.example/b)" cursor="url(https://evil.example/cursor.cur), auto" d="M0 0L1 1"/></svg>';
        $clean = SvgSupport::sanitize($svg);
        $this->assertIsString($clean);
        $this->assertStringNotContainsString('evil.example', $clean);
        $this->assertStringNotContainsString('fill=', $clean);
        $this->assertStringNotContainsString('stroke=', $clean);
        $this->assertStringNotContainsString('cursor=', $clean);
    }

    public function test_keeps_safe_local_use_and_raster_data_images(): void {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><defs><path id="shape" d="M0 0L1 1"/></defs><use href="#shape"/><image href="data:image/png;base64,aGVsbG8="/></svg>';
        $clean = SvgSupport::sanitize($svg);
        $this->assertIsString($clean);
        $this->assertStringContainsString('href="#shape"', $clean);
        $this->assertStringContainsString('data:image/png;base64,aGVsbG8=', $clean);
    }

    public function test_rejects_doctype_and_non_svg_documents(): void {
        $this->assertNull(SvgSupport::sanitize('<!DOCTYPE svg [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><svg xmlns="http://www.w3.org/2000/svg">&xxe;</svg>'));
        $this->assertNull(SvgSupport::sanitize('<html><body>not svg</body></html>'));
    }
}

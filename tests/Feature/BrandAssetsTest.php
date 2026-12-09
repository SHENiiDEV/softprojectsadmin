<?php

namespace Tests\Feature;

use Tests\TestCase;

class BrandAssetsTest extends TestCase
{
    public function test_logo_and_icons_exist_with_expected_sizes(): void
    {
        $expected = [
            'brand/softprojects-mark.png' => [512, 512],
            'favicon.png' => [256, 256],
            'apple-touch-icon.png' => [180, 180],
            'pwa-192x192.png' => [192, 192],
            'pwa-512x512.png' => [512, 512],
        ];

        foreach ($expected as $file => $size) {
            $path = public_path($file);
            $this->assertFileExists($path, $file);
            $this->assertSame($size, array_slice(getimagesize($path), 0, 2), $file);
        }

        $this->assertFileExists(public_path('favicon.ico'));
    }

    public function test_login_page_and_manifest_use_the_brand_assets(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('brand/softprojects-mark.png', false)
            ->assertSee('favicon.png?v=2', false);

        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true);
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }

        $this->assertStringContainsString('/brand/softprojects-mark.png', file_get_contents(public_path('sw.js')));
    }
}

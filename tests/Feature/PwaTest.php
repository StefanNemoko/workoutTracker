<?php

namespace Tests\Feature;

use Tests\TestCase;

class PwaTest extends TestCase
{
    private function manifest(): array
    {
        return json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_manifest_describes_an_installable_app(): void
    {
        $manifest = $this->manifest();

        $this->assertSame('Workout Tracker', $manifest['name']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('/', $manifest['start_url']);
        $this->assertSame('#eff9f0', $manifest['background_color']);
        $this->assertSame('#eff9f0', $manifest['theme_color']);
        $this->assertContains('maskable', array_column($manifest['icons'], 'purpose'));
    }

    public function test_every_icon_exists_at_its_stated_size(): void
    {
        foreach ($this->manifest()['icons'] as $icon) {
            $path = public_path(ltrim($icon['src'], '/'));
            $this->assertFileExists($path);
            [$width, $height] = getimagesize($path);
            $this->assertSame($icon['sizes'], "{$width}x{$height}", $icon['src']);
        }

        [$width] = getimagesize(public_path('icons/apple-touch-icon.png'));
        $this->assertSame(180, $width);
    }

    public function test_pages_link_the_manifest_and_apple_icon(): void
    {
        $this->get('/login')
            ->assertSee('<link rel="manifest" href="/manifest.webmanifest">', false)
            ->assertSee('<link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">', false)
            ->assertSee('<meta name="apple-mobile-web-app-capable" content="yes">', false);
    }
}

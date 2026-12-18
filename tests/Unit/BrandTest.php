<?php

namespace Tests\Unit;

use App\Support\Brand;
use PHPUnit\Framework\TestCase;

class BrandTest extends TestCase
{
    public function test_text_colour_keeps_accessible_contrast_at_palette_boundaries(): void
    {
        foreach (['#C64F00', '#176B3A', '#FFB347', '#777777', '#767676', '#000000', '#FFFFFF', '#996622'] as $color) {
            $this->assertGreaterThanOrEqual(4.5, Brand::contrast($color, Brand::foreground($color)), $color);
        }
    }
}

<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class UtilsTest extends TestCase
{
    public function testTagsParsing(): void
    {
        $tags = explode(",", "pizza, mardi, pizza");

        $tags = array_map('trim', $tags);
        $tags = array_unique($tags);

        $this->assertCount(2, $tags);
    }
}

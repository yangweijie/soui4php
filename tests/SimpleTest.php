<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use SOUI4PHP\Utils\SouiPlatformManager;

class SimpleTest extends TestCase
{
    public function testBasicFunctionality(): void
    {
        // 简单的断言测试
        $this->assertTrue(true);
        $this->assertEquals(2 + 2, 4);
    }
    
    public function testPlatformManagerExists(): void
    {
        $platform = SouiPlatformManager::getInstance();
        $this->assertNotNull($platform);
    }
}
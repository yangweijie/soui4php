<?php
declare(strict_types=1);

namespace SOUI4PHP\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SOUI4PHP\FFI\SouiFFI;
use SOUI4PHP\Exceptions\LibraryLoadException;

class SouiFFITest extends TestCase
{
    private SouiFFI $ffi;

    protected function setUp(): void
    {
        // 清除单例实例
        $reflection = new \ReflectionClass(SouiFFI::class);
        $instanceProp = $reflection->getProperty('instance');
        $instanceProp->setAccessible(true);
        $instanceProp->setValue(null, null);
        
        $this->ffi = SouiFFI::getInstance();
    }

    public function testSingletonPattern(): void
    {
        $instance1 = SouiFFI::getInstance();
        $instance2 = SouiFFI::getInstance();
        $this->assertSame($instance1, $instance2);
    }

    public function testInitialization(): void
    {
        $this->ffi->initialize();
        
        // 初始化后应该要么是真实模式，要么是模拟模式
        $this->assertTrue($this->ffi->isInitialized());
    }

    public function testMockModeDetection(): void
    {
        $this->ffi->initialize();
        $isMockMode = $this->ffi->isMockMode();
        $this->assertIsBool($isMockMode);
    }

    public function testErrorHandling(): void
    {
        $this->ffi->initialize();
        
        $error = $this->ffi->getLastError();
        $this->assertIsInt($error);
    }

    public function testCStringCreation(): void
    {
        $this->ffi->initialize();
        
        $cString = $this->ffi->createCString('test');
        $this->assertNotNull($cString);
    }

    public function testBoolPointerCreation(): void
    {
        $this->ffi->initialize();
        
        $boolPtr = $this->ffi->createBoolPointer(true);
        $this->assertNotNull($boolPtr);
    }

    public function testPlatformManagerAccess(): void
    {
        $platformManager = $this->ffi->getPlatformManager();
        $this->assertNotNull($platformManager);
    }
}
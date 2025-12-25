<?php
declare(strict_types=1);

namespace SOUI4PHP\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SOUI4PHP\Utils\SouiPlatformManager;
use SOUI4PHP\Exceptions\PlatformNotSupportedException;

class PlatformManagerTest extends TestCase
{
    private SouiPlatformManager $platformManager;

    protected function setUp(): void
    {
        // 清除单例实例
        $reflection = new \ReflectionClass(SouiPlatformManager::class);
        $instanceProp = $reflection->getProperty('instance');
        $instanceProp->setAccessible(true);
        $instanceProp->setValue(null, null);
        
        $this->platformManager = SouiPlatformManager::getInstance();
    }

    public function testPlatformDetection(): void
    {
        $platform = $this->platformManager->getPlatform();
        $this->assertNotEmpty($platform);
        $this->assertContains($platform, ['windows', 'linux', 'darwin']);
    }

    public function testArchitectureDetection(): void
    {
        $architecture = $this->platformManager->getArchitecture();
        $this->assertNotEmpty($architecture);
        $this->assertContains($architecture, ['x64', 'x86', 'arm64', 'arm']);
    }

    public function testLibraryPathsNotEmpty(): void
    {
        $paths = $this->platformManager->getLibraryPaths();
        $this->assertNotEmpty($paths);
        $this->assertIsArray($paths);
    }

    public function testLibrarySearch(): void
    {
        $libraryPath = $this->platformManager->findLibrary('soui_wrapper');
        // 库可能存在也可能不存在，取决于是否已编译
        $this->assertTrue($libraryPath === null || file_exists($libraryPath));
    }

    public function testSingletonPattern(): void
    {
        $instance1 = SouiPlatformManager::getInstance();
        $instance2 = SouiPlatformManager::getInstance();
        $this->assertSame($instance1, $instance2);
    }
}
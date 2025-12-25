<?php
declare(strict_types=1);

namespace SOUI4PHP\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SOUI4PHP\Core\SouiApplication;
use SOUI4PHP\Exceptions\LibraryLoadException;

class SouiApplicationTest extends TestCase
{
    private SouiApplication $app;

    protected function setUp(): void
    {
        $this->app = new SouiApplication();
    }

    public function testApplicationCreation(): void
    {
        $this->assertInstanceOf(SouiApplication::class, $this->app);
    }

    public function testInitialization(): void
    {
        $this->app->initialize();
        $this->assertTrue($this->app->isInitialized());
    }

    public function testConfigurationManagement(): void
    {
        $this->app->initialize();
        
        $this->app->setConfig(['test_key' => 'test_value']);
        $value = $this->app->getConfigValue('test_key');
        $this->assertEquals('test_value', $value);
    }

    public function testConfigDefaultValue(): void
    {
        $this->app->initialize();
        
        $value = $this->app->getConfigValue('non_existent', 'default_value');
        $this->assertEquals('default_value', $value);
    }

    public function testWindowCreation(): void
    {
        $this->app->initialize();
        
        $window = $this->app->createWindow(400, 300, 'Test Window');
        $this->assertNotNull($window);
    }

    public function testFFIAccess(): void
    {
        $ffi = $this->app->getFFI();
        $this->assertNotNull($ffi);
    }

    public function testRunBeforeInitialization(): void
    {
        $this->expectException(LibraryLoadException::class);
        $this->app->run();
    }
}
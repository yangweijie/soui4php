<?php

declare(strict_types=1);

namespace SOUI4PHP\Tests\Resources;

use PHPUnit\Framework\TestCase;
use SOUI4PHP\Resources\SouiResourceManager;
use SOUI4PHP\Exceptions\SouiException;

/**
 * 资源管理器测试
 */
class SouiResourceManagerTest extends TestCase
{
    private SouiResourceManager $resourceManager;
    private string $tempDir;
    
    protected function setUp(): void
    {
        $this->resourceManager = SouiResourceManager::getInstance();
        $this->resourceManager->clearAllResources();
        
        // 创建临时目录
        $this->tempDir = sys_get_temp_dir() . '/soui_test_' . uniqid();
        mkdir($this->tempDir, 0755, true);
    }
    
    protected function tearDown(): void
    {
        $this->resourceManager->clearAllResources();
        
        // 清理临时目录
        $this->removeDirectory($this->tempDir);
    }
    
    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }
        rmdir($dir);
    }
    
    public function testSingleton(): void
    {
        $instance1 = SouiResourceManager::getInstance();
        $instance2 = SouiResourceManager::getInstance();
        
        $this->assertSame($instance1, $instance2);
    }
    
    public function testLoadImage(): void
    {
        // 创建临时图片文件
        $imagePath = $this->tempDir . '/test.png';
        file_put_contents($imagePath, 'fake png data');
        
        $resource = $this->resourceManager->loadImage($imagePath);
        
        $this->assertNotNull($resource);
        $this->assertEquals(SouiResourceManager::TYPE_IMAGE, $resource['type']);
        $this->assertEquals($imagePath, $resource['path']);
        $this->assertTrue($this->resourceManager->hasResource($imagePath));
    }
    
    public function testLoadImageWithCustomName(): void
    {
        $imagePath = $this->tempDir . '/test.png';
        file_put_contents($imagePath, 'fake png data');
        
        $customName = 'my_image';
        $resource = $this->resourceManager->loadImage($imagePath, $customName);
        
        $this->assertTrue($this->resourceManager->hasResource($customName));
        $this->assertFalse($this->resourceManager->hasResource($imagePath));
    }
    
    public function testLoadImageWithNonexistentFile(): void
    {
        $this->expectException(SouiException::class);
        $this->expectExceptionMessage('图片文件不存在');
        
        $this->resourceManager->loadImage('/nonexistent/path/image.png');
    }
    
    public function testLoadImageWithUnsupportedFormat(): void
    {
        $imagePath = $this->tempDir . '/test.xyz';
        file_put_contents($imagePath, 'fake data');
        
        $this->expectException(SouiException::class);
        $this->expectExceptionMessage('不支持的图片格式');
        
        $this->resourceManager->loadImage($imagePath);
    }
    
    public function testLoadFont(): void
    {
        $fontPath = $this->tempDir . '/test.ttf';
        file_put_contents($fontPath, 'fake ttf data');
        
        $resource = $this->resourceManager->loadFont($fontPath);
        
        $this->assertNotNull($resource);
        $this->assertEquals(SouiResourceManager::TYPE_FONT, $resource['type']);
        $this->assertEquals($fontPath, $resource['path']);
        $this->assertEquals(12, $resource['size']); // 默认大小
        $this->assertTrue($this->resourceManager->hasResource($fontPath));
    }
    
    public function testLoadFontWithCustomSize(): void
    {
        $fontPath = $this->tempDir . '/test.ttf';
        file_put_contents($fontPath, 'fake ttf data');
        
        $customSize = 16;
        $resource = $this->resourceManager->loadFont($fontPath, null, $customSize);
        
        $this->assertEquals($customSize, $resource['size']);
    }
    
    public function testLoadStyle(): void
    {
        $stylePath = $this->tempDir . '/test.css';
        $cssContent = 'body { margin: 0; padding: 0; }';
        file_put_contents($stylePath, $cssContent);
        
        $resource = $this->resourceManager->loadStyle($stylePath);
        
        $this->assertNotNull($resource);
        $this->assertEquals(SouiResourceManager::TYPE_STYLE, $resource['type']);
        $this->assertEquals($stylePath, $resource['path']);
        $this->assertEquals($cssContent, $resource['content']);
        $this->assertTrue($this->resourceManager->hasResource($stylePath));
    }
    
    public function testLoadLayout(): void
    {
        $layoutPath = $this->tempDir . '/test.xml';
        $xmlContent = '<?xml version="1.0"?><window name="main"><button name="btn1" text="Click"/></window>';
        file_put_contents($layoutPath, $xmlContent);
        
        $resource = $this->resourceManager->loadLayout($layoutPath);
        
        $this->assertNotNull($resource);
        $this->assertEquals(SouiResourceManager::TYPE_LAYOUT, $resource['type']);
        $this->assertEquals($layoutPath, $resource['path']);
        $this->assertEquals($xmlContent, $resource['content']);
        $this->assertTrue($this->resourceManager->hasResource($layoutPath));
    }
    
    public function testLoadLayoutWithInvalidXml(): void
    {
        $layoutPath = $this->tempDir . '/invalid.xml';
        file_put_contents($layoutPath, '<?xml version="1.0"?><invalid><xml>');
        
        $this->expectException(SouiException::class);
        $this->expectExceptionMessage('无效的 XML 格式');
        
        $this->resourceManager->loadLayout($layoutPath);
    }
    
    public function testLoadString(): void
    {
        $content = 'Hello, World!';
        $name = 'greeting';
        
        $resource = $this->resourceManager->loadString($content, $name);
        
        $this->assertNotNull($resource);
        $this->assertEquals(SouiResourceManager::TYPE_STRING, $resource['type']);
        $this->assertEquals($name, $resource['name']);
        $this->assertEquals($content, $resource['content']);
        $this->assertTrue($this->resourceManager->hasResource($name));
    }
    
    public function testGetResource(): void
    {
        $imagePath = $this->tempDir . '/test.png';
        file_put_contents($imagePath, 'fake png data');
        
        $loadedResource = $this->resourceManager->loadImage($imagePath);
        $retrievedResource = $this->resourceManager->getResource($imagePath);
        
        $this->assertSame($loadedResource, $retrievedResource);
    }
    
    public function testGetNonexistentResource(): void
    {
        $this->expectException(SouiException::class);
        $this->expectExceptionMessage('资源不存在');
        
        $this->resourceManager->getResource('nonexistent');
    }
    
    public function testResourceReferenceCounting(): void
    {
        $imagePath = $this->tempDir . '/test.png';
        file_put_contents($imagePath, 'fake png data');
        
        // 第一次加载
        $resource1 = $this->resourceManager->loadImage($imagePath);
        $this->assertEquals(1, $this->resourceManager->getRefCount($imagePath));
        
        // 再次加载相同资源应该增加引用计数
        $resource2 = $this->resourceManager->loadImage($imagePath);
        $this->assertEquals(2, $this->resourceManager->getRefCount($imagePath));
        
        // 应该返回相同的资源对象
        $this->assertSame($resource1, $resource2);
    }
    
    public function testAddReference(): void
    {
        $imagePath = $this->tempDir . '/test.png';
        file_put_contents($imagePath, 'fake png data');
        
        $this->resourceManager->loadImage($imagePath);
        $this->assertEquals(1, $this->resourceManager->getRefCount($imagePath));
        
        $this->assertTrue($this->resourceManager->addReference($imagePath));
        $this->assertEquals(2, $this->resourceManager->getRefCount($imagePath));
        
        // 对不存在的资源添加引用应该失败
        $this->assertFalse($this->resourceManager->addReference('nonexistent'));
    }
    
    public function testReleaseResource(): void
    {
        $imagePath = $this->tempDir . '/test.png';
        file_put_contents($imagePath, 'fake png data');
        
        $this->resourceManager->loadImage($imagePath);
        $this->resourceManager->addReference($imagePath);
        $this->assertEquals(2, $this->resourceManager->getRefCount($imagePath));
        
        // 释放一次，引用计数应该减少但资源仍然存在
        $this->assertTrue($this->resourceManager->releaseResource($imagePath));
        $this->assertEquals(1, $this->resourceManager->getRefCount($imagePath));
        $this->assertTrue($this->resourceManager->hasResource($imagePath));
        
        // 再次释放，资源应该被完全删除
        $this->assertTrue($this->resourceManager->releaseResource($imagePath));
        $this->assertEquals(0, $this->resourceManager->getRefCount($imagePath));
        $this->assertFalse($this->resourceManager->hasResource($imagePath));
    }
    
    public function testReleaseNonexistentResource(): void
    {
        $this->assertFalse($this->resourceManager->releaseResource('nonexistent'));
    }
    
    public function testClearAllResources(): void
    {
        // 创建多个资源
        $imagePath = $this->tempDir . '/test.png';
        $fontPath = $this->tempDir . '/test.ttf';
        $stylePath = $this->tempDir . '/test.css';
        
        file_put_contents($imagePath, 'fake png data');
        file_put_contents($fontPath, 'fake ttf data');
        file_put_contents($stylePath, 'body { margin: 0; }');
        
        $this->resourceManager->loadImage($imagePath);
        $this->resourceManager->loadFont($fontPath);
        $this->resourceManager->loadStyle($stylePath);
        
        $this->assertTrue($this->resourceManager->hasResource($imagePath));
        $this->assertTrue($this->resourceManager->hasResource($fontPath));
        $this->assertTrue($this->resourceManager->hasResource($stylePath));
        
        $this->resourceManager->clearAllResources();
        
        $this->assertFalse($this->resourceManager->hasResource($imagePath));
        $this->assertFalse($this->resourceManager->hasResource($fontPath));
        $this->assertFalse($this->resourceManager->hasResource($stylePath));
    }
    
    public function testGetStatistics(): void
    {
        // 创建不同类型的资源
        $imagePath = $this->tempDir . '/test.png';
        $fontPath = $this->tempDir . '/test.ttf';
        
        file_put_contents($imagePath, 'fake png data');
        file_put_contents($fontPath, 'fake ttf data');
        
        $this->resourceManager->loadImage($imagePath);
        $this->resourceManager->loadFont($fontPath);
        $this->resourceManager->addReference($imagePath);
        
        $stats = $this->resourceManager->getStatistics();
        
        $this->assertEquals(2, $stats['total_resources']);
        $this->assertEquals(3, $stats['total_references']); // 1 + 2 (image with extra ref)
        $this->assertEquals(1, $stats['resource_types']['image']);
        $this->assertEquals(1, $stats['resource_types']['font']);
        $this->assertArrayHasKey($imagePath, $stats['resource_details']);
        $this->assertArrayHasKey($fontPath, $stats['resource_details']);
        $this->assertEquals(2, $stats['resource_details'][$imagePath]['ref_count']);
        $this->assertEquals(1, $stats['resource_details'][$fontPath]['ref_count']);
    }
    
    public function testPreloadDirectory(): void
    {
        // 创建测试文件
        $imagePath = $this->tempDir . '/test.png';
        $fontPath = $this->tempDir . '/test.ttf';
        $xmlPath = $this->tempDir . '/test.xml';
        $cssPath = $this->tempDir . '/test.css';
        $txtPath = $this->tempDir . '/test.txt'; // 不支持的格式
        
        file_put_contents($imagePath, 'fake png data');
        file_put_contents($fontPath, 'fake ttf data');
        file_put_contents($xmlPath, '<?xml version="1.0"?><window name="main"/>');
        file_put_contents($cssPath, 'body { margin: 0; }');
        file_put_contents($txtPath, 'plain text');
        
        $loadedResources = $this->resourceManager->preloadDirectory($this->tempDir);
        
        $this->assertCount(4, $loadedResources);
        $this->assertTrue($this->resourceManager->hasResource('test'));
        $this->assertFalse($this->resourceManager->hasResource('test.txt'));
    }
    
    public function testPreloadNonexistentDirectory(): void
    {
        $this->expectException(SouiException::class);
        $this->expectExceptionMessage('目录不存在');
        
        $this->resourceManager->preloadDirectory('/nonexistent/directory');
    }
    
    public function testCleanupUnusedResources(): void
    {
        // 创建资源
        $imagePath1 = $this->tempDir . '/test1.png';
        $imagePath2 = $this->tempDir . '/test2.png';
        
        file_put_contents($imagePath1, 'fake png data 1');
        file_put_contents($imagePath2, 'fake png data 2');
        
        $this->resourceManager->loadImage($imagePath1);
        $this->resourceManager->loadImage($imagePath2);
        
        // 为第二个资源添加额外引用
        $this->resourceManager->addReference($imagePath2);
        
        $cleanedCount = $this->resourceManager->cleanupUnusedResources();
        
        // 只有第一个资源应该被清理 (引用计数为 1)
        $this->assertEquals(1, $cleanedCount);
        $this->assertFalse($this->resourceManager->hasResource($imagePath1));
        $this->assertTrue($this->resourceManager->hasResource($imagePath2));
    }
    
    public function testGetSupportedTypes(): void
    {
        $types = $this->resourceManager->getSupportedTypes();
        
        $this->assertIsArray($types);
        $this->assertNotEmpty($types);
        $this->assertContains(SouiResourceManager::TYPE_IMAGE, $types);
        $this->assertContains(SouiResourceManager::TYPE_FONT, $types);
        $this->assertContains(SouiResourceManager::TYPE_STYLE, $types);
    }
}
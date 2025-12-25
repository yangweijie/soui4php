<?php

require __DIR__ . '/../vendor/autoload.php';

use SOUI4PHP\Core\SouiApplication;
use SOUI4PHP\Resources\SouiResourceManager;
use SOUI4PHP\Resources\SouiXmlLayoutParser;
use SOUI4PHP\Exceptions\SouiException;

/**
 * SOUI4PHP 资源管理演示
 * 
 * 这个示例展示了如何使用资源管理系统加载和管理各种资源
 */

echo "=== SOUI4PHP 资源管理演示 ===\n\n";

try {
    // 1. 创建应用程序实例
    echo "1. 创建应用程序实例...\n";
    $app = new SouiApplication();
    $app->initialize();
    
    // 2. 获取资源管理器
    echo "2. 获取资源管理器...\n";
    $resourceManager = SouiResourceManager::getInstance();
    
    // 3. 创建临时资源文件
    echo "3. 创建临时资源文件...\n";
    $tempDir = sys_get_temp_dir() . '/soui_resource_demo_' . uniqid();
    mkdir($tempDir, 0755, true);
    
    // 创建测试图片文件
    $imagePath = $tempDir . '/test_image.png';
    file_put_contents($imagePath, 'fake_png_data_' . uniqid());
    echo "   ✓ 创建图片文件: " . basename($imagePath) . "\n";
    
    // 创建测试字体文件
    $fontPath = $tempDir . '/test_font.ttf';
    file_put_contents($fontPath, 'fake_ttf_data_' . uniqid());
    echo "   ✓ 创建字体文件: " . basename($fontPath) . "\n";
    
    // 创建测试样式文件
    $stylePath = $tempDir . '/test_style.css';
    $cssContent = "
.button {
    background-color: #007bff;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 4px;
}

.window {
    font-family: Arial, sans-serif;
    background-color: #f8f9fa;
}
";
    file_put_contents($stylePath, $cssContent);
    echo "   ✓ 创建样式文件: " . basename($stylePath) . "\n";
    
    // 创建测试 XML 布局文件
    $layoutPath = $tempDir . '/test_layout.xml';
    $xmlContent = '<?xml version="1.0" encoding="UTF-8"?>
<window name="main_window" title="资源管理演示" width="800" height="600">
    <panel name="content_panel" x="10" y="10" width="780" height="580">
        <button name="btn1" text="加载图片" x="20" y="20" width="120" height="40"/>
        <button name="btn2" text="加载字体" x="150" y="20" width="120" height="40"/>
        <label name="lbl1" text="资源状态:" x="20" y="80" width="200" height="30"/>
        <image name="img1" src="test_image.png" x="20" y="120" width="100" height="100"/>
    </panel>
</window>';
    file_put_contents($layoutPath, $xmlContent);
    echo "   ✓ 创建布局文件: " . basename($layoutPath) . "\n";
    
    // 4. 加载各种资源
    echo "\n4. 加载各种资源...\n";
    
    // 加载图片资源
    echo "   加载图片资源...\n";
    $imageResource = $resourceManager->loadImage($imagePath, 'demo_image');
    echo "   ✓ 图片资源加载成功，类型: {$imageResource['type']}\n";
    echo "   ✓ 图片尺寸: {$imageResource['width']}x{$imageResource['height']}\n";
    echo "   ✓ 图片格式: {$imageResource['format']}\n";
    
    // 加载字体资源
    echo "   加载字体资源...\n";
    $fontResource = $resourceManager->loadFont($fontPath, 'demo_font', 16);
    echo "   ✓ 字体资源加载成功，类型: {$fontResource['type']}\n";
    echo "   ✓ 字体大小: {$fontResource['size']}\n";
    echo "   ✓ 字体系列: {$fontResource['family']}\n";
    
    // 加载样式资源
    echo "   加载样式资源...\n";
    $styleResource = $resourceManager->loadStyle($stylePath, 'demo_style');
    echo "   ✓ 样式资源加载成功，类型: {$styleResource['type']}\n";
    echo "   ✓ 样式大小: {$styleResource['size']} 字节\n";
    
    // 加载布局资源
    echo "   加载布局资源...\n";
    $layoutResource = $resourceManager->loadLayout($layoutPath, 'demo_layout');
    echo "   ✓ 布局资源加载成功，类型: {$layoutResource['type']}\n";
    echo "   ✓ 布局大小: {$layoutResource['size']} 字节\n";
    echo "   ✓ 元素数量: {$layoutResource['elements']}\n";
    
    // 加载字符串资源
    echo "   加载字符串资源...\n";
    $stringResource = $resourceManager->loadString('Hello, SOUI4PHP!', 'greeting_message');
    echo "   ✓ 字符串资源加载成功，类型: {$stringResource['type']}\n";
    echo "   ✓ 字符串长度: {$stringResource['length']}\n";
    
    // 5. 测试资源引用计数
    echo "\n5. 测试资源引用计数...\n";
    
    echo "   图片资源引用计数: " . $resourceManager->getRefCount('demo_image') . "\n";
    echo "   再次加载相同图片资源...\n";
    $imageResource2 = $resourceManager->loadImage($imagePath, 'demo_image');
    echo "   图片资源引用计数: " . $resourceManager->getRefCount('demo_image') . "\n";
    echo "   ✓ 引用计数自动增加\n";
    
    // 6. 测试资源查找和管理
    echo "\n6. 测试资源查找和管理...\n";
    
    echo "   检查资源是否存在:\n";
    echo "   - demo_image: " . ($resourceManager->hasResource('demo_image') ? '存在' : '不存在') . "\n";
    echo "   - demo_font: " . ($resourceManager->hasResource('demo_font') ? '存在' : '不存在') . "\n";
    echo "   - nonexistent: " . ($resourceManager->hasResource('nonexistent') ? '存在' : '不存在') . "\n";
    
    echo "   获取资源:\n";
    $retrievedImage = $resourceManager->getResource('demo_image');
    echo "   ✓ 成功获取图片资源\n";
    
    // 7. 测试资源释放
    echo "\n7. 测试资源释放...\n";
    
    echo "   释放一次图片资源引用...\n";
    $released = $resourceManager->releaseResource('demo_image');
    echo "   释放结果: " . ($released ? '成功' : '失败') . "\n";
    echo "   图片资源引用计数: " . $resourceManager->getRefCount('demo_image') . "\n";
    
    echo "   再次释放图片资源...\n";
    $released = $resourceManager->releaseResource('demo_image');
    echo "   释放结果: " . ($released ? '成功' : '失败') . "\n";
    echo "   图片资源还存在: " . ($resourceManager->hasResource('demo_image') ? '是' : '否') . "\n";
    echo "   ✓ 资源在引用计数为 0 时自动释放\n";
    
    // 8. 演示 XML 布局解析
    echo "\n8. 演示 XML 布局解析...\n";
    
    $xmlParser = new SouiXmlLayoutParser();
    echo "   解析 XML 布局文件...\n";
    
    $parseResult = $xmlParser->parseFile($layoutPath);
    echo "   ✓ XML 解析成功\n";
    echo "   - 根元素: {$parseResult['root_element']}\n";
    echo "   - 总元素数: {$parseResult['statistics']['total_elements']}\n";
    echo "   - 最大深度: {$parseResult['statistics']['max_depth']}\n";
    echo "   - 总属性数: {$parseResult['statistics']['total_attributes']}\n";
    
    echo "   元素类型统计:\n";
    foreach ($parseResult['statistics']['element_types'] as $type => $count) {
        echo "     - {$type}: {$count} 个\n";
    }
    
    echo "   资源引用:\n";
    foreach ($parseResult['resource_references'] as $type => $references) {
        if (!empty($references)) {
            echo "     - {$type}: " . implode(', ', $references) . "\n";
        }
    }
    
    // 9. 演示批量资源加载
    echo "\n9. 演示批量资源加载...\n";
    
    // 创建更多测试文件
    $imagePath2 = $tempDir . '/test_image2.jpg';
    file_put_contents($imagePath2, 'fake_jpg_data_' . uniqid());
    
    $fontPath2 = $tempDir . '/test_font2.otf';
    file_put_contents($fontPath2, 'fake_otf_data_' . uniqid());
    
    echo "   预加载目录资源...\n";
    $loadedResources = $resourceManager->preloadDirectory($tempDir);
    echo "   ✓ 成功预加载 " . count($loadedResources) . " 个资源\n";
    echo "   加载的资源: " . implode(', ', $loadedResources) . "\n";
    
    // 10. 获取资源统计信息
    echo "\n10. 资源统计信息:\n";
    
    $stats = $resourceManager->getStatistics();
    echo "   总资源数量: {$stats['total_resources']}\n";
    echo "   总引用数: {$stats['total_references']}\n";
    echo "   资源类型统计:\n";
    foreach ($stats['resource_types'] as $type => $count) {
        echo "     - {$type}: {$count} 个\n";
    }
    
    echo "   资源详情:\n";
    foreach ($stats['resource_details'] as $name => $details) {
        echo "     - {$name}: {$details['type']} (引用数: {$details['ref_count']})\n";
    }
    
    // 11. 演示资源清理
    echo "\n11. 演示资源清理...\n";
    
    echo "   清理未使用的资源...\n";
    $cleanedCount = $resourceManager->cleanupUnusedResources();
    echo "   ✓ 清理了 {$cleanedCount} 个未使用的资源\n";
    
    echo "   清理所有资源...\n";
    $resourceManager->clearAllResources();
    echo "   ✓ 所有资源已清理\n";
    
    $finalStats = $resourceManager->getStatistics();
    echo "   最终资源数量: {$finalStats['total_resources']}\n";
    
    // 12. 清理临时文件
    echo "\n12. 清理临时文件...\n";
    
    $files = array_diff(scandir($tempDir), ['.', '..']);
    foreach ($files as $file) {
        unlink($tempDir . '/' . $file);
    }
    rmdir($tempDir);
    echo "   ✓ 临时文件已清理\n";
    
    echo "\n=== 资源管理演示完成 ===\n";
    echo "✓ 资源加载功能正常\n";
    echo "✓ 资源引用计数正常\n";
    echo "✓ 资源查找和管理正常\n";
    echo "✓ XML 布局解析正常\n";
    echo "✓ 批量资源加载正常\n";
    echo "✓ 资源统计和清理正常\n";
    
} catch (Exception $e) {
    echo "❌ 错误: " . $e->getMessage() . "\n";
    echo "堆栈跟踪:\n" . $e->getTraceAsString() . "\n";
}

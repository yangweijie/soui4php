<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use SOUI4PHP\Core\SouiApplication;

/**
 * SOUI4PHP Hello World 示例
 */
try {
    // 创建应用程序实例
    $app = new SouiApplication();
    
    // 初始化应用程序
    $app->initialize();
    
    // 设置配置
    $app->setConfig([
        'debug' => 'true',
        'theme' => 'default'
    ]);
    
    // 创建主窗口
    $window = $app->createWindow(800, 600, 'Hello SOUI4PHP');
    
    // 显示窗口
    $window->show();
    
    // 运行应用程序
    $app->run();
    
    // 检查是否使用真实库
    $ffi = $app->getFFI();
    if ($ffi->isMockMode()) {
        echo "SOUI4PHP 应用程序运行成功！(模拟模式)\n";
        echo "注意: 当前运行在模拟模式下，因为没有实际的 SOUI 库。\n";
        echo "要运行完整的 GUI 应用程序，需要先编译 C++ 包装器库。\n";
    } else {
        echo "SOUI4PHP 应用程序运行成功！(真实库)\n";
        echo "✅ 使用真实的 C++ 库进行 GUI 渲染！\n";
    }
    
} catch (Exception $e) {
    echo "错误: " . $e->getMessage() . "\n";
    echo "类型: " . get_class($e) . "\n";
    echo "文件: " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo "堆栈跟踪:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}
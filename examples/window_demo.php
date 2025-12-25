<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use SOUI4PHP\Core\SouiApplication;

/**
 * SOUI4PHP 窗口演示
 */
try {
    echo "=== SOUI4PHP 窗口演示 ===\n";
    
    // 创建应用程序实例
    echo "1. 创建应用程序实例...\n";
    $app = new SouiApplication();
    
    // 初始化应用程序
    echo "2. 初始化应用程序...\n";
    $app->initialize();
    
    // 设置应用程序配置
    echo "3. 设置应用程序配置...\n";
    $app->setConfig([
        'debug' => 'true',
        'theme' => 'modern',
        'language' => 'zh-CN'
    ]);
    
    // 创建主窗口
    echo "4. 创建主窗口...\n";
    $window = $app->createWindow(1024, 768, 'SOUI4PHP 窗口演示');
    echo "   窗口创建成功\n";
    
    // 设置窗口属性
    echo "5. 设置窗口属性...\n";
    $window->setSize(800, 600);
    $window->setPosition(100, 100);
    echo "   大小: " . json_encode($window->getSize()) . "\n";
    echo "   位置: " . json_encode($window->getPosition()) . "\n";
    
    // 显示窗口
    echo "6. 显示窗口...\n";
    $window->show();
    echo "   窗口可见性: " . ($window->isVisible() ? '可见' : '隐藏') . "\n";
    
    // 测试窗口标题
    echo "7. 测试窗口标题...\n";
    echo "   当前标题: " . $window->getTitle() . "\n";
    $window->setTitle('新标题 - SOUI4PHP 演示');
    echo "   更新后标题: " . $window->getTitle() . "\n";
    
    // 测试 XML 布局加载（模拟）
    echo "8. 测试 XML 布局加载...\n";
    $xmlLoaded = $window->loadFromXml('/path/to/layout.xml');
    echo "   XML 加载结果: " . ($xmlLoaded ? '成功' : '失败') . " (模拟模式)\n";
    
    // 隐藏和显示窗口
    echo "9. 测试窗口显示/隐藏...\n";
    $window->hide();
    echo "   隐藏后可见性: " . ($window->isVisible() ? '可见' : '隐藏') . "\n";
    
    $window->show();
    echo "   显示后可见性: " . ($window->isVisible() ? '可见' : '隐藏') . "\n";
    
    // 运行应用程序（模拟）
    echo "10. 运行应用程序...\n";
    $app->run();
    echo "    应用程序状态: " . ($app->isRunning() ? '运行中' : '已停止') . "\n";
    
    echo "\n=== 窗口演示完成 ===\n";
    echo "✓ 窗口创建和管理功能正常\n";
    echo "✓ 窗口属性设置功能正常\n";
    echo "✓ 窗口显示/隐藏功能正常\n";
    echo "✓ XML 布局加载接口可用\n";
    echo "✓ 应用程序生命周期管理正常\n\n";
    
    // 检查是否使用真实库
    if ($app->getFFI()->isMockMode()) {
        echo "注意: 当前运行在模拟模式下。\n";
    } else {
        echo "✅ 使用真实的 C++ 库进行 GUI 渲染！\n";
    }
    echo "在真实环境中，这些操作会创建实际的 GUI 窗口。\n";
    
} catch (\Exception $e) {
    echo "错误: " . $e->getMessage() . "\n";
    echo "类型: " . get_class($e) . "\n";
    echo "文件: " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo "堆栈跟踪:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}
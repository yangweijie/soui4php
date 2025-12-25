<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use SOUI4PHP\Core\SouiApplication;

/**
 * SOUI4PHP 简单示例 - 不包含窗口创建
 */
try {
    echo "=== SOUI4PHP 简单示例 ===\n";
    
    // 创建应用程序实例
    echo "1. 创建应用程序实例...\n";
    $app = new SouiApplication();
    
    // 初始化应用程序
    echo "2. 初始化应用程序...\n";
    $app->initialize();
    
    // 设置配置
    echo "3. 设置配置...\n";
    $app->setConfig([
        'debug' => 'true',
        'theme' => 'default'
    ]);
    
    // 获取配置
    echo "4. 获取配置...\n";
    $config = $app->getConfig();
    echo "   配置: " . json_encode($config) . "\n";
    
    // 检查状态
    echo "5. 检查应用程序状态...\n";
    echo "   已初始化: " . ($app->isInitialized() ? '是' : '否') . "\n";
    echo "   正在运行: " . ($app->isRunning() ? '是' : '否') . "\n";
    
    // 模拟运行（在真实环境中会启动主循环）
    echo "6. 模拟应用程序运行...\n";
    echo "   (在真实环境中，这里会启动 GUI 主循环)\n";
    
    // 测试配置获取
    echo "7. 测试配置获取...\n";
    $debugValue = $app->getConfigValue('debug', 'false');
    echo "   debug 配置: $debugValue\n";
    
    $themeValue = $app->getConfigValue('theme', 'default');
    echo "   theme 配置: $themeValue\n";
    
    echo "\n=== SOUI4PHP 示例运行成功！ ===\n";
    // 检查是否使用真实库
    if ($app->getFFI()->isMockMode()) {
        echo "注意: 当前运行在模拟模式下，因为没有实际的 SOUI 库。\n";
    } else {
        echo "✅ 使用真实的 C++ 库！\n";
    }
    echo "要运行完整的 GUI 应用程序，需要先编译 C++ 包装器库。\n";
    
} catch (\Exception $e) {
    echo "错误: " . $e->getMessage() . "\n";
    echo "类型: " . get_class($e) . "\n";
    echo "文件: " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo "堆栈跟踪:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}
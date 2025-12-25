#!/usr/bin/env php
<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use SOUI4PHP\Core\SouiApplication;
use SOUI4PHP\Core\SouiWindow;
use SOUI4PHP\Core\SouiButton;
use SOUI4PHP\Core\SouiEdit;
use SOUI4PHP\Core\SouiLabel;
use SOUI4PHP\Core\SouiCheckBox;

echo "=== SOUI4PHP 简单控件测试 ===\n";

try {
    // 初始化应用程序
    echo "初始化应用程序...\n";
    $app = new SouiApplication();
    
    if ($app->isMockMode()) {
        echo "⚠️ 当前运行在模拟模式下\n";
    } else {
        echo "✅ 运行在实际库模式下\n";
    }
    
    // 初始化应用程序
    $app->initialize();
    echo "✅ 应用程序已初始化\n";
    
    // 创建窗口
    echo "创建主窗口...\n";
    $window = $app->createWindow(400, 300, "简单控件测试");
    echo "✅ 窗口已创建\n";
    
    // 显示窗口
    $window->show();
    echo "✅ 窗口已显示\n";
    
    // 创建基本控件（在模拟模式下不需要实际创建）
    if ($app->isMockMode()) {
        echo "\n=== 模拟控件创建 ===\n";
        
        // 模拟创建标签
        echo "创建标签: Hello World\n";
        
        // 模拟创建按钮
        echo "创建按钮: Click Me\n";
        
        // 模拟创建文本框
        echo "创建文本框: Enter text here\n";
        
        // 模拟创建复选框
        echo "创建复选框: Check me\n";
        
        echo "✅ 所有控件模拟创建完成\n";
    } else {
        echo "\n=== 实际控件创建 ===\n";
        
        // 实际创建控件（需要真实的 SOUI 库）
        try {
            $label = new SouiLabel($window, "label1", "Hello World", 20, 20, 100, 25);
            echo "✅ 标签已创建\n";
        } catch (\Exception $e) {
            echo "❌ 标签创建失败: " . $e->getMessage() . "\n";
        }
        
        try {
            $button = new SouiButton($window, "button1", "Click Me", 20, 60, 80, 30);
            echo "✅ 按钮已创建\n";
        } catch (\Exception $e) {
            echo "❌ 按钮创建失败: " . $e->getMessage() . "\n";
        }
        
        try {
            $edit = new SouiEdit($window, "edit1", "Enter text here", 20, 100, 150, 25);
            echo "✅ 文本框已创建\n";
        } catch (\Exception $e) {
            echo "❌ 文本框创建失败: " . $e->getMessage() . "\n";
        }
        
        try {
            $checkbox = new SouiCheckBox($window, "checkbox1", "Check me", 20, 140, 100, 20);
            echo "✅ 复选框已创建\n";
        } catch (\Exception $e) {
            echo "❌ 复选框创建失败: " . $e->getMessage() . "\n";
        }
    }
    
    // 等待用户输入
    echo "\n按回车键退出...\n";
    $input = fgets(STDIN);
    if ($input !== false) {
        trim($input);
    }
    
    // 清理资源
    $window->hide();
    echo "✅ 资源已清理\n";
    
    echo "\n=== 测试完成！ ===\n";
    
} catch (\Exception $e) {
    echo "❌ 错误: " . $e->getMessage() . "\n";
    echo "文件: " . $e->getFile() . ":" . $e->getLine() . "\n";
    exit(1);
}

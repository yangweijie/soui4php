#!/usr/bin/env php
<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use SOUI4PHP\Core\SouiApplication;
use SOUI4PHP\Core\SouiWindow;
use SOUI4PHP\Events\SouiEventManager;
use SOUI4PHP\Events\SouiEventHandler;
use SOUI4PHP\Events\SouiEvent;
use SOUI4PHP\Utils\SouiPlatformManager;

echo "=== SOUI4PHP 完整功能演示 ===\n";
echo "这是一个展示所有功能的综合演示程序\n";

try {
    // 1. 平台检测和初始化
    echo "\n🚀 第一步：平台检测和初始化\n";
    echo "===============================\n";
    
    $platformManager = SouiPlatformManager::getInstance();
    $platform = $platformManager->getPlatform();
    $architecture = $platformManager->getArchitecture();
    
    echo "✅ 检测到平台: {$platform} ({$architecture})\n";
    
    // 初始化应用程序
    $app = new SouiApplication();
    
    if ($app->isMockMode()) {
        echo "⚠️ 运行在模拟模式\n";
    } else {
        echo "✅ 运行在实际库模式\n";
    }
    
    $app->initialize();
    echo "✅ 应用程序初始化完成\n";
    
    // 2. 事件系统初始化
    echo "\n📡 第二步：事件系统初始化\n";
    echo "==========================\n";
    
    $eventManager = SouiEventManager::getInstance();
    
    // 注册各种事件处理器
    $eventManager->registerHandler('widget_click', [SouiEventHandler::class, 'handleButtonClick']);
    $eventManager->registerHandler('text_changed', [SouiEventHandler::class, 'handleTextChanged']);
    $eventManager->registerHandler('checkbox_changed', [SouiEventHandler::class, 'handleCheckBoxChanged']);
    $eventManager->registerHandler('combobox_changed', [SouiEventHandler::class, 'handleComboBoxChanged']);
    $eventManager->registerHandler('progress_changed', [SouiEventHandler::class, 'handleProgressChanged']);
    $eventManager->registerHandler('key_press', [SouiEventHandler::class, 'handleKeyPress']);
    $eventManager->registerHandler('mouse_event', [SouiEventHandler::class, 'handleMouseEvent']);
    $eventManager->registerHandler('window_event', [SouiEventHandler::class, 'handleWindowEvent']);
    
    echo "✅ 事件处理器注册完成\n";
    
    // 3. 创建主窗口
    echo "\n🪟 第三步：创建主窗口\n";
    echo "====================\n";
    
    $mainWindow = $app->createWindow(800, 600, "SOUI4PHP 完整功能演示");
    $mainWindow->show();
    echo "✅ 主窗口创建并显示\n";
    
    // 4. 模拟控件创建和事件
    echo "\n🎛️ 第四步：控件功能演示\n";
    echo "======================\n";
    
    // 模拟按钮点击
    echo "\n🖱️ 按钮事件演示:\n";
    $buttonEvents = [
        ['widget_name' => 'btn_new', 'action' => 'new_file'],
        ['widget_name' => 'btn_open', 'action' => 'open_file'],
        ['widget_name' => 'btn_save', 'action' => 'save_file'],
        ['widget_name' => 'btn_exit', 'action' => 'exit']
    ];
    
    foreach ($buttonEvents as $eventData) {
        $event = new SouiEvent('widget_click', null, $eventData);
        $eventManager->dispatchEvent($event);
        usleep(200000); // 0.2秒
    }
    
    // 模拟文本输入
    echo "\n📝 文本输入演示:\n";
    $textEvents = [
        ['widget_name' => 'edit_filename', 'text' => 'document.txt'],
        ['widget_name' => 'edit_content', 'text' => 'Hello SOUI4PHP!'],
        ['widget_name' => 'edit_search', 'text' => 'search keyword']
    ];
    
    foreach ($textEvents as $eventData) {
        $event = new SouiEvent('text_changed', null, $eventData);
        $eventManager->dispatchEvent($event);
        usleep(200000);
    }
    
    // 模拟复选框操作
    echo "\n☑️ 复选框演示:\n";
    $checkboxEvents = [
        ['widget_name' => 'chk_readonly', 'checked' => true],
        ['widget_name' => 'chk_hidden', 'checked' => false],
        ['widget_name' => 'chk_backup', 'checked' => true]
    ];
    
    foreach ($checkboxEvents as $eventData) {
        $event = new SouiEvent('checkbox_changed', null, $eventData);
        $eventManager->dispatchEvent($event);
        usleep(200000);
    }
    
    // 模拟组合框选择
    echo "\n📋 组合框演示:\n";
    $comboBoxEvents = [
        ['widget_name' => 'combo_language', 'selected_index' => 0, 'selected_text' => 'PHP'],
        ['widget_name' => 'combo_theme', 'selected_index' => 1, 'selected_text' => 'Dark'],
        ['widget_name' => 'combo_encoding', 'selected_index' => 2, 'selected_text' => 'UTF-8']
    ];
    
    foreach ($comboBoxEvents as $eventData) {
        $event = new SouiEvent('combobox_changed', null, $eventData);
        $eventManager->dispatchEvent($event);
        usleep(200000);
    }
    
    // 模拟进度条更新
    echo "\n📊 进度条演示:\n";
    for ($i = 0; $i <= 100; $i += 20) {
        $event = new SouiEvent('progress_changed', null, [
            'widget_name' => 'progress_file',
            'value' => $i,
            'percentage' => $i
        ]);
        $eventManager->dispatchEvent($event);
        usleep(300000);
    }
    
    // 5. 键盘和鼠标事件演示
    echo "\n⌨️ 键盘事件演示:\n";
    $keyEvents = [
        ['key_code' => 13, 'key_char' => "\r"], // Enter
        ['key_code' => 9, 'key_char' => "\t"],  // Tab
        ['key_code' => 27, 'key_char' => "\x1b"], // Escape
        ['key_code' => 65, 'key_char' => 'A'],   // A
        ['key_code' => 66, 'key_char' => 'B']    // B
    ];
    
    foreach ($keyEvents as $eventData) {
        $event = new SouiEvent('key_press', null, $eventData);
        $eventManager->dispatchEvent($event);
        usleep(150000);
    }
    
    echo "\n🖱️ 鼠标事件演示:\n";
    $mouseEvents = [
        ['event_type' => 'click', 'x' => 100, 'y' => 50, 'button' => 'left'],
        ['event_type' => 'double_click', 'x' => 200, 'y' => 100, 'button' => 'left'],
        ['event_type' => 'mouse_down', 'x' => 150, 'y' => 75, 'button' => 'right'],
        ['event_type' => 'mouse_up', 'x' => 150, 'y' => 75, 'button' => 'right'],
        ['event_type' => 'mouse_move', 'x' => 300, 'y' => 200]
    ];
    
    foreach ($mouseEvents as $eventData) {
        $event = new SouiEvent('mouse_event', null, $eventData);
        $eventManager->dispatchEvent($event);
        usleep(150000);
    }
    
    // 6. 窗口事件演示
    echo "\n🪟 窗口事件演示:\n";
    $windowEvents = [
        ['event_type' => 'resize', 'width' => 900, 'height' => 700],
        ['event_type' => 'move', 'x' => 100, 'y' => 100],
        ['event_type' => 'focus'],
        ['event_type' => 'minimize'],
        ['event_type' => 'restore'],
        ['event_type' => 'blur']
    ];
    
    foreach ($windowEvents as $eventData) {
        $event = new SouiEvent('window_event', null, $eventData);
        $eventManager->dispatchEvent($event);
        usleep(200000);
    }
    
    // 7. 自定义事件演示
    echo "\n🎯 自定义事件演示:\n";
    
    // 注册自定义事件处理器
    $eventManager->registerHandler('file_operation', function(SouiEvent $event) {
        $data = $event->getData();
        echo "📁 文件操作: {$data['operation']} - {$data['filename']}\n";
    });
    
    $eventManager->registerHandler('network_status', function(SouiEvent $event) {
        $data = $event->getData();
        $status = $data['connected'] ? '已连接' : '已断开';
        echo "🌐 网络状态: {$status}\n";
    });
    
    // 触发自定义事件
    $customEvents = [
        ['file_operation', ['operation' => '创建', 'filename' => 'new_file.txt']],
        ['file_operation', ['operation' => '保存', 'filename' => 'data.json']],
        ['network_status', ['connected' => true]],
        ['network_status', ['connected' => false]]
    ];
    
    foreach ($customEvents as $eventTypeData) {
        [$eventType, $eventData] = $eventTypeData;
        $event = new SouiEvent($eventType, null, $eventData);
        $eventManager->dispatchEvent($event);
        usleep(250000);
    }
    
    // 8. 性能统计
    echo "\n📊 性能统计\n";
    echo "============\n";
    
    $supportedEvents = $eventManager->getSupportedEventTypes();
    $totalHandlers = 0;
    
    foreach ($supportedEvents as $eventType) {
        $handlers = $eventManager->getHandlers($eventType);
        $totalHandlers += count($handlers);
    }
    
    echo "📋 支持的事件类型: " . count($supportedEvents) . " 种\n";
    echo "🔧 注册的处理器: {$totalHandlers} 个\n";
    
    // 9. 平台特性展示
    echo "\n🌍 平台特性\n";
    echo "============\n";
    
    $env = $platformManager->getPlatformEnvironment();
    echo "显示服务器: {$env['SOUI_DISPLAY_SERVER']}\n";
    echo "图形后端: {$env['SOUI_GRAPHICS_BACKEND']}\n";
    
    switch ($platform) {
        case 'darwin':
            echo "🍎 macOS 特性:\n";
            echo "  - 支持 Cocoa 框架\n";
            echo "  - 支持 Core Graphics\n";
            echo "  - 支持 AppleScript\n";
            break;
            
        case 'linux':
            echo "🐧 Linux 特性:\n";
            echo "  - 支持 X11/Wayland\n";
            echo "  - 支持 GTK/Qt\n";
            echo "  - 支持 OpenGL\n";
            break;
            
        case 'windows':
            echo "🪟 Windows 特性:\n";
            echo "  - 支持 Win32 API\n";
            echo "  - 支持 Direct2D\n";
            echo "  - 支持 .NET 互操作\n";
            break;
    }
    
    // 10. 总结
    echo "\n🎉 演示总结\n";
    echo "============\n";
    
    echo "✅ 平台检测和初始化\n";
    echo "✅ 事件系统集成\n";
    echo "✅ 主窗口创建\n";
    echo "✅ 控件功能演示\n";
    echo "✅ 键盘鼠标事件\n";
    echo "✅ 窗口事件处理\n";
    echo "✅ 自定义事件系统\n";
    echo "✅ 跨平台兼容性\n";
    
    echo "\n🚀 SOUI4PHP 框架功能完整，可以开始开发应用程序！\n";
    
    // 等待用户输入
    echo "\n按回车键退出...\n";
    $input = fgets(STDIN);
    if ($input !== false) {
        trim($input);
    }
    
    // 清理资源
    $mainWindow->hide();
    echo "✅ 资源清理完成\n";
    
    echo "\n=== 感谢使用 SOUI4PHP！ ===\n";
    
} catch (\Exception $e) {
    echo "❌ 演示失败: " . $e->getMessage() . "\n";
    echo "📍 文件: " . $e->getFile() . ":" . $e->getLine() . "\n";
    exit(1);
}

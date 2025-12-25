#!/usr/bin/env php
<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use SOUI4PHP\Core\SouiApplication;
use SOUI4PHP\Core\SouiWindow;
use SOUI4PHP\Events\SouiEventManager;
use SOUI4PHP\Events\SouiEventHandler;
use SOUI4PHP\Events\SouiEvent;

echo "=== SOUI4PHP 事件处理演示 ===\n";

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
    
    // 获取事件管理器
    $eventManager = SouiEventManager::getInstance();
    echo "✅ 事件管理器已获取\n";
    
    // 注册事件处理器
    echo "\n=== 注册事件处理器 ===\n";
    
    // 注册按钮点击事件
    $eventManager->registerHandler('widget_click', [SouiEventHandler::class, 'handleButtonClick']);
    echo "✅ 按钮点击事件处理器已注册\n";
    
    // 注册文本变化事件
    $eventManager->registerHandler('text_changed', [SouiEventHandler::class, 'handleTextChanged']);
    echo "✅ 文本变化事件处理器已注册\n";
    
    // 注册复选框变化事件
    $eventManager->registerHandler('checkbox_changed', [SouiEventHandler::class, 'handleCheckBoxChanged']);
    echo "✅ 复选框变化事件处理器已注册\n";
    
    // 注册组合框变化事件
    $eventManager->registerHandler('combobox_changed', [SouiEventHandler::class, 'handleComboBoxChanged']);
    echo "✅ 组合框变化事件处理器已注册\n";
    
    // 注册进度条变化事件
    $eventManager->registerHandler('progress_changed', [SouiEventHandler::class, 'handleProgressChanged']);
    echo "✅ 进度条变化事件处理器已注册\n";
    
    // 注册键盘事件
    $eventManager->registerHandler('key_press', [SouiEventHandler::class, 'handleKeyPress']);
    echo "✅ 键盘事件处理器已注册\n";
    
    // 注册鼠标事件
    $eventManager->registerHandler('mouse_event', [SouiEventHandler::class, 'handleMouseEvent']);
    echo "✅ 鼠标事件处理器已注册\n";
    
    // 注册窗口事件
    $eventManager->registerHandler('window_event', [SouiEventHandler::class, 'handleWindowEvent']);
    echo "✅ 窗口事件处理器已注册\n";
    
    // 创建窗口
    echo "\n=== 创建演示窗口 ===\n";
    $window = $app->createWindow(500, 400, "SOUI4PHP 事件处理演示");
    echo "✅ 窗口已创建\n";
    
    // 显示窗口
    $window->show();
    echo "✅ 窗口已显示\n";
    
    // 模拟事件
    echo "\n=== 模拟事件触发 ===\n";
    
    // 模拟按钮点击事件
    echo "\n🖱️ 模拟按钮点击事件...\n";
    $buttonClickEvent = new SouiEvent('widget_click', null, [
        'widget_name' => 'button_ok',
        'widget_type' => 'button',
        'action' => 'ok_clicked'
    ]);
    $eventManager->dispatchEvent($buttonClickEvent);
    
    // 模拟取消按钮点击
    echo "\n🖱️ 模拟取消按钮点击事件...\n";
    $cancelClickEvent = new SouiEvent('widget_click', null, [
        'widget_name' => 'button_cancel',
        'widget_type' => 'button',
        'action' => 'cancel_clicked'
    ]);
    $eventManager->dispatchEvent($cancelClickEvent);
    
    // 模拟文本变化事件
    echo "\n📝 模拟文本变化事件...\n";
    $textChangeEvent = new SouiEvent('text_changed', null, [
        'widget_name' => 'edit_input',
        'widget_type' => 'edit',
        'text' => '用户输入的新文本'
    ]);
    $eventManager->dispatchEvent($textChangeEvent);
    
    // 模拟复选框变化事件
    echo "\n☑️ 模拟复选框变化事件...\n";
    $checkBoxChangeEvent = new SouiEvent('checkbox_changed', null, [
        'widget_name' => 'checkbox_option1',
        'widget_type' => 'checkbox',
        'checked' => true
    ]);
    $eventManager->dispatchEvent($checkBoxChangeEvent);
    
    // 模拟组合框变化事件
    echo "\n📋 模拟组合框变化事件...\n";
    $comboBoxChangeEvent = new SouiEvent('combobox_changed', null, [
        'widget_name' => 'combo_languages',
        'widget_type' => 'combobox',
        'selected_index' => 2,
        'selected_text' => 'Python'
    ]);
    $eventManager->dispatchEvent($comboBoxChangeEvent);
    
    // 模拟进度条变化事件
    echo "\n📊 模拟进度条变化事件...\n";
    $progressChangeEvent = new SouiEvent('progress_changed', null, [
        'widget_name' => 'progress_task',
        'widget_type' => 'progressbar',
        'value' => 75,
        'percentage' => 75.0
    ]);
    $eventManager->dispatchEvent($progressChangeEvent);
    
    // 模拟键盘事件
    echo "\n⌨️ 模拟键盘事件...\n";
    
    // 模拟回车键
    $enterKeyEvent = new SouiEvent('key_press', null, [
        'key_code' => 13,
        'key_char' => "\r"
    ]);
    $eventManager->dispatchEvent($enterKeyEvent);
    
    // 模拟字母键
    $letterKeyEvent = new SouiEvent('key_press', null, [
        'key_code' => 65,
        'key_char' => 'A'
    ]);
    $eventManager->dispatchEvent($letterKeyEvent);
    
    // 模拟鼠标事件
    echo "\n🖱️ 模拟鼠标事件...\n";
    
    // 模拟鼠标点击
    $mouseClickEvent = new SouiEvent('mouse_event', null, [
        'event_type' => 'click',
        'x' => 100,
        'y' => 50,
        'button' => 'left'
    ]);
    $eventManager->dispatchEvent($mouseClickEvent);
    
    // 模拟鼠标移动
    $mouseMoveEvent = new SouiEvent('mouse_event', null, [
        'event_type' => 'mouse_move',
        'x' => 150,
        'y' => 75
    ]);
    $eventManager->dispatchEvent($mouseMoveEvent);
    
    // 模拟窗口事件
    echo "\n🪟 模拟窗口事件...\n";
    
    // 模拟窗口大小变化
    $windowResizeEvent = new SouiEvent('window_event', null, [
        'event_type' => 'resize',
        'width' => 600,
        'height' => 500
    ]);
    $eventManager->dispatchEvent($windowResizeEvent);
    
    // 模拟窗口移动
    $windowMoveEvent = new SouiEvent('window_event', null, [
        'event_type' => 'move',
        'x' => 100,
        'y' => 100
    ]);
    $eventManager->dispatchEvent($windowMoveEvent);
    
    // 模拟窗口关闭
    $windowCloseEvent = new SouiEvent('window_event', null, [
        'event_type' => 'close'
    ]);
    $eventManager->dispatchEvent($windowCloseEvent);
    
    // 自定义事件处理器示例
    echo "\n=== 自定义事件处理器示例 ===\n";
    
    $eventManager->registerHandler('custom_timer', function(SouiEvent $event) {
        $data = $event->getData();
        echo "⏰ 定时器事件: {$data['message']} (时间: {$data['timestamp']})\n";
    });
    
    // 触发自定义定时器事件
    for ($i = 1; $i <= 3; $i++) {
        $timerEvent = new SouiEvent('custom_timer', null, [
            'message' => "定时器触发 #{$i}",
            'timestamp' => date('H:i:s')
        ]);
        $eventManager->dispatchEvent($timerEvent);
        usleep(500000); // 0.5秒
    }
    
    // 显示事件统计
    echo "\n=== 事件统计 ===\n";
    $supportedEvents = $eventManager->getSupportedEventTypes();
    echo "📊 支持的事件类型: " . implode(', ', $supportedEvents) . "\n";
    
    $totalHandlers = 0;
    foreach ($supportedEvents as $eventType) {
        $handlers = $eventManager->getHandlers($eventType);
        $totalHandlers += count($handlers);
        echo "📋 {$eventType}: " . count($handlers) . " 个处理器\n";
    }
    
    echo "📈 总处理器数量: {$totalHandlers}\n";
    
    // 等待用户输入
    echo "\n按回车键退出...\n";
    $input = fgets(STDIN);
    if ($input !== false) {
        trim($input);
    }
    
    // 清理资源
    $window->hide();
    echo "✅ 资源已清理\n";
    
    echo "\n=== 事件处理演示完成！ ===\n";
    
} catch (\Exception $e) {
    echo "❌ 错误: " . $e->getMessage() . "\n";
    echo "文件: " . $e->getFile() . ":" . $e->getLine() . "\n";
    exit(1);
}

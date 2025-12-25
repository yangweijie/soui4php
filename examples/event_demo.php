<?php

require __DIR__ . '/../vendor/autoload.php';

use SOUI4PHP\Core\SouiApplication;
use SOUI4PHP\Core\SouiWindow;
use SOUI4PHP\Events\SouiEventManager;
use SOUI4PHP\Events\SouiEvent;
use SOUI4PHP\Events\SouiEventTypes;

/**
 * SOUI4PHP 事件处理演示
 * 
 * 这个示例展示了如何使用事件系统处理各种 GUI 事件
 */

echo "=== SOUI4PHP 事件处理演示 ===\n\n";

try {
    // 1. 创建应用程序实例
    echo "1. 创建应用程序实例...\n";
    $app = new SouiApplication();
    
    // 2. 初始化应用程序
    echo "2. 初始化应用程序...\n";
    $app->initialize();
    
    // 3. 获取事件管理器
    echo "3. 获取事件管理器...\n";
    $eventManager = SouiEventManager::getInstance();
    
    // 4. 注册各种事件处理器
    echo "4. 注册事件处理器...\n";
    
    // 注册点击事件处理器
    $clickHandlerId = $eventManager->registerHandler(
        SouiEventTypes::MOUSE_CLICK,
        function (SouiEvent $event) {
            $data = $event->getData();
            echo "   🖱️  点击事件: 位置 ({$data['x']}, {$data['y']}), 按钮: {$data['button']}\n";
            
            // 模拟处理时间
            usleep(10000); // 10ms
            
            return true; // 停止事件传播
        },
        10 // 高优先级
    );
    
    // 注册键盘事件处理器
    $keyHandlerId = $eventManager->registerHandler(
        SouiEventTypes::KEY_DOWN,
        function (SouiEvent $event) {
            $data = $event->getData();
            echo "   ⌨️  键盘按下事件: 键码 {$data['keyCode']}, 字符 '{$data['keyChar']}'\n";
            return true;
        }
    );
    
    // 注册窗口事件处理器
    $windowCloseHandlerId = $eventManager->registerHandler(
        SouiEventTypes::WINDOW_CLOSE,
        function (SouiEvent $event) {
            echo "   🪟 窗口关闭事件\n";
            echo "   发送者: " . get_class($event->getSender()) . "\n";
            return true;
        }
    );
    
    // 注册窗口大小改变事件处理器
    $windowResizeHandlerId = $eventManager->registerHandler(
        SouiEventTypes::WINDOW_RESIZE,
        function (SouiEvent $event) {
            $data = $event->getData();
            echo "   📐 窗口大小改变: {$data['width']}x{$data['height']}\n";
            return false; // 继续传播给其他处理器
        },
        5 // 中等优先级
    );
    
    // 注册自定义事件处理器
    $customHandlerId = $eventManager->registerHandler(
        'custom:user_action',
        function (SouiEvent $event) {
            $data = $event->getData();
            echo "   🎯 自定义事件: {$data['action']}, 数据: " . json_encode($data['data']) . "\n";
            return true;
        }
    );
    
    echo "   ✓ 注册了 " . count($eventManager->getHandlers(SouiEventTypes::MOUSE_CLICK)) . " 个点击事件处理器\n";
    echo "   ✓ 注册了 " . count($eventManager->getHandlers(SouiEventTypes::KEY_DOWN)) . " 个键盘事件处理器\n";
    echo "   ✓ 注册了 " . count($eventManager->getHandlers('custom:user_action')) . " 个自定义事件处理器\n";
    
    // 5. 创建主窗口
    echo "\n5. 创建主窗口...\n";
    $window = $app->createWindow(800, 600, '事件处理演示');
    
    // 6. 模拟事件分发
    echo "\n6. 模拟事件分发...\n";
    
    // 模拟鼠标点击事件
    $clickEvent = SouiEvent::createClickEvent($window, 100, 200, 1);
    $handled = $eventManager->dispatchEvent($clickEvent);
    echo "   点击事件处理结果: " . ($handled ? '已处理' : '未处理') . "\n";
    
    // 模拟键盘按下事件
    $keyEvent = SouiEvent::createKeyDownEvent($window, 65, 'A');
    $handled = $eventManager->dispatchEvent($keyEvent);
    echo "   键盘事件处理结果: " . ($handled ? '已处理' : '未处理') . "\n";
    
    // 模拟窗口大小改变事件
    $resizeEvent = SouiEvent::createWindowResizeEvent($window, 1024, 768);
    $handled = $eventManager->dispatchEvent($resizeEvent);
    echo "   窗口大小改变事件处理结果: " . ($handled ? '已处理' : '未处理') . "\n";
    
    // 分发自定义事件
    $handled = $eventManager->dispatchCustomEvent(
        'custom:user_action',
        $app,
        ['action' => 'button_click', 'data' => ['button_id' => 'submit', 'form_id' => 'login']]
    );
    echo "   自定义事件处理结果: " . ($handled ? '已处理' : '未处理') . "\n";
    
    // 7. 演示事件优先级
    echo "\n7. 演示事件优先级...\n";
    
    // 注册多个点击事件处理器，测试优先级
    $lowPriorityHandler = $eventManager->registerHandler(
        SouiEventTypes::MOUSE_CLICK,
        function (SouiEvent $event) {
            echo "   🟢 低优先级处理器执行\n";
            return false;
        },
        1 // 低优先级
    );
    
    $mediumPriorityHandler = $eventManager->registerHandler(
        SouiEventTypes::MOUSE_CLICK,
        function (SouiEvent $event) {
            echo "   🟡 中优先级处理器执行\n";
            return false;
        },
        5 // 中等优先级
    );
    
    $highPriorityHandler = $eventManager->registerHandler(
        SouiEventTypes::MOUSE_CLICK,
        function (SouiEvent $event) {
            echo "   🔴 高优先级处理器执行\n";
            return false;
        },
        10 // 高优先级
    );
    
    echo "   触发点击事件，观察执行顺序:\n";
    $priorityTestEvent = SouiEvent::createClickEvent($window, 50, 50);
    $eventManager->dispatchEvent($priorityTestEvent);
    
    // 8. 演示定时器事件
    echo "\n8. 演示定时器事件...\n";
    
    $timerCount = 0;
    $timerHandlerId = $eventManager->registerHandler(
        SouiEventManager::EVENT_TIMER,
        function (SouiEvent $event) use (&$timerCount) {
            $timerCount++;
            $data = $event->getData();
            echo "   ⏰ 定时器事件 #{$timerCount}: {$data['timerId']}\n";
            
            // 模拟定时器任务
            if ($timerCount >= 3) {
                echo "   ✓ 定时器演示完成\n";
                return true; // 停止定时器
            }
            
            return false;
        }
    );
    
    // 创建定时器
    $timerId = $eventManager->createTimer(500, function () use ($eventManager, $timerHandlerId, $app) {
        // 模拟定时器触发
        $timerEvent = SouiEvent::createTimerEvent($app, 'demo_timer');
        $eventManager->dispatchEvent($timerEvent);
    });
    
    echo "   创建定时器: {$timerId}\n";
    
    // 模拟定时器触发
    for ($i = 0; $i < 3; $i++) {
        $timerEvent = SouiEvent::createTimerEvent($app, 'demo_timer');
        $eventManager->dispatchEvent($timerEvent);
        usleep(100000); // 100ms
    }
    
    // 9. 演示事件处理器管理
    echo "\n9. 演示事件处理器管理...\n";
    
    echo "   移除低优先级点击处理器...\n";
    $removed = $eventManager->removeHandler(SouiEventTypes::MOUSE_CLICK, $lowPriorityHandler);
    echo "   移除结果: " . ($removed ? '成功' : '失败') . "\n";
    
    echo "   当前点击处理器数量: " . count($eventManager->getHandlers(SouiEventTypes::MOUSE_CLICK)) . "\n";
    
    // 10. 获取事件统计信息
    echo "\n10. 事件统计信息:\n";
    $stats = $eventManager->getStatistics();
    echo "   总处理器数量: {$stats['total_handlers']}\n";
    echo "   事件类型统计:\n";
    foreach ($stats['event_types'] as $type => $count) {
        echo "     - {$type}: {$count} 个处理器\n";
    }
    
    // 11. 清理演示
    echo "\n11. 清理演示...\n";
    
    // 清除特定类型的处理器
    $eventManager->clearHandlers(SouiEventTypes::MOUSE_CLICK);
    echo "   ✓ 清除了所有点击事件处理器\n";
    
    // 清除所有处理器
    $eventManager->clearAllHandlers();
    echo "   ✓ 清除了所有事件处理器\n";
    
    // 销毁定时器
    $destroyed = $eventManager->destroyTimer($timerId);
    echo "   销毁定时器结果: " . ($destroyed ? '成功' : '失败') . "\n";
    
    echo "\n=== 事件处理演示完成 ===\n";
    echo "✓ 事件系统功能正常\n";
    echo "✓ 支持多种事件类型\n";
    echo "✓ 支持事件优先级\n";
    echo "✓ 支持定时器事件\n";
    echo "✓ 支持自定义事件\n";
    echo "✓ 支持事件处理器管理\n";
    
} catch (Exception $e) {
    echo "❌ 错误: " . $e->getMessage() . "\n";
    echo "堆栈跟踪:\n" . $e->getTraceAsString() . "\n";
}
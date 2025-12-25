<?php

declare(strict_types=1);

namespace SOUI4PHP\Tests\Events;

use PHPUnit\Framework\TestCase;
use SOUI4PHP\Events\SouiEventManager;
use SOUI4PHP\Events\SouiEvent;
use SOUI4PHP\Events\SouiEventTypes;

/**
 * 事件管理器测试
 */
class SouiEventManagerTest extends TestCase
{
    private SouiEventManager $eventManager;
    
    protected function setUp(): void
    {
        $this->eventManager = SouiEventManager::getInstance();
        $this->eventManager->clearAllHandlers();
    }
    
    protected function tearDown(): void
    {
        $this->eventManager->clearAllHandlers();
    }
    
    public function testSingleton(): void
    {
        $instance1 = SouiEventManager::getInstance();
        $instance2 = SouiEventManager::getInstance();
        
        $this->assertSame($instance1, $instance2);
    }
    
    public function testRegisterHandler(): void
    {
        $handlerId = $this->eventManager->registerHandler(
            SouiEventTypes::MOUSE_CLICK,
            function ($event) {
                return true;
            }
        );
        
        $this->assertIsString($handlerId);
        $this->assertNotEmpty($handlerId);
        
        $handlers = $this->eventManager->getHandlers(SouiEventTypes::MOUSE_CLICK);
        $this->assertCount(1, $handlers);
        $this->assertEquals($handlerId, $handlers[0]['id']);
    }
    
    public function testRegisterHandlerWithPriority(): void
    {
        $lowPriorityId = $this->eventManager->registerHandler(
            SouiEventTypes::MOUSE_CLICK,
            function ($event) {
                return 'low';
            },
            1
        );
        
        $highPriorityId = $this->eventManager->registerHandler(
            SouiEventTypes::MOUSE_CLICK,
            function ($event) {
                return 'high';
            },
            10
        );
        
        $mediumPriorityId = $this->eventManager->registerHandler(
            SouiEventTypes::MOUSE_CLICK,
            function ($event) {
                return 'medium';
            },
            5
        );
        
        $handlers = $this->eventManager->getHandlers(SouiEventTypes::MOUSE_CLICK);
        $this->assertCount(3);
        
        // 检查优先级排序 (高优先级在前)
        $this->assertEquals($highPriorityId, $handlers[0]['id']);
        $this->assertEquals($mediumPriorityId, $handlers[1]['id']);
        $this->assertEquals($lowPriorityId, $handlers[2]['id']);
    }
    
    public function testRemoveHandler(): void
    {
        $handlerId = $this->eventManager->registerHandler(
            SouiEventTypes::MOUSE_CLICK,
            function ($event) {
                return true;
            }
        );
        
        $this->assertTrue($this->eventManager->hasHandlers(SouiEventTypes::MOUSE_CLICK));
        
        $removed = $this->eventManager->removeHandler(SouiEventTypes::MOUSE_CLICK, $handlerId);
        $this->assertTrue($removed);
        $this->assertFalse($this->eventManager->hasHandlers(SouiEventTypes::MOUSE_CLICK));
        
        // 尝试移除不存在的处理器
        $removed = $this->eventManager->removeHandler(SouiEventTypes::MOUSE_CLICK, 'nonexistent');
        $this->assertFalse($removed);
    }
    
    public function testDispatchEvent(): void
    {
        $handled = false;
        $receivedEvent = null;
        
        $this->eventManager->registerHandler(
            SouiEventTypes::MOUSE_CLICK,
            function (SouiEvent $event) use (&$handled, &$receivedEvent) {
                $handled = true;
                $receivedEvent = $event;
                return true;
            }
        );
        
        $event = new SouiEvent(SouiEventTypes::MOUSE_CLICK, 'test_sender', ['x' => 100, 'y' => 200]);
        $result = $this->eventManager->dispatchEvent($event);
        
        $this->assertTrue($result);
        $this->assertTrue($handled);
        $this->assertSame($event, $receivedEvent);
        $this->assertTrue($event->isHandled());
    }
    
    public function testDispatchEventWithMultipleHandlers(): void
    {
        $callOrder = [];
        
        $this->eventManager->registerHandler(
            SouiEventTypes::MOUSE_CLICK,
            function ($event) use (&$callOrder) {
                $callOrder[] = 'first';
                return false; // 不停止事件传播
            },
            1
        );
        
        $this->eventManager->registerHandler(
            SouiEventTypes::MOUSE_CLICK,
            function ($event) use (&$callOrder) {
                $callOrder[] = 'second';
                return true; // 停止事件传播
            },
            10
        );
        
        $this->eventManager->registerHandler(
            SouiEventTypes::MOUSE_CLICK,
            function ($event) use (&$callOrder) {
                $callOrder[] = 'third';
                return false;
            },
            5
        );
        
        $event = new SouiEvent(SouiEventTypes::MOUSE_CLICK);
        $result = $this->eventManager->dispatchEvent($event);
        
        $this->assertTrue($result);
        $this->assertTrue($event->isHandled());
        
        // 检查调用顺序 (按优先级)
        $this->assertEquals(['second', 'third', 'first'], $callOrder);
    }
    
    public function testDispatchEventWithNoHandlers(): void
    {
        $event = new SouiEvent(SouiEventTypes::MOUSE_CLICK);
        $result = $this->eventManager->dispatchEvent($event);
        
        $this->assertFalse($result);
        $this->assertFalse($event->isHandled());
    }
    
    public function testDispatchCustomEvent(): void
    {
        $handled = false;
        $receivedData = null;
        
        $this->eventManager->registerHandler(
            'custom:test_event',
            function ($event) use (&$handled, &$receivedData) {
                $handled = true;
                $receivedData = $event->getData();
                return true;
            }
        );
        
        $sender = 'test_sender';
        $data = ['key' => 'value', 'number' => 42];
        
        $result = $this->eventManager->dispatchCustomEvent('custom:test_event', $sender, $data);
        
        $this->assertTrue($result);
        $this->assertTrue($handled);
        $this->assertEquals($data, $receivedData);
    }
    
    public function testClearHandlers(): void
    {
        $this->eventManager->registerHandler(SouiEventTypes::MOUSE_CLICK, function () {});
        $this->eventManager->registerHandler(SouiEventTypes::MOUSE_DOWN, function () {});
        
        $this->assertTrue($this->eventManager->hasHandlers(SouiEventTypes::MOUSE_CLICK));
        $this->assertTrue($this->eventManager->hasHandlers(SouiEventTypes::MOUSE_DOWN));
        
        $this->eventManager->clearHandlers(SouiEventTypes::MOUSE_CLICK);
        
        $this->assertFalse($this->eventManager->hasHandlers(SouiEventTypes::MOUSE_CLICK));
        $this->assertTrue($this->eventManager->hasHandlers(SouiEventTypes::MOUSE_DOWN));
    }
    
    public function testClearAllHandlers(): void
    {
        $this->eventManager->registerHandler(SouiEventTypes::MOUSE_CLICK, function () {});
        $this->eventManager->registerHandler(SouiEventTypes::MOUSE_DOWN, function () {});
        $this->eventManager->registerHandler(SouiEventTypes::KEY_DOWN, function () {});
        
        $this->assertTrue($this->eventManager->hasHandlers(SouiEventTypes::MOUSE_CLICK));
        $this->assertTrue($this->eventManager->hasHandlers(SouiEventTypes::MOUSE_DOWN));
        $this->assertTrue($this->eventManager->hasHandlers(SouiEventTypes::KEY_DOWN));
        
        $this->eventManager->clearAllHandlers();
        
        $this->assertFalse($this->eventManager->hasHandlers(SouiEventTypes::MOUSE_CLICK));
        $this->assertFalse($this->eventManager->hasHandlers(SouiEventTypes::MOUSE_DOWN));
        $this->assertFalse($this->eventManager->hasHandlers(SouiEventTypes::KEY_DOWN));
    }
    
    public function testGetSupportedEventTypes(): void
    {
        $eventTypes = $this->eventManager->getSupportedEventTypes();
        
        $this->assertIsArray($eventTypes);
        $this->assertNotEmpty($eventTypes);
        $this->assertContains(SouiEventManager::EVENT_CLICK, $eventTypes);
        $this->assertContains(SouiEventManager::EVENT_KEY_DOWN, $eventTypes);
        $this->assertContains(SouiEventManager::EVENT_WINDOW_CLOSE, $eventTypes);
    }
    
    public function testCreateTimer(): void
    {
        $timerId = $this->eventManager->createTimer(1000, function () {
            // Timer callback
        });
        
        $this->assertIsString($timerId);
        $this->assertNotEmpty($timerId);
        $this->assertStringStartsWith('timer_', $timerId);
    }
    
    public function testDestroyTimer(): void
    {
        $timerId = $this->eventManager->createTimer(1000, function () {});
        
        $result = $this->eventManager->destroyTimer($timerId);
        $this->assertTrue($result);
    }
    
    public function testGetStatistics(): void
    {
        $this->eventManager->registerHandler(SouiEventTypes::MOUSE_CLICK, function () {});
        $this->eventManager->registerHandler(SouiEventTypes::MOUSE_DOWN, function () {});
        $this->eventManager->registerHandler(SouiEventTypes::KEY_DOWN, function () {});
        
        $stats = $this->eventManager->getStatistics();
        
        $this->assertIsArray($stats);
        $this->assertArrayHasKey('total_handlers', $stats);
        $this->assertArrayHasKey('event_types', $stats);
        
        $this->assertEquals(3, $stats['total_handlers']);
        $this->assertEquals(1, $stats['event_types'][SouiEventTypes::MOUSE_CLICK]);
        $this->assertEquals(1, $stats['event_types'][SouiEventTypes::MOUSE_DOWN]);
        $this->assertEquals(1, $stats['event_types'][SouiEventTypes::KEY_DOWN]);
    }
    
    public function testSetWidgetEventCallback(): void
    {
        $widgetId = 123;
        $eventType = SouiEventTypes::MOUSE_CLICK;
        
        $result = $this->eventManager->setWidgetEventCallback($widgetId, $eventType);
        $this->assertTrue($result);
    }
    
    public function testRemoveWidgetEventCallback(): void
    {
        $widgetId = 123;
        $eventType = SouiEventTypes::MOUSE_CLICK;
        
        $result = $this->eventManager->removeWidgetEventCallback($widgetId, $eventType);
        $this->assertTrue($result);
    }
}
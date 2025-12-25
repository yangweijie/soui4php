<?php

declare(strict_types=1);

namespace SOUI4PHP\Tests\Events;

use PHPUnit\Framework\TestCase;
use SOUI4PHP\Events\SouiEvent;
use SOUI4PHP\Events\SouiEventManager;
use SOUI4PHP\Events\SouiEventTypes;

/**
 * 事件类测试
 */
class SouiEventTest extends TestCase
{
    public function testConstructor(): void
    {
        $type = SouiEventTypes::MOUSE_CLICK;
        $sender = 'test_sender';
        $data = ['x' => 100, 'y' => 200];
        
        $event = new SouiEvent($type, $sender, $data);
        
        $this->assertEquals($type, $event->getType());
        $this->assertEquals($sender, $event->getSender());
        $this->assertEquals($data, $event->getData());
        $this->assertFalse($event->isHandled());
        $this->assertIsFloat($event->getTimestamp());
        $this->assertGreaterThan(0, $event->getTimestamp());
    }
    
    public function testGetDataValue(): void
    {
        $data = ['x' => 100, 'y' => 200, 'name' => 'test'];
        $event = new SouiEvent(SouiEventTypes::MOUSE_CLICK, null, $data);
        
        $this->assertEquals(100, $event->getDataValue('x'));
        $this->assertEquals(200, $event->getDataValue('y'));
        $this->assertEquals('test', $event->getDataValue('name'));
        $this->assertNull($event->getDataValue('nonexistent'));
        $this->assertEquals('default', $event->getDataValue('nonexistent', 'default'));
    }
    
    public function testSetDataValue(): void
    {
        $event = new SouiEvent(SouiEventTypes::MOUSE_CLICK);
        
        $event->setDataValue('x', 100);
        $event->setDataValue('y', 200);
        
        $this->assertEquals(100, $event->getDataValue('x'));
        $this->assertEquals(200, $event->getDataValue('y'));
        
        $data = $event->getData();
        $this->assertEquals(['x' => 100, 'y' => 200], $data);
    }
    
    public function testSetData(): void
    {
        $event = new SouiEvent(SouiEventTypes::MOUSE_CLICK);
        
        $newData = ['key1' => 'value1', 'key2' => 'value2'];
        $event->setData($newData);
        
        $this->assertEquals($newData, $event->getData());
    }
    
    public function testSetHandled(): void
    {
        $event = new SouiEvent(SouiEventTypes::MOUSE_CLICK);
        
        $this->assertFalse($event->isHandled());
        
        $event->setHandled();
        
        $this->assertTrue($event->isHandled());
    }
    
    public function testGetDuration(): void
    {
        $event = new SouiEvent(SouiEventTypes::MOUSE_CLICK);
        
        // 立即获取持续时间应该很小
        $duration = $event->getDuration();
        $this->assertIsFloat($duration);
        $this->assertGreaterThanOrEqual(0, $duration);
        
        // 等待一小段时间后再获取
        usleep(1000); // 1ms
        $duration2 = $event->getDuration();
        $this->assertGreaterThan($duration, $duration2);
    }
    
    public function testCreateClickEvent(): void
    {
        $sender = 'test_sender';
        $x = 100;
        $y = 200;
        $button = 1;
        
        $event = SouiEvent::createClickEvent($sender, $x, $y, $button);
        
        $this->assertEquals(SouiEventManager::EVENT_CLICK, $event->getType());
        $this->assertEquals($sender, $event->getSender());
        $this->assertEquals($x, $event->getDataValue('x'));
        $this->assertEquals($y, $event->getDataValue('y'));
        $this->assertEquals($button, $event->getDataValue('button'));
    }
    
    public function testCreateMouseMoveEvent(): void
    {
        $sender = 'test_sender';
        $x = 150;
        $y = 250;
        
        $event = SouiEvent::createMouseMoveEvent($sender, $x, $y);
        
        $this->assertEquals(SouiEventManager::EVENT_MOUSE_MOVE, $event->getType());
        $this->assertEquals($sender, $event->getSender());
        $this->assertEquals($x, $event->getDataValue('x'));
        $this->assertEquals($y, $event->getDataValue('y'));
    }
    
    public function testCreateMouseDownEvent(): void
    {
        $sender = 'test_sender';
        $x = 120;
        $y = 220;
        $button = 2;
        
        $event = SouiEvent::createMouseDownEvent($sender, $x, $y, $button);
        
        $this->assertEquals(SouiEventManager::EVENT_MOUSE_DOWN, $event->getType());
        $this->assertEquals($sender, $event->getSender());
        $this->assertEquals($x, $event->getDataValue('x'));
        $this->assertEquals($y, $event->getDataValue('y'));
        $this->assertEquals($button, $event->getDataValue('button'));
    }
    
    public function testCreateMouseUpEvent(): void
    {
        $sender = 'test_sender';
        $x = 130;
        $y = 230;
        $button = 3;
        
        $event = SouiEvent::createMouseUpEvent($sender, $x, $y, $button);
        
        $this->assertEquals(SouiEventManager::EVENT_MOUSE_UP, $event->getType());
        $this->assertEquals($sender, $event->getSender());
        $this->assertEquals($x, $event->getDataValue('x'));
        $this->assertEquals($y, $event->getDataValue('y'));
        $this->assertEquals($button, $event->getDataValue('button'));
    }
    
    public function testCreateKeyDownEvent(): void
    {
        $sender = 'test_sender';
        $keyCode = 65; // 'A' key
        $keyChar = 'A';
        
        $event = SouiEvent::createKeyDownEvent($sender, $keyCode, $keyChar);
        
        $this->assertEquals(SouiEventManager::EVENT_KEY_DOWN, $event->getType());
        $this->assertEquals($sender, $event->getSender());
        $this->assertEquals($keyCode, $event->getDataValue('keyCode'));
        $this->assertEquals($keyChar, $event->getDataValue('keyChar'));
    }
    
    public function testCreateKeyUpEvent(): void
    {
        $sender = 'test_sender';
        $keyCode = 66; // 'B' key
        $keyChar = 'B';
        
        $event = SouiEvent::createKeyUpEvent($sender, $keyCode, $keyChar);
        
        $this->assertEquals(SouiEventManager::EVENT_KEY_UP, $event->getType());
        $this->assertEquals($sender, $event->getSender());
        $this->assertEquals($keyCode, $event->getDataValue('keyCode'));
        $this->assertEquals($keyChar, $event->getDataValue('keyChar'));
    }
    
    public function testCreateWindowCloseEvent(): void
    {
        $sender = 'test_window';
        
        $event = SouiEvent::createWindowCloseEvent($sender);
        
        $this->assertEquals(SouiEventManager::EVENT_WINDOW_CLOSE, $event->getType());
        $this->assertEquals($sender, $event->getSender());
    }
    
    public function testCreateWindowResizeEvent(): void
    {
        $sender = 'test_window';
        $width = 800;
        $height = 600;
        
        $event = SouiEvent::createWindowResizeEvent($sender, $width, $height);
        
        $this->assertEquals(SouiEventManager::EVENT_WINDOW_RESIZE, $event->getType());
        $this->assertEquals($sender, $event->getSender());
        $this->assertEquals($width, $event->getDataValue('width'));
        $this->assertEquals($height, $event->getDataValue('height'));
    }
    
    public function testCreateWindowMoveEvent(): void
    {
        $sender = 'test_window';
        $x = 100;
        $y = 200;
        
        $event = SouiEvent::createWindowMoveEvent($sender, $x, $y);
        
        $this->assertEquals(SouiEventManager::EVENT_WINDOW_MOVE, $event->getType());
        $this->assertEquals($sender, $event->getSender());
        $this->assertEquals($x, $event->getDataValue('x'));
        $this->assertEquals($y, $event->getDataValue('y'));
    }
    
    public function testCreatePaintEvent(): void
    {
        $sender = 'test_widget';
        $x = 10;
        $y = 20;
        $width = 300;
        $height = 200;
        
        $event = SouiEvent::createPaintEvent($sender, $x, $y, $width, $height);
        
        $this->assertEquals(SouiEventManager::EVENT_PAINT, $event->getType());
        $this->assertEquals($sender, $event->getSender());
        $this->assertEquals($x, $event->getDataValue('x'));
        $this->assertEquals($y, $event->getDataValue('y'));
        $this->assertEquals($width, $event->getDataValue('width'));
        $this->assertEquals($height, $event->getDataValue('height'));
    }
    
    public function testCreatePaintEventWithDefaults(): void
    {
        $sender = 'test_widget';
        
        $event = SouiEvent::createPaintEvent($sender);
        
        $this->assertEquals(SouiEventManager::EVENT_PAINT, $event->getType());
        $this->assertEquals($sender, $event->getSender());
        $this->assertEquals(0, $event->getDataValue('x'));
        $this->assertEquals(0, $event->getDataValue('y'));
        $this->assertEquals(0, $event->getDataValue('width'));
        $this->assertEquals(0, $event->getDataValue('height'));
    }
    
    public function testCreateFocusEvent(): void
    {
        $sender = 'test_widget';
        
        $event = SouiEvent::createFocusEvent($sender);
        
        $this->assertEquals(SouiEventManager::EVENT_FOCUS, $event->getType());
        $this->assertEquals($sender, $event->getSender());
    }
    
    public function testCreateBlurEvent(): void
    {
        $sender = 'test_widget';
        
        $event = SouiEvent::createBlurEvent($sender);
        
        $this->assertEquals(SouiEventManager::EVENT_BLUR, $event->getType());
        $this->assertEquals($sender, $event->getSender());
    }
    
    public function testCreateTimerEvent(): void
    {
        $sender = 'test_timer';
        $timerId = 'timer_123';
        
        $event = SouiEvent::createTimerEvent($sender, $timerId);
        
        $this->assertEquals(SouiEventManager::EVENT_TIMER, $event->getType());
        $this->assertEquals($sender, $event->getSender());
        $this->assertEquals($timerId, $event->getDataValue('timerId'));
    }
    
    public function testToString(): void
    {
        $sender = new \stdClass();
        $data = ['key' => 'value', 'number' => 42];
        $event = new SouiEvent(SouiEventTypes::MOUSE_CLICK, $sender, $data);
        $event->setHandled();
        
        $string = (string) $event;
        
        $this->assertStringContainsString('SouiEvent', $string);
        $this->assertStringContainsString(SouiEventTypes::MOUSE_CLICK, $string);
        $this->assertStringContainsString('stdClass', $string);
        $this->assertStringContainsString('handled: true', $string);
        $this->assertStringContainsString('"key":"value"', $string);
        $this->assertStringContainsString('"number":42', $string);
    }
    
    public function testToStringWithNullSender(): void
    {
        $data = ['key' => 'value'];
        $event = new SouiEvent(SouiEventTypes::MOUSE_CLICK, null, $data);
        
        $string = (string) $event;
        
        $this->assertStringContainsString('sender: ', $string);
    }
    
    public function testToStringWithStringSender(): void
    {
        $sender = 'test_sender';
        $data = ['key' => 'value'];
        $event = new SouiEvent(SouiEventTypes::MOUSE_CLICK, $sender, $data);
        
        $string = (string) $event;
        
        $this->assertStringContainsString('sender: test_sender', $string);
    }
}
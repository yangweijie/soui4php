<?php

declare(strict_types=1);

namespace SOUI4PHP\Events;

use SOUI4PHP\FFI\SouiFFI;
use SOUI4PHP\Exceptions\SouiException;

/**
 * SOUI 事件管理器
 * 
 * 负责管理所有 GUI 事件的注册、分发和处理
 */
class SouiEventManager
{
    private static ?self $instance = null;
    private SouiFFI $ffi;
    
    /**
     * 事件处理器映射表
     * @var array<string, array<int, callable>>
     */
    private array $eventHandlers = [];
    
    /**
     * 事件类型定义
     */
    public const EVENT_CLICK = 'click';
    public const EVENT_MOUSE_MOVE = 'mousemove';
    public const EVENT_MOUSE_DOWN = 'mousedown';
    public const EVENT_MOUSE_UP = 'mouseup';
    public const EVENT_KEY_DOWN = 'keydown';
    public const EVENT_KEY_UP = 'keyup';
    public const EVENT_WINDOW_CLOSE = 'windowclose';
    public const EVENT_WINDOW_RESIZE = 'windowresize';
    public const EVENT_WINDOW_MOVE = 'windowmove';
    public const EVENT_PAINT = 'paint';
    public const EVENT_FOCUS = 'focus';
    public const EVENT_BLUR = 'blur';
    public const EVENT_TIMER = 'timer';
    
    private function __construct()
    {
        $this->ffi = SouiFFI::getInstance();
    }
    
    /**
     * 获取单例实例
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        
        return self::$instance;
    }
    
    /**
     * 注册事件处理器
     * 
     * @param string $eventType 事件类型
     * @param callable $handler 处理器函数
     * @param int $priority 优先级（数字越大优先级越高）
     * @return string 处理器ID
     */
    public function registerHandler(string $eventType, callable $handler, int $priority = 0): string
    {
        if (!isset($this->eventHandlers[$eventType])) {
            $this->eventHandlers[$eventType] = [];
        }
        
        $handlerId = uniqid('handler_', true);
        
        // 添加处理器并按优先级排序
        $this->eventHandlers[$eventType][] = [
            'id' => $handlerId,
            'handler' => $handler,
            'priority' => $priority
        ];
        
        // 按优先级排序 (高优先级在前)
        usort($this->eventHandlers[$eventType], function($a, $b) {
            return $b['priority'] - $a['priority'];
        });
        
        return $handlerId;
    }
    
    /**
     * 移除事件处理器
     * 
     * @param string $eventType 事件类型
     * @param string $handlerId 处理器ID
     * @return bool 是否成功移除
     */
    public function removeHandler(string $eventType, string $handlerId): bool
    {
        if (!isset($this->eventHandlers[$eventType])) {
            return false;
        }
        
        foreach ($this->eventHandlers[$eventType] as $key => $handler) {
            if ($handler['id'] === $handlerId) {
                unset($this->eventHandlers[$eventType][$key]);
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * 分发事件
     * 
     * @param SouiEvent $event 事件对象
     * @return bool 事件是否被处理
     */
    public function dispatchEvent(SouiEvent $event): bool
    {
        $eventType = $event->getType();
        
        if (!isset($this->eventHandlers[$eventType]) || empty($this->eventHandlers[$eventType])) {
            return false;
        }
        
        $handled = false;
        
        try {
            foreach ($this->eventHandlers[$eventType] as $handlerInfo) {
                $handler = $handlerInfo['handler'];
                
                // 调用事件处理器
                $result = $handler($event);
                
                // 如果处理器返回 true，表示事件已处理，停止后续处理
                if ($result === true) {
                    $handled = true;
                    break;
                }
                
                $handled = true;
            }
        } catch (\Exception $e) {
            throw new SouiException("事件处理异常: " . $e->getMessage(), 0, $e);
        }
        
        return $handled;
    }
    
    /**
     * 分发自定义事件
     * 
     * @param string $eventType 事件类型
     * @param mixed $sender 事件发送者
     * @param array $data 事件数据
     * @return bool 事件是否被处理
     */
    public function dispatchCustomEvent(string $eventType, $sender = null, array $data = []): bool
    {
        $event = new SouiEvent($eventType, $sender, $data);
        return $this->dispatchEvent($event);
    }
    
    /**
     * 获取指定类型的所有处理器
     * 
     * @param string $eventType 事件类型
     * @return array<int, array> 处理器信息
     */
    public function getHandlers(string $eventType): array
    {
        return $this->eventHandlers[$eventType] ?? [];
    }
    
    /**
     * 检查是否有指定类型的处理器
     * 
     * @param string $eventType 事件类型
     * @return bool
     */
    public function hasHandlers(string $eventType): bool
    {
        return isset($this->eventHandlers[$eventType]) && !empty($this->eventHandlers[$eventType]);
    }
    
    /**
     * 清除指定类型的所有处理器
     * 
     * @param string $eventType 事件类型
     */
    public function clearHandlers(string $eventType): void
    {
        unset($this->eventHandlers[$eventType]);
    }
    
    /**
     * 清除所有处理器
     */
    public function clearAllHandlers(): void
    {
        $this->eventHandlers = [];
    }
    
    /**
     * 设置组件事件回调 (C++ 层面)
     * 
     * @param int $widgetId 组件 ID
     * @param string $eventType 事件类型
     * @return bool 是否成功设置
     */
    public function setWidgetEventCallback(int $widgetId, string $eventType): bool
    {
        try {
            // 在真实环境中，这里会调用 C++ 函数设置回调
            if ($this->ffi->isLoaded()) {
                $result = $this->ffi->soui_widget_set_event_callback($widgetId, $eventType);
                return $result === 0; // 0 表示成功
            }
            
            // 模拟模式下返回成功
            return true;
        } catch (\Exception $e) {
            throw new SouiException("设置组件事件回调失败: " . $e->getMessage(), 0, $e);
        }
    }
    
    /**
     * 移除组件事件回调 (C++ 层面)
     * 
     * @param int $widgetId 组件 ID
     * @param string $eventType 事件类型
     * @return bool 是否成功移除
     */
    public function removeWidgetEventCallback(int $widgetId, string $eventType): bool
    {
        try {
            // 在真实环境中，这里会调用 C++ 函数移除回调
            if ($this->ffi->isLoaded()) {
                $result = $this->ffi->soui_widget_remove_event_callback($widgetId, $eventType);
                return $result === 0; // 0 表示成功
            }
            
            // 模拟模式下返回成功
            return true;
        } catch (\Exception $e) {
            throw new SouiException("移除组件事件回调失败: " . $e->getMessage(), 0, $e);
        }
    }
    
    /**
     * 获取所有支持的事件类型
     * 
     * @return array<string> 事件类型列表
     */
    public function getSupportedEventTypes(): array
    {
        return [
            self::EVENT_CLICK,
            self::EVENT_MOUSE_MOVE,
            self::EVENT_MOUSE_DOWN,
            self::EVENT_MOUSE_UP,
            self::EVENT_KEY_DOWN,
            self::EVENT_KEY_UP,
            self::EVENT_WINDOW_CLOSE,
            self::EVENT_WINDOW_RESIZE,
            self::EVENT_WINDOW_MOVE,
            self::EVENT_PAINT,
            self::EVENT_FOCUS,
            self::EVENT_BLUR,
            self::EVENT_TIMER,
        ];
    }
    
    /**
     * 创建定时器事件
     * 
     * @param int $interval 间隔时间 (毫秒)
     * @param callable $callback 定时器回调
     * @return string 定时器 ID
     */
    public function createTimer(int $interval, callable $callback): string
    {
        $timerId = uniqid('timer_', true);
        
        // 注册定时器事件处理器
        $this->registerHandler(self::EVENT_TIMER, $callback);
        
        // 在真实环境中，这里会调用 C++ 函数创建定时器
        if (method_exists($this->ffi, 'isLoaded') && $this->ffi->isLoaded()) {
            $this->ffi->soui_create_timer($interval, $timerId);
        }
        
        return $timerId;
    }
    
    /**
     * 销毁定时器
     * 
     * @param string $timerId 定时器 ID
     * @return bool 是否成功销毁
     */
    public function destroyTimer(string $timerId): bool
    {
        // 在真实环境中，这里会调用 C++ 函数销毁定时器
        if (method_exists($this->ffi, 'isLoaded') && $this->ffi->isLoaded()) {
            $result = $this->ffi->soui_destroy_timer($timerId);
            return $result === 0; // 0 表示成功
        }
        
        // 模拟模式下返回成功
        return true;
    }
    
    /**
     * 获取事件统计信息
     * 
     * @return array<string, mixed> 统计信息
     */
    public function getStatistics(): array
    {
        $stats = [
            'total_handlers' => 0,
            'event_types' => [],
        ];
        
        foreach ($this->eventHandlers as $eventType => $handlers) {
            $stats['event_types'][$eventType] = count($handlers);
            $stats['total_handlers'] += count($handlers);
        }
        
        return $stats;
    }
}
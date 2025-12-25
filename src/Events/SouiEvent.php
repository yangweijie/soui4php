<?php

declare(strict_types=1);

namespace SOUI4PHP\Events;

/**
 * SOUI 事件类
 * 
 * 表示一个 GUI 事件，包含事件类型、发送者、数据等信息
 */
class SouiEvent
{
    private string $type;
    private $sender;
    private array $data;
    private bool $handled = false;
    private float $timestamp;
    
    /**
     * 构造函数
     * 
     * @param string $type 事件类型
     * @param mixed $sender 事件发送者
     * @param array $data 事件数据
     */
    public function __construct(string $type, $sender = null, array $data = [])
    {
        $this->type = $type;
        $this->sender = $sender;
        $this->data = $data;
        $this->timestamp = microtime(true);
    }
    
    /**
     * 获取事件类型
     * 
     * @return string
     */
    public function getType(): string
    {
        return $this->type;
    }
    
    /**
     * 获取事件发送者
     * 
     * @return mixed
     */
    public function getSender()
    {
        return $this->sender;
    }
    
    /**
     * 获取事件数据
     * 
     * @return array
     */
    public function getData(): array
    {
        return $this->data;
    }
    
    /**
     * 获取指定键的事件数据
     * 
     * @param string $key 数据键
     * @param mixed $default 默认值
     * @return mixed
     */
    public function getDataValue(string $key, $default = null)
    {
        return $this->data[$key] ?? $default;
    }
    
    /**
     * 设置事件数据
     * 
     * @param array $data 事件数据
     */
    public function setData(array $data): void
    {
        $this->data = $data;
    }
    
    /**
     * 设置指定键的事件数据
     * 
     * @param string $key 数据键
     * @param mixed $value 数据值
     */
    public function setDataValue(string $key, $value): void
    {
        $this->data[$key] = $value;
    }
    
    /**
     * 检查事件是否已被处理
     * 
     * @return bool
     */
    public function isHandled(): bool
    {
        return $this->handled;
    }
    
    /**
     * 标记事件为已处理
     */
    public function setHandled(): void
    {
        $this->handled = true;
    }
    
    /**
     * 获取事件创建时间戳
     * 
     * @return float
     */
    public function getTimestamp(): float
    {
        return $this->timestamp;
    }
    
    /**
     * 获取事件持续时间 (毫秒)
     * 
     * @return float
     */
    public function getDuration(): float
    {
        return (microtime(true) - $this->timestamp) * 1000;
    }
    
    /**
     * 创建点击事件
     * 
     * @param mixed $sender 事件发送者
     * @param int $x X 坐标
     * @param int $y Y 坐标
     * @param int $button 鼠标按钮
     * @return self
     */
    public static function createClickEvent($sender, int $x, int $y, int $button = 1): self
    {
        return new self(
            SouiEventManager::EVENT_CLICK,
            $sender,
            ['x' => $x, 'y' => $y, 'button' => $button]
        );
    }
    
    /**
     * 创建鼠标移动事件
     * 
     * @param mixed $sender 事件发送者
     * @param int $x X 坐标
     * @param int $y Y 坐标
     * @return self
     */
    public static function createMouseMoveEvent($sender, int $x, int $y): self
    {
        return new self(
            SouiEventManager::EVENT_MOUSE_MOVE,
            $sender,
            ['x' => $x, 'y' => $y]
        );
    }
    
    /**
     * 创建鼠标按下事件
     * 
     * @param mixed $sender 事件发送者
     * @param int $x X 坐标
     * @param int $y Y 坐标
     * @param int $button 鼠标按钮
     * @return self
     */
    public static function createMouseDownEvent($sender, int $x, int $y, int $button = 1): self
    {
        return new self(
            SouiEventManager::EVENT_MOUSE_DOWN,
            $sender,
            ['x' => $x, 'y' => $y, 'button' => $button]
        );
    }
    
    /**
     * 创建鼠标释放事件
     * 
     * @param mixed $sender 事件发送者
     * @param int $x X 坐标
     * @param int $y Y 坐标
     * @param int $button 鼠标按钮
     * @return self
     */
    public static function createMouseUpEvent($sender, int $x, int $y, int $button = 1): self
    {
        return new self(
            SouiEventManager::EVENT_MOUSE_UP,
            $sender,
            ['x' => $x, 'y' => $y, 'button' => $button]
        );
    }
    
    /**
     * 创建键盘按下事件
     * 
     * @param mixed $sender 事件发送者
     * @param int $keyCode 键码
     * @param string $keyChar 字符
     * @return self
     */
    public static function createKeyDownEvent($sender, int $keyCode, string $keyChar = ''): self
    {
        return new self(
            SouiEventManager::EVENT_KEY_DOWN,
            $sender,
            ['keyCode' => $keyCode, 'keyChar' => $keyChar]
        );
    }
    
    /**
     * 创建键盘释放事件
     * 
     * @param mixed $sender 事件发送者
     * @param int $keyCode 键码
     * @param string $keyChar 字符
     * @return self
     */
    public static function createKeyUpEvent($sender, int $keyCode, string $keyChar = ''): self
    {
        return new self(
            SouiEventManager::EVENT_KEY_UP,
            $sender,
            ['keyCode' => $keyCode, 'keyChar' => $keyChar]
        );
    }
    
    /**
     * 创建窗口关闭事件
     * 
     * @param mixed $sender 事件发送者
     * @return self
     */
    public static function createWindowCloseEvent($sender): self
    {
        return new self(
            SouiEventManager::EVENT_WINDOW_CLOSE,
            $sender
        );
    }
    
    /**
     * 创建窗口大小改变事件
     * 
     * @param mixed $sender 事件发送者
     * @param int $width 新宽度
     * @param int $height 新高度
     * @return self
     */
    public static function createWindowResizeEvent($sender, int $width, int $height): self
    {
        return new self(
            SouiEventManager::EVENT_WINDOW_RESIZE,
            $sender,
            ['width' => $width, 'height' => $height]
        );
    }
    
    /**
     * 创建窗口移动事件
     * 
     * @param mixed $sender 事件发送者
     * @param int $x 新 X 坐标
     * @param int $y 新 Y 坐标
     * @return self
     */
    public static function createWindowMoveEvent($sender, int $x, int $y): self
    {
        return new self(
            SouiEventManager::EVENT_WINDOW_MOVE,
            $sender,
            ['x' => $x, 'y' => $y]
        );
    }
    
    /**
     * 创建重绘事件
     * 
     * @param mixed $sender 事件发送者
     * @param int $x 重绘区域 X 坐标
     * @param int $y 重绘区域 Y 坐标
     * @param int $width 重绘区域宽度
     * @param int $height 重绘区域高度
     * @return self
     */
    public static function createPaintEvent($sender, int $x = 0, int $y = 0, int $width = 0, int $height = 0): self
    {
        return new self(
            SouiEventManager::EVENT_PAINT,
            $sender,
            ['x' => $x, 'y' => $y, 'width' => $width, 'height' => $height]
        );
    }
    
    /**
     * 创建获得焦点事件
     * 
     * @param mixed $sender 事件发送者
     * @return self
     */
    public static function createFocusEvent($sender): self
    {
        return new self(
            SouiEventManager::EVENT_FOCUS,
            $sender
        );
    }
    
    /**
     * 创建失去焦点事件
     * 
     * @param mixed $sender 事件发送者
     * @return self
     */
    public static function createBlurEvent($sender): self
    {
        return new self(
            SouiEventManager::EVENT_BLUR,
            $sender
        );
    }
    
    /**
     * 创建定时器事件
     * 
     * @param mixed $sender 事件发送者
     * @param string $timerId 定时器 ID
     * @return self
     */
    public static function createTimerEvent($sender, string $timerId): self
    {
        return new self(
            SouiEventManager::EVENT_TIMER,
            $sender,
            ['timerId' => $timerId]
        );
    }
    
    /**
     * 转换为字符串表示
     * 
     * @return string
     */
    public function __toString(): string
    {
        $senderInfo = is_object($this->sender) ? get_class($this->sender) : (string) $this->sender;
        $dataInfo = json_encode($this->data, JSON_UNESCAPED_UNICODE);
        
        return sprintf(
            "SouiEvent(type: %s, sender: %s, data: %s, handled: %s, timestamp: %.3f)",
            $this->type,
            $senderInfo,
            $dataInfo,
            $this->handled ? 'true' : 'false',
            $this->timestamp
        );
    }
}
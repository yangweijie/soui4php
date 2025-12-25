<?php

declare(strict_types=1);

namespace SOUI4PHP\Core;

use SOUI4PHP\Core\SouiWindow;
use SOUI4PHP\Core\Interfaces\WidgetInterface;
use SOUI4PHP\FFI\SouiFFI;
use SOUI4PHP\Exceptions\LibraryLoadException;
use SOUI4PHP\Events\SouiEventManager;

/**
 * SOUI 组件基类
 */
class SouiWidget implements WidgetInterface
{
    protected ?object $handle = null;
    protected SouiFFI $ffi;
    protected SouiWindow $window;
    protected string $name;
    protected string $type;
    protected array $properties = [];
    protected bool $visible = false;
    protected bool $enabled = true;
    protected int $x = 0;
    protected int $y = 0;
    protected int $width = 100;
    protected int $height = 30;
    protected ?WidgetInterface $parent = null;
    protected array $children = [];
    
    public function __construct(SouiWindow $window, string $type, string $name, int $x = 0, int $y = 0, int $width = 100, int $height = 30)
    {
        $this->window = $window;
        $this->ffi = $window->getFFI();
        $this->type = $type;
        $this->name = $name;
        $this->x = $x;
        $this->y = $y;
        $this->width = $width;
        $this->height = $height;
        
        // 直接创建组件，不需要调用 create 方法
        $this->handle = $this->ffi->getFFI()->soui_widget_create(
            $this->window->getHandle(),
            $this->type,
            $this->name
        );
        
        if (!$this->handle && !$this->ffi->isMockMode()) {
            throw new LibraryLoadException("Failed to create widget: {$this->name}");
        }
        
        // 设置初始属性
        $this->setProperty("x", $this->x);
        $this->setProperty("y", $this->y);
        $this->setProperty("width", $this->width);
        $this->setProperty("height", $this->height);
        $this->setProperty("visible", true);
        $this->setProperty("enabled", true);
    }
    
    /**
     * 创建组件
     */
    public function create(string $className, string $name): void
    {
        $this->name = $name;
        $this->type = $className;
        
        $this->handle = $this->ffi->getFFI()->soui_widget_create(
            $this->window->getHandle(),
            $this->type,
            $this->name
        );
        
        if (!$this->handle) {
            throw new LibraryLoadException("Failed to create widget: {$this->name}");
        }
        
        // 设置初始属性
        $this->setProperty("x", (string)$this->x);
        $this->setProperty("y", (string)$this->y);
        $this->setProperty("width", (string)$this->width);
        $this->setProperty("height", (string)$this->height);
        $this->setProperty("visible", "true");
        $this->setProperty("enabled", "true");
    }
    
    /**
     * 设置属性
     */
    public function setProperty(string $name, mixed $value): void
    {
        try {
            $result = $this->ffi->getFFI()->soui_widget_set_property(
                $this->handle,
                $name,
                (string)$value
            );
            
            if ($result === 0) {
                $this->properties[$name] = $value;
            }
        } catch (\Throwable $e) {
            // 静默处理错误
        }
    }
    
    /**
     * 获取属性
     */
    public function getProperty(string $name): mixed
    {
        try {
            $buffer = str_repeat("\0", 256);
            $result = $this->ffi->getFFI()->soui_widget_get_property(
                $this->handle,
                $name,
                $buffer,
                256
            );
            
            if ($result === 0) {
                return trim($buffer, "\0");
            }
            
            return null;
        } catch (\Throwable $e) {
            return null;
        }
    }
    
    /**
     * 显示组件
     */
    public function show(): void
    {
        try {
            $result = $this->ffi->getFFI()->soui_widget_show($this->handle);
            if ($result === 0) {
                $this->visible = true;
            }
        } catch (\Throwable $e) {
            // 静默处理错误
        }
    }
    
    /**
     * 隐藏组件
     */
    public function hide(): void
    {
        try {
            $result = $this->ffi->getFFI()->soui_widget_hide($this->handle);
            if ($result === 0) {
                $this->visible = false;
            }
        } catch (\Throwable $e) {
            // 静默处理错误
        }
    }
    
    /**
     * 检查是否可见
     */
    public function isVisible(): bool
    {
        try {
            $isVisible = $this->ffi->getFFI()->soui_widget_is_visible($this->handle);
            return $isVisible;
        } catch (\Throwable $e) {
            return false;
        }
    }
    
    /**
     * 设置大小
     */
    public function setSize(int $width, int $height): void
    {
        try {
            $result = $this->ffi->getFFI()->soui_widget_set_size($this->handle, $width, $height);
            if ($result === 0) {
                $this->width = $width;
                $this->height = $height;
            }
        } catch (\Throwable $e) {
            // 静默处理错误
        }
    }
    
    /**
     * 获取大小
     */
    public function getSize(): array
    {
        try {
            $width = $this->ffi->getFFI()->soui_widget_get_width($this->handle);
            $height = $this->ffi->getFFI()->soui_widget_get_height($this->handle);
            return [
                'width' => $width ?? 0,
                'height' => $height ?? 0
            ];
        } catch (\Throwable $e) {
            return ['width' => $this->width, 'height' => $this->height];
        }
    }
    
    /**
     * 设置位置
     */
    public function setPosition(int $x, int $y): void
    {
        try {
            $result = $this->ffi->getFFI()->soui_widget_set_position($this->handle, $x, $y);
            if ($result === 0) {
                $this->x = $x;
                $this->y = $y;
            }
        } catch (\Throwable $e) {
            // 静默处理错误
        }
    }
    
    /**
     * 获取位置
     */
    public function getPosition(): array
    {
        try {
            $x = $this->ffi->getFFI()->soui_widget_get_x($this->handle);
            $y = $this->ffi->getFFI()->soui_widget_get_y($this->handle);
            return [
                'x' => $x ?? 0,
                'y' => $y ?? 0
            ];
        } catch (\Throwable $e) {
            return ['x' => $this->x, 'y' => $this->y];
        }
    }
    
    /**
     * 设置标题/文本
     */
    public function setText(string $text): void
    {
        $this->setProperty("text", $text);
    }
    
    /**
     * 获取标题/文本
     */
    public function getText(): string
    {
        return $this->getProperty("text");
    }
    
    /**
     * 启用/禁用
     */
    public function setEnabled(bool $enabled): void
    {
        $this->enabled = $enabled;
        $this->setProperty("enabled", $enabled ? "true" : "false");
    }
    
    /**
     * 检查是否启用
     */
    public function isEnabled(): bool
    {
        return $this->enabled;
    }
    
    /**
     * 获取名称
     */
    public function getName(): string
    {
        return $this->name;
    }
    
    /**
     * 获取类型
     */
    public function getType(): string
    {
        return $this->type;
    }
    
    /**
     * 获取句柄
     */
    public function getHandle(): ?object
    {
        return $this->handle;
    }
    
    /**
     * 销毁组件
     */
    public function destroy(): void
    {
        try {
            if ($this->handle) {
                $this->ffi->getFFI()->soui_widget_destroy($this->handle);
                $this->handle = null;
            }
        } catch (\Throwable $e) {
            // 静默处理错误
        }
    }
    
    /**
     * 设置父组件
     */
    public function setParent(?WidgetInterface $parent): void
    {
        $this->parent = $parent;
    }
    
    /**
     * 获取父组件
     */
    public function getParent(): ?WidgetInterface
    {
        return $this->parent;
    }
    
    /**
     * 添加子组件
     */
    public function addChild(WidgetInterface $child): void
    {
        $this->children[] = $child;
        $child->setParent($this);
    }
    
    /**
     * 移除子组件
     */
    public function removeChild(WidgetInterface $child): void
    {
        foreach ($this->children as $key => $childWidget) {
            if ($childWidget === $child) {
                unset($this->children[$key]);
                $child->setParent(null);
                break;
            }
        }
    }
    
    /**
     * 析构函数
     */
    public function __destruct()
    {
        $this->destroy();
    }
}
<?php
declare(strict_types=1);

namespace SOUI4PHP\Core;

use SOUI4PHP\Core\Interfaces\WindowInterface;
use SOUI4PHP\FFI\SouiFFI;
use SOUI4PHP\Exceptions\LibraryLoadException;

// 控件类型常量
class SouiWidgetType {
    const WINDOW = 0;
    const BUTTON = 1;
    const EDIT = 2;
    const LABEL = 3;
    const IMAGE = 4;
    const CHECKBOX = 5;
    const RADIOBUTTON = 6;
    const LISTBOX = 7;
    const COMBOBOX = 8;
    const PROGRESSBAR = 9;
    const TAB = 10;
    const PANEL = 11;
    const SCROLLBAR = 12;
    const SLIDER = 13;
    const TEXTAREA = 14;
    const GROUPBOX = 15;
    const TREEVIEW = 16;
    const WEBVIEW = 17;
}

/**
 * SOUI 窗口类
 */
class SouiWindow implements WindowInterface
{
    private ?object $handle = null;
    private SouiApplication $application;
    private SouiFFI $ffi;
    private bool $visible = false;
    private string $title;
    private int $width;
    private int $height;
    private int $x = 0;
    private int $y = 0;
    
    public function __construct(SouiApplication $application, int $width, int $height, string $title)
    {
        $this->application = $application;
        $this->ffi = $application->getFFI();
        $this->width = $width;
        $this->height = $height;
        $this->title = $title;
        
        $this->create($width, $height, $title);
    }
    
    /**
     * 创建窗口
     */
    public function create(int $width, int $height, string $title): void
    {
        if ($this->ffi->isMockMode()) {
            // 模拟模式下直接设置属性
            $this->width = $width;
            $this->height = $height;
            $this->title = $title;
            return;
        }
        
        try {
            $this->handle = $this->ffi->getFFI()->soui_window_create(
                $this->application->getHandle(),
                $width,
                $height,
                $this->ffi->createCString($title)
            );
            
            if ($this->handle === null) {
                throw new LibraryLoadException("Failed to create window");
            }
        } catch (\Throwable $e) {
            throw new LibraryLoadException("Failed to create window: " . $e->getMessage(), 0, $e);
        }
    }
    
    /**
     * 显示窗口
     */
    public function show(): void
    {
        if ($this->ffi->isMockMode()) {
            $this->visible = true;
            return;
        }
        
        if ($this->handle === null) {
            throw new LibraryLoadException("Window not created");
        }
        
        try {
            $result = $this->ffi->getFFI()->soui_window_show($this->handle);
            $this->ffi->checkResult($result);
            $this->visible = true;
        } catch (\Throwable $e) {
            throw new LibraryLoadException("Failed to show window: " . $e->getMessage(), 0, $e);
        }
    }
    
    /**
     * 隐藏窗口
     */
    public function hide(): void
    {
        if ($this->ffi->isMockMode()) {
            $this->visible = false;
            return;
        }
        
        if ($this->handle === null) {
            throw new LibraryLoadException("Window not created");
        }
        
        try {
            $result = $this->ffi->getFFI()->soui_window_hide($this->handle);
            $this->ffi->checkResult($result);
            $this->visible = false;
        } catch (\Throwable $e) {
            throw new LibraryLoadException("Failed to hide window: " . $e->getMessage(), 0, $e);
        }
    }
    
    /**
     * 关闭窗口
     */
    public function close(): void
    {
        if ($this->ffi->isMockMode()) {
            $this->visible = false;
            return;
        }
        
        if ($this->handle === null) {
            throw new LibraryLoadException("Window not created");
        }
        
        try {
            $result = $this->ffi->getFFI()->soui_window_close($this->handle);
            $this->ffi->checkResult($result);
            $this->visible = false;
        } catch (\Throwable $e) {
            throw new LibraryLoadException("Failed to close window: " . $e->getMessage(), 0, $e);
        }
    }
    
    /**
     * 检查窗口是否可见
     */
    public function isVisible(): bool
    {
        if ($this->ffi->isMockMode()) {
            return $this->visible;
        }
        
        if ($this->handle === null) {
            return false;
        }
        
        try {
            $isVisiblePtr = $this->ffi->createBoolPointer();
            $result = $this->ffi->getFFI()->soui_window_is_visible($this->handle, $isVisiblePtr);
            $this->ffi->checkResult($result);
            
            return $this->ffi->readBool($isVisiblePtr);
        } catch (\Throwable $e) {
            return false;
        }
    }
    
    /**
     * 设置窗口标题
     */
    public function setTitle(string $title): void
    {
        if ($this->ffi->isMockMode()) {
            $this->title = $title;
            return;
        }
        
        if ($this->handle === null) {
            throw new LibraryLoadException("Window not created");
        }
        
        try {
            $result = $this->ffi->getFFI()->soui_window_set_title(
                $this->handle,
                $this->ffi->createCString($title)
            );
            $this->ffi->checkResult($result);
            $this->title = $title;
        } catch (\Throwable $e) {
            throw new LibraryLoadException("Failed to set window title: " . $e->getMessage(), 0, $e);
        }
    }
    
    /**
     * 获取窗口标题
     */
    public function getTitle(): string
    {
        return $this->title;
    }
    
    /**
     * 设置窗口大小
     */
    public function setSize(int $width, int $height): void
    {
        if ($this->ffi->isMockMode()) {
            $this->width = $width;
            $this->height = $height;
            return;
        }
        
        if ($this->handle === null) {
            throw new LibraryLoadException("Window not created");
        }
        
        try {
            $result = $this->ffi->getFFI()->soui_window_set_size($this->handle, $width, $height);
            $this->ffi->checkResult($result);
            $this->width = $width;
            $this->height = $height;
        } catch (\Throwable $e) {
            throw new LibraryLoadException("Failed to set window size: " . $e->getMessage(), 0, $e);
        }
    }
    
    /**
     * 获取窗口大小
     */
    public function getSize(): array
    {
        return ['width' => $this->width, 'height' => $this->height];
    }
    
    /**
     * 设置窗口位置
     */
    public function setPosition(int $x, int $y): void
    {
        if ($this->ffi->isMockMode()) {
            $this->x = $x;
            $this->y = $y;
            return;
        }
        
        if ($this->handle === null) {
            throw new LibraryLoadException("Window not created");
        }
        
        try {
            $result = $this->ffi->getFFI()->soui_window_set_position($this->handle, $x, $y);
            $this->ffi->checkResult($result);
            $this->x = $x;
            $this->y = $y;
        } catch (\Throwable $e) {
            throw new LibraryLoadException("Failed to set window position: " . $e->getMessage(), 0, $e);
        }
    }
    
    /**
     * 获取窗口位置
     */
    public function getPosition(): array
    {
        return ['x' => $this->x, 'y' => $this->y];
    }
    
    /**
     * 从 XML 布局加载
     */
    public function loadFromXml(string $xmlPath): bool
    {
        if ($this->ffi->isMockMode()) {
            return true; // 模拟成功
        }
        
        if ($this->handle === null) {
            throw new LibraryLoadException("Window not created");
        }
        
        try {
            $result = $this->ffi->getFFI()->soui_window_load_from_xml(
                $this->handle,
                $this->ffi->createCString($xmlPath)
            );
            return $result === 0; // SOUI_SUCCESS
        } catch (\Throwable $e) {
            return false;
        }
    }
    
/**
     * 获取 FFI 实例
     */
    public function getFFI(): SouiFFI
    {
        return $this->ffi;
    }
    
    /**
     * 获取宽度
     */
    public function getWidth(): int
    {
        return $this->width;
    }
    
    /**
     * 获取高度
     */
    public function getHeight(): int
    {
        return $this->height;
    }
    
    /**
     * 获取 X 坐标
     */
    public function getX(): int
    {
        return $this->x;
    }
    
    /**
     * 获取 Y 坐标
     */
    public function getY(): int
    {
        return $this->y;
    }
    
    /**
     * 获取句柄
     */
    public function getHandle(): ?object
    {
        return $this->handle;
    }
    
    /**
     * 获取应用程序实例
     */
    public function getApplication(): SouiApplication
    {
        return $this->application;
    }
    
    /**
     * 销毁窗口
     */
    public function destroy(): void
    {
        if ($this->ffi->isMockMode()) {
            $this->handle = null;
            $this->visible = false;
            return;
        }
        
        if ($this->handle !== null) {
            try {
                $this->ffi->getFFI()->soui_window_destroy($this->handle);
            } catch (\Throwable $e) {
                // 忽略销毁错误
            }
            
            $this->handle = null;
            $this->visible = false;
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
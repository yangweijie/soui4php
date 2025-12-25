<?php

declare(strict_types=1);

namespace SOUI4PHP\Events;

/**
 * SOUI 事件类型定义
 * 
 * 定义所有支持的 GUI 事件类型及其常量
 */
class SouiEventTypes
{
    // 鼠标事件
    public const MOUSE_CLICK = 'click';
    public const MOUSE_DBLCLICK = 'dblclick';
    public const MOUSE_DOWN = 'mousedown';
    public const MOUSE_UP = 'mouseup';
    public const MOUSE_MOVE = 'mousemove';
    public const MOUSE_ENTER = 'mouseenter';
    public const MOUSE_LEAVE = 'mouseleave';
    public const MOUSE_WHEEL = 'mousewheel';
    
    // 键盘事件
    public const KEY_DOWN = 'keydown';
    public const KEY_UP = 'keyup';
    public const KEY_PRESS = 'keypress';
    
    // 窗口事件
    public const WINDOW_CREATE = 'windowcreate';
    public const WINDOW_DESTROY = 'windowdestroy';
    public const WINDOW_CLOSE = 'windowclose';
    public const WINDOW_SHOW = 'windowshow';
    public const WINDOW_HIDE = 'windowhide';
    public const WINDOW_RESIZE = 'windowresize';
    public const WINDOW_MOVE = 'windowmove';
    public const WINDOW_MINIMIZE = 'windowminimize';
    public const WINDOW_MAXIMIZE = 'windowmaximize';
    public const WINDOW_RESTORE = 'windowrestore';
    public const WINDOW_ACTIVATE = 'windowactivate';
    public const WINDOW_DEACTIVATE = 'windowdeactivate';
    
    // 组件事件
    public const WIDGET_CREATE = 'widgetcreate';
    public const WIDGET_DESTROY = 'widgetdestroy';
    public const WIDGET_SHOW = 'widgetshow';
    public const WIDGET_HIDE = 'widgethide';
    public const WIDGET_ENABLE = 'widgetenable';
    public const WIDGET_DISABLE = 'widgetdisable';
    public const WIDGET_FOCUS = 'widgetfocus';
    public const WIDGET_BLUR = 'widgetblur';
    public const WIDGET_SIZE = 'widgetsize';
    public const WIDGET_MOVE = 'widgetmove';
    
    // 绘制事件
    public const PAINT = 'paint';
    public const PAINT_BACKGROUND = 'paintbackground';
    public const PAINT_FOREGROUND = 'paintforeground';
    public const PAINT_BORDER = 'paintborder';
    
    // 定时器事件
    public const TIMER = 'timer';
    public const TIMER_START = 'timerstart';
    public const TIMER_STOP = 'timerstop';
    
    // 菜单事件
    public const MENU_SELECT = 'menuselect';
    public const MENU_COMMAND = 'menucommand';
    public const MENU_OPEN = 'menuopen';
    public const MENU_CLOSE = 'menuclose';
    
    // 滚动条事件
    public const SCROLL = 'scroll';
    public const SCROLL_H = 'scrollh';
    public const SCROLL_V = 'scrollv';
    
    // 选择事件
    public const SELECT = 'select';
    public const SELECT_CHANGE = 'selectchange';
    public const SELECT_CLEAR = 'selectclear';
    
    // 编辑事件
    public const EDIT_CHANGE = 'editchange';
    public const EDIT_UPDATE = 'editupdate';
    public const EDIT_VALIDATE = 'editvalidate';
    
    // 拖拽事件
    public const DRAG_START = 'dragstart';
    public const DRAG_MOVE = 'dragmove';
    public const DRAG_END = 'dragend';
    public const DROP = 'drop';
    public const DRAG_ENTER = 'dragenter';
    public const DRAG_LEAVE = 'dragleave';
    public const DRAG_OVER = 'dragover';
    
    // 应用程序事件
    public const APP_START = 'appstart';
    public const APP_STOP = 'appstop';
    public const APP_SUSPEND = 'appsuspend';
    public const APP_RESUME = 'appresume';
    
    // 系统事件
    public const SYSTEM_THEME_CHANGE = 'systemthemechange';
    public const SYSTEM_FONT_CHANGE = 'systemfontchange';
    public const SYSTEM_SETTING_CHANGE = 'systemsettingchange';
    
    // 网络事件
    public const NETWORK_CONNECT = 'networkconnect';
    public const NETWORK_DISCONNECT = 'networkdisconnect';
    public const NETWORK_DATA = 'networkdata';
    public const NETWORK_ERROR = 'networkerror';
    
    // 自定义事件前缀
    public const CUSTOM_PREFIX = 'custom:';
    
    /**
     * 获取所有鼠标事件类型
     * 
     * @return array<string>
     */
    public static function getMouseEvents(): array
    {
        return [
            self::MOUSE_CLICK,
            self::MOUSE_DBLCLICK,
            self::MOUSE_DOWN,
            self::MOUSE_UP,
            self::MOUSE_MOVE,
            self::MOUSE_ENTER,
            self::MOUSE_LEAVE,
            self::MOUSE_WHEEL,
        ];
    }
    
    /**
     * 获取所有键盘事件类型
     * 
     * @return array<string>
     */
    public static function getKeyboardEvents(): array
    {
        return [
            self::KEY_DOWN,
            self::KEY_UP,
            self::KEY_PRESS,
        ];
    }
    
    /**
     * 获取所有窗口事件类型
     * 
     * @return array<string>
     */
    public static function getWindowEvents(): array
    {
        return [
            self::WINDOW_CREATE,
            self::WINDOW_DESTROY,
            self::WINDOW_CLOSE,
            self::WINDOW_SHOW,
            self::WINDOW_HIDE,
            self::WINDOW_RESIZE,
            self::WINDOW_MOVE,
            self::WINDOW_MINIMIZE,
            self::WINDOW_MAXIMIZE,
            self::WINDOW_RESTORE,
            self::WINDOW_ACTIVATE,
            self::WINDOW_DEACTIVATE,
        ];
    }
    
    /**
     * 获取所有组件事件类型
     * 
     * @return array<string>
     */
    public static function getWidgetEvents(): array
    {
        return [
            self::WIDGET_CREATE,
            self::WIDGET_DESTROY,
            self::WIDGET_SHOW,
            self::WIDGET_HIDE,
            self::WIDGET_ENABLE,
            self::WIDGET_DISABLE,
            self::WIDGET_FOCUS,
            self::WIDGET_BLUR,
            self::WIDGET_SIZE,
            self::WIDGET_MOVE,
        ];
    }
    
    /**
     * 获取所有绘制事件类型
     * 
     * @return array<string>
     */
    public static function getPaintEvents(): array
    {
        return [
            self::PAINT,
            self::PAINT_BACKGROUND,
            self::PAINT_FOREGROUND,
            self::PAINT_BORDER,
        ];
    }
    
    /**
     * 获取所有定时器事件类型
     * 
     * @return array<string>
     */
    public static function getTimerEvents(): array
    {
        return [
            self::TIMER,
            self::TIMER_START,
            self::TIMER_STOP,
        ];
    }
    
    /**
     * 获取所有菜单事件类型
     * 
     * @return array<string>
     */
    public static function getMenuEvents(): array
    {
        return [
            self::MENU_SELECT,
            self::MENU_COMMAND,
            self::MENU_OPEN,
            self::MENU_CLOSE,
        ];
    }
    
    /**
     * 获取所有滚动条事件类型
     * 
     * @return array<string>
     */
    public static function getScrollEvents(): array
    {
        return [
            self::SCROLL,
            self::SCROLL_H,
            self::SCROLL_V,
        ];
    }
    
    /**
     * 获取所有选择事件类型
     * 
     * @return array<string>
     */
    public static function getSelectEvents(): array
    {
        return [
            self::SELECT,
            self::SELECT_CHANGE,
            self::SELECT_CLEAR,
        ];
    }
    
    /**
     * 获取所有编辑事件类型
     * 
     * @return array<string>
     */
    public static function getEditEvents(): array
    {
        return [
            self::EDIT_CHANGE,
            self::EDIT_UPDATE,
            self::EDIT_VALIDATE,
        ];
    }
    
    /**
     * 获取所有拖拽事件类型
     * 
     * @return array<string>
     */
    public static function getDragEvents(): array
    {
        return [
            self::DRAG_START,
            self::DRAG_MOVE,
            self::DRAG_END,
            self::DROP,
            self::DRAG_ENTER,
            self::DRAG_LEAVE,
            self::DRAG_OVER,
        ];
    }
    
    /**
     * 获取所有应用程序事件类型
     * 
     * @return array<string>
     */
    public static function getAppEvents(): array
    {
        return [
            self::APP_START,
            self::APP_STOP,
            self::APP_SUSPEND,
            self::APP_RESUME,
        ];
    }
    
    /**
     * 获取所有系统事件类型
     * 
     * @return array<string>
     */
    public static function getSystemEvents(): array
    {
        return [
            self::SYSTEM_THEME_CHANGE,
            self::SYSTEM_FONT_CHANGE,
            self::SYSTEM_SETTING_CHANGE,
        ];
    }
    
    /**
     * 获取所有网络事件类型
     * 
     * @return array<string>
     */
    public static function getNetworkEvents(): array
    {
        return [
            self::NETWORK_CONNECT,
            self::NETWORK_DISCONNECT,
            self::NETWORK_DATA,
            self::NETWORK_ERROR,
        ];
    }
    
    /**
     * 获取所有事件类型
     * 
     * @return array<string>
     */
    public static function getAllEvents(): array
    {
        return array_merge(
            self::getMouseEvents(),
            self::getKeyboardEvents(),
            self::getWindowEvents(),
            self::getWidgetEvents(),
            self::getPaintEvents(),
            self::getTimerEvents(),
            self::getMenuEvents(),
            self::getScrollEvents(),
            self::getSelectEvents(),
            self::getEditEvents(),
            self::getDragEvents(),
            self::getAppEvents(),
            self::getSystemEvents(),
            self::getNetworkEvents()
        );
    }
    
    /**
     * 检查是否为有效的事件类型
     * 
     * @param string $eventType 事件类型
     * @return bool
     */
    public static function isValidEventType(string $eventType): bool
    {
        return in_array($eventType, self::getAllEvents()) || 
               str_starts_with($eventType, self::CUSTOM_PREFIX);
    }
    
    /**
     * 创建自定义事件类型
     * 
     * @param string $name 自定义事件名称
     * @return string
     */
    public static function createCustomEventType(string $name): string
    {
        return self::CUSTOM_PREFIX . $name;
    }
    
    /**
     * 检查是否为自定义事件类型
     * 
     * @param string $eventType 事件类型
     * @return bool
     */
    public static function isCustomEventType(string $eventType): bool
    {
        return str_starts_with($eventType, self::CUSTOM_PREFIX);
    }
    
    /**
     * 获取自定义事件名称
     * 
     * @param string $eventType 自定义事件类型
     * @return string
     */
    public static function getCustomEventName(string $eventType): string
    {
        if (self::isCustomEventType($eventType)) {
            return substr($eventType, strlen(self::CUSTOM_PREFIX));
        }
        
        return $eventType;
    }
}
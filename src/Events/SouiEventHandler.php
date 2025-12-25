<?php

declare(strict_types=1);

namespace SOUI4PHP\Events;

use SOUI4PHP\Core\SouiWidget;
use SOUI4PHP\Events\SouiEvent;

/**
 * SOUI 事件处理器
 * 
 * 提供常用的事件处理逻辑
 */
class SouiEventHandler
{
    /**
     * 按钮点击事件处理器
     */
    public static function handleButtonClick(SouiEvent $event): void
    {
        $sender = $event->getSender();
        $data = $event->getData();
        
        if ($sender && method_exists($sender, 'getName')) {
            echo "🖱️ 按钮被点击: {$sender->getName()}\n";
        } else {
            echo "🖱️ 按钮被点击\n";
        }
        
        if (isset($data['widget_name'])) {
            echo "📋 控件名称: {$data['widget_name']}\n";
        }
        
        if (isset($data['action'])) {
            echo "📋 动作: {$data['action']}\n";
            
            // 根据动作执行相应操作
            switch ($data['action']) {
                case 'ok_clicked':
                    echo "✅ 用户确认操作\n";
                    break;
                case 'cancel_clicked':
                    echo "❌ 用户取消操作\n";
                    break;
case 'exit':
                    echo "🚪 退出应用程序 (演示模式，不实际退出)\n";
                    break;
                default:
                    echo "🔄 执行自定义动作: {$data['action']}\n";
                    break;
            }
        }
    }
    
    /**
     * 文本框内容变化事件处理器
     */
    public static function handleTextChanged(SouiEvent $event): void
    {
        $sender = $event->getSender();
        $data = $event->getData();
        
        if ($sender && method_exists($sender, 'getName')) {
            echo "📝 文本内容变化: {$sender->getName()}\n";
        } else {
            echo "📝 文本内容变化\n";
        }
        
        if (isset($data['widget_name'])) {
            echo "📋 控件名称: {$data['widget_name']}\n";
        }
        
        if (isset($data['text'])) {
            echo "📄 新内容: {$data['text']}\n";
        }
    }
    
    /**
     * 复选框状态变化事件处理器
     */
    public static function handleCheckBoxChanged(SouiEvent $event): void
    {
        $sender = $event->getSender();
        $data = $event->getData();
        
        if ($sender && method_exists($sender, 'getName')) {
            echo "☑️ 复选框状态变化: {$sender->getName()}\n";
        } else {
            echo "☑️ 复选框状态变化\n";
        }
        
        if (isset($data['widget_name'])) {
            echo "📋 控件名称: {$data['widget_name']}\n";
        }
        
        if (isset($data['checked'])) {
            $status = $data['checked'] ? '选中' : '未选中';
            echo "🔘 状态: {$status}\n";
        }
    }
    
    /**
     * 组合框选择变化事件处理器
     */
    public static function handleComboBoxChanged(SouiEvent $event): void
    {
        $sender = $event->getSender();
        $data = $event->getData();
        
        if ($sender && method_exists($sender, 'getName')) {
            echo "📋 组合框选择变化: {$sender->getName()}\n";
        } else {
            echo "📋 组合框选择变化\n";
        }
        
        if (isset($data['widget_name'])) {
            echo "📋 控件名称: {$data['widget_name']}\n";
        }
        
        if (isset($data['selected_index']) && isset($data['selected_text'])) {
            echo "📍 索引: {$data['selected_index']}, 文本: {$data['selected_text']}\n";
        }
    }
    
    /**
     * 进度条值变化事件处理器
     */
    public static function handleProgressChanged(SouiEvent $event): void
    {
        $sender = $event->getSender();
        $data = $event->getData();
        
        if ($sender && method_exists($sender, 'getName')) {
            echo "📊 进度条变化: {$sender->getName()}\n";
        } else {
            echo "📊 进度条变化\n";
        }
        
        if (isset($data['widget_name'])) {
            echo "📋 控件名称: {$data['widget_name']}\n";
        }
        
        if (isset($data['value']) && isset($data['percentage'])) {
            echo "📈 值: {$data['value']}, 百分比: {$data['percentage']}%\n";
        }
    }
    
    /**
     * 键盘按键事件处理器
     */
    public static function handleKeyPress(SouiEvent $event): void
    {
        $data = $event->getData();
        
        echo "⌨️ 键盘按键: ";
        
        if (isset($data['key_code'])) {
            echo "代码: {$data['key_code']}";
        }
        
        if (isset($data['key_char'])) {
            echo " 字符: '{$data['key_char']}'";
        }
        
        echo "\n";
        
        // 特殊按键处理
        if (isset($data['key_code'])) {
            switch ($data['key_code']) {
                case 13: // Enter
                    echo "🔄 回车键被按下\n";
                    break;
                case 27: // Escape
                    echo "🚫 ESC 键被按下\n";
                    break;
                case 9: // Tab
                    echo "↔️ Tab 键被按下\n";
                    break;
            }
        }
    }
    
    /**
     * 鼠标事件处理器
     */
    public static function handleMouseEvent(SouiEvent $event): void
    {
        $data = $event->getData();
        
        echo "🖱️ 鼠标事件: ";
        
        if (isset($data['event_type'])) {
            switch ($data['event_type']) {
                case 'click':
                    echo "点击";
                    break;
                case 'double_click':
                    echo "双击";
                    break;
                case 'mouse_down':
                    echo "按下";
                    break;
                case 'mouse_up':
                    echo "释放";
                    break;
                case 'mouse_move':
                    echo "移动";
                    break;
                default:
                    echo $data['event_type'];
                    break;
            }
        }
        
        if (isset($data['x']) && isset($data['y'])) {
            echo " 位置: ({$data['x']}, {$data['y']})";
        }
        
        if (isset($data['button'])) {
            echo " 按键: {$data['button']}";
        }
        
        echo "\n";
    }
    
    /**
     * 窗口事件处理器
     */
    public static function handleWindowEvent(SouiEvent $event): void
    {
        $data = $event->getData();
        
        echo "🪟 窗口事件: ";
        
        if (isset($data['event_type'])) {
            switch ($data['event_type']) {
                case 'close':
                    echo "关闭";
                    break;
                case 'resize':
                    echo "大小变化";
                    if (isset($data['width']) && isset($data['height'])) {
                        echo " 到 {$data['width']}x{$data['height']}";
                    }
                    break;
                case 'move':
                    echo "移动";
                    if (isset($data['x']) && isset($data['y'])) {
                        echo " 到 ({$data['x']}, {$data['y']})";
                    }
                    break;
                case 'focus':
                    echo "获得焦点";
                    break;
                case 'blur':
                    echo "失去焦点";
                    break;
                case 'minimize':
                    echo "最小化";
                    break;
                case 'maximize':
                    echo "最大化";
                    break;
                case 'restore':
                    echo "恢复";
                    break;
                default:
                    echo $data['event_type'];
                    break;
            }
        }
        
        echo "\n";
    }
}

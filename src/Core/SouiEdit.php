<?php

declare(strict_types=1);

namespace SOUI4PHP\Core;

/**
 * 文本框组件类
 */
class SouiEdit extends SouiWidget
{
    protected bool $multiline = false;
    protected bool $readonly = false;
    protected bool $password = false;
    protected int $maxLength = 0;
    
    public function __construct(SouiWindow $window, string $name, string $text = '', int $x = 0, int $y = 0, int $width = 200, int $height = 30, bool $multiline = false)
    {
        parent::__construct($window, (string)\SOUI4PHP\Core\SouiWidgetType::EDIT, $name, $x, $y, $width, $height);
        $this->multiline = $multiline;
        
        // 设置文本框特定属性
        $this->setProperty("multiline", $multiline ? "true" : "false");
        $this->setProperty("readonly", "false");
        $this->setProperty("password", "false");
        $this->setProperty("maxlength", "0");
        
        if ($text) {
            $this->setText($text);
        }
    }
    
    /**
     * 设置多行模式
     */
    public function setMultiline(bool $multiline): bool
    {
        $this->multiline = $multiline;
        return $this->setProperty("multiline", $multiline ? "true" : "false");
    }
    
    /**
     * 是否为多行模式
     */
    public function isMultiline(): bool
    {
        return $this->multiline;
    }
    
    /**
     * 设置只读模式
     */
    public function setReadonly(bool $readonly): bool
    {
        $this->readonly = $readonly;
        return $this->setProperty("readonly", $readonly ? "true" : "false");
    }
    
    /**
     * 是否为只读模式
     */
    public function isReadonly(): bool
    {
        return $this->readonly;
    }
    
    /**
     * 设置密码模式
     */
    public function setPassword(bool $password): bool
    {
        $this->password = $password;
        return $this->setProperty("password", $password ? "true" : "false");
    }
    
    /**
     * 是否为密码模式
     */
    public function isPassword(): bool
    {
        return $this->password;
    }
    
    /**
     * 设置最大长度
     */
    public function setMaxLength(int $maxLength): bool
    {
        $this->maxLength = $maxLength;
        return $this->setProperty("maxlength", (string)$maxLength);
    }
    
    /**
     * 获取最大长度
     */
    public function getMaxLength(): int
    {
        return $this->maxLength;
    }
    
    /**
     * 追加文本
     */
    public function appendText(string $text): bool
    {
        try {
            $result = $this->ffi->getFFI()->soui_edit_append_text($this->handle, $text);
            return $result === 0;
        } catch (\Throwable $e) {
            return false;
        }
    }
    
    /**
     * 选择所有文本
     */
    public function selectAll(): bool
    {
        try {
            $result = $this->ffi->getFFI()->soui_edit_select_all($this->handle);
            return $result === 0;
        } catch (\Throwable $e) {
            return false;
        }
    }
    
    /**
     * 获取选中的文本
     */
    public function getSelectedText(): string
    {
        try {
            $buffer = str_repeat("\0", 1024);
            $result = $this->ffi->getFFI()->soui_edit_get_selected_text($this->handle, $buffer, 1024);
            if ($result === 0) {
                return trim($buffer, "\0");
            }
            return "";
        } catch (\Throwable $e) {
            return "";
        }
    }
}
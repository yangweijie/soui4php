<?php

declare(strict_types=1);

namespace SOUI4PHP\Core;

/**
 * 组合框组件类
 */
class SouiComboBox extends SouiWidget
{
    protected array $items = [];
    protected int $selectedIndex = -1;
    protected bool $editable = false;
    
    public function __construct(SouiWindow $window, string $name, int $x = 0, int $y = 0, int $width = 200, int $height = 25, bool $editable = false)
    {
        parent::__construct($window, (string)\SOUI4PHP\Core\SouiWidgetType::COMBOBOX, $name, $x, $y, $width, $height);
        $this->editable = $editable;
        
        // 设置组合框特定属性
        $this->setProperty("editable", $editable ? "true" : "false");
    }
    
    /**
     * 添加项目
     */
    public function addItem(string $text, mixed $data = null): bool
    {
        try {
            $result = $this->ffi->getFFI()->soui_combobox_add_item($this->handle, $text, $data);
            if ($result === 0) {
                $this->items[] = ['text' => $text, 'data' => $data];
                return true;
            }
            return false;
        } catch (\Throwable $e) {
            return false;
        }
    }
    
    /**
     * 移除项目
     */
    public function removeItem(int $index): bool
    {
        try {
            $result = $this->ffi->getFFI()->soui_combobox_remove_item($this->handle, $index);
            if ($result === 0 && isset($this->items[$index])) {
                array_splice($this->items, $index, 1);
                if ($this->selectedIndex >= count($this->items)) {
                    $this->selectedIndex = count($this->items) - 1;
                }
                return true;
            }
            return false;
        } catch (\Throwable $e) {
            return false;
        }
    }
    
    /**
     * 清空所有项目
     */
    public function clearItems(): bool
    {
        try {
            $result = $this->ffi->getFFI()->soui_combobox_clear_items($this->handle);
            if ($result === 0) {
                $this->items = [];
                $this->selectedIndex = -1;
                return true;
            }
            return false;
        } catch (\Throwable $e) {
            return false;
        }
    }
    
    /**
     * 获取项目数量
     */
    public function getItemCount(): int
    {
        try {
            $count = $this->ffi->getFFI()->soui_combobox_get_item_count($this->handle);
            return $count;
        } catch (\Throwable $e) {
            return 0;
        }
    }
    
    /**
     * 获取所有项目
     */
    public function getItems(): array
    {
        return $this->items;
    }
    
    /**
     * 设置选中索引
     */
    public function setSelectedIndex(int $index): bool
    {
        try {
            $result = $this->ffi->getFFI()->soui_combobox_set_selected_index($this->handle, $index);
            if ($result === 0) {
                $this->selectedIndex = $index;
                return true;
            }
            return false;
        } catch (\Throwable $e) {
            return false;
        }
    }
    
    /**
     * 获取选中索引
     */
    public function getSelectedIndex(): int
    {
        try {
            $index = $this->ffi->getFFI()->soui_combobox_get_selected_index($this->handle);
            return $index;
        } catch (\Throwable $e) {
            return -1;
        }
    }
    
    /**
     * 获取选中的项目
     */
    public function getSelectedItem(): mixed
    {
        $index = $this->getSelectedIndex();
        if ($index >= 0 && isset($this->items[$index])) {
            return $this->items[$index];
        }
        return null;
    }
    
    /**
     * 设置是否可编辑
     */
    public function setEditable(bool $editable): bool
    {
        $this->editable = $editable;
        return $this->setProperty("editable", $editable ? "true" : "false");
    }
    
    /**
     * 是否可编辑
     */
    public function isEditable(): bool
    {
        return $this->editable;
    }
}
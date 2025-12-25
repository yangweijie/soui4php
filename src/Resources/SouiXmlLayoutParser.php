<?php

declare(strict_types=1);

namespace SOUI4PHP\Resources;

use SOUI4PHP\FFI\SouiFFI;
use SOUI4PHP\Exceptions\SouiException;
use SimpleXMLElement;

/**
 * SOUI XML 布局解析器
 * 
 * 负责解析和验证 XML 布局文件，构建组件树
 */
class SouiXmlLayoutParser
{
    private SouiFFI $ffi;
    
    /**
     * 支持的 XML 元素
     */
    public const SUPPORTED_ELEMENTS = [
        'window', 'dialog', 'panel', 'button', 'edit', 'label', 
        'image', 'listbox', 'combobox', 'checkbox', 'radiobutton',
        'tab', 'menu', 'toolbar', 'statusbar', 'progressbar',
        'scrollbar', 'slider', 'richedit', 'webview', 'treeview'
    ];
    
    /**
     * 必需的属性
     */
    public const REQUIRED_ATTRIBUTES = [
        'window' => ['name'],
        'dialog' => ['name'],
        'button' => ['name'],
        'edit' => ['name'],
        'label' => ['name'],
        'image' => ['name']
    ];
    
    /**
     * 支持的属性
     */
    public const SUPPORTED_ATTRIBUTES = [
        'name', 'text', 'x', 'y', 'width', 'height', 'visible', 'enabled',
        'font', 'color', 'bgcolor', 'border', 'margin', 'padding', 'align',
        'valign', 'class', 'id', 'style', 'tooltip', 'cursor', 'title', 'src'
    ];
    
    public function __construct()
    {
        $this->ffi = SouiFFI::getInstance();
    }
    
    /**
     * 解析 XML 布局文件
     * 
     * @param string $filePath XML 文件路径
     * @return array<string, mixed> 解析结果
     */
    public function parseFile(string $filePath): array
    {
        if (!file_exists($filePath)) {
            throw new \SOUI4PHP\Exceptions\SouiRuntimeException("XML 布局文件不存在: {$filePath}");
        }
        
        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new \SOUI4PHP\Exceptions\SouiRuntimeException("无法读取 XML 文件: {$filePath}");
        }
        
        return $this->parseString($content, $filePath);
    }
    
    /**
     * 解析 XML 字符串
     * 
     * @param string $xmlString XML 字符串
     * @param string $source 源标识 (用于错误报告)
     * @return array<string, mixed> 解析结果
     */
    public function parseString(string $xmlString, string $source = 'string'): array
    {
        try {
            // 在 PHP 8.0+ 中，外部实体加载默认是禁用的，使用 LIBXML_NONET 标志确保安全性
            $xml = simplexml_load_string($xmlString, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOENT);
            
            if ($xml === false) {
                throw new \SOUI4PHP\Exceptions\SouiRuntimeException("无效的 XML 格式: {$source}");
            }
            
            // 验证根元素
            $rootElement = $xml->getName();
            if (!in_array($rootElement, ['window', 'dialog'])) {
                throw new \SOUI4PHP\Exceptions\SouiRuntimeException("根元素必须是 'window' 或 'dialog'，当前是: {$rootElement}");
            }
            
            // 构建组件树
            $componentTree = $this->buildComponentTree($xml);
            
            // 验证组件树
            $this->validateComponentTree($componentTree);
            
            // 解析资源引用
            $resourceReferences = $this->extractResourceReferences($xml);
            
            return [
                'root_element' => $rootElement,
                'component_tree' => $componentTree,
                'resource_references' => $resourceReferences,
                'statistics' => $this->getTreeStatistics($componentTree),
                'source' => $source
            ];
            
        } catch (\Exception $e) {
            if ($e instanceof SouiException) {
                throw $e;
            }
            throw new \SOUI4PHP\Exceptions\SouiRuntimeException("解析 XML 异常: " . $e->getMessage(), 0, $e);
        }
    }
    
    /**
     * 构建组件树
     * 
     * @param SimpleXMLElement $element XML 元素
     * @return array<string, mixed> 组件节点
     */
    private function buildComponentTree(SimpleXMLElement $element): array
    {
        $nodeName = $element->getName();
        
        if (!in_array($nodeName, self::SUPPORTED_ELEMENTS)) {
            throw new \SOUI4PHP\Exceptions\SouiRuntimeException("不支持的元素: {$nodeName}");
        }
        
        $node = [
            'type' => $nodeName,
            'attributes' => $this->parseAttributes($element),
            'children' => [],
            'text_content' => trim((string) $element)
        ];
        
        // 处理子元素
        foreach ($element->children() as $child) {
            $node['children'][] = $this->buildComponentTree($child);
        }
        
        return $node;
    }
    
    /**
     * 解析元素属性
     * 
     * @param SimpleXMLElement $element XML 元素
     * @return array<string, string> 属性映射
     */
    private function parseAttributes(SimpleXMLElement $element): array
    {
        $attributes = [];
        
        foreach ($element->attributes() as $name => $value) {
            if (!in_array($name, self::SUPPORTED_ATTRIBUTES)) {
                throw new \SOUI4PHP\Exceptions\SouiRuntimeException("不支持的属性: {$name}");
            }
            
            $attributes[$name] = (string) $value;
        }
        
        // 检查必需属性
        $elementType = $element->getName();
        if (isset(self::REQUIRED_ATTRIBUTES[$elementType])) {
            foreach (self::REQUIRED_ATTRIBUTES[$elementType] as $requiredAttr) {
                if (!isset($attributes[$requiredAttr])) {
                    throw new \SOUI4PHP\Exceptions\SouiRuntimeException("元素 {$elementType} 缺少必需属性: {$requiredAttr}");
                }
            }
        }
        
        return $attributes;
    }
    
    /**
     * 验证组件树
     * 
     * @param array<string, mixed> $tree 组件树
     */
    private function validateComponentTree(array $tree): void
    {
        $this->validateNode($tree);
        
        foreach ($tree['children'] as $child) {
            $this->validateComponentTree($child);
        }
    }
    
    /**
     * 验证单个节点
     * 
     * @param array<string, mixed> $node 节点数据
     */
    private function validateNode(array $node): void
    {
        $type = $node['type'];
        $attributes = $node['attributes'];
        
        // 验证数值属性
        $numericAttributes = ['x', 'y', 'width', 'height'];
        foreach ($numericAttributes as $attr) {
            if (isset($attributes[$attr]) && !is_numeric($attributes[$attr])) {
                throw new \SOUI4PHP\Exceptions\SouiRuntimeException("属性 {$attr} 必须是数字: {$attributes[$attr]}");
            }
        }
        
        // 验证布尔属性
        $booleanAttributes = ['visible', 'enabled'];
        foreach ($booleanAttributes as $attr) {
            if (isset($attributes[$attr])) {
                $value = strtolower($attributes[$attr]);
                if (!in_array($value, ['true', 'false', '1', '0', 'yes', 'no'])) {
                    throw new \SOUI4PHP\Exceptions\SouiRuntimeException("属性 {$attr} 必须是布尔值: {$attributes[$attr]}");
                }
            }
        }
        
        // 验证尺寸属性
        if (isset($attributes['width']) && isset($attributes['height'])) {
            $width = (int) $attributes['width'];
            $height = (int) $attributes['height'];
            
            if ($width <= 0 || $height <= 0) {
                throw new \SOUI4PHP\Exceptions\SouiRuntimeException("宽度和高度必须大于 0: {$width}x{$height}");
            }
        }
    }
    
    /**
     * 提取资源引用
     * 
     * @param SimpleXMLElement $element XML 元素
     * @return array<string, array<string>> 资源引用
     */
    private function extractResourceReferences(SimpleXMLElement $element): array
    {
        $references = [
            'images' => [],
            'fonts' => [],
            'styles' => [],
            'strings' => []
        ];
        
        $this->extractReferencesFromElement($element, $references);
        
        return $references;
    }
    
    /**
     * 从元素中提取资源引用
     * 
     * @param SimpleXMLElement $element XML 元素
     * @param array<string, array<string>> $references 引用数组
     */
    private function extractReferencesFromElement(SimpleXMLElement $element, array &$references): void
    {
        $attributes = $element->attributes();
        
        foreach ($attributes as $name => $value) {
            $value = (string) $value;
            
            // 检查图片引用
            if ($name === 'src' || $name === 'background') {
                if ($this->isImagePath($value)) {
                    $references['images'][] = $value;
                }
            }
            
            // 检查字体引用
            if ($name === 'font') {
                $references['fonts'][] = $value;
            }
            
            // 检查样式引用
            if ($name === 'class' || $name === 'style') {
                $references['styles'][] = $value;
            }
            
            // 检查字符串引用
            if ($name === 'text' && str_starts_with($value, '@')) {
                $references['strings'][] = substr($value, 1);
            }
        }
        
        // 递归处理子元素
        foreach ($element->children() as $child) {
            $this->extractReferencesFromElement($child, $references);
        }
    }
    
    /**
     * 判断是否为图片路径
     * 
     * @param string $path 路径
     * @return bool
     */
    private function isImagePath(string $path): bool
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        return in_array($extension, SouiResourceManager::SUPPORTED_IMAGE_FORMATS);
    }
    
    /**
     * 获取组件树统计信息
     * 
     * @param array<string, mixed> $tree 组件树
     * @return array<string, mixed> 统计信息
     */
    private function getTreeStatistics(array $tree): array
    {
        $stats = [
            'total_elements' => 1,
            'element_types' => [$tree['type'] => 1],
            'max_depth' => 1,
            'total_attributes' => count($tree['attributes'])
        ];
        
        foreach ($tree['children'] as $child) {
            $childStats = $this->getTreeStatistics($child);
            
            $stats['total_elements'] += $childStats['total_elements'];
            $stats['max_depth'] = max($stats['max_depth'], $childStats['max_depth'] + 1);
            $stats['total_attributes'] += $childStats['total_attributes'];
            
            // 合并元素类型统计
            foreach ($childStats['element_types'] as $type => $count) {
                if (!isset($stats['element_types'][$type])) {
                    $stats['element_types'][$type] = 0;
                }
                $stats['element_types'][$type] += $count;
            }
        }
        
        return $stats;
    }
    
    /**
     * 验证 XML 格式
     * 
     * @param string $xmlString XML 字符串
     * @return bool 是否有效
     */
    public function validateXml(string $xmlString): bool
    {
        try {
            $result = simplexml_load_string($xmlString, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOENT);
            
            return $result !== false;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * 格式化 XML
     * 
     * @param string $xmlString XML 字符串
     * @return string 格式化后的 XML
     */
    public function formatXml(string $xmlString): string
    {
        try {
            $dom = new \DOMDocument();
            $dom->preserveWhiteSpace = false;
            $dom->formatOutput = true;
            
            $dom->loadXML($xmlString, LIBXML_NONET | LIBXML_NOENT);
            
            return $dom->saveXML();
        } catch (\Exception $e) {
            throw new \SOUI4PHP\Exceptions\SouiRuntimeException("格式化 XML 失败: " . $e->getMessage(), 0, $e);
        }
    }
    
    /**
     * 压缩 XML (移除空白)
     * 
     * @param string $xmlString XML 字符串
     * @return string 压缩后的 XML
     */
    public function minifyXml(string $xmlString): string
    {
        try {
            $dom = new \DOMDocument();
            $dom->preserveWhiteSpace = false;
            
            $dom->loadXML($xmlString, LIBXML_NONET | LIBXML_NOENT);
            
            return $dom->saveXML();
        } catch (\Exception $e) {
            throw new \SOUI4PHP\Exceptions\SouiRuntimeException("压缩 XML 失败: " . $e->getMessage(), 0, $e);
        }
    }
    
    /**
     * 获取支持的元素列表
     * 
     * @return array<string>
     */
    public function getSupportedElements(): array
    {
        return self::SUPPORTED_ELEMENTS;
    }
    
    /**
     * 获取支持的属性列表
     * 
     * @return array<string>
     */
    public function getSupportedAttributes(): array
    {
        return self::SUPPORTED_ATTRIBUTES;
    }
    
    /**
     * 检查元素是否支持
     * 
     * @param string $elementName 元素名称
     * @return bool
     */
    public function isElementSupported(string $elementName): bool
    {
        return in_array($elementName, self::SUPPORTED_ELEMENTS);
    }
    
    /**
     * 检查属性是否支持
     * 
     * @param string $attributeName 属性名称
     * @return bool
     */
    public function isAttributeSupported(string $attributeName): bool
    {
        return in_array($attributeName, self::SUPPORTED_ATTRIBUTES);
    }
}
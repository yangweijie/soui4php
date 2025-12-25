<?php

declare(strict_types=1);

namespace SOUI4PHP\Tests\Resources;

use PHPUnit\Framework\TestCase;
use SOUI4PHP\Resources\SouiXmlLayoutParser;
use SOUI4PHP\Exceptions\SouiException;

/**
 * XML 布局解析器测试
 */
class SouiXmlLayoutParserTest extends TestCase
{
    private SouiXmlLayoutParser $parser;
    private string $tempDir;
    
    protected function setUp(): void
    {
        $this->parser = new SouiXmlLayoutParser();
        
        // 创建临时目录
        $this->tempDir = sys_get_temp_dir() . '/soui_xml_test_' . uniqid();
        mkdir($this->tempDir, 0755, true);
    }
    
    protected function tearDown(): void
    {
        // 清理临时目录
        $this->removeDirectory($this->tempDir);
    }
    
    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }
        rmdir($dir);
    }
    
    public function testParseSimpleWindow(): void
    {
        $xml = '<?xml version="1.0"?><window name="main"></window>';
        
        $result = $this->parser->parseString($xml);
        
        $this->assertEquals('window', $result['root_element']);
        $this->assertArrayHasKey('component_tree', $result);
        $this->assertArrayHasKey('resource_references', $result);
        $this->assertArrayHasKey('statistics', $result);
        $this->assertEquals('string', $result['source']);
        
        $tree = $result['component_tree'];
        $this->assertEquals('window', $tree['type']);
        $this->assertEquals(['name' => 'main'], $tree['attributes']);
        $this->assertEmpty($tree['children']);
    }
    
    public function testParseDialog(): void
    {
        $xml = '<?xml version="1.0"?><dialog name="settings" title="设置"></dialog>';
        
        $result = $this->parser->parseString($xml);
        
        $this->assertEquals('dialog', $result['root_element']);
        
        $tree = $result['component_tree'];
        $this->assertEquals('dialog', $tree['type']);
        $this->assertEquals('settings', $tree['attributes']['name']);
        $this->assertEquals('设置', $tree['attributes']['title']);
    }
    
    public function testParseNestedElements(): void
    {
        $xml = '<?xml version="1.0"?>
<window name="main">
    <panel name="content">
        <button name="btn1" text="点击" width="100" height="30"/>
        <edit name="input1" x="10" y="10"/>
    </panel>
</window>';
        
        $result = $this->parser->parseString($xml);
        
        $tree = $result['component_tree'];
        $this->assertEquals('window', $tree['type']);
        $this->assertCount(1, $tree['children']);
        
        $panel = $tree['children'][0];
        $this->assertEquals('panel', $panel['type']);
        $this->assertCount(2, $panel['children']);
        
        $button = $panel['children'][0];
        $this->assertEquals('button', $button['type']);
        $this->assertEquals('btn1', $button['attributes']['name']);
        $this->assertEquals('点击', $button['attributes']['text']);
        
        $edit = $panel['children'][1];
        $this->assertEquals('edit', $edit['type']);
        $this->assertEquals('input1', $edit['attributes']['name']);
    }
    
    public function testParseFile(): void
    {
        $xmlFile = $this->tempDir . '/test.xml';
        $xmlContent = '<?xml version="1.0"?><window name="main"><button name="btn1"/></window>';
        file_put_contents($xmlFile, $xmlContent);
        
        $result = $this->parser->parseFile($xmlFile);
        
        $this->assertEquals('window', $result['root_element']);
        $this->assertEquals($xmlFile, $result['source']);
    }
    
    public function testParseNonexistentFile(): void
    {
        $this->expectException(SouiException::class);
        $this->expectExceptionMessage('XML 布局文件不存在');
        
        $this->parser->parseFile('/nonexistent/file.xml');
    }
    
    public function testParseInvalidXml(): void
    {
        $this->expectException(SouiException::class);
        $this->expectExceptionMessage('无效的 XML 格式');
        
        $this->parser->parseString('<invalid><xml>');
    }
    
    public function testParseUnsupportedRootElement(): void
    {
        $this->expectException(SouiException::class);
        $this->expectExceptionMessage("根元素必须是 'window' 或 'dialog'");
        
        $this->parser->parseString('<?xml version="1.0"?><unsupported></unsupported>');
    }
    
    public function testParseUnsupportedElement(): void
    {
        $this->expectException(SouiException::class);
        $this->expectExceptionMessage('不支持的元素');
        
        $xml = '<?xml version="1.0"?><window name="main"><unsupported/></window>';
        $this->parser->parseString($xml);
    }
    
    public function testParseUnsupportedAttribute(): void
    {
        $this->expectException(SouiException::class);
        $this->expectExceptionMessage('不支持的属性');
        
        $xml = '<?xml version="1.0"?><window name="main" unsupported="value"/>';
        $this->parser->parseString($xml);
    }
    
    public function testParseMissingRequiredAttribute(): void
    {
        $this->expectException(SouiException::class);
        $this->expectExceptionMessage('缺少必需属性');
        
        $xml = '<?xml version="1.0"?><window><button text="点击"/></window>';
        $this->parser->parseString($xml);
    }
    
    public function testParseInvalidNumericAttribute(): void
    {
        $this->expectException(SouiException::class);
        $this->expectExceptionMessage('必须是数字');
        
        $xml = '<?xml version="1.0"?><window name="main"><button name="btn1" width="invalid"/></window>';
        $this->parser->parseString($xml);
    }
    
    public function testParseInvalidBooleanAttribute(): void
    {
        $this->expectException(SouiException::class);
        $this->expectExceptionMessage('必须是布尔值');
        
        $xml = '<?xml version="1.0"?><window name="main"><button name="btn1" visible="invalid"/></window>';
        $this->parser->parseString($xml);
    }
    
    public function testParseInvalidDimensions(): void
    {
        $this->expectException(SouiException::class);
        $this->expectExceptionMessage('宽度和高度必须大于 0');
        
        $xml = '<?xml version="1.0"?><window name="main" width="-100" height="0"/>';
        $this->parser->parseString($xml);
    }
    
    public function testExtractResourceReferences(): void
    {
        $xml = '<?xml version="1.0"?>
<window name="main" background="bg.jpg">
    <button name="btn1" text="点击" font="arial.ttf"/>
    <image name="img1" src="icon.png"/>
    <label name="lbl1" text="@welcome_message"/>
</window>';
        
        $result = $this->parser->parseString($xml);
        $references = $result['resource_references'];
        
        $this->assertArrayHasKey('images', $references);
        $this->assertArrayHasKey('fonts', $references);
        $this->assertArrayHasKey('strings', $references);
        
        $this->assertContains('bg.jpg', $references['images']);
        $this->assertContains('icon.png', $references['images']);
        $this->assertContains('arial.ttf', $references['fonts']);
        $this->assertContains('welcome_message', $references['strings']);
    }
    
    public function testGetTreeStatistics(): void
    {
        $xml = '<?xml version="1.0"?>
<window name="main">
    <panel name="content">
        <button name="btn1"/>
        <button name="btn2"/>
    </panel>
    <panel name="sidebar">
        <label name="lbl1"/>
    </panel>
</window>';
        
        $result = $this->parser->parseString($xml);
        $stats = $result['statistics'];
        
        $this->assertEquals(6, $stats['total_elements']); // window + 2 panels + 2 buttons + 1 label
        $this->assertEquals(3, $stats['max_depth']); // window -> panel -> button/label
        $this->assertEquals(5, $stats['total_attributes']); // name attributes for all elements
        
        $this->assertEquals(1, $stats['element_types']['window']);
        $this->assertEquals(2, $stats['element_types']['panel']);
        $this->assertEquals(2, $stats['element_types']['button']);
        $this->assertEquals(1, $stats['element_types']['label']);
    }
    
    public function testValidateXml(): void
    {
        $validXml = '<?xml version="1.0"?><window name="main"></window>';
        $invalidXml = '<?xml version="1.0"?><invalid><xml>';
        
        $this->assertTrue($this->parser->validateXml($validXml));
        $this->assertFalse($this->parser->validateXml($invalidXml));
    }
    
    public function testFormatXml(): void
    {
        $unformattedXml = '<?xml version="1.0"?><window name="main"><button name="btn1"/></window>';
        
        $formattedXml = $this->parser->formatXml($unformattedXml);
        
        $this->assertStringContainsString('<?xml version="1.0"?>', $formattedXml);
        $this->assertStringContainsString("\n", $formattedXml);
        $this->assertStringContainsString('  ', $formattedXml); // 缩进
    }
    
    public function testMinifyXml(): void
    {
        $formattedXml = '<?xml version="1.0"?>
<window name="main">
    <button name="btn1"/>
</window>';
        
        $minifiedXml = $this->parser->minifyXml($formattedXml);
        
        $this->assertStringContainsString('<?xml version="1.0"?>', $minifiedXml);
        $this->assertStringNotContainsString("\n", $minifiedXml);
        $this->assertStringNotContainsString('  ', $minifiedXml); // 无缩进
    }
    
    public function testGetSupportedElements(): void
    {
        $elements = $this->parser->getSupportedElements();
        
        $this->assertIsArray($elements);
        $this->assertNotEmpty($elements);
        $this->assertContains('window', $elements);
        $this->assertContains('button', $elements);
        $this->assertContains('edit', $elements);
    }
    
    public function testGetSupportedAttributes(): void
    {
        $attributes = $this->parser->getSupportedAttributes();
        
        $this->assertIsArray($attributes);
        $this->assertNotEmpty($attributes);
        $this->assertContains('name', $attributes);
        $this->assertContains('text', $attributes);
        $this->assertContains('width', $attributes);
        $this->assertContains('height', $attributes);
    }
    
    public function testIsElementSupported(): void
    {
        $this->assertTrue($this->parser->isElementSupported('window'));
        $this->assertTrue($this->parser->isElementSupported('button'));
        $this->assertFalse($this->parser->isElementSupported('unsupported'));
    }
    
    public function testIsAttributeSupported(): void
    {
        $this->assertTrue($this->parser->isAttributeSupported('name'));
        $this->assertTrue($this->parser->isAttributeSupported('text'));
        $this->assertFalse($this->parser->isAttributeSupported('unsupported'));
    }
    
    public function testParseWithTextContent(): void
    {
        $xml = '<?xml version="1.0"?>
<window name="main">
    <button name="btn1">点击我</button>
    <label name="lbl1">Hello, World!</label>
</window>';
        
        $result = $this->parser->parseString($xml);
        $tree = $result['component_tree'];
        
        $button = $tree['children'][0];
        $label = $tree['children'][1];
        
        $this->assertEquals('点击我', $button['text_content']);
        $this->assertEquals('Hello, World!', $label['text_content']);
    }
    
    public function testParseWithComplexAttributes(): void
    {
        $xml = '<?xml version="1.0"?>
<window name="main" width="800" height="600" visible="true" enabled="1">
    <button name="btn1" x="100" y="200" width="120" height="40" 
            text="提交" visible="false" enabled="0" class="primary-btn"/>
</window>';
        
        $result = $this->parser->parseString($xml);
        $tree = $result['component_tree'];
        
        $this->assertEquals('800', $tree['attributes']['width']);
        $this->assertEquals('600', $tree['attributes']['height']);
        $this->assertEquals('true', $tree['attributes']['visible']);
        $this->assertEquals('1', $tree['attributes']['enabled']);
        
        $button = $tree['children'][0];
        $this->assertEquals('100', $button['attributes']['x']);
        $this->assertEquals('200', $button['attributes']['y']);
        $this->assertEquals('false', $button['attributes']['visible']);
        $this->assertEquals('0', $button['attributes']['enabled']);
        $this->assertEquals('primary-btn', $button['attributes']['class']);
    }
}

# SOUI4PHP Composer 脚本

## 可用脚本

### 构建相关
- `composer run build` - 构建 C++ 库
- `composer run rebuild` - 重新构建并运行测试
- `composer run clean` - 清理构建文件

### 演示和验证
- `composer run demo` - 运行完整功能演示
- `composer run demo-events` - 运行事件处理演示
- `composer run demo-controls` - 运行控件测试演示
- `composer run demo-platform` - 运行平台检测演示
- `composer run verify` - 运行完整验证脚本

### 测试相关
- `composer run test` - 运行 PHPUnit 测试
- `composer run test-coverage` - 生成覆盖率报告
- `composer run test-property` - 运行属性测试

### 跨平台构建
- `php build_cross_platform.php` - 跨平台构建脚本

### 安装
- `composer run install` - 生产环境安装

## 使用示例

```bash
# 首次构建
composer run build

# 运行完整演示
composer run demo

# 运行事件处理演示
composer run demo-events

# 运行控件测试
composer run demo-controls

# 验证平台兼容性
composer run demo-platform

# 验证安装
composer run verify

# 重新构建（如果修改了 C++ 代码）
composer run rebuild
```

## 演示脚本说明

### demo_complete.php
完整的 SOUI4PHP 功能演示，包括：
- 平台检测和初始化
- 事件系统集成
- 控件功能演示
- 键盘鼠标事件处理
- 窗口事件处理
- 自定义事件系统
- 跨平台兼容性验证

### demo_events.php
专门的事件处理演示，包括：
- 各种事件处理器注册
- 按钮点击事件
- 文本变化事件
- 复选框变化事件
- 组合框选择事件
- 进度条变化事件
- 键盘和鼠标事件
- 窗口事件
- 自定义事件

### test_controls_simple.php
简单的控件测试，包括：
- 应用程序初始化
- 窗口创建和显示
- 基本控件创建（标签、按钮、文本框、复选框）
- 控件属性操作

### test_platform_simple.php
平台兼容性测试，包括：
- 平台和架构检测
- 库文件路径验证
- 平台环境信息
- 兼容性验证

## 注意事项

- 构建脚本会自动清理旧的构建文件
- 验证脚本会确认真实库是否正确加载
- 演示脚本展示完整的 GUI 应用程序功能
- 跨平台构建脚本支持 Windows、Linux、macOS
# SOUI4PHP - PHP FFI Bindings for SOUI4

PHP FFI 绑定项目，为 PHP 提供 SOUI4 GUI 框架的完整访问能力。

## 特性

- 🎨 完整的 GUI 组件支持
- 🔧 事件处理系统
- 📁 资源管理
- 🖥️ 跨平台支持 (Windows/Linux/macOS)
- 🧪 属性测试覆盖
- 📈 高性能缓存机制

## 系统要求

- PHP >= 8.1
- FFI 扩展
- CMake >= 3.15
- C++17 兼容编译器

## 快速开始

### 1. 安装依赖

```bash
composer install
```

### 2. 构建原生库

```bash
# 构建 C++ 包装器库
composer run build
```

### 3. 验证安装

```bash
# 验证真实库加载
composer run verify

# 运行基本测试
composer run test
```

### 4. 运行示例

```bash
# 运行 Hello World 示例
composer run demo

# 运行窗口演示
php examples/window_demo.php

# 运行简单示例
php examples/hello_simple.php
```

## 基本用法

### Hello World 示例

```php
<?php
require 'vendor/autoload.php';

use SOUI4PHP\Core\SouiApplication;

try {
    // 创建应用程序实例
    $app = new SouiApplication();
    
    // 初始化应用程序
    $app->initialize();
    
    // 设置配置
    $app->setConfig([
        'debug' => 'true',
        'theme' => 'default'
    ]);
    
    // 创建主窗口
    $window = $app->createWindow(800, 600, 'Hello SOUI4PHP');
    
    // 显示窗口
    $window->show();
    
    // 运行应用程序主循环
    $app->run();
    
} catch (Exception $e) {
    echo "错误: " . $e->getMessage() . "\n";
}
```

### 窗口操作示例

```php
<?php
use SOUI4PHP\Core\SouiApplication;

$app = new SouiApplication();
$app->initialize();

// 创建窗口
$window = $app->createWindow(400, 300, 'My Window');

// 设置窗口属性
$window->setTitle('新标题');
$window->setSize(500, 400);
$window->setPosition(100, 100);

// 显示/隐藏窗口
$window->show();
// $window->hide();

// 获取窗口信息
$title = $window->getTitle();
$visible = $window->isVisible();

echo "窗口标题: $title\n";
echo "窗口可见: " . ($visible ? '是' : '否') . "\n";
```

## 可用脚本

### 构建相关

- `composer run build` - 构建 C++ 包装器库
- `composer run clean` - 清理构建文件
- `composer run rebuild` - 重新构建并测试

### 测试和验证

- `composer run test` - 运行基本功能测试
- `composer run verify` - 验证真实库加载
- `composer run test-unit` - 运行详细单元测试

### 演示

- `composer run demo` - 运行 Hello World 演示
- `composer run verify` - 完整系统验证

### 安装

- `composer install` - 安装生产依赖
- `composer install --dev` - 安装开发依赖

## 项目结构

```
soui4php/
├── src/                    # 源代码
│   ├── Core/              # 核心类 (Application, Window, Widget)
│   ├── FFI/               # FFI 绑定层
│   ├── Events/            # 事件处理系统
│   ├── Resources/         # 资源管理
│   ├── Exceptions/        # 异常类
│   └── Utils/             # 工具类
├── tests/                  # 测试文件
│   ├── Unit/              # 单元测试
│   └── SimpleTest.php     # 简单测试
├── examples/               # 示例代码
│   ├── hello_world.php    # Hello World 示例
│   ├── hello_simple.php   # 简单示例
│   └── window_demo.php    # 窗口演示
├── cpp/                    # C++ 源代码
│   ├── include/            # 头文件
│   ├── src/                # 源文件
│   └── build/              # 构建输出
├── lib/                    # 编译后的库文件
└── composer.json           # Composer 配置
```

## 故障排除

### 常见问题

**Q: 显示"模拟模式"消息**
A: 这通常是因为 C++ 库未编译。运行 `composer run build` 编译库。

**Q: FFI 相关错误**
A: 确保安装了 FFI 扩展：`php -m | grep FFI`

**Q: 编译错误**
A: 检查是否安装了 CMake 和 C++17 编译器。

### 调试命令

```bash
# 检查 FFI 扩展
php -m | grep FFI

# 检查库文件
find lib/ -name "*.dylib" -o -name "*.so" -o -name "*.dll"

# 诊断运行状态
php diagnose_example.php

# 验证平台检测
php -r "echo 'Platform: ' . PHP_OS; echo 'Uname: ' . php_uname();"
```

## 架构

```
src/
├── Core/           # 核心类 (Application, Window, Widget)
├── FFI/            # FFI 绑定层
├── Events/         # 事件处理系统
├── Resources/      # 资源管理
├── Exceptions/     # 异常类
└── Utils/          # 工具类
```

## 许可证

MIT License
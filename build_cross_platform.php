#!/usr/bin/env php
<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use SOUI4PHP\Utils\SouiPlatformManager;

echo "=== SOUI4PHP 跨平台构建脚本 ===\n";

try {
    // 获取平台管理器
    $platformManager = SouiPlatformManager::getInstance();
    
    echo "🔍 检测当前平台...\n";
    $platform = $platformManager->getPlatform();
    $architecture = $platformManager->getArchitecture();
    echo "✅ 平台: {$platform}\n";
    echo "✅ 架构: {$architecture}\n";
    
    // 检查构建依赖
    echo "\n🔧 检查构建依赖...\n";
    
    switch ($platform) {
        case 'darwin':
            echo "🍎 macOS 平台检测\n";
            
            // 检查 Xcode 命令行工具
            $xcodeCheck = shell_exec('xcode-select -p 2>/dev/null');
            if ($xcodeCheck !== null && trim($xcodeCheck) !== '') {
                echo "✅ Xcode 命令行工具已安装\n";
            } else {
                echo "❌ Xcode 命令行工具未安装\n";
                echo "💡 请运行: xcode-select --install\n";
                exit(1);
            }
            
            // 检查 CMake
            $cmakeVersion = shell_exec('cmake --version 2>/dev/null | head -1');
            if ($cmakeVersion !== null && trim($cmakeVersion) !== '') {
                echo "✅ CMake 已安装: " . trim($cmakeVersion) . "\n";
            } else {
                echo "❌ CMake 未安装\n";
                echo "💡 请运行: brew install cmake\n";
                exit(1);
            }
            
            // 检查编译器
            $clangVersion = shell_exec('clang --version 2>/dev/null | head -1');
            if ($clangVersion !== null && trim($clangVersion) !== '') {
                echo "✅ Clang 已安装: " . trim($clangVersion) . "\n";
            } else {
                echo "❌ Clang 未安装\n";
                echo "💡 请安装 Xcode 或 Clang\n";
                exit(1);
            }
            
            break;
            
        case 'linux':
            echo "🐧 Linux 平台检测\n";
            
            // 检查 CMake
            $cmakeVersion = shell_exec('cmake --version 2>/dev/null | head -1');
            if ($cmakeVersion !== null && trim($cmakeVersion) !== '') {
                echo "✅ CMake 已安装: " . trim($cmakeVersion) . "\n";
            } else {
                echo "❌ CMake 未安装\n";
                echo "💡 请运行: sudo apt-get install cmake (Ubuntu/Debian) 或 sudo yum install cmake (CentOS/RHEL)\n";
                exit(1);
            }
            
            // 检查 GCC
            $gccVersion = shell_exec('gcc --version 2>/dev/null | head -1');
            if ($gccVersion !== null && trim($gccVersion) !== '') {
                echo "✅ GCC 已安装: " . trim($gccVersion) . "\n";
            } else {
                echo "❌ GCC 未安装\n";
                echo "💡 请运行: sudo apt-get install build-essential (Ubuntu/Debian) 或 sudo yum groupinstall \"Development Tools\" (CentOS/RHEL)\n";
                exit(1);
            }
            
            // 检查开发库
            echo "🔍 检查 GUI 开发库...\n";
            
            // 检查 GTK 开发库
            $gtkCheck = shell_exec('pkg-config --exists gtk+-3.0 && echo "GTK3 found"');
            if ($gtkCheck !== null && trim($gtkCheck) === 'GTK3 found') {
                echo "✅ GTK3 开发库已安装\n";
            } else {
                echo "⚠️ GTK3 开发库未安装 (可选)\n";
                echo "💡 请运行: sudo apt-get install libgtk-3-dev (Ubuntu/Debian)\n";
            }
            
            // 检查 Qt 开发库
            $qtCheck = shell_exec('pkg-config --exists Qt5Core && echo "Qt5 found"');
            if ($qtCheck !== null && trim($qtCheck) === 'Qt5 found') {
                echo "✅ Qt5 开发库已安装\n";
            } else {
                echo "⚠️ Qt5 开发库未安装 (可选)\n";
                echo "💡 请运行: sudo apt-get install qt5-default (Ubuntu/Debian)\n";
            }
            
            break;
            
        case 'windows':
            echo "🪟 Windows 平台检测\n";
            
            // 检查 Visual Studio 构建工具
            $vsCheck = shell_exec('where cl 2>nul');
            if ($vsCheck !== null && trim($vsCheck) !== '') {
                echo "✅ Visual Studio 编译器已安装\n";
            } else {
                echo "❌ Visual Studio 编译器未安装\n";
                echo "💡 请安装 Visual Studio 或 Build Tools for Visual Studio\n";
                exit(1);
            }
            
            // 检查 CMake
            $cmakeCheck = shell_exec('where cmake 2>nul');
            if ($cmakeCheck !== null && trim($cmakeCheck) !== '') {
                echo "✅ CMake 已安装\n";
            } else {
                echo "❌ CMake 未安装\n";
                echo "💡 请从 https://cmake.org/download/ 下载并安装 CMake\n";
                exit(1);
            }
            
            break;
            
        default:
            echo "❌ 不支持的平台: {$platform}\n";
            exit(1);
    }
    
    // 创建构建目录
    echo "\n📁 准备构建目录...\n";
    $buildDir = __DIR__ . '/cpp/build';
    
    if (!is_dir($buildDir)) {
        if (!mkdir($buildDir, 0755, true)) {
            throw new \RuntimeException("无法创建构建目录: {$buildDir}");
        }
        echo "✅ 构建目录已创建: {$buildDir}\n";
    } else {
        echo "✅ 构建目录已存在: {$buildDir}\n";
    }
    
    // 运行 CMake 配置
    echo "\n🔧 配置 CMake...\n";
    $cmakeCommand = "cd {$buildDir} && cmake ..";
    
    if ($platform === 'windows') {
        $cmakeCommand .= " -G \"Visual Studio 16 2019\" -A x64";
    }
    
    echo "🔄 执行命令: {$cmakeCommand}\n";
    $cmakeOutput = shell_exec($cmakeCommand . ' 2>&1');
    
    if ($cmakeOutput === null) {
        throw new \RuntimeException("CMake 配置失败");
    }
    
    echo "📋 CMake 输出:\n{$cmakeOutput}\n";
    
    // 编译项目
    echo "\n🔨 编译项目...\n";
    
    if ($platform === 'windows') {
        $buildCommand = "cd {$buildDir} && cmake --build . --config Release";
    } else {
        $buildCommand = "cd {$buildDir} && make -j$(nproc 2>/dev/null || sysctl -n hw.ncpu 2>/dev/null || echo 4)";
    }
    
    echo "🔄 执行命令: {$buildCommand}\n";
    $buildOutput = shell_exec($buildCommand . ' 2>&1');
    
    if ($buildOutput === null) {
        throw new \RuntimeException("编译失败");
    }
    
    echo "📋 编译输出:\n{$buildOutput}\n";
    
    // 检查编译结果
    echo "\n🔍 检查编译结果...\n";
    
    $libDir = __DIR__ . '/lib/' . ucfirst($platform);
    $expectedLib = null;
    
    switch ($platform) {
        case 'darwin':
            $expectedLib = $libDir . '/libsoui_wrapper.dylib';
            break;
        case 'linux':
            $expectedLib = $libDir . '/libsoui_wrapper.so';
            break;
        case 'windows':
            $expectedLib = $libDir . '/soui_wrapper.dll';
            break;
    }
    
    if (file_exists($expectedLib)) {
        echo "✅ 库文件已生成: {$expectedLib}\n";
        
        // 显示库文件信息
        $libSize = filesize($expectedLib);
        echo "📊 库文件大小: " . round($libSize / 1024, 2) . " KB\n";
        
        if ($platform === 'darwin') {
            $otoolOutput = shell_exec("otool -L {$expectedLib} 2>/dev/null | head -5");
            if ($otoolOutput !== null) {
                echo "🔗 依赖库信息:\n{$otoolOutput}\n";
            }
        } elseif ($platform === 'linux') {
            $lddOutput = shell_exec("ldd {$expectedLib} 2>/dev/null | head -5");
            if ($lddOutput !== null) {
                echo "🔗 依赖库信息:\n{$lddOutput}\n";
            }
        }
    } else {
        echo "❌ 库文件未找到: {$expectedLib}\n";
        
        // 查找实际生成的文件
        $files = glob($libDir . '/*');
        if (!empty($files)) {
            echo "📁 找到的文件:\n";
            foreach ($files as $file) {
                echo "  - " . basename($file) . "\n";
            }
        }
        
        exit(1);
    }
    
    // 验证库文件
    echo "\n🧪 验证库文件...\n";
    
    try {
        // 尝试加载库文件进行基本验证
        $ffi = \FFI::cdef("
            int soui_initialize();
            const char* soui_get_version();
            void soui_cleanup();
        ", $expectedLib);
        
        $version = $ffi->soui_get_version();
        if ($version !== null) {
            echo "✅ 库版本: " . trim($version) . "\n";
        }
        
        $ffi->soui_cleanup();
        echo "✅ 库文件验证通过\n";
        
    } catch (\Exception $e) {
        echo "⚠️ 库文件验证失败: " . $e->getMessage() . "\n";
        echo "💡 这可能是正常的，如果库依赖其他动态库\n";
    }
    
    echo "\n🎉 跨平台构建完成！\n";
    echo "📁 库文件位置: {$expectedLib}\n";
    echo "🚀 现在可以运行 PHP 应用程序了\n";
    
} catch (\Exception $e) {
    echo "❌ 构建失败: " . $e->getMessage() . "\n";
    echo "📍 文件: " . $e->getFile() . ":" . $e->getLine() . "\n";
    exit(1);
}

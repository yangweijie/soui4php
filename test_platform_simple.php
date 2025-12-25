#!/usr/bin/env php
<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use SOUI4PHP\Utils\SouiPlatformManager;
use SOUI4PHP\Core\SouiApplication;

echo "=== SOUI4PHP 平台检测测试 ===\n";

try {
    // 平台检测测试
    echo "\n🔍 平台检测\n";
    echo "============\n";
    
    $platformManager = SouiPlatformManager::getInstance();
    
    $platform = $platformManager->getPlatform();
    $architecture = $platformManager->getArchitecture();
    
    echo "✅ 平台: {$platform}\n";
    echo "✅ 架构: {$architecture}\n";
    
    // 库文件路径测试
    echo "\n📚 库文件路径\n";
    echo "==============\n";
    
    $libPaths = $platformManager->getLibraryPaths();
    foreach ($libPaths as $index => $path) {
        echo "路径 " . ($index + 1) . ": {$path}\n";
        
        if (file_exists($path)) {
            echo "  ✅ 文件存在\n";
            $size = filesize($path);
            echo "  📊 大小: " . round($size / 1024, 2) . " KB\n";
        } else {
            echo "  ❌ 文件不存在\n";
        }
    }
    
    // 应用程序测试
    echo "\n🚀 应用程序测试\n";
    echo "================\n";
    
    $app = new SouiApplication();
    
    if ($app->isMockMode()) {
        echo "⚠️ 模拟模式\n";
    } else {
        echo "✅ 实际库模式\n";
    }
    
    $app->initialize();
    echo "✅ 应用程序初始化成功\n";
    
    // 平台环境信息
    echo "\n🌍 平台环境\n";
    echo "============\n";
    
    $env = $platformManager->getPlatformEnvironment();
    foreach ($env as $key => $value) {
        echo "{$key}: {$value}\n";
    }
    
    // 兼容性验证
    echo "\n🧪 兼容性验证\n";
    echo "==============\n";
    
    $issues = $platformManager->validatePlatformCompatibility();
    
    if (empty($issues)) {
        echo "✅ 无兼容性问题\n";
    } else {
        echo "⚠️ 发现问题:\n";
        foreach ($issues as $issue) {
            echo "  - {$issue}\n";
        }
    }
    
    // 平台特定信息
    echo "\n🎯 平台特定信息\n";
    echo "================\n";
    
    switch ($platform) {
        case 'darwin':
            echo "🍎 macOS 平台\n";
            $version = shell_exec('sw_vers -productVersion 2>/dev/null');
            if ($version) {
                echo "  版本: " . trim($version) . "\n";
            }
            break;
            
        case 'linux':
            echo "🐧 Linux 平台\n";
            $distro = shell_exec('lsb_release -d 2>/dev/null | cut -f2 || echo "未知"');
            echo "  发行版: " . trim($distro) . "\n";
            break;
            
        case 'windows':
            echo "🪟 Windows 平台\n";
            $version = shell_exec('ver 2>/dev/null');
            if ($version) {
                echo "  版本: " . trim($version) . "\n";
            }
            break;
    }
    
    echo "\n✅ 平台检测测试完成！\n";
    
} catch (\Exception $e) {
    echo "❌ 错误: " . $e->getMessage() . "\n";
    exit(1);
}

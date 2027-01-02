<?php

declare(strict_types=1);

namespace support;

use mon\util\File;
use RecursiveIteratorIterator;
use RecursiveDirectoryIterator;
use gaia\interfaces\PluginInterface;

/**
 * 插件安装驱动
 * 
 * @see 修改自webman/plugin
 * @author Mon <985558837@qq.com>
 * @version 1.0.0
 */
class Plugin
{
    /**
     * 安装
     *
     * @param mixed $event
     * @return void
     */
    public static function install($event)
    {
        static::callPlugin($event, 'install');
    }

    /**
     * 更新
     *
     * @param mixed $event
     * @return void
     */
    public static function update($event)
    {
        static::callPlugin($event, 'update');
    }

    /**
     * 卸载
     *
     * @param mixed $event
     * @return void
     */
    public static function uninstall($event)
    {
        static::callPlugin($event, 'uninstall');
    }

    /**
     * 注册启用插件
     *
     * @return void
     */
    public static function register()
    {
        // TypePHP 编译模式：使用构建期生成的插件清单，避免目录扫描
        if (class_exists(\gaia\typephp\compiled\registry\CompiledPlugins::class)) {
            \gaia\typephp\compiled\registry\CompiledPlugins::register();
            return;
        }
        // 扫描 support 一级目录，兼容 phar:// 路径（glob 对 phar 流支持不完整）
        $dirs = @scandir(SUPPORT_PATH);
        if (!is_array($dirs)) {
            return;
        }
        foreach ($dirs as $plugin_name) {
            if ($plugin_name === '.' || $plugin_name === '..') {
                continue;
            }
            $bootstrap = SUPPORT_PATH . '/' . $plugin_name . '/Bootstrap.php';
            if (!is_file($bootstrap)) {
                continue;
            }
            $className = '\\support\\' . $plugin_name . '\\Bootstrap';
            if (!class_exists($className) || !is_subclass_of($className, PluginInterface::class)) {
                // 跳过非插件目录
                continue;
            }
            // 启动插件
            $className::start();
        }
    }

    /**
     * 获取请求根路径
     *
     * @return string
     */
    public static function getRootPath(): string
    {
        return defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__);
    }

    /**
     * 复制文件夹
     *
     * @param string $source 源文件夹
     * @param string $dest   目标文件夹
     * @param boolean $overwrite   文件是否覆盖，默认不覆盖
     * @return void
     */
    public static function copydir(string $source, string $dest, bool $overwrite = false)
    {
        if (!is_dir($source)) {
            throw new \RuntimeException("Source directory {$source} does not exist.");
        }
        $dest = static::getRootPath() . DIRECTORY_SEPARATOR . $dest;
        if (!File::createDir($dest)) {
            throw new \RuntimeException("Create directory {$dest} failed.");
        }
        echo "Create Dir $dest\r\n";
        $dir_iterator = new RecursiveDirectoryIterator($source, RecursiveDirectoryIterator::SKIP_DOTS);
        $iterator = new RecursiveIteratorIterator($dir_iterator, RecursiveIteratorIterator::SELF_FIRST);
        /** @var RecursiveDirectoryIterator $iterator */
        foreach ($iterator as $item) {
            if ($item->isDir()) {
                $sontDir = $dest . '/' . $iterator->getSubPathName();
                if (!File::createDir($sontDir)) {
                    throw new \RuntimeException("Create directory {$sontDir} failed.");
                }
                echo "Create Dir $sontDir\r\n";
            } else {
                $sourceFile = $item->getPathname();
                $file = $dest . '/' . $iterator->getSubPathName();
                $create = File::copyFile($sourceFile, $file, $overwrite);
                if (!$create) {
                    throw new \RuntimeException("Copy file {$sourceFile} to {$file} failed.");
                }
                echo "Create File $file\r\n";
            }
        }
    }

    /**
     * 复制文件
     *
     * @param string $source    源文件
     * @param string $dest  目标文件
     * @param boolean $overwrite    文件是否覆盖，默认不覆盖
     * @return void
     */
    public static function copyFile(string $source, string $dest, bool $overwrite = false): void
    {
        $dest = static::getRootPath() . DIRECTORY_SEPARATOR . $dest;
        $create = File::copyFile($source, $dest, $overwrite);
        if (!$create) {
            throw new \RuntimeException("Copy file {$source} to {$dest} failed.");
        }
        echo "Create File $dest\r\n";
    }

    /**
     * 执行插件方法
     *
     * @param mixed $event  composer事件实例
     * @param string $call  插件方法名
     * @return void
     */
    protected static function callPlugin($event, string $call)
    {
        static::init();
        $namespace = static::getNamespace($event);
        if (is_null($namespace)) {
            return;
        }
        $call_function = "\\{$namespace}Install::{$call}";
        if (static::checkPlugin($namespace) && is_callable($call_function)) {
            $call_function();
        }
    }

    /**
     * 是否为webman或者gaia的插件
     *
     * @param string $namespace
     * @return boolean
     */
    protected static function checkPlugin($namespace)
    {
        $gaia = "\\{$namespace}Install::GAIA_PLUGIN";
        return defined($gaia);
    }

    /**
     * 获取命名空间
     *
     * @param mixed $event
     * @return string|null
     */
    protected static function getNamespace($event)
    {
        $operation = $event->getOperation();
        $autoload = method_exists($operation, 'getPackage') ? $operation->getPackage()->getAutoload() : $operation->getTargetPackage()->getAutoload();
        if (!isset($autoload['psr-4'])) {
            return null;
        }

        return key($autoload['psr-4']);
    }

    /**
     * 初始化
     *
     * @return void
     */
    protected static function init()
    {
        // 优先加载新版引导脚本 bootstrap/constants.php，兼容旧项目 support/bootstrap.php
        $root = defined('GAIA_ROOT') ? GAIA_ROOT : dirname(__DIR__);
        if (is_file($root . '/bootstrap/constants.php')) {
            require_once $root . '/bootstrap/constants.php';
            return;
        }
        require_once __DIR__ . '/bootstrap.php';
    }
}

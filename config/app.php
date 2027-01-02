<?php
/*
|--------------------------------------------------------------------------
| 应用配置文件
|--------------------------------------------------------------------------
| 定义应用配置信息
|
*/

declare(strict_types=1);

return [
    // 是否调试模式
    'debug' => env('APP_DEBUG', true),
    // 时区
    'timezone'  => 'PRC',
    // 监控服务
    'monitor'   => [
        // 监控的文件目录
        'paths' => [APP_PATH, CONFIG_PATH, SUPPORT_PATH],
        // 监控指定后缀名文件
        'exts'  => ['php', 'html'],
        // 暂停监控服务锁文件未知
        'lock'  => RUNTIME_PATH . '/monitor.lock',
    ],
    // 框架钩子
    'hooks' => [
        // 应用初始化
        'app_init'      => [],
        // 应用启动
        'app_start'     => [],
        // 应用加载进程
        'app_run'       => [],
        // 基础初始化
        'process_init'  => [],
        // 进程启动
        'process_start' => [],
        // 进程错误
        'process_error' => []
    ],
    // worker进程配置
    'worker' => [
        // 默认的最大可接受数据包大小
        'max_package_size'  => 10 * 1024 * 1024,
        // 存储主进程PID的文件
        'pid_file'          => 'gaia.pid',
        // 存储关闭服务标准输出的文件
        'stdout_file'       => 'stdout.log',
        // workerman日志记录文件
        'log_file'          => 'workerman.log',
        // 存储主进程状态信息的文件，运行 status 指令后，内容会写入该文件
        'status_file'       => 'gaia.status',
        // workerman事件循环使用对象，默认 \Workerman\Events\Select。一般不需要修改，空则可以
        'event_loop_class'  => '',
        // 发送停止命令后，多少秒内程序没有停止，则强制停止
        'stop_timeout'      => 2
    ],
    // TypePHP 编译配置（可通过 config/typephp.php 覆盖项目专有配置）
    'typephp' => [
        // 产物名称，空则使用项目目录名
        'name'              => '',
        // 编译模式：bin | lib（按 tpc 支持范围）
        'mode'              => 'bin',
        // 产物版本号
        'version'           => '1.0.0',
        // 编译 SAPI：cli 需要 Linux/macOS；embed 可在 Windows 本地验证
        'sapi'              => 'cli',
        // 目标 PHP 版本，留空自动使用当前 PHP 版本（PHP_MAJOR_VERSION.PHP_MINOR_VERSION）；跨版本构建时填写，如 8.4 / 8.5
        'php_version'       => '',
        // 编译入口，空则由框架自动生成 build/typephp-entry.php
        'entry'             => '',
        // 生成的编译配置文件（相对项目根目录）
        'yml'               => 'typephp.yml',
        // 生成物目录（视图/路由/registry/manifest）
        'out_dir'           => 'build/typephp',
        // tpc 编译中间目录
        'build_dir'         => 'build/typephp-build',
        // 最终二进制路径，空则为 build/typephp-out/{name}
        'output'            => '',
        // AOT 编译源码目录（相对项目根目录）
        'sources'           => ['app', 'support', 'build/typephp'],
        // 额外忽略路径（相对项目根目录）
        'ignore'            => [],
        // 视图模板配置
        'views'             => [
            'path'       => 'app/http/view',
            'extensions' => ['html', 'vue'],
            'functions'  => ['route'],
        ],
        // 路由定义文件（存在时自动生成编译路由表）
        'routes'            => [
            'file' => 'support/http/Route.php',
        ],
        // 命令清单排除的构建期命令类
        'commands'          => [
            'exclude' => [],
        ],
        // 插件清单开关
        'plugins'           => [
            'enabled' => true,
        ],
        // 队列消费者清单开关（null 自动检测）
        'queue'             => [
            'enabled' => null,
        ],
        // 可选采集器配置，例如 MCP 工具：dir / namespace / interface / registry
        'mcp'               => [],
        // tpc 可执行文件路径或命令名
        'tpc'               => 'tpc',
        // PHP 运行时根目录（libphp.so 所在路径）
        'php_home'          => '',
        // PHPX 根目录（libphpx.so 所在路径）
        'phpx_home'         => '',
        // 并行编译任务数
        'jobs'              => 8,
        // PECL redis 版本（php-builder 需要）
        'pecl_redis_version' => '6.4.0',
        // 是否跳过 PECL redis 自动预处理
        'skip_redis_prepare' => false,
        // 私有运行时扩展列表
        'extensions'        => [
            'bcmath',
            'ctype',
            'curl',
            'dom',
            'fileinfo',
            'filter',
            'iconv',
            'json',
            'mbstring',
            'openssl',
            'pcntl',
            'pdo',
            'pdo_mysql',
            'pdo_sqlite',
            'phar',
            'posix',
            'session',
            'simplexml',
            'sockets',
            'tokenizer',
            'xml',
            'xmlreader',
            'xmlwriter',
            'zlib',
            'gd',
            'redis'
        ],
    ],
    // phar包配置
    'phar' => [
        // 打包生成phar包路径
        'build_path'        => ROOT_PATH . DIRECTORY_SEPARATOR . 'build',
        // phar包文件名
        'phar_name'         => 'gaia.phar',
        // phar 入口文件，可指定为 bin/http.php 等应用入口，使打包产物直接启动服务
        'entry'             => 'gaia',
        // bin文件名
        'bin_name'          => 'gaia.bin',
        // 签名算法
        'algorithm'         => Phar::SHA256,
        // 排除目录：相对项目根目录写目录名，整个子目录一起排除（如 bin 只排除根目录的 bin）
        'exclude_dirs'      => ['bin', 'build', 'resource', 'public', 'runtime'],
        // 排除路径：按相对路径通配，任意层级生效，* 可跨目录（如 */test/* 排除所有 test 目录的内容）
        'exclude_paths'     => ['*/test/*', '*/tests/*', '*/example/*', '*/examples/*', '*/demo/*', '*/phpunit/*'],
        // 排除文件：按文件名通配，任意层级生效（如 *.md 排除所有 .md 文件）
        'exclude_files'     => ['composer.json', 'composer.lock', 'composer.dev.json', 'LICENSE', '*.md', '*.example'],
        // 自动排除所有以 . 开头的私有文件和目录（任意层级），如 .git、.env、.idea
        'exclude_dot'       => true,
        // 白名单：即使以 . 开头也允许打包的名称，需带开头的点（如 ['.well-known']）
        'allow_dot'         => [],
        // 需要混淆的目录
        'obfuscate_dirs'    => ['app', 'support', 'config'],
        // 二进制编译运行环境自定义ini配置
        'custom_ini'        => ['memory_limit=256M'],
        // build:bin 下载微型PHP的域名
        'download_host'     => 'download.workerman.net',
        // build:bin 下载是否使用ssl
        'download_ssl'      => true,
        // build:bin 下载文件的sha256校验值，为空则不校验
        'download_hash'     => '',
        // SFX 单文件构建配置（build:sfx 指令）
        'sfx'               => [
            // 目标平台：auto(当前平台) | linux-x86_64 | linux-aarch64 | macos-aarch64 | macos-x86_64 | windows-x64
            'target'      => 'auto',
            // 预置组合：auto(按平台自动选择) | common | bulk | minimal | spc-max | spc-min
            'preset'      => 'auto',
            // 目标 PHP 主次版本，为空取当前 PHP 版本，实际产物为该版本线的最新补丁版本
            'php_version' => '',
            // 预构建产物下载源
            'mirror'      => 'https://dl.static-php.dev/v3/php-bin',
            // micro.sfx 缓存目录，留空则为 runtime/staticphp
            'cache_path'  => '',
            // 下载代理，如 http://127.0.0.1:7897，留空则读取 SPC_PROXY / HTTPS_PROXY / HTTP_PROXY 环境变量
            'proxy'       => '',
            // 是否校验下载产物的 sha256
            'verify'      => true,
            // 产物名称，会自动追加目标平台后缀，如 gaia-linux-x86_64
            'output_name' => 'gaia',
        ],
        // craft 模式配置（本地编译 PHP 与 micro.sfx），使用 --preset=craft 启用，仅支持当前平台
        'spc'               => [
            // spc 版本，latest 表示使用官方最新版本
            'version'    => 'latest',
            // spc 二进制路径，留空则自动下载到缓存目录
            'binary'     => '',
            // spc 下载源
            'base_url'   => 'https://dl.static-php.dev/v3/spc-bin',
            // 编译扩展列表，为空使用内置默认列表（含 event、opcache）
            'extensions' => [],
            // 额外编译的依赖库，如 gd 需要 freetype 才能使用 imagettftext
            'packages'   => [],
            // 编译的 SAPI 列表
            'sapi'       => ['micro'],
            // 源码下载并发数
            'parallel'   => 3,
        ],
    ],
];

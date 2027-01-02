# Gaia

命名源于`盖亚奥特曼`，是基于 [Workerman](https://github.com/walkor/workerman) 的多进程服务管理框架。

本骨架项目内置核心库 [mongdch/gaia-framework](https://github.com/MonGDCH)，负责进程的定义、注册、启动与生命周期管理，并提供控制台指令、配置加载、钩子事件、插件体系，以及 phar / 二进制 / 单文件打包能力；HTTP、数据库、缓存、队列、定时任务等能力全部通过插件按需引入。

- **进程管理**：基于 `gaia\Process` 声明式定义进程，支持进程数、用户/用户组、协议、端口复用、事件循环等配置，也可通过 `handler` 指定业务回调类
- **控制台指令**：内置代码生成（`make:*`）、打包（`build:*`）、配置查看、版本查看等指令，自定义指令自动加载
- **钩子事件**：覆盖应用初始化、启动、进程创建/启动/异常全生命周期
- **插件体系**：兼容 webman 风格插件，自动发现 `support/*/Bootstrap.php` 并启动
- **开发热重载**：内置 Monitor 进程监听文件变更自动 reload，并支持进程内存超限自动重启
- **打包分发**：支持 phar、workerman 微型 PHP 二进制，以及 StaticPHP 单文件产物
- **Windows 支持**：以多入口文件 + `proc_open` 托管的方式在 Windows 下运行多进程

---

## 环境要求

- PHP >= 8.4
- [workerman/workerman](https://github.com/walkor/workerman) `^4.1 || ^5.1`
- 依赖组件：`mongdch/mon-env`、`mongdch/mon-log`、`mongdch/mon-console`、`mongdch/mon-util`

> Linux/macOS 下运行多进程需要 `posix`、`pcntl`，建议安装 `event`（或 `libevent`/`swow`）提升性能；Windows 下无需这些扩展。
>
> 本项目 `composer.json` 已声明 `"php": ">=8.4"`，与核心库保持一致。

## 安装

```bash
composer create-project mongdch/gaia
```

框架安装/升级时通过 `gaia\Install` 自动发布以下文件（**会覆盖目标文件**，`config/app.php` 有自定义内容时升级前请备份或手动合并）：

| 源文件 | 目标路径 | 说明 |
| --- | --- | --- |
| `gaia` | `gaia` | 控制台入口脚本（含 `GAIA_ROOT` 定义） |
| `support/app.php` | `config/app.php` | 应用默认配置（含 `typephp` 配置段） |
| `support/constants.php` | `bootstrap/constants.php` | 路径常量与运行环境配置（基于 `GAIA_ROOT`） |
| `support/Plugin.php` | `support/Plugin.php` | 插件安装驱动（兼容编译模式插件清单） |

> TypePHP 编译产物部署时只保留 `bootstrap/`、`config/`、`vendor/`、`public/`、`runtime/`、`.env`，详见 `gaia-framework` 的 README「TypePHP AOT 编译」章节。

## 快速开始

```bash
# 1. 查看已注册指令
php gaia

# 2. 生成进程类（写入 app/process/Demo.php）
php gaia make:process demo

# 3. 编辑进程配置后，注册到 app/command/AppCommand.php 的 $process
# 4. 启动
php gaia app start          # Linux/macOS 前台启动
```

### 定义一个进程

在 `app/process/` 下创建进程类，继承 `gaia\Process` 并实现 `ProcessInterface`：

```php
<?php

declare(strict_types=1);

namespace app\process;

use gaia\Process;
use Workerman\Worker;
use gaia\interfaces\ProcessInterface;

/**
 * demo 进程
 *
 * @author Mon <985558837@qq.com>
 * @version 1.0.0 2026-12-14
 */
class Demo extends Process implements ProcessInterface
{
    /**
     * 进程配置（必须与父类一致，使用无类型声明）
     *
     * @var array
     */
    protected static $processConfig = [
        // 监听协议端口，纯后台任务可留空
        'listen'        => 'websocket://0.0.0.0:2346',
        // 额外参数
        'context'       => [],
        // 进程数（仅 Linux/macOS 有效）
        'count'         => 4,
        // 通信协议，一般不需要修改
        'transport'     => 'tcp',
        // 进程用户
        'user'          => '',
        // 进程用户组
        'group'         => '',
        // 是否开启端口复用
        'reusePort'     => false,
        // 是否允许进程重载
        'reloadable'    => true,
    ];

    /**
     * 进程启动
     *
     * @param Worker $worker
     * @return void
     */
    public function onWorkerStart(Worker $worker): void
    {
        // 进程启动后的业务初始化
    }

    /**
     * 接收消息
     *
     * @param mixed $connection
     * @param mixed $data
     * @return void
     */
    public function onMessage($connection, $data)
    {
        $connection->send('hello gaia');
    }
}
```

> `$processConfig` 在父类中为**无类型声明**，子类加 `array` 类型会直接 Fatal Error。

### 注册到 AppCommand

新建进程（含插件提供的进程）**优先注册到 `app/command/AppCommand.php` 的 `$process`**，由 `php gaia app` 统一拉起、统一启停：

```php
// app/command/AppCommand.php
protected $process = [
    // 进程名 => 进程类
    'demo' => \app\process\Demo::class,
];
```

> `$process` 的键是进程名，值是进程类的完全限定名。默认骨架中该数组为空，未注册任何进程时执行 `php gaia app` 会提示「未定义启动进程!」；类名与实际文件不一致时会抛出 `Process: xxx must be subclass of gaia\interfaces\ProcessInterface`。

### 启动 / 停止 / 重载

```bash
# Linux / macOS
php gaia app start          # 前台启动（开发调试）
php gaia app start -d       # 守护进程启动
php gaia app status         # 查看进程状态
php gaia app reload         # 平滑重载
php gaia app stop           # 停止

# Windows（不支持 start / stop / reload / status）
php gaia app                # 前台启动，Ctrl+C 停止，改代码由 Monitor 自动重启
```

> 插件自带的 `bin/xxx.php` 适用于「独立部署、独立伸缩」场景。**同一个进程不要在两处同时启动**，否则会端口冲突。

---

## 项目结构

### 根目录

```
├── app/                # 业务代码（命名空间前缀 app\）
│   ├── command/        # 自定义指令，*Command.php
│   ├── process/        # 自定义进程类
│   └── service/        # 业务服务层，*Service.php
├── bin/                # 进程启动入口（make:bin 生成，独立部署用）
├── bootstrap/          # 框架引导脚本：constants.php（路径常量）、helpers.php（全局助手函数）
├── build/              # 打包与 TypePHP 构建产物
├── config/             # 配置目录（项目专有 TypePHP 覆盖可放 config/typephp.php）
├── runtime/            # 运行时文件（pid、日志、缓存、Windows 进程文件等）
├── support/            # 插件与扩展支持库目录
├── gaia                # 控制台入口
└── composer.json
```

### 路径常量

由 [bootstrap/constants.php](file:///d:/mon/Gaia/bootstrap/constants.php) 定义，可在任意位置使用：

| 常量 | 指向 | 说明 |
| --- | --- | --- |
| `GAIA_ROOT` | 项目部署根目录 | 开发环境为项目根目录；TypePHP 编译产物由入口脚本或环境变量指定 |
| `BASE_PATH` | `GAIA_ROOT` | phar 环境下指向 phar 内部 |
| `ROOT_PATH` | `GAIA_ROOT` | phar 环境下指向 phar 所在目录 |
| `APP_PATH` | `BASE_PATH/app` | 业务代码 |
| `SUPPORT_PATH` | `BASE_PATH/support` | 扩展支持库与插件 |
| `CONFIG_PATH` | `BASE_PATH/config` | 配置文件 |
| `PROCESS_PATH` | `app/process` | 进程类目录 |
| `COMMAND_PATH` | `app/command` | 自定义指令目录 |
| `BIN_PATH` | `ROOT_PATH/bin` | 进程启动入口 |
| `RUNTIME_PATH` | `ROOT_PATH/runtime` | 运行时目录（需可写） |
| `PUBLIC_PATH` | `ROOT_PATH/public` | 外部可访问资源 |
| `ENV_PATH` | `ROOT_PATH/.env` | 环境变量文件 |

### 业务目录（`app/`）

**业务代码一律写在 `app/` 目录下**，命名空间前缀统一为 `app\`（composer PSR-4 根为 `""`，文件路径即命名空间）：

```
├── app/                            # 业务代码（命名空间前缀 app\）
│   ├── command/                    # 自定义命令行（php gaia xxx），*Command.php
│   ├── contract/                   # 契约层：枚举、接口、业务异常
│   │   ├── enum/                   # 枚举（命名空间 app\contract\enum）
│   │   ├── exception/              # 业务自定义异常，*Exception.php
│   │   └── interface/              # 业务接口（按模块分子目录，如 wms/）
│   ├── crontab/                    # 定时任务，*Task.php，入口方法统一 handler()
│   ├── dao/                        # 数据访问层，*Dao.php（按业务模块分子目录）
│   │   ├── product/                # 产品模块 Dao
│   │   ├── scm/                    # 供应链模块 Dao
│   │   ├── wms/                    # 仓储模块 Dao
│   │   ├── pda/                    # PDA 端 Dao
│   │   └── *.php                   # 系统级 Dao（AdminDao、AuthRuleDao 等）
│   ├── http/                       # HTTP 接入层
│   │   ├── controller/
│   │   │   ├── admin/              # 管理后台接口（按模块分子目录：product/scm/wms/sys）
│   │   │   ├── pda/                # PDA 端接口
│   │   │   └── IndexController.php
│   │   ├── middleware/             # 中间件（admin/、pda/ 分端）
│   │   ├── routes/                 # 路由定义（admin/ 按模块分文件 + admin.php、pda.php、index.php）
│   │   ├── view/                   # 服务端渲染的视图（.vue 经模板引擎解析，可内嵌 PHP）
│   │   │   └── admin/              # 后台页面（home/layout/product/scm/sys/wms 按模块分目录）
│   ├── process/                    # 自定义 Workerman 进程（目录默认空，仅保留 .gitignore）
│   ├── queue/                      # 队列消费者，*Queue.php
│   ├── service/                    # 业务服务层，*Service.php（跨 Dao 编排、外部能力封装）
│   ├── validate/                   # 验证器，*Validate.php（按模块分子目录）
│   └── helpers.php                 # 全局助手函数（autoload files，谨慎新增）
```

| 目录 | 命名空间 | 角色 | 文件后缀 |
|------|----------|------|----------|
| `app/command/` | `app\command\` | CLI 指令 | `*Command.php` |
| `app/contract/enum/` | `app\contract\enum\` | 枚举 | `*Enum.php` |
| `app/contract/exception/` | `app\contract\exception\` | 业务异常 | `*Exception.php` |
| `app/contract/interface/` | `app\contract\interface\` | 业务接口 | `*.php` |
| `app/crontab/` | `app\crontab\` | 定时任务 | `*Task.php` |
| `app/dao/` | `app\dao\`（含子目录） | 数据访问 | `*Dao.php` |
| `app/http/controller/` | `app\http\controller\` | HTTP 控制器 | `*Controller.php` |
| `app/http/middleware/` | `app\http\middleware\` | 中间件 | `*Middleware.php` |
| `app/http/routes/` | —（纯路由定义） | 路由注册 | `*.php` |
| `app/http/view/` | —（模板文件） | 服务端视图 | `*.php` / `*.vue` |
| `app/process/` | `app\process\` | Workerman 进程 | `<Name>.php`（推荐 `*Process.php`） |
| `app/queue/` | `app\queue\` | 队列消费者 | `*Queue.php` |
| `app/service/` | `app\service\` | 业务服务 | `*Service.php` |
| `app/validate/` | `app\validate\`（含子目录） | 验证器 | `*Validate.php` |

> `make:process demo` 生成的是 `app/process/Demo.php`（类名 `Demo`），框架按「文件名 = 类名」加载进程，注意 `AppCommand::$process` 中引用的类名与实际文件保持一致。

### 分层调用约定

分层依赖**单向流动**，禁止反向与同层循环依赖：

```
http/controller ─┐
http/middleware ─┼─► service ──► dao ──► think-orm(Db)
command ─────────┤                 │
process ─────────┤                 └──► validate（校验入参/数据）
crontab ─────────┘
queue ───────────┘
        ↓
     contract（enum / exception / interface，各层均可依赖）
```

| 分层 | 职责 | 禁止 |
|------|------|------|
| `http/controller` | 接收请求、参数校验、调用 Service、返回响应 | 写 SQL / 直接操作 Redis |
| `http/middleware` | 鉴权、限流、日志、上下文注入 | 承载业务逻辑 |
| `service` | 跨 Dao 的业务编排、外部能力封装 | 反向依赖 controller / process |
| `dao` | 单表数据访问、内置验证器校验 | 跨表复杂编排（应由 service 完成） |
| `validate` | 规则/提示/场景定义 | 直接查库 |
| `contract` | 枚举、业务异常、接口契约 | 依赖上层实现 |

> `service` 默认使用 `mon\util\Instance` 单例；确实需要每次新建实例（如带请求级状态）时可不使用单例。
> `dao` 同样 `use Instance`，通过 `XxxDao::instance()` 调用。

### 路由注册

路由**不允许**直接写在 `support/http/Route.php`，该文件只负责加载：

```php
// support/http/Route.php
Route::load(APP_PATH . DIRECTORY_SEPARATOR . 'http' . DIRECTORY_SEPARATOR . 'routes');
```

业务路由按端/模块拆分在 `app/http/routes/`：

```php
// app/http/routes/index.php
use mon\http\Route;
use app\http\controller\IndexController;

Route::instance()->get('/', [IndexController::class, 'index']);
Route::instance()->get('/test/{name}', [IndexController::class, 'test']);
```

```php
// app/http/routes/admin.php —— 按端分组，再加载模块文件
Route::instance()->group('/admin', function (Route $route) {
    $dir = __DIR__ . '/admin';
    foreach (scandir($dir) as $file) {
        if ($file === '.' || $file === '..' || is_dir($dir . '/' . $file)) {
            continue;
        }
        require $dir . '/' . $file;
    }
});
```

控制器继承 `support\http\Controller`，可直接使用 `$this->success()` / `$this->error()` / `$this->text()` / `$this->json()` / `$this->fetch()`：

```php
// app/http/controller/IndexController.php
namespace app\http\controller;

use mon\http\Request;
use support\http\Controller;

class IndexController extends Controller
{
    public function test(Request $request, string $name)
    {
        return $this->text('Hello ' . urldecode($name));
    }
}
```

> 视图目录：`support/http/extends/Template.php` 的 `$view_path` 已指向 `app/http/view/`。

---

## 控制台指令

| 指令 | 说明 |
| --- | --- |
| `version`（别名 `v`） | 查看框架版本号 |
| `config:get [node]` | 查看配置，无参数输出全部配置 |
| `make:process <name>...` | 生成进程类到 `app/process/<Name>.php` |
| `make:cmd <name>...` | 生成自定义指令到 `app/command/<Name>Command.php` |
| `make:controller <name>...` | 生成控制器到 `app/http/controller/<Name>Controller.php`（需 HTTP 支持） |
| `make:dao <name>...` | 生成 Dao 到 `app/dao/<Name>Dao.php`（需 think-orm） |
| `make:bin <name>...` | 生成进程启动入口到 `bin/<name>.php` |
| `build:phar` | 将项目打包为 phar（需 `phar.readonly=0`） |
| `build:bin [php版本]` | 基于 workerman 微型 PHP 生成独立二进制 |
| `build:typephp` | TypePHP AOT 一键构建（生成清单 → 校验 → vendor 闭包 → 生成配置 → tpc 编译） |
| `typephp:generate` | 生成 TypePHP 视图/路由/命令/插件/队列/MCP 清单 |
| `typephp:check` | 校验 TypePHP 生成物与源码一致性（CI 门禁） |
| `vendor:publish <namespace>` | 执行扩展包的 `Install::publish()` 发布操作 |

`make:*` 指令支持一次传入多个名称，已存在的文件会跳过。自定义指令放置于 `app/command/`（由 `COMMAND_PATH` 定义），框架会自动加载。

> TypePHP 构建需额外安装 `tpc` 工具链（`build:typephp --doctor` 体检）；生成器/校验/编译封装由 `gaia-framework` 提供，详细配置、选项与部署说明见核心库 README「TypePHP AOT 编译」章节。

---

## 进程配置与回调

`$processConfig` 支持的配置项：

| 配置 | 说明 |
| --- | --- |
| `listen` | 监听地址，如 `http://0.0.0.0:8080`、`websocket://0.0.0.0:2346`、`tcp://0.0.0.0:9000`，纯后台任务留空 |
| `context` | 传递给 `Worker` 构造函数的 socket 上下文参数 |
| `count` | 进程数，仅 Linux/macOS 有效，Windows 不支持 |
| `transport` | 传输协议，默认 `tcp` |
| `protocol` | 自定义协议类，如 `\Workerman\Protocols\Http::class` |
| `eventLoop` | 事件循环类，留空使用 workerman 默认 |
| `user` / `group` | 运行进程的用户 / 用户组，仅 Linux/macOS |
| `reusePort` | 是否开启端口复用 |
| `reloadable` | 是否允许 reload |
| `handler` | 业务回调类，覆盖进程类本身的方法绑定 |
| `constructor` | 创建 `handler` 时的构造参数数组 |

进程类（或 `handler` 类）可实现以下回调，框架会自动绑定：

`onWorkerStart`、`onConnect`、`onMessage`、`onClose`、`onError`、`onBufferFull`、`onBufferDrain`、`onWebSocketConnect`、`onWorkerStop`。

> 绑定顺序为：先绑定 `onConnect` / `onMessage` 等回调 → 调用 `onWorkerStart()` → 若类上存在 `onWorkerStop()` 方法，则把它绑定为 `$worker->onWorkerStop`。因此「类上定义 `onWorkerStop()` 方法」与「在 `onWorkerStart` 里赋值 `$worker->onWorkerStop` 闭包」**只能二选一**，同时存在时前者会覆盖后者。

`gaia\Process` 还提供了监听地址解析方法：`getListen()`、`getListenScheme()`、`getListenHost()`、`getListenPort()`。

---

## 配置说明

配置文件位于 `config/`（由 `CONFIG_PATH` 定义），核心文件为 [config/app.php](file:///d:/mon/Gaia/config/app.php)。配置值建议通过 `env()` 读取，环境变量统一写在根目录 `.env`（`ENV_PATH`）中：

```php
return [
    // 调试模式
    'debug'    => env('APP_DEBUG', true),
    // 时区
    'timezone' => 'PRC',
    // 热重载监控（Monitor 进程）
    'monitor'  => [
        'paths' => [APP_PATH, CONFIG_PATH, SUPPORT_PATH], // 监听目录
        'exts'  => ['php', 'html'],                       // 监听后缀
        'lock'  => RUNTIME_PATH . '/monitor.lock',        // 暂停扫描锁文件
    ],
    // 框架钩子
    'hooks'    => [
        'app_init'      => [], // 应用初始化
        'app_start'     => [], // 应用启动
        'app_run'       => [], // 进程加载前
        'process_init'  => [], // 进程创建（参数：进程名，进程配置）
        'process_start' => [], // 子进程启动（参数：Worker 实例）
        'process_error' => [], // 进程异常（参数：['worker' => Worker, 'error' => Throwable]）
    ],
    // workerman 全局配置
    'worker'   => [
        'max_package_size'  => 10 * 1024 * 1024, // 最大数据包
        'pid_file'          => 'gaia.pid',       // 主进程 PID 文件
        'stdout_file'       => 'stdout.log',     // 守护模式标准输出文件
        'log_file'          => 'workerman.log',  // workerman 日志文件
        'status_file'       => 'gaia.status',    // status 指令结果文件
        'event_loop_class'  => '',               // 事件循环类，默认 Select
        'stop_timeout'      => 2,                // 停止超时秒数
    ],
    // phar / 二进制打包配置
    'phar'     => [ /* 见下文 */ ],
];
```

workerman 运行文件统一存放于 `runtime/gaia/workerman/<应用名>/`。

### 打包配置 `phar`

> 下表以框架最新默认配置为准。本项目 `config/app.php` 由框架安装/升级时发布，若缺少 `entry`、`exclude_dot`、`allow_dot` 等键，说明当前配置来自较早版本，升级框架后重新发布即可获得。

| 配置 | 说明 |
| --- | --- |
| `build_path` | 打包输出目录，默认 `ROOT_PATH/build` |
| `phar_name` / `bin_name` | phar 文件名 / `build:bin` 产物文件名 |
| `entry` | phar 入口文件，可指定 `bin/http.php` 等入口，使产物直接启动服务 |
| `algorithm` | phar 签名算法，默认 `Phar::SHA256` |
| `exclude_dirs` | 相对项目根目录的目录，命中后整棵子树不打包 |
| `exclude_paths` | 按相对路径通配（`*/test/*`），任意层级生效，`*` 可跨目录 |
| `exclude_files` | 按文件名通配（`*.md`），任意层级生效 |
| `exclude_dot` | 自动排除所有以 `.` 开头的私有文件和目录（如 `.git`、`.env`） |
| `allow_dot` | 点开头名称白名单，需带开头的点 |
| `obfuscate_dirs` | 需要混淆的目录，默认 `['app', 'support', 'config']` |
| `custom_ini` | 二进制运行时追加的自定义 ini |
| `download_host` / `download_ssl` / `download_hash` | `build:bin` 下载微型 PHP 的域名、SSL、sha256 校验 |
| `private_key_file` / `exclude_pattern` | 部分版本支持：OpenSSL 私钥文件、排除文件/目录正则 |
| `sfx` / `spc` | 最新版框架的 StaticPHP 单文件构建配置（本版本未内置） |

入口文件即使位于被排除的目录（如 `bin`），也会单独写入 phar；构建指令自身的文件会被框架固定排除，不会打进产物。

## 钩子事件

钩子在 `config/app.php` 的 `hooks` 节点注册，值为回调列表。回调可以是类名（默认调用其 `handler` 方法）或闭包：

```php
'hooks' => [
    'process_error' => [\app\hooks\ProcessHook::class],
    'process_start' => [
        function ($event, $worker) {
            // ...
        },
    ],
],
```

类回调需实现 `handler(string $event, ...$args)`，建议实现 `gaia\interfaces\HookInterface`；返回 `false` 会中断后续同事件回调。

| 钩子 | 触发时机 | 回调参数 |
| --- | --- | --- |
| `app_init` | 配置、worker 初始化后 | `($event)` |
| `app_start` | 指令加载完成后 | `($event)` |
| `app_run` | 加载进程前 | `($event)` |
| `process_init` | 创建 Worker 前 | `($event, string $name, array $config)` |
| `process_start` | 子进程 `onWorkerStart` 内、绑定业务回调前 | `($event, Worker $worker)` |
| `process_error` | `onWorkerStart` 初始化抛异常时 | `($event, array $context)`，`context` 含 `worker`、`error` |

运行期也可通过 `mon\util\Event` 注册：

```php
use mon\util\Event;

Event::instance()->listen('process_start', function ($event, $worker) {
    // ...
});
```

## 运行模式与平台差异

### Linux / macOS

- 框架在同一进程内创建所有 `Worker`，再调用 `Worker::runAll()`，交由 workerman 原生多进程管理
- 支持 `count`、`user`/`group`、信号控制的 `reload` / `stop`、`-d` 守护模式
- 非 phar 环境默认启用 Monitor 进程（`gaia\process\Monitor`）：监听 `app.monitor.paths` 中的文件变更并自动 reload，文件扫描默认每秒一次；Linux 下还会定期检查子进程内存，超过 `memory_limit` 的 80%（`memory_limit` 低于 30MB 时按 30MB 计算）时重启子进程
- 可通过 `app.monitor.lock` 锁文件暂停扫描（默认 `runtime/monitor.lock`）

### Windows（源码运行）

workerman 在 Windows 下不支持 fork/signal，框架采用多入口文件方式：

- 为每个进程在 `runtime/gaia/windows/<应用名>/` 下生成 `start_<进程名>.php`（进程名中的 `.` 会转为 `_`）
- 由主进程统一启动并托管，文件变更后自动重启全部子进程
- 不支持 `count` 多进程、`-d` 守护模式和信号式 `stop` / `status`

### Windows（phar / 单文件）

workerman 单个进程只能运行一个 worker。框架会为每个进程启动一个自身实例，通过环境变量 `GAIA_PROCESS_NAME` 区分，并由主进程统一托管，因此单文件形态注册多个进程也能全部启动。

仍受以下限制：同一 worker 的 `count` 多进程、`-d` 守护模式不支持；多个进程监听同一端口时，Windows 没有类似 Linux 的内核负载均衡，建议使用不同端口或自行验证端口复用。

---

## 插件机制

框架启动时（`support\Plugin::register()`）扫描 `support/*/Bootstrap.php`，若类 `support\<目录名>\Bootstrap` 存在且实现 `gaia\interfaces\PluginInterface`，则调用其 `start()`。

插件扩展包需满足：

1. 提供命名空间下的 `Install` 类并定义 `const GAIA_PLUGIN = true`
2. 如需发布文件，提供 `Install::publish()`

通过 Composer 安装/升级/卸载时，扩展包需在 `composer.json` 的 scripts 中注册 `support\Plugin::install` / `update` / `uninstall`，对应事件才会自动调用其 `Install` 的 `install()` / `update()` / `uninstall()`；也可手动执行：

```bash
php gaia vendor:publish vendor/package
```

`support\Plugin` 同时提供 `copydir()`、`copyFile()`、`getRootPath()` 等发布辅助方法。

---

## 插件生态

框架采用「内核 + 插件」的方式组织能力，内核（`mongdch/gaia-framework`）只负责进程/指令/配置的生命周期管理，
HTTP、数据库、缓存、队列、定时任务等能力全部通过独立插件按需引入。

| 插件 | composer 包名 | 发布命名空间 | 启动入口 | 说明 |
|------|---------------|--------------|----------|------|
| [mon-http](https://github.com/MonGDCH/mon-http) | `mongdch/mon-http` | `mon\http` | `bin/http.php` | HTTP 服务（支持 `Workerman` / `FPM` 双模式）、路由、中间件、Session、依赖注入 |
| [think-orm](https://github.com/MonGDCH/think-orm) | `mongdch/think-orm` | `mon\thinkORM` | - | 数据库 ORM，扩展 `Dao` 对象，支持常驻内存环境 |
| [mon-cache](https://github.com/MonGDCH/mon-cache) | `mongdch/mon-cache` | `mon\cache` | - | 基于 `PSR-16` 的缓存库，内置 `File` / `Redis` 驱动 |
| [gaia-crontab](https://github.com/MonGDCH/gaia-crontab) | `mongdch/gaia-crontab` | `gaia\crontab` | `bin/crontab.php` | 定时任务，支持数组 `Job` 与 `Mysql` 两种任务定义驱动 |
| [gaia-queue](https://github.com/MonGDCH/gaia-queue) | `mongdch/gaia-queue` | `gaia\queue` | `bin/queue.php` | 基于 `Redis` 的消息队列，支持延迟队列、失败重试 |
| [gaia-channel](https://github.com/MonGDCH/gaia-channel) | `mongdch/gaia-channel` | `gaia\channel` | `bin/channel.php` | 跨进程 / 跨服务通信（基于 `workerman/channel`） |
| [gaia-gateway](https://github.com/MonGDCH/gaia-gateway) | `mongdch/gaia-gateway` | `gaia\gateway` | `bin/gateway.php` | WebSocket 服务（基于 `workerman/gateway-worker`） |
| [gaia-nat](https://github.com/MonGDCH/gaia-nat) | `mongdch/gaia-nat` | `gaia\nat` | `bin/nat_server.php` / `bin/nat_client.php` | 内网穿透，服务端 + 客户端双端程序 |

### 插件通用安装流程

```bash
# 1. 安装插件
composer require mongdch/gaia-queue

# 2. 发布插件资源（配置、进程、启动脚本、示例代码）
#    参数为插件的「发布命名空间」，即 composer.json 中 autoload.psr-4 的 key
php gaia vendor:publish gaia\queue

# 3. 按业务修改 config/<插件>/ 下的配置文件（优先走 .env 环境变量）

# 4. 启动插件独立服务（Linux 支持 -d 守护进程模式，Windows 不支持）
php bin/queue.php start
```

> ⚠️ **发布覆盖风险**：`vendor:publish` 采用**强制覆盖**策略（`$overwrite = true`）。
> 插件升级后重新发布会覆盖你已经改过的 `config/`、`support/` 与 `app/` 下的文件，发布前请先备份或纳入版本管理。

### 两种集成方式

| 方式 | 说明 | 适用场景 |
|------|------|----------|
| 统一注册到 AppCommand（推荐） | 将插件发布的进程类注册到 `app/command/AppCommand.php` 的 `$process` 数组，统一由 `php gaia app` 拉起 | 单体部署、进程需要统一启停 |
| 独立应用 | 插件发布 `bin/xxx.php` 启动脚本，内部执行 `App::init('应用名')` 后 `Gaia::instance()->runProcess()`，与主应用 `php gaia app` 完全隔离 | 插件能力独立部署、独立伸缩、独立重启 |

```php
// app/command/AppCommand.php —— 统一管理全部进程
protected $process = [
    'http'           => \support\http\process\Http::class,
    'queue'          => \support\queue\process\Queue::class,
    'crontab-server' => \support\crontab\process\Server::class,
    'crontab-task'   => \support\crontab\process\Task::class,
    'channel'        => \support\channel\process\Channel::class,
];
```

插件发布的 `bin/xxx.php` 入口会依次执行 `App::init($name)`、`Plugin::register()`、`Gaia::instance()->runProcess($process)`。

---

## 插件文档

### mon-http（HTTP 服务）

基于 `fast-route` 的路由 + 中间件机制的 HTTP 服务，同时支持 `Workerman` 常驻内存模式与 `FPM` 模式。

```bash
composer require mongdch/mon-http
php gaia vendor:publish mon\http
```

发布后生成：

```
bin/http.php               # 独立应用启动入口
public/index.php           # FPM 模式入口
config/http/app.php        # HTTP 主配置
config/http/cors.php       # 跨域配置
config/http/firewall.php   # 防火墙配置
config/http/middleware.php # 中间件配置
config/http/session.php    # Session 配置
config/http/throttle.php   # 限流配置
support/http/process/Http.php  # HTTP 进程
support/http/Route.php     # 路由加载入口（加载 app/http/routes）
support/http/Controller.php    # 控制器基类
support/http/ErrorHandler.php  # 异常处理器
support/http/middleware/       # 内置中间件(Cors/Firewall/Throttle)
support/http/command/          # route:show / route:cache / route:clear / route:test 指令
```

**核心配置**（`config/http/app.php`）：

```php
return [
    'exception' => \support\http\ErrorHandler::class,
    'fpm'       => ['enable' => env('HTTP_FPM_ENABLE', false), /* 路由缓存文件 */],
    'workerman' => [
        'config' => [
            'listen'    => 'http://' . env('HTTP_LISTEN_HOST', '0.0.0.0') . ':' . env('HTTP_LISTEN_PORT', 8087),
            'count'     => env('HTTP_WORKER_COUNT', 0),  // 0 = CPU核心数 x 2
            'reusePort' => false,
        ],
        'newCtrl'   => true,                             // 每次请求重新创建控制器
        'static'    => [
            'enable'    => env('HTTP_STATIC_ENABLE', false),
            'path'      => ROOT_PATH . '/public',
            'ext_type'  => [],
        ],
    ],
];
```

**定义路由**（`app/http/routes/*.php`，由 `support/http/Route.php` 统一加载）：

```php
use mon\http\Route;
use app\http\controller\IndexController;

// 控制器路由
Route::instance()->get('/user', [\app\http\controller\UserController::class, 'index']);

// 闭包路由
Route::instance()->get('/ping', function () {
    return 'pong';
});

// 路由组 + 中间件 + 命名空间
Route::instance()->group(['path' => '/api', 'middleware' => \app\http\middleware\AuthMiddleware::class], function ($route) {
    $route->post('/login', 'User@login');   // 配合 namespace 使用
});

// 多请求方式
Route::instance()->map(['GET', 'POST'], '/search', function (\mon\http\Request $request) {
    return ['code' => 1, 'dataType' => 'json'];
});

// 命名路由，可通过 route('test') 获取路径
Route::instance()->get('/test', [IndexController::class, 'test'])->name('test');

// 静态文件路由
Route::instance()->file('/static', ROOT_PATH . '/public/static');
```

**请求 / 响应**：

```php
// 全局助手函数：request() / response() / redirect() / route() / dump()
$request = request();
$request->get('id', 0);          // query 参数
$request->post('name');          // post 参数
$request->json('key');           // json 参数
$request->header('token');
$request->file('avatar');        // 上传文件
$request->ip();
$request->method();
$request->isAjax();

// 响应
return response(200, [], 'ok');
return ['code' => 1, 'msg' => 'ok'];    // 数组自动转 JSON
$response = response();
$response->download($file, 'a.txt');
$response->file($file, $request);
redirect('https://gdmon.com', 302);
```

**自定义中间件**（实现 `mon\http\interfaces\MiddlewareInterface`）：

```php
namespace app\http\middleware;

use Closure;
use mon\http\interfaces\MiddlewareInterface;
use mon\http\interfaces\RequestInterface;
use mon\http\Response;

class AuthMiddleware implements MiddlewareInterface
{
    public function process(RequestInterface $request, Closure $next): Response
    {
        // 前置逻辑
        $response = $next($request);
        // 后置逻辑
        return $response;
    }
}
```

注册方式：`config/http/middleware.php` 的 `''`（全局）/ `fpm` / `workerman` / `static_file` 四个分组，
或在路由定义中通过 `['path' => '/x', 'middleware' => AuthMiddleware::class]` 单独挂载。

**启动**：

```bash
php bin/http.php start        # 前台
php bin/http.php start -d     # 守护进程(Linux)
php bin/http.php reload       # 平滑重载
```

---

### think-orm（数据库）

封装 `topthink/think-orm`，提供 `Dao` 对象简化 CRUD，内置验证器、批量更新/批量增量、修改器/获取器，并针对常驻内存环境做了连接保活与事务兜底。

```bash
composer require mongdch/think-orm
php gaia vendor:publish mon\thinkORM
```

发布后生成 `config/database.php`，关键配置：

```php
return [
    'default' => 'mysql',
    'connections' => [
        'mysql' => [
            'type'            => env('DB_TYPE', 'mysql'),
            'hostname'        => env('DB_HOST', '127.0.0.1'),
            'database'        => env('DB_NAME', ''),
            'username'        => env('DB_USER', ''),
            'password'        => env('DB_PASSWORD', ''),
            'hostport'        => env('DB_PORT', 3306),
            'charset'         => 'utf8mb4',
            'prefix'          => '',
            'break_reconnect' => true,     // 断线重连
            'fields_cache'    => false,
            'trigger_sql'     => false,    // 开启需自行注入日志对象，否则常驻进程会爆内存
            'query'           => \mon\thinkORM\extend\Query::class,
        ],
    ],
];
```

**注册 ORM**（常驻内存进程必须调用，第二个参数 `true` 开启长连接心跳保活）：

```php
use mon\thinkORM\ORM;

// 在进程 onWorkerStart 中注册，$longLink=true 会注册 Timer 定时 SELECT 1 保活
ORM::register(true);
```

**Dao 对象**：

```php
namespace app\dao;

use mon\thinkORM\Dao;

class UserDao extends Dao
{
    protected $table = 'user';
    protected $connection = '';
    protected $allow = ['name', 'mobile', 'status'];   // 只允许操作的字段
}
```

```php
$dao = new \app\dao\UserDao();

$dao->get();                                  // 查询单条
$dao->all();                                  // 查询多条
$dao->where('status', 1)->select();           // 链式查询(兼容 think-orm 全部链式方法)
$dao->save(['name' => 'mon']);                // 新增/更新
$dao->saveAll($list);                         // 批量写入
$dao->allowField(['name'])->save($data);      // 限制字段
$dao->db()->where('id', 1)->find();           // 原生查询对象
$dao->query('select * from user where id = ?', [1]);   // 原生SQL
$dao->getError();                             // 获取错误信息
```

**常驻内存注意事项**：
- `ORM::register(true)` 会注册 `Timer` 心跳，请遵守框架的 `Timer` 清理红线；
- `trigger_sql` 默认关闭，开启后必须自行清理 SQL 日志，否则内存持续增长；
- 配合 `mon-http` 使用时注册 `mon\thinkORM\ORMMiddleware` 中间件，可自动清理 SQL 日志并回滚未提交事务。

---

### mon-cache（缓存）

基于 `PSR-16` 的缓存库，内置 `File` / `Redis` 驱动，支持自定义驱动扩展。发布后额外提供 Gaia 专用的 `CacheService`、
`Rdb`（复用框架 Redis 实例）与 `Sqlite`（依赖 think-orm）驱动。

```bash
composer require mongdch/mon-cache
php gaia vendor:publish mon\cache
```

发布后生成：

```
config/cache.php                    # 缓存配置
support/cache/CacheService.php      # 缓存服务(单例 + 断线自愈)
support/cache/extend/Rdb.php        # 复用框架 Redis 实例的驱动
support/cache/extend/Sqlite.php     # Sqlite 缓存驱动
```

**使用**：

```php
use support\cache\CacheService;

$cache = CacheService::instance();

$cache->set('key', 'value', 3600);
$cache->get('key', 'default');
$cache->has('key');
$cache->delete('key');
$cache->clear();
$cache->setMultiple(['a' => 1, 'b' => 2]);
$cache->getMultiple(['a', 'b'], 'default');
$cache->deleteMultiple(['a', 'b']);
$cache->pull('key');                       // 读取并删除
$cache->inc('counter', 1);                 // 自增
$cache->dec('counter', 1);                 // 自减
$cache->store('redis');                    // 切换驱动
```

`CacheService` 会自动按 `keep_alive.ping` 间隔 Ping 服务，失败超过 `keep_alive.reset_max` 次后停止保活并触发
`cache_error` 事件（可通过 `mon\util\Event` 监听）。

---

### gaia-crontab（定时任务）

```bash
composer require mongdch/gaia-crontab
php gaia vendor:publish gaia\crontab
php bin/crontab.php start -d
```

发布后生成：

```
bin/crontab.php                # 启动入口(server + task 两个进程)
config/crontab/app.php         # 主配置(驱动/进程/日志)
config/crontab/job.php         # 数组方式定义的任务列表
support/crontab/CrontabService.php    # 客户端服务(查询运行中任务/重载任务)
support/crontab/process/Server.php    # 调度进程
support/crontab/process/Task.php      # 执行进程
support/crontab/command/              # crontab:make-task / crontab:dbinit 指令
app/crontab/DemoTask.php              # 任务示例
```

**生成任务类**：

```bash
php gaia crontab:make-task CleanLog
```

```php
namespace app\crontab;

class CleanLogTask
{
    public function handler()
    {
        // 业务逻辑（必须 try-catch，异常不要外抛到调度进程）
        return 'CleanLog Task runing';
    }
}
```

**数组方式定义任务**（`config/crontab/job.php`，`rule` 为 6 位表达式：`秒 分 时 日 月 周`）：

```php
return [
    [
        'title'     => '清理日志',
        'type'      => 0,                       // 0-对象方法 1-HTTP请求
        'rule'      => '0/10 * * * * *',        // 每10秒执行
        'target'    => \app\crontab\CleanLogTask::class,   // 支持 CleanLogTask@handler 指定方法
        'params'    => [],
        'singleton' => 0,                       // 0-多次 1-单次
        'status'    => 1,                       // 0-禁用 1-启用
    ],
];
```

**Mysql 方式**：修改 `config/crontab/app.php` 的 `driver` 为 `\gaia\crontab\driver\Mysql::class`，
执行 `php gaia crontab:dbinit` 建表（`crontab` / `crontab_log`），任务即可通过数据库动态管理。

**运行时管理**：

```php
use support\crontab\CrontabService;

CrontabService::getPool();        // 获取当前运行中的任务池
CrontabService::reload([1, 2]);   // 重载指定任务ID
```

---

### gaia-queue（消息队列）

基于 `Redis` 的消息队列，支持延迟队列、失败重试、多队列连接。

```bash
composer require mongdch/gaia-queue
php gaia vendor:publish gaia\queue
php bin/queue.php start -d
```

发布后生成：

```
bin/queue.php                 # 启动入口
config/queue/app.php          # 主配置(消费者目录/回调驱动/进程/日志)
config/queue/queue.php        # Redis 队列连接配置
support/queue/QueueService.php    # 客户端服务(投递/查询)
support/queue/process/Queue.php   # 消费进程
support/queue/command/            # queue:make-queue / queue:dbinit 指令
app/queue/DemoQueue.php           # 消费者示例
```

**队列连接配置**（`config/queue/queue.php`）：

```php
return [
    'default'     => 'default',
    'connections' => [
        'default' => [
            'scheme'        => 'redis',
            'host'          => env('QUEUE_HOST', env('REDIS_HOST', '127.0.0.1')),
            'port'          => env('QUEUE_PORT', env('REDIS_PORT', 6379)),
            'auth'          => env('QUEUE_AUTH', env('REDIS_AUTH', '')),
            'database'      => env('QUEUE_DB', 5),
            'max_attempts'  => env('QUEUE_ATTEMPTS', 5),   // 失败重试次数
            'retry_seconds' => env('QUEUE_RETRY', 5),      // 重试间隔(秒)
        ],
    ],
];
```

**生成消费者**：

```bash
php gaia queue:make-queue Order
```

```php
namespace app\queue;

use Throwable;
use mon\util\Instance;
use support\queue\QueueService;
use gaia\queue\ConsumerInterface;

class OrderQueue implements ConsumerInterface
{
    use Instance;

    public function connection(): string { return 'default'; }  // 使用的连接配置
    public function queue(): string      { return 'order-queue'; }
    public function describe(): string   { return '订单队列'; }

    /** 消费逻辑，必须自行 try-catch */
    public function consume($data)
    {
        // 业务处理
        return true;
    }

    /** 便捷投递方法（可选） */
    public function sendQuery(array $data = [], int $delay = 0): bool
    {
        return QueueService::syncSend($this->queue(), $data, $delay, $this->connection());
    }

    /** 失败回调（可选），可返回修改后的 $package */
    public function onConsumeFailure(Throwable $e, array $package) {}

    /** 成功回调（可选） */
    public function onConsumeSuccess($result, array $package) {}
}
```

> `app/queue/` 下的消费者会被消费进程**自动扫描加载**，无需手动注册；同一「连接 + 队列名」不可重复。

**投递消息**：

```php
use support\queue\QueueService;

// 同步投递（FPM / 任意环境可用，直接写 Redis）
QueueService::syncSend('order-queue', ['order_id' => 1], 0, 'default');

// 异步投递（需要 Workerman 环境，经由队列进程转发）
QueueService::asyncSend('order-queue', ['order_id' => 1], 10);

// 查看运行中的队列
QueueService::getPool();
```

---

### gaia-channel（跨进程通信）

封装 `workerman/channel`，提供事件广播（`publish/on`）与事件队列（`enqueue/watch`）两种通信模型。

```bash
composer require mongdch/gaia-channel
php gaia vendor:publish gaia\channel
php bin/channel.php start -d        # 默认监听 frame://0.0.0.0:2206，进程数必须为 1
```

发布后生成：`bin/channel.php`、`support/channel/ChannelService.php`、`support/channel/process/Channel.php`、
`support/channel/command/ChannelCommand.php`。可通过 `php gaia make:channel <名称>` 生成监听进程模板
（`support/process/channel/<Name>.php`），生成后需注册到 `AppCommand::$process`。

**使用**：

```php
use support\channel\ChannelService;

$channel = ChannelService::instance();

// 广播模型：所有监听者都会收到
$channel->on('order.paid', function (array $data) {
    // 处理事件
});
$channel->publish('order.paid', ['order_id' => 1]);
$channel->unsubscribe('order.paid');

// 队列模型：只有一个监听者会收到
$channel->watch('order.paid', function (array $data) {});
$channel->enqueue('order.paid', ['order_id' => 1]);
$channel->unwatch('order.paid');
```

> `ChannelService::instance()` 内部会自动连接 Channel 服务端（地址取自 `support\channel\process\Channel::getListenHost()` /
> `getListenPort()`），**必须在 `bin/channel.php` 服务已启动后使用**。

---

### gaia-gateway（WebSocket）

封装 `workerman/gateway-worker`，发布即包含 `Register` / `BusinessWorker` / `Gateway` 三个进程。

```bash
composer require mongdch/gaia-gateway
php gaia vendor:publish gaia\gateway
php bin/gateway.php start -d
```

发布后生成：

```
bin/gateway.php
config/gateway/app.php        # 日志配置
config/gateway/gateway.php    # Gateway 进程(websocket 端口/心跳/内网IP/起始端口)
config/gateway/business.php   # BusinessWorker 进程(事件处理器 app\gateway\Event)
config/gateway/register.php   # Register 进程(注册中心地址)
support/gateway/GatewayService.php       # Gateway 客户端封装
support/gateway/process/{Register,Business,Gateway}.php
app/gateway/Event.php         # 事件回调
```

**事件回调**（`app/gateway/Event.php`）：

```php
namespace app\gateway;

use GatewayWorker\BusinessWorker;
use support\gateway\GatewayService;

class Event
{
    public static function onWorkerStart(BusinessWorker $worker)
    {
        // 日志通道、ORM::register(true) 等初始化
    }

    public static function onConnect(string $client_id)
    {
        GatewayService::instance()->sendToCurrentClient('Hello！' . $client_id);
    }

    public static function onWebSocketConnect(string $client_id, array $data) {}

    public static function onMessage(string $client_id, string $message)
    {
        GatewayService::instance()->sendToCurrentClient('Your Message => ' . $message);
    }

    public static function onClose(string $client_id) {}
}
```

**常用 API**（`support\gateway\GatewayService`，全部透传 `GatewayWorker\Lib\Gateway`）：

```php
$gateway = GatewayService::instance();

$gateway->sendToCurrentClient($msg);
$gateway->sendToClient($client_id, $msg);
$gateway->sendToUid($uid, $msg);
$gateway->sendToGroup($group, $msg);
$gateway->sendToAll($msg);
$gateway->bindUid($client_id, $uid);
$gateway->unbindUid($client_id, $uid);
$gateway->joinGroup($client_id, $group);
$gateway->leaveGroup($client_id, $group);
$gateway->isOnline($client_id);
$gateway->isUidOnline($uid);
$gateway->getClientIdByUid($uid);
$gateway->getAllClientIdList();
$gateway->closeClient($client_id);
$gateway->setSession($client_id, ['uid' => $uid]);
$gateway->getSession($client_id);
```

> 客户端连接地址即 `config/gateway/gateway.php` 中的 `listen`（默认 `websocket://0.0.0.0:12301`）。

---

### gaia-nat（内网穿透）

服务端（`bin/nat_server.php`）+ 客户端（`bin/nat_client.php`）双端程序，把本地服务暴露到外网。

```bash
composer require mongdch/gaia-nat
php gaia vendor:publish gaia\nat
```

发布后生成：`bin/nat_server.php`、`bin/nat_client.php`、`support/nat/process/`、`config/nat.php`。
**注意**：发布时会自动生成随机 `token`（写入 `config/nat.php`），服务端与客户端必须使用**同一份 token**。

**配置**（`config/nat.php`）：

```php
return [
    'debug'         => env('NAT_DEBUG', false),
    'token'         => env('NAT_TOKEN', '<发布时自动生成的随机串>'),
    'channel_host'  => env('NAT_CHANNEL_HOST', 'nat.gdmon.com'),   // 服务端通信地址
    'channel_port'  => env('NAT_CHANNEL_PORT', 2209),
    'proxy_host'    => env('NAT_PROXY_HOST', '127.0.0.1'),         // 客户端：本地被穿透的服务
    'proxy_port'    => env('NAT_PROXY_PORT', 80),
    'server'        => [
        'listen'    => 'tcp://127.0.0.1:' . env('NAT_SERVER_PORT', 8087),  // 服务端对外监听
        'count'     => env('NAT_SERVER_COUNT', 1),
    ],
];
```

**启动**：

```bash
# 服务端（公网机器）
php bin/nat_server.php start -d

# 客户端（内网机器）
php bin/nat_client.php start -d
```

服务端监听为 `tcp` 协议，支持 `http` / `https` / `tcp` 三种穿透方式；可配合 `nginx` 反向代理实现域名访问与端口隐藏：

```conf:nginx
upstream gaia-nat {
    server 127.0.0.1:8087;
    keepalive 10240;
}

server {
  server_name dev.test;
  listen 80;
  location / {
    try_files $uri $uri/ @proxy;
  }
  location @proxy {
    proxy_set_header Host $http_host;
    proxy_set_header X-Forwarded-For $remote_addr;
    proxy_set_header X-Real-IP $remote_addr;
    proxy_http_version 1.1;
    proxy_set_header Connection "";
    proxy_pass http://gaia-nat;
  }
}
```

---

## 打包分发

### phar

```bash
php -d phar.readonly=0 ./gaia build:phar

# 指定入口，产物启动后直接执行该入口
php -d phar.readonly=0 ./gaia build:phar --entry=bin/http.php
```

打包逻辑、排除规则、混淆目录、签名算法、自定义 ini 等均由 `config/app.php` 的 `phar` 节点控制。phar 会定义 `IN_PHAR` 常量，`BASE_PATH` 指向 phar 文件，`ROOT_PATH` 指向 phar 所在目录；运行时请确保 `RUNTIME_PATH` 指向可写目录。

### workerman 微型 PHP 二进制（build:bin）

```bash
php -d phar.readonly=0 ./gaia build:bin 8.3
```

- 先执行 `build:phar`，再下载 `php{版本}.micro.sfx.zip` 并合并为 `build/gaia.bin`
- 版本参数省略时使用当前 PHP 版本，最低按 8.1 处理
- 下载域名、SSL、sha256 校验分别由 `phar.download_host`、`phar.download_ssl`、`phar.download_hash` 控制
- `download_ssl` 为 `true` 时需要 `openssl` 扩展；构建期 HTTPS 下载默认不校验 TLS 证书

### StaticPHP 单文件（最新版框架的 build:sfx）

打包 phar → 准备目标平台的 `micro.sfx`（预构建下载或本地 craft 编译）→ 合并为单文件产物：

```bash
php -d phar.readonly=0 ./gaia build:sfx
php -d phar.readonly=0 ./gaia build:sfx --target=linux-x86_64 --php=8.4
php -d phar.readonly=0 ./gaia build:sfx --target=windows-x64 --entry=bin/http.php
```

常用参数：`--target`（`auto` / `linux-x86_64` / `linux-aarch64` / `macos-*` / `windows-x64`）、`--preset`（`auto` / `common` / `bulk` / `minimal` / `spc-max` / `spc-min` / `craft`）、`--php`、`--entry`、`--output`、`--proxy`、`--force`、`--skip-phar`。

> 该能力需较新的 `mongdch/gaia-framework` 版本；升级框架后可通过 `php gaia` 确认指令是否可用。

### 构建体检（build:doctor）

`build:doctor` 检查 PHP/平台、phar/zlib/openssl/curl 扩展、`phar.readonly`、构建与缓存目录权限、workerman 运行扩展等；支持 `--preset=craft --fix`。存在 `FAIL` 项时返回非 0 退出码。

### TypePHP AOT 编译（build:typephp）

```bash
# 环境体检
php gaia build:typephp --doctor

# 一键构建：生成清单 → 校验 → vendor 闭包 → 生成 typephp.yml → 预处理 → tpc 编译
php gaia build:typephp

# 可选：同时组装部署目录（二进制 + bootstrap/config/vendor/public/.env.example/runtime）
php gaia build:typephp --package
```

- 生成清单/校验：`php gaia typephp:generate`、`php gaia typephp:check`
- 默认 `--sapi cli` 需在 Linux/macOS 构建并依赖外部 `tpc` 工具链；配置位于 `config/app.php` 的 `typephp` 段，项目专有覆盖放 `config/typephp.php`
- 详细配置项、扩展列表、PECL redis 版本与部署说明见 `gaia-framework` 的 README「TypePHP AOT 编译」章节

## 注意事项

- `build:phar`、`build:bin`、`build:sfx` 需要 `phar.readonly=0`，可通过 `php -d phar.readonly=0 ./gaia ...` 执行
- phar / 单文件运行时，`runtime` 目录需可写，且建议使用固定的绝对路径
- `make:controller`、`make:dao` 生成的模板分别依赖 HTTP 支持（`support\http\Controller`）与 `mon\thinkORM`，未安装对应扩展包时需自行调整
- 构建指令文件在打包时会被自动排除，因此运行态产物中不包含 `build:*` 指令
- 构建期 HTTPS 下载（`build:bin` / `build:sfx` / `build:doctor`）默认不校验 TLS 证书
- 同一个进程不要既注册到 `AppCommand::$process` 又用 `bin/xxx.php` 启动

## AI 开发技能

项目内置了 Gaia 框架的 AI 开发技能，位于 `skills/gaia/`：

| 文件 | 说明 |
|------|------|
| `skills/gaia/SKILL.md` | 主技能：强制编码规范、进程/指令/服务骨架、常驻内存红线、插件能力索引 |
| `skills/gaia/references/code-development-spec.md` | 完整开发规范 |
| `skills/gaia/references/plugins.md` | 插件详细用法参考（安装/发布/配置/API/常驻内存注意事项） |
| `skills/gaia/assets/` | 代码模板（Service / Process / Command / Config 及插件模板） |
| `skills/gaia/scripts/lint.php` | 代码规范检查脚本 |

在支持 Agent Skills 的编辑器中打开本目录，AI 会自动加载 `gaia` 技能，可根据需求直接生成符合规范的进程、
指令、Service 以及各插件的业务代码。

## LICENSE

MIT

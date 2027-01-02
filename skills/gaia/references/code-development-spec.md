# Gaia 项目代码开发规范

> 版本：v1.1.0  |  PHP 8.4  |  Workerman  |  PSR-1/2/4/12
> 目标读者：开发人员、AI Agent、Code Reviewer
> 核心原则：每条规则必须**可判定、可执行、可复制**
> 适用范围：本规范只覆盖 **Gaia 框架机制 + 通用编码风格**（目录约定、命名、分层、注释、异常日志、Commit 风格、Workerman 常驻内存红线），可跨项目复用。项目业务规范（模块落位细分、鉴权/RBAC、金额与库存等业务约束、提交闸口）由该项目自带的 skill 维护，冲突时以项目 skill 为准。

---

## 目录

1. [项目目录结构图](#1-项目目录结构图)
2. [命名规范](#2-命名规范)
3. [代码结构规范](#3-代码结构规范)
4. [注释与文档规范](#4-注释与文档规范)
5. [异常处理与日志规范](#5-异常处理与日志规范)
6. [代码提交规范](#6-代码提交规范)
7. [Code Review Checklist](#7-code-review-checklist)

---

## 1. 项目目录结构图

### 1.1 目录结构

```
项目根目录/                            ← 以实际项目名为准
├── app/                               ← 业务代码目录（命名空间前缀 app\）
│   ├── command/                       ← 自定义 CLI 指令，*Command.php
│   ├── contract/                      ← 契约层：枚举、接口、业务异常
│   │   ├── enum/                      ← 枚举（app\contract\enum）
│   │   ├── exception/                 ← 业务自定义异常，*Exception.php
│   │   └── interface/                 ← 业务接口（按业务模块分子目录）
│   ├── crontab/                       ← 定时任务，*Task.php，入口方法 handler()
│   ├── dao/                           ← 数据访问层，*Dao.php（按模块分子目录）
│   │   └── [模块]/                     ← 模块 Dao；系统级 Dao 放根目录
│   ├── http/                          ← HTTP 接入层
│   │   ├── controller/                ← [端]/（如 admin、pda、api），再按模块分子目录
│   │   ├── middleware/                ← 中间件（[端] 分端）
│   │   ├── routes/                    ← 路由定义（index.php、[端].php + 模块子文件）
│   │   └── view/                      ← 服务端渲染视图（[端]/ 按模块分目录）
│   ├── process/                       ← 自定义进程（默认空，仅 .gitignore）
│   ├── queue/                         ← 队列消费者，*Queue.php
│   ├── service/                       ← 业务服务层，*Service.php
│   ├── validate/                      ← 验证器，*Validate.php（按模块分子目录）
│   └── helpers.php                    ← 全局辅助函数（env/config 等）
│
├── bin/                               ← 独立应用启动脚本（插件发布 / make:bin 生成）
├── config/                            ← 应用配置（return [] 格式）
│   ├── app.php / log.php / redis.php / email.php
│   └── http/  crontab/  queue/  ...   ← 插件发布的分组配置
├── public/                            ← Web 根目录（FPM 模式 index.php、静态资源）
├── runtime/                           ← 运行时目录（可写，自动生成）
├── support/                           ← 框架支撑层（bootstrap、Plugin、插件发布的进程/中间件）
├── skills/                            ← AI 开发技能（可选，随项目附带）
├── vendor/                            ← Composer 依赖（勿改）
├── gaia                               ← CLI 入口脚本（#!/usr/bin/env php）
├── composer.json / composer.lock
├── .env.example / .gitignore
└── README.md
```

### 1.2 目录角色说明【强制】

**业务代码一律写在 `app/` 下，禁止在 `support/` 新增业务代码。**

| 目录 | 角色 | 命名空间 | 文件后缀 |
|------|------|----------|----------|
| `app/command/` | CLI 指令 | `app\command\` | `*Command.php` |
| `app/contract/enum/` | 枚举 | `app\contract\enum\` | `*Enum.php` |
| `app/contract/exception/` | 业务异常 | `app\contract\exception\` | `*Exception.php` |
| `app/contract/interface/` | 业务接口 | `app\contract\interface\` | `*.php` |
| `app/crontab/` | 定时任务 | `app\crontab\` | `*Task.php` |
| `app/dao/` | 数据访问（可按模块分子目录） | `app\dao\` | `*Dao.php` |
| `app/http/controller/` | HTTP 控制器（分端、分模块） | `app\http\controller\` | `*Controller.php` |
| `app/http/middleware/` | HTTP 中间件 | `app\http\middleware\` | `*Middleware.php` |
| `app/http/routes/` | 路由定义 | — | `*.php` |
| `app/http/view/` | 服务端视图 | — | `*.php` / `*.vue` |
| `app/process/` | Workerman 进程 | `app\process\` | `*Process.php` |
| `app/queue/` | 队列消费者 | `app\queue\` | `*Queue.php` |
| `app/service/` | 业务服务 | `app\service\` | `*Service.php` |
| `app/validate/` | 验证器 | `app\validate\` | `*Validate.php` |
| `config/` | 配置文件 | — (return []) | `*.php` |
| `support/` | 框架支撑 / 插件发布文件 | `support\` | ⚠️ 仅插件目录 |
| `bin/` | 独立应用启动脚本 | — | `*.php` |
| `runtime/`、`vendor/` | 产物 / 依赖 | — | ❌ 勿手动修改 |

> **命名空间映射**：composer.json 配置 `"": "./"` 作为 PSR-4 根，文件路径即完全限定名，
> 子目录必须体现在命名空间里：`app/dao/[模块]/StockDao.php` → `app\dao\[模块]\StockDao`。

### 1.3 目录新增规则【强制】

1. **禁止**在 `app/` 根目录直接放业务 `.php` 文件（`helpers.php` 除外），必须归入上表对应的角色目录。
2. 新增模块子目录时，命名空间必须同步带上子目录层级。
3. 禁止把业务代码写进 `support/`（该目录仅存放框架支撑与插件 `vendor:publish` 产物）。
4. 新增目录需同时更新本节目录结构图与 README 的「项目结构」章节。

---

## 1.4 CLI 指令与启动流程【强制】

Gaia 通过项目根目录的 `gaia` 脚本作为统一 CLI 入口。所有开发、启动、构建操作均通过此脚本完成。

### 1.4.1 查看可用指令

```bash
# 列出所有指令（框架内置 + 应用自定义）
php gaia
```

实际输出示例：

```
Usage:
php gaia {{command}} [--opt -v -h ...] [arg0 arg1 arg2=value2 ...]

- Gaia Commands:
  build:bin           Build binary file a project
  build:phar          Build packaged a project into phar
  config:get          Config utils
  make:bin            Make process start file util.
  make:cmd            Make command file util.
  make:controller     Make app controller file util.
  make:dao            Make app dao file util.
  make:process        Make process file util.
  vendor:publish      Publish vendor plugins.
  version             Show Gaia Version (alias: v)

- App Commands:
  app     Start the App service.
```

### 1.4.2 指令分类

| 分类 | 前缀 | 来源 | 说明 |
|------|------|------|------|
| **Gaia Commands** | `gaia\command\` | gaia-framework 框架内置 | 脚手架、构建、配置工具 |
| **App Commands** | `app\command\` | 项目自定义 | 启动应用、业务指令 |

### 1.4.3 框架内置指令速查

| 指令 | 用途 | 示例 |
|------|------|------|
| `php gaia make:process <name>` | 生成进程驱动类到 `app/process/` | `php gaia make:process HttpWorker` |
| `php gaia make:cmd <name>` | 生成 CLI 指令类到 `app/command/` | `php gaia make:cmd CleanCache` |
| `php gaia make:controller <name>` | 生成 HTTP 控制器（**默认落到 `app/controller/`，需手动移到 `app/http/controller/[端]/` 并改命名空间为 `app\http\controller\[端]`**） | `php gaia make:controller User` |
| `php gaia make:dao <name>` | 生成 DAO 类到 `app/dao/`（按模块可移到子目录，命名空间同步加模块层级） | `php gaia make:dao User` |
| `php gaia make:bin <name>` | 生成进程启动脚本 | `php gaia make:bin http` |
| `php gaia build:phar` | 打包项目为 phar 文件 | `php gaia build:phar` |
| `php gaia build:bin` | 编译为二进制可执行文件 | `php gaia build:bin` |
| `php gaia config:get [key]` | 查看运行时配置 | `php gaia config:get redis` / `php gaia config:get` |
| `php gaia vendor:publish` | 发布 vendor 插件资源 | `php gaia vendor:publish` |
| `php gaia version` / `php gaia v` | 显示 Gaia 版本 | `php gaia v` |

### 1.4.4 启动应用完整流程【强制】

**第 1 步：生成进程驱动类**

```bash
php gaia make:process Worker  # 生成 app/process/Worker.php
```

生成的模板代码（`gaia\command\MakeProcessCommand` 实际输出）：

```php
<?php
declare(strict_types=1);

namespace app\process;

use gaia\Process;
use Workerman\Worker;
use gaia\interfaces\ProcessInterface;

class Worker extends Process implements ProcessInterface
{
    // ⚠️ 必须无类型声明！父类 gaia\Process 的 $processConfig 无类型，子类加 array 会 Fatal Error
    protected static $processConfig = [
        'listen'        => '',          // ← 必须填写监听协议，如 'tcp://0.0.0.0:8000'
        'context'       => [],
        'count'         => 1,           // ← 进程数，建议 CPU 核数
        'transport'     => 'tcp',
        'user'          => '',
        'group'         => '',
        'reusePort'     => false,
        'reloadable'    => true,
    ];

    public function onWorkerStart(Worker $worker): void
    {
        // 进程启动初始化业务
    }
}
```

**第 2 步：在 AppCommand 中注册进程**

编辑 `app/command/AppCommand.php`，在 `$process` 属性中添加进程类映射：

```php
class AppCommand extends Command
{
    // ⚠️ 父类 mon\console\Command 的 $default* 属性为 protected static mixed，子类必须声明 mixed（兼容 TypePHP）
    protected static mixed $defaultName = 'app';
    protected static mixed $defaultDescription = 'Start the App service.';

    // ↓↓↓ 核心：在这里注册所有要启动的进程 ↓↓↓
    protected $process = [
        'worker' => \app\process\Worker::class,
        // 可注册多个进程
        // 'http' => \app\process\HttpProcess::class,
        // 'timer' => \app\process\TimerProcess::class,
    ];

    protected $name = 'app';
    protected $supportPlugin = true;

    public function execute(Input $input, Output $output)
    {
        if (empty($this->process)) {
            return $output->block('未定义启动进程!', 'error');  // ← 空数组会报此错
        }
        if (empty($this->name)) {
            return $output->block('未定义应用名称!', 'error');
        }

        Gaia::instance()->runProcess($this->process);
    }
}
```

**第 3 步：启动应用**

```bash
# Linux：前台启动（Ctrl+C 停止）
php gaia app start

# Linux：守护进程启动 / 停止 / 平滑重载（改代码后必须执行）
php gaia app start -d
php gaia app stop
php gaia app reload

# Windows：Workerman 不支持 start/stop/reload/status 等指令，直接运行即启动
php gaia app
```

> **Windows 热重载**：`Gaia::runWin()` 用 `proc_open` 拉起 `runtime/gaia/windows/start_*.php` 后进入 `while(1)`，每秒调用 `Monitor::checkAllFilesChange()` 扫描配置目录下的 `.php`；文件变更且 `php -l` 通过时执行 `taskkill /F /T /PID` 并重启子进程。所以改代码**不需要** `reload`，停止则只能 `Ctrl+C`。

### 1.4.5 新增自定义 CLI 指令【推荐】

通过 `make:cmd` 脚手架生成：

```bash
php gaia make:cmd CleanCache
```

生成的 `app/command/CleanCacheCommand.php` 会自动被 Gaia 加载并出现在指令列表中：

```
- App Commands:
  app           Start the App service.
  cleancache    The custom app command [CleanCache]   ← 自动注册
```

**命名规则**：脚手架生成时自动将 `$defaultName` 设为小写（如 `cleancache`），建议手动改为小驼峰或短横线格式（如 `clean:cache`）以符合语义。

### 1.4.6 配置查看

```bash
# 查看所有配置
php gaia config:get

# 查看指定配置节点（支持点号分隔）
php gaia config:get redis          # 等价于 config('redis')
php gaia config:get app.debug      # 等价于 config('app.debug')
```

### 1.4.7 打包部署

```bash
# 打包为 phar 文件（生成 build/gaia.phar + build/gaia.bin）
php gaia build:phar

# 编译为二进制可执行文件
php gaia build:bin
```

### 1.4.8 启动流程架构图

```
php gaia app
    │
    ▼
gaia (CLI 入口脚本)
    │
    ▼
\gaia\App::init()  ─── 加载 .env + config/
    │
    ▼
\support\Plugin::register()  ─── 启动插件 Bootstrap
    │
    ▼
AppCommand::execute()
    │  读取 $this->process 数组
    ▼
Gaia::instance()->runProcess($process)
    │
    ├── OS::isWindows() ?
    │     ├── 是 → 生成 runtime/gaia/windows/start_*.php → proc_open 管理
    │     └── 否 → Worker::runAll() 常驻内存
    │
    ▼
gaia\Process::getProcessConfig()  ─── 每个进程的配置
    │
    ▼
Gaia::bootstrap()  ─── 创建 Worker + 绑定回调
    │
    ▼
Worker::onWorkerStart 钩子
    ├── Env::load() 加载 .env
    ├── Config::loadDir() 加载 config/
    ├── Logger::registerChannel() 初始化日志
    ├── Event::trigger('process_start') 钩子
    └── $handler::onWorkerStart() 业务初始化
```

---

## 2. 命名规范

### 2.1 命名空间【强制】

**规则**：命名空间必须与文件目录严格对应，遵循 PSR-4。Gaia 项目根的 PSR-4 映射为 `"": "./"`。

| 位置 | 命名空间 |
|------|----------|
| `app/command/FooCommand.php` | `app\command` |
| `app/contract/enum/OrderEnum.php` | `app\contract\enum` |
| `app/contract/exception/StockException.php` | `app\contract\exception` |
| `app/contract/interface/[模块]/StockInterface.php` | `app\contract\interface\[模块]` |
| `app/dao/OrderDao.php` | `app\dao` |
| `app/dao/[模块]/StockDao.php` | `app\dao\[模块]` |
| `app/http/controller/[端]/UserController.php` | `app\http\controller\[端]` |
| `app/http/middleware/[端]/LoginMiddleware.php` | `app\http\middleware\[端]` |
| `app/process/BarProcess.php` | `app\process` |
| `app/queue/OrderQueue.php` | `app\queue` |
| `app/service/BazService.php` | `app\service` |
| `app/validate/OrderValidate.php` | `app\validate` |
| `support/Plugin.php` | `support` |

**反例**（命名空间与目录不匹配）：

```php
// 文件：app/service/RedisService.php
namespace app\controller;  // ❌ 应为 app\service
```

**工具检查**：PHP-CS-Fixer `psr-4` 规则、PHPStan level 1+

---

### 2.2 类名【强制】

**规则**：PascalCase（大驼峰），必须与文件名完全一致。后缀需体现角色：

| 角色 | 后缀 | 正例 | 反例 |
|------|------|------|------|
| CLI 指令 | `Command` | `AppCommand` | `App` / `appCommand` |
| 进程驱动 | 无强制后缀（推荐 `Process`） | `WorkerProcess` | `workerProcess` |
| 业务服务 | `Service` | `RedisService` | `RedisOperate` / `redisservice` |
| 控制器 | `Controller` | `UserController` | `User` / `UserCtrl` |
| 中间件 | `Middleware` | `LoginMiddleware` | `Login` |
| 数据访问 | `Dao` | `OrderDao` | `OrderModel` / `Order` |
| 验证器 | `Validate` | `OrderValidate` | `OrderValidator` |
| 枚举 | `Enum` | `OrderEnum` | `OrderStatus` |
| 业务异常 | `Exception` | `StockException` | `StockError` |
| 定时任务 | `Task` | `ClearLogTask` | `ClearLog` |
| 队列消费者 | `Queue` | `OrderQueue` | `OrderConsumer` |
| 框架支撑 | 无强制后缀 | `Plugin` | `plugin_util` |

**示例**：

```php
// ✅ 正例：文件 RedisService.php
namespace app\service;
class RedisService { /* ... */ }

// ❌ 反例：文件名 RedisOperate.php，类名 RedisOperate
// 既不符合后缀约定，也丢失 Service 语义
```

**工具检查**：PHP-CS-Fixer `class_name` 规则、PHPStan level 2+

---

### 2.3 方法名【强制】

**规则**：camelCase（小驼峰）。公共 API 方法需体现动作意图。私有/保护方法前可加 `_` 前缀区分。

```php
// ✅ 正例
public function getRedis(array $config = [], bool $reset = false): Redis
public function tryExecCommand(array $config, string $command, ...$options)
protected function keep(string $key, int $ping): int

// ❌ 反例：下划线命名（PHP 4 风格）
public function get_redis() { /* ... */ }
// ❌ 反例：蛇形命名贯穿
public function set_ex($key, $expire, $value) { /* ... */ }
// ❌ 反例：动作模糊
public function doIt() { /* ... */ }
```

**特殊约定**：RedisService 中 Redis 原生命令包装方法（`hSet` / `rPush` / `zRange` 等）保留 Redis 原命令的大小写习惯（小驼峰），如 `hDel`、`lLen`。批量操作方法用 `batch_` 前缀（如 `batch_lpop`、`batch_rPush`）。

**工具检查**：PHP-CS-Fixer `camel_case_methods` 规则、PHPStan level 3+

---

### 2.4 变量与属性名【强制】

**规则**：camelCase。静态属性用 `$xxx_map` 数组映射时例外。

```php
// ✅ 正例
protected $pool = [];
protected $keeps = [];
protected $err_max = 5;      // 特殊：max/min 常量语义可用 snake_case
protected $err_count = 0;     // 同上

// ❌ 反例
protected $RedisPool = [];    // 首字母大写
protected $pool_list = [];    // snake_case 贯穿
protected $_keeps = [];       // 下划线前缀（类属性禁止）
```

**常量命名**（类内 const）【强制】：UPPER_SNAKE_CASE。

```php
// ✅ 正例（方法命名）
const MARK = 'MON_LOCK:';
const HASH_ALL_COUNT_KEY_PREFIX = 'HT_LOCK:';
const HASH_ALL_COUNT_FIELD_PREFIX = 'CNT:';

// ❌ 反例
const mark = 'MON_LOCK:';          // 小写
const Lock_Prefix = 'MON_LOCK:';   // Pascal + snake 混用
```

**工具检查**：PHP-CS-Fixer `constant_case`、`camel_case_variables` 规则

---

### 2.5 配置文件命名【强制】

**规则**：配置文件名必须是 `app.php`、`redis.php`、`log.php` 这类**小写无下划线**形式，与 `Config::instance()->get('redis.host')` 的访问路径对应。

```
config/
├── app.php      → config('app.debug')
├── redis.php    → config('redis.host')
├── log.php      → config('log.default.format.handler')
└── email.php    → config('email.host')
```

**禁止**：`RedisConfig.php`、`log_config.php` 等非小写命名。

**工具检查**：无自动工具（目录约定）

---

### 2.6 数据库表/字段命名【推荐】

> Gaia 本体不含数据库层，业务项目通常通过 think-orm 插件接入 MySQL；约定如下（推荐）：

- 表名：`snake_case`，如 `user_order`、`sys_config`
- 字段名：`snake_case`，主键 `id`，时间戳 `created_at` / `updated_at`
- 索引名：`idx_{表名}_{字段名}`

---

## 3. 代码结构规范

### 3.1 分层模型【强制】

Gaia 采用**接入层 → 业务层 → 数据层 + 契约层**的分层模型：

```
┌──────────────────────────────────────────────────────┐
│  接入层   app/http/controller · middleware · routes    │
│          app/command · app/process                    │
│          app/crontab · app/queue                      │
├──────────────────────────────────────────────────────┤
│  业务层   app/service/（跨 Dao 编排、外部能力封装）      │
├──────────────────────────────────────────────────────┤
│  数据层   app/dao/ ──► think-orm(Db)                   │
│          app/validate/（入参/数据校验）                 │
├──────────────────────────────────────────────────────┤
│  契约层   app/contract/{enum,exception,interface}      │
│  配置层   config/      框架层  support/                │
└──────────────────────────────────────────────────────┘
```

**依赖方向**：只允许向下调用（controller / command / process / crontab / queue → service / dao / model → Db），禁止反向依赖、禁止同层循环依赖。Controller **可以**直接调 Dao / Model / Service，不强制经 Service 中转。

```
http/controller ─┬─► service ──► dao ──► Db
                 ├─► dao（单表 CRUD 直连）
                 └─► model / validate
command ─────────┤
process ─────────┤
crontab / queue ─┘
        ↓
     contract（各层均可依赖）

❌ dao → service      ❌ service → http/controller      ❌ validate → dao
```

#### 3.1.1 HTTP 接入层【强制】

| 项 | 规则 |
|----|------|
| 路由位置 | `app/http/routes/*.php`；`support/http/Route.php` 只做 `Route::load(APP_PATH . '/http/routes')` |
| 路由拆分 | 按端分文件（`index.php`、`[端].php`），端内再按模块分子文件（如 `admin/[模块].php`） |
| 控制器 | `app/http/controller/[端]/[模块]/XxxController.php`，继承 `support\http\Controller` |
| 响应 | 统一用基类 `success()` / `error()` / `text()` / `json()` / `download()` / `fetch()` |
| 视图 | `app/http/view/[端]/[模块]/`，`support/http/extends/Template.php` 的 `$view_path` 指向该目录 |
| 禁止 | 控制器内直接写 SQL / 直接操作 Redis；路由写进 `support/` 或 `config/` |

#### 3.1.2 数据访问层与验证器【强制】

| 项 | 规则 |
|----|------|
| Dao 位置 | `app/dao/`（系统级）或 `app/dao/[模块]/`（模块级），命名空间同步带模块层级 |
| Dao 基类 | `mon\thinkORM\Dao`，并 `use mon\util\Instance` |
| 方法约定 | 列表筛选统一抽 `queryScope(array $data)` 返回 `Query`，供列表/导出复用 |
| 校验 | `$validate` 属性指向 `app\validate\...` 的验证器，写入前 `$this->validate()->scope('add')->data($data)->checked()` |
| 异常 | 数据层失败抛业务异常（`BusinessException` 或 `app\contract\exception\*`），禁止返回 `false` 后由上层猜测 |
| 禁止 | 在 Dao 里做跨表业务编排、调用 Service |

#### 3.1.3 契约层【强制】

| 目录 | 内容 | 规则 |
|------|------|------|
| `app/contract/enum/` | 纯 `enum`（**不声明** backing type） | 实现 `app\contract\interface\EnumTransform` 的 `value()` / `text()`；禁止 `enum XxxEnum: int` 后用 `$case->value`；禁止散落魔法数字 |
| `app/contract/exception/` | 业务异常 | 继承内置异常或 `mon\http\exception\BusinessException`，消息带上下文 |
| `app/contract/interface/` | 业务接口 | 按模块分子目录；实现类放 `app/service/` 或 `app/dao/` |

**禁止**：契约层反向依赖 service / dao / controller。

### 3.2 Service 层【强制】

**规则**：跨表编排、多 Dao 组合、外部能力封装必须封装在 `app/service/` 下的 Service 类中；单表 CRUD 允许 controller 直接调用 Dao。Service 类**优先**使用 `mon\util\Instance` trait 实现单例（不强制；确需每次新建实例时可不使用）。

```php
// ✅ 正例（Service 单例）
namespace app\service;

use mon\util\Instance;

class RedisService
{
    use Instance;  // ← 优先使用（不强制）

    protected function __construct()
    {
        $this->config = array_merge($this->config, Config::instance()->get('redis', []));
    }
}

// 调用方式：
$redis = RedisService::instance()->getRedis();
```

**反例**：

```php
// ❌ 反例 1：不使用单例，每次 new 造成连接泄漏
$redis = new RedisService();
$redis->getRedis();

// ❌ 反例 2：Service 中依赖 Command 或 Process（反向依赖）
namespace app\service;
use app\command\AppCommand;  // ❌ 禁止
```

**工具检查**：PHPStan 自定义规则（检测 Service 类是否 use Instance）

---

### 3.3 Process 层【强制】

**规则**：所有进程驱动类**必须**继承 `gaia\Process`，并实现 `static::$processConfig` 属性。

```php
// ✅ 正例（gaia-framework 中的标准写法）
namespace app\process;

use gaia\Process;

class WorkerProcess extends Process
{
    // ⚠️ 必须无类型声明！父类 gaia\Process 的 $processConfig 无类型，子类加 array 会 Fatal Error
    protected static $processConfig = [
        'listen' => 'tcp://0.0.0.0:8000',
        'count' => 4,
        'reloadable' => true,
        // handler 由 Gaia::bootstrap() 自动绑定
    ];

    public function onMessage($connection, $data): void
    {
        // 业务逻辑
    }
}
```

**禁止**：直接继承 `Workerman\Worker` 或绕过 `gaia\ProcessInterface`。

**工具检查**：PHPStan level 2+（检测类继承关系）、PHP-CS-Fixer `no_non_psr4`

---

### 3.4 Command 层【强制】

**规则**：所有 CLI 指令类**必须**继承 `mon\console\Command`，且类名以 `Command` 结尾。

```php
// ✅ 正例（Command 类）
namespace app\command;

use mon\console\Command;

class AppCommand extends Command
{
    // ⚠️ 父类 mon\console\Command 的 $default* 属性为 protected static mixed，子类必须声明 mixed（兼容 TypePHP）
    protected static mixed $defaultName = 'app';
    protected static mixed $defaultDescription = 'Start the App service.';

    public function execute(Input $input, Output $output)
    {
        Gaia::instance()->runProcess($this->process);
    }
}
```

**禁止**：在 Command 的 `execute()` 中直接写业务逻辑，应委托给 Service 层。

```php
// ❌ 反例：Command 直接写业务
public function execute(Input $input, Output $output)
{
    $redis = new \Redis();
    $redis->connect('127.0.0.1', 6379);
    // 业务逻辑... 应封装到 RedisService
}
```

**工具检查**：PHPStan level 2+（检测类继承关系）

---

### 3.5 依赖注入【推荐】

**规则**：Service 间依赖通过构造函数注入或 `Container::instance()->make()` 解析，禁止在 Service 内部直接 `new` 其他 Service。

```php
// ✅ 正例：LockService 通过 instance() 获取 RedisService
namespace app\service;

class LockService
{
    use Instance;

    public function getRedis(): RedisService
    {
        return RedisService::instance();  // ← 正确：通过单例获取
    }
}

// ❌ 反例：在方法内部 new
public function getRedis(): RedisService
{
    return new RedisService();  // ❌ 绕过单例，连接泄漏
}
```

**工具检查**：PHPStan 自定义规则（检测 Service 类内部的 `new` 语句指向其他 Service 类）

---

### 3.6 Workerman 常驻内存红线【强制】

> 以下规则是 Gaia 区别于 PHP-FPM 项目的**核心差异点**，必须严格遵守。FPM 项目的代码风格检查工具不会覆盖这些红线。

#### 红线 1：禁止全局变量污染

```php
// ❌ 反例：在函数/文件中修改全局变量
$GLOBALS['redis_pool'] = [];

// ❌ 反例：在类外修改预定义常量
define('APP_MODE', 'production');  // 在运行时重新定义
```

**正例**：使用 Service 单例的实例属性管理状态。

#### 红线 2：Timer 必须在进程停止时清理

```php
// ✅ 正例：RedisService::keep() 中用数组保存 Timer ID
protected $keeps = [];

public function start()
{
    $this->keeps[$key] = Timer::add($ping, function () use ($redis) {
        $redis->ping();
    });
}

public function stop()
{
    foreach ($this->keeps as $timerId) {
        Timer::del($timerId);  // ← 进程停止时必须清理
    }
    $this->keeps = [];
}

// ❌ 反例：Timer::add 后未保存 ID，无法清理
Timer::add(30, function () { /* ... */ });  // 泄漏
```

#### 红线 3：Redis/MySQL 长连接必须定期保活或在进程重启时关闭

```php
// ✅ 正例：RedisService 通过 ping 参数启用保活
'ping' => 10,  // 每 10 秒 ping 一次

// ✅ 正例：在 onWorkerStart 中注册 $worker->onWorkerStop 闭包，在关闭钩子中关闭连接
public function onWorkerStart(Worker $worker)
{
    // ...
    $worker->onWorkerStop = function (Worker $worker) {
        foreach ($this->pool as $redis) {
            $redis->close();
        }
        $this->pool = [];
    };
}

// ✅ 也可以在类上直接定义 onWorkerStop(Worker $worker): void，框架会绑定为关闭回调（与闭包二选一）
// ❌ 反例 2：依赖操作系统超时自动断开（进程常驻可能持续数天）
```

#### 红线 4：禁止在类的静态属性中累积请求状态

```php
// ❌ 反例：静态属性在常驻内存中跨请求残留
class StatService
{
    protected static $count = 0;  // 进程内所有请求共享，无法重置

    public function incr(): void
    {
        self::$count++;  // 错误：多 Worker 进程各自独立计数
    }
}

// ✅ 正例：用 Redis/数据库做持久化计数
class StatService
{
    use Instance;

    public function incr(string $key): int
    {
        return RedisService::instance()->incrBy('stat:' . $key, 1);
    }
}
```

#### 红线 5：`declare(strict_types=1)` 必须在每个 PHP 文件顶部

```php
<?php
declare(strict_types=1);  // ← 每个 .php 文件都必须有

namespace app\service;
```

**反例**：缺少 `declare(strict_types=1)` 导致类型强制模式失效，Workerman 长期运行下类型错误会累积。

**工具检查**：PHP-CS-Fixer `declare_strict_types` 规则

---

### 3.7 文件行数限制【推荐】

| 类型 | 单行最大字符数 | 单文件最大行数 |
|------|---------------|---------------|
| PHP 文件 | 120 | 500 行 |
| 配置文件 | 无限制 | 200 行 |

**超限处理**：确有必要的超长文件（如聚合了大量协议命令的 Service）需在 PR 说明理由，并规划按职责/数据类型拆分（如拆成多个 Trait）。

**工具检查**：PHP-CS-Fixer `line_length`、SonarQube 文件行数规则

---

### 3.8 代码简洁与可读性【强制】

> 目标：让开发人员一眼看懂代码在做什么。**简洁不等于删掉必要校验**，而是不写重复、无效、绕弯的代码。

#### 3.8.1 不过度验证

只校验**外部输入**和**业务不变量**；语言类型、验证器、Schema、框架已经保证的条件不要重复校验。

| 场景 | 禁止 | 推荐 |
|------|------|------|
| 参数已声明类型 | `function build(array $rows) { if (!is_array($rows)) ... }` | 直接使用 `$rows` |
| 验证器已校验必填/类型/范围 | DAO/Controller 再判断 `!isset($x) || !is_numeric($x)` | 信任验证器结果 |
| 仅判断数组键非空 | `isset($data['x']) && !empty($data['x'])` | `!empty($data['x'])`（`0` 为合法值时改用 `isset` 或 `array_key_exists`） |
| 恒真/不可达分支 | `if ($flag) { ... }` 且 `$flag` 恒为真 | 删除分支或直接执行 |
| 已有默认值/兜底 | 对已验证的整数再做 `intval` / `max(1, ...)` | 直接使用，仅在系统边界处归一化 |

```php
// ✅ 正例：验证器已保证必填与类型，直接使用
$data = $this->validate()->data($data)->scope('add')->checked();
$price = bcadd((string)$data['price'], '0', 4);

// ❌ 反例：重复校验验证器已覆盖的条件
if (!isset($data['price']) || $data['price'] === '' || !is_numeric($data['price'])) {
    $price = '0';
}
$price = bcadd((string)$data['price'], '0', 4);
```

**必须保留的校验**（不属于过度验证）：

- 写入结果、受影响行数校验与事务回滚
- 并发控制、库存/金额、状态流转、权限等业务不变量
- 外部输入、配置边界、文件/网络等系统边界校验
- 数据库字段长度、唯一性等约束兜底

#### 3.8.2 不过度封装

- 禁止仅转调下层方法的透传包装（接口契约、统一鉴权/日志/异常等横切逻辑除外）。
- 同一段逻辑出现 **≥2 次** 再提取公共方法；只调用一次且逻辑简单的，直接内联。
- 不为假设的未来需求预留抽象、参数或开关；没有第二个调用方时不新增 helper/工具类。
- 优先复用项目已有的 Service / Dao / Validate / Enum 能力，不重复造轮子。

```php
// ✅ 正例：直接调用下层能力，不写透传包装
$statements = $this->dbService()->splitStatements($sql);

// ❌ 反例：仅转调下层方法的无意义包装
protected function splitStatements(string $sql): array
{
    return $this->dbService()->splitStatements($sql);
}
```

#### 3.8.3 消除重复与重复查询

- 重复的字段组装、映射、校验前处理抽为语义清晰的私有/保护方法。
- 同类字段批量处理用数组循环，不逐字段复制粘贴。
- 同一请求内相同数据只查一次并复用结果；禁止同一查询执行两遍。
- 仅合并语义一致的重复；语义不同即使代码相似也不要强行共用。

```php
// ✅ 正例：同类字段统一循环处理
$priceFields = ['cost', 'purchase', 'sales', 'wholesales'];
$totals = array_fill_keys($priceFields, 0);
foreach ($priceFields as $field) {
    $totals[$field] += $item[$field] * $item['qty'];
}

// ❌ 反例：同类字段逐项复制粘贴
$cost += $v['cost'] * $v['qty'];
$purchase += $v['purchase'] * $v['qty'];
$sales += $v['sales'] * $v['qty'];
$wholesales += $v['wholesales'] * $v['qty'];
```

#### 3.8.4 控制流与可读性

- 优先早返回，减少嵌套（建议不超过 3 层）。
- 方法建议不超过 80 行，单文件不超过 500 行（见 3.7）。
- 命名直白体现业务意图，禁止 `a` / `b` / `tmp` 等无意义变量名；布尔变量用 `is` / `has` / `can` 前缀。
- 删除死代码、注释掉的代码、未使用的私有方法/变量/导入。
- 注释解释「为什么」，不复述「做了什么」；复杂业务分支加简短说明。
- 禁止变量变量 `$$name`、`eval` 和过度炫技的一行流写法。

```php
// ✅ 正例：早返回，控制流扁平
if ($pid <= 0) {
    return ['', '父级不存在'];
}

// ❌ 反例：层层嵌套
if ($pid > 0) {
    if ($parentInfo) {
        if ($parentInfo['status'] == $invalidStatus) {
            // ...
        }
    }
}
```

#### 3.8.5 配置约定优先

- 配置读取走项目统一的配置入口/封装，禁止散落硬编码配置值或重复写默认值。
- 配置值以 `config/` 与 `.env` 为准，业务代码不质疑、不私自覆盖配置值；确需调整配置语义时先与维护者确认。
- 代码行为应读取配置，不在业务逻辑中写死阈值、开关、路径等可配置项。

```php
// ✅ 正例：通过统一配置入口读取
$maxLimit = McpConfig::limits()['max_limit'];

// ❌ 反例：业务代码硬编码配置值
$maxLimit = 100;
```

---

## 4. 注释与文档规范

### 4.1 文件头注释【推荐】

Gaia 使用 `composer.json` 作为项目级元信息，PHP 文件头部**不强制**加版权头。若加则统一格式：

```php
<?php
declare(strict_types=1);
/*
|--------------------------------------------------------------------------
| 文件级注释（可选）
|--------------------------------------------------------------------------
*/
```

**禁止**：在 `declare(strict_types=1)` 和 `namespace` 之间插入版权头。

---

### 4.2 类注释【强制】

**规则**：每个类**必须**有简短用途说明。格式参考 Gaia 现有风格：

```php
/**
 * Redis操作类
 *
 * @author Mon <985558837@qq.com>
 * @version 1.2.2 2023-05-12 增加连接保活功能
 */
class RedisService
{
    // ...
}
```

**必填项**：
- 第一行：类的一句话用途
- `@author`：作者姓名 + 邮箱
- `@version`：版本号 + 修改日期 + 变更说明

**可选项**：`@copyright`、`@see`、`@link`

**禁止**：注释与类用途不符或缺失。

**工具检查**：PHPStan level 1+（`@author`、`@version` 非强制但可通过自定义规则检查）

---

### 4.3 方法注释【强制】

**规则**：所有公共方法**必须**有注释。私有/保护方法推荐添加。格式：

```php
/**
 * 获取Redis实例
 *
 * @param array $config     配置信息
 * @param boolean $reset    是否重置连接
 * @return Redis
 * @throws BadFunctionCallException
 */
public function getRedis(array $config = [], bool $reset = false): Redis
{
    // ...
}
```

**必填项**：
- 方法用途（第一行）
- `@param`：参数名 + 类型 + 说明（有参数时）
- `@return`：返回类型 + 说明（有返回值时）
- `@throws`：可能抛出的异常（可能抛异常时）

**禁止**：注释与签名不一致（如注释写 `@param array $config` 但实际类型是 `?array`）。

**工具检查**：PHPStan `missing_throws_tag`、Infection（注释一致性测试）

---

### 4.4 属性注释【强制】

**规则**：所有类属性**必须**有 `@var` 注释。

```php
/**
 * Redis连接池
 *
 * @var array
 */
protected $pool = [];

/**
 * 配置信息
 *
 * @var array{host: string, port: int, auth: string, prefix: string, database: int, timeout: int, ping: int, persistent: bool}
 */
protected $config = [
    'host' => '127.0.0.1',
    // ...
];
```

**PHP 8.4 改进**：有原生类型声明的属性可用简化注释：

```php
/** @var array<string, mixed> */
protected array $config = [];

/** @var bool 是否启用保活 */
protected bool $pingEnabled = false;
```

**工具检查**：PHPStan level 2+（`@var` 类型不匹配报错）

---

### 4.5 TODO / FIXME 注释【推荐】

**规则**：临时标记用统一格式，标注负责人和日期，便于追踪：

```php
// TODO(@username): 2026-10-19 后续拆分 RedisService 按数据类型
// FIXME: 当 Redis 连接池配置 key 发生冲突时未处理
// WORKAROUND: 临时方案，待 mon\util\Instance 升级后移除
```

**禁止**：无负责人无日期的 TODO（如 `// TODO fix this`）。

**工具检查**：无自动工具（SonarQube 可检测未分配 TODO）

---

### 4.6 `declare(strict_types=1)` 位置【强制】

**规则**：`declare(strict_types=1);` 必须在 `<?php` 之后、任何代码之前，且独占一行。

```php
<?php
declare(strict_types=1);  // ← 第 2 行，独占

namespace app\service;     // ← 第 4 行（空行分隔）
```

**禁止**：
- 与 `<?php` 同行：`<?php declare(strict_types=1);`
- 与 `namespace` 同行
- 中间插入文件头注释

**工具检查**：PHP-CS-Fixer `declare_strict_types` 规则（自动修复）

---

## 5. 异常处理与日志规范

### 5.1 异常基类【强制】

**规则**：使用 PHP 内置异常类即可，不强制自定义 GaiaException 基类。但需按异常性质选择合适的内置类：

| 场景 | 应使用的内置异常类 |
|------|-------------------|
| 功能/扩展未安装 | `BadFunctionCallException` |
| 参数类型/值无效 | `InvalidArgumentException` |
| 运行时条件不满足（如锁已存在、Redis 连接断开） | `RuntimeException` |
| 配置文件读取失败 | `RuntimeException` |
| 文件/目录不存在 | `RuntimeException`（或 `FileNotFoundException`，PHP 8.1+） |

**正例**：

```php
// RedisService
if (!extension_loaded('redis')) {
    throw new BadFunctionCallException('Not support Redis');
}

// LockService
if ($this->getRedis()->exists($lock_key)) {
    throw new RuntimeException('加锁失败, 锁已经存在 => ' . $lock_key);
}

// LockService::unLock
if (empty($lock_key) || empty($app_id)) {
    throw new RuntimeException('解锁参数错误');
}
```

**反例**：

```php
// ❌ 反例：用 Exception 作为万能异常
throw new Exception('error');  // 无法区分错误类型，catch 只能写 catch (\Exception $e)

// ❌ 反例：异常消息含糊
throw new RuntimeException('wrong');  // 无上下文，日志无法定位
```

**异常消息**【强制】：必须包含足够的调试上下文（键名、文件名、配置值等），便于日志排查。

**工具检查**：PHPStan `too_many_thrown_exceptions`、Psalm `ReservedWord`

---

### 5.2 try-catch 范围【强制】

**规则**：catch 块必须精确捕获，禁止 `catch (\Throwable $e)` 吞掉异常。Workerman 常驻内存中**严禁**在业务逻辑中静默吞异常。

```php
// ✅ 正例：RedisService::tryExecCommand 中精确捕获并重试
public function tryExecCommand(array $config, string $command, ...$options)
{
    try {
        $redis = $this->getRedis($config);
        $result = $redis->{$command}(...$options);
        $this->err_count = 0;
        return $result;
    } catch (Throwable $e) {
        $msg = strtolower($e->getMessage());
        if (($this->err_max >= $this->err_count) && ($msg === 'connection lost' || strpos($msg, 'went away'))) {
            $this->err_count++;
            $this->getRedis($config, true);
            return $this->tryExecCommand($config, $command, ...$options);  // 重试
        }
        throw $e;  // ← 非连接异常必须重新抛出
    }
}

// ❌ 反例 1：catch 后不 throw
try {
    $this->doSomething();
} catch (Throwable $e) {
    // 什么都不做 → 异常被吞，进程状态已损坏但无日志
}

// ❌ 反例 2：catch 后仅日志不重新抛出
try {
    $this->doSomething();
} catch (Throwable $e) {
    Logger::instance()->channel()->error('doSomething failed, id=' . $id);  // 日志了但没 throw → 进程继续运行但状态可能不一致
}
```

**Workerman 进程级异常处理**【强制】：进程的 `onMessage` / `onConnect` 等回调中**外层必须**有 try-catch，防止单个请求异常导致整个 Worker 进程退出：

```php
// ✅ 正例
class WorkerProcess extends Process
{
    public function onMessage($connection, $data): void
    {
        try {
            // 业务逻辑
            $result = RedisService::instance()->get('key');
            $connection->send($result);
        } catch (Throwable $e) {
            Logger::instance()->channel()->error('onMessage failed, data=' . json_encode($data) . ', error=' . $e->getMessage());
            $connection->close();  // 关闭连接而非让异常冒泡到 Worker
        }
    }
}
```

**工具检查**：PHPStan `catchableThrowable`（检测不应捕获的 Throwable 类型）

---

### 5.3 日志使用规范【强制】

**规则**：统一使用 `mon\log\Logger::instance()->channel()`（`channel()` 不传参走默认通道，上下文用字符串拼接）；静态代理 `Logger::info('msg', [...])` 虽然可用（`__callStatic`），但不要与实例式混用；禁止 `file_put_contents` / `echo` 写业务日志。

```php
// ✅ 正例：统一实例式（channel() 不传参使用默认通道，上下文用字符串拼接）
use mon\log\Logger;

Logger::instance()->channel()->info('Redis连接成功, host=' . $host . ', port=' . $port);
Logger::instance()->channel()->error('加锁失败, lock_key=' . $lock_key);
Logger::instance()->channel()->debug('tryExecCommand, config=' . json_encode($config));

// ⚠️ 静态代理 Logger::info('msg', ['k' => 'v']) 可用（__callStatic），但项目内统一用上面的写法

// ❌ 反例 1：直接写文件
file_put_contents(RUNTIME_PATH . '/log/error.log', $e->getMessage() . PHP_EOL, FILE_APPEND);

// ❌ 反例 2：用 echo 代替日志（常驻内存进程中 echo 输出被 Workerman 重定向到 stdout.log）
echo 'error: ' . $e->getMessage();  // 应使用 Logger
```

**日志级别使用**【强制】：

| 级别 | 使用场景 |
|------|----------|
| `emergency` | 系统不可用（Redis 全部断连、磁盘满） |
| `alert` | 需要立即修复的状态（进程数异常） |
| `critical` | 严重但非致命错误 |
| `error` | 业务操作失败（加锁失败、连接断开重试次数耗尽） |
| `warning` | 非预期但可继续运行的状态（连接已存在、配置使用默认值） |
| `notice` | 正常但值得记录的事件（进程启动、配置变更） |
| `info` | 关键业务流程节点 |
| `debug` | 调试信息（生产环境关闭 trace） |

**配置文件示例**：

```php
return [
    'default' => [
        'format' => [
            'handler' => LineFormat::class,
            'config'  => [
                'level'       => true,
                'date'        => true,
                'date_format' => 'Y-m-d H:i:s',
                'trace'       => false,     // ← 生产关闭 trace
                'layer'       => 3,
            ],
        ],
        'record' => [
            'handler' => FileRecord::class,
            'config'  => [
                'save'    => true,
                'clear'   => true,
                'logName' => '',
                'maxSize' => 20480000,       // 20MB
                'logPath' => RUNTIME_PATH . DIRECTORY_SEPARATOR . 'log',
                'rollNum' => 3,
            ],
        ],
    ],
];
```

**工具检查**：无自动工具（日志调用统一通过 Logger::class）

---

### 5.4 资源清理规范【强制】

> ✅ **框架行为（gaia-framework 1.2.7 实码）**：`Gaia::bindWorker()` 依次执行「绑定 `onConnect`/`onMessage` 等回调 → 调用 `onWorkerStart()` → 若类上存在 `onWorkerStop()` 方法则绑定为 `$worker->onWorkerStop`」。因此在 Process 类上定义 `onWorkerStop(Worker $worker): void` 是合法且推荐的写法，进程退出时会被真正调用。
> ⚠️ 类上定义 `onWorkerStop()` 方法与在 `onWorkerStart()` 里注册 `$worker->onWorkerStop` 闭包**只能二选一**：同时存在时，`bindWorker` 的方法绑定会覆盖闭包。

进程退出前，以下资源**必须**在 `$worker->onWorkerStop` 闭包中主动释放：

| 资源类型 | 清理方式 |
|----------|----------|
| Redis 长连接 | `$redis->close()` |
| MySQL 长连接 | `$pdo = null;` 或 `$pdo->close()` |
| Timer 定时器 | `Timer::del($timerId)` |
| 文件句柄 | `fclose($handle)` |
| 共享内存 | `shmop_delete($shmid); shmop_close($shmid);` |

```php
// ✅ 正例：在 onWorkerStart 中注册关闭钩子，统一清理资源
public function onWorkerStart(Worker $worker): void
{
    // 业务初始化...
    $this->keeps['heartbeat'] = Timer::add(10, function () { /* ... */ });

    // 注册进程关闭钩子
    $worker->onWorkerStop = function (Worker $worker): void {
        // 清理 Timer
        foreach ($this->keeps as $timerId) {
            Timer::del($timerId);
        }
        $this->keeps = [];

        // 关闭 Redis 长连接
        foreach ($this->pool as $redis) {
            $redis->close();
        }
        $this->pool = [];
    };
}

// ✅ 也可在类上定义 onWorkerStop(Worker $worker): void（框架会绑定为关闭回调，与闭包二选一）
// ❌ 反例 2：依赖 Worker 进程退出时操作系统自动释放
// 常驻内存可能运行数天，连接池会持续增长
```

**工具检查**：无自动工具（Code Review 强制检查）

---

## 6. 代码提交规范

> 标注「待团队确认」，以下为推荐默认值。

### 6.1 Commit Message【推荐】

采用 **Conventional Commits** 格式：

```
<type>(<scope>): <subject>

<body>

<footer>
```

**type 可选值**：

| type | 说明 |
|------|------|
| `feat` | 新功能（如新增 Service/Process/Command） |
| `fix` | 修复 Bug（如 Redis 连接泄漏、锁逻辑错误） |
| `refactor` | 重构（不改变行为） |
| `perf` | 性能优化 |
| `docs` | 仅修改文档/注释 |
| `style` | 代码风格（空格/换行/分号，不影响逻辑） |
| `test` | 测试相关 |
| `chore` | 构建/工具/依赖更新 |

**scope**：影响范围，如 `service`、`process`、`command`、`config`、`gaia-framework`。

**正例**：

```
feat(service): 新增 LockService 分布式锁服务

- 基于 Redis 实现加锁/解锁
- 支持 Lua 脚本保证原子性
- 实现"解铃还需系铃人"机制

Closes #15
```

```
fix(redis): 修复 RedisService 连接池 key 计算错误

serialize 输出受 PHP 版本影响，改用 json_encode 保证稳定性
```

**反例**：

```
update              // ❌ 无类型无范围
fix bug             // ❌ 无 scope，subject 模糊
redis modify        // ❌ 不是 Conventional Commits 格式
```

---

### 6.2 分支模型【推荐】

> 标注「待团队确认」。Gaia 作为单仓库框架骨架，推荐 GitHub Flow：

```
main ────────────────────────────────► （生产分支，可随时部署）
  └── feature/redis-pool    ──── PR ──►
  └── fix/lock-expire       ──── PR ──►
  └── docs/code-style       ──── PR ──►
```

**分支命名规则**：`{type}/{简短描述}`，全部小写，连字符分隔。

**禁止**：直接向 `main` 分支推送，必须走 PR。

---

### 6.3 Code Review 检查项【强制】

见下一节 **Code Review Checklist**。

---

## 7. Code Review Checklist

> 本清单与前面的强制规则一一对应，可直接作为 PR Review 的勾选模板。

### 7.1 基础规范（必过）

- [ ] 每个 PHP 文件顶部有 `declare(strict_types=1);`
- [ ] 文件以 `<?php` 开头，无 BOM，无多余空行
- [ ] 命名空间与文件目录严格对应（PSR-4）
- [ ] 类名 PascalCase，方法/变量 camelCase，常量 UPPER_SNAKE_CASE
- [ ] 每行 ≤ 120 字符
- [ ] 无尾随空格、无多余空行、换行符为 LF
- [ ] 所有公共方法有注释（`@param` / `@return` / `@throws` 与签名一致）
- [ ] 所有类属性有 `@var` 注释

### 7.2 分层与依赖

- [ ] 所有业务文件都在 `app/` 下，未在 `support/` 新增业务代码
- [ ] 文件落位正确：Controller→`app/http/controller/[端]/`、Dao→`app/dao/[模块]/`、Validate→`app/validate/`、Enum/Exception→`app/contract/`
- [ ] 命名空间与目录层级完全一致（含模块子目录）
- [ ] 依赖方向无反向：controller 可直连 service / dao / model；dao 不依赖 service，service 不依赖 http/* 与 process
- [ ] 路由定义在 `app/http/routes/*.php`，`support/http/Route.php` 仅做 `Route::load()`
- [ ] 控制器继承 `support\http\Controller`，响应使用基类方法，未直接写 SQL/Redis
- [ ] Dao 继承 `mon\thinkORM\Dao` 且 `use Instance`，列表筛选抽成 `queryScope()`
- [ ] Service 类在 `app/service/` 下，优先使用 `use Instance` 单例（不强制）
- [ ] Service 未反向依赖 Command / Controller / Process
- [ ] Process 类在 `app/process/` 下，继承 `gaia\Process`，有无类型的 `static::$processConfig`（加类型会 Fatal Error）
- [ ] Process 类的 `$processConfig['listen']` 不为空（脚手架默认空字符串会导致无法绑定端口）
- [ ] 关闭清理写在类上的 `onWorkerStop()` 方法或 `onWorkerStart` 中的 `$worker->onWorkerStop` 闭包（二者不混用）
- [ ] 新增 Process 类已在 `AppCommand::$process` 数组中注册（否则 `php gaia app` 不会启动它）
- [ ] 未同时用 `bin/xxx.php` 启动同一个进程（避免端口冲突）
- [ ] Command 类的 `$defaultName` / `$defaultDescription` / `$defaultGroup` 为 `protected static mixed` 声明（父类为 mixed，兼容 TypePHP 编译）
- [ ] 新增 Command 类已被 Gaia 自动加载（`php gaia` 指令列表中可见）
- [ ] Command 类在 `app/command/` 下，继承 `mon\console\Command`，类名以 `Command` 结尾
- [ ] Command 未直接写业务逻辑，委托给 Service
- [ ] 无全局变量修改

### 7.3 Workerman 常驻内存红线

- [ ] Timer 有保存 ID；重复注册前先 `Timer::del` 旧 ID
- [ ] 关闭清理有且只有入口：类上的 `onWorkerStop()` 方法或 `onWorkerStart` 中的闭包，Timer 与长连接均已释放
- [ ] Redis/MySQL 长连接有保活或在关闭钩子中关闭
- [ ] 无静态属性累积请求状态（如 `self::$count++`）
- [ ] Process 的回调方法（`onMessage` / `onConnect` 等）外层有 try-catch
- [ ] 无单例属性在多次调用间残留状态（如 `$this->err_count` 需在连接正常时清零）

### 7.4 异常与日志

- [ ] 使用 PHP 内置异常类（`RuntimeException` / `InvalidArgumentException` / `BadFunctionCallException`）
- [ ] 异常消息包含足够上下文（键名、配置值等）
- [ ] catch 块精确捕获，非预期异常必须 `throw $e`
- [ ] 无静默吞异常（catch 后既不日志也不 throw）
- [ ] 日志统一用 `Logger::instance()->channel()->info/error/warning('msg' . $ctx)`，无 `file_put_contents` 或 `echo` 写日志
- [ ] 日志级别正确使用（error 级用于业务失败，debug 级生产关闭）

### 7.5 安全性

- [ ] Redis/MySQL 连接密码未硬编码，使用 `config()` 或 `env()` 读取
- [ ] 配置文件 `config/*.php` 中无明文密码（通过 `.env` 读取）
- [ ] 未在 `runtime/` 或 `config/` 下留下调试文件
- [ ] `.gitignore` 正确排除 `.env`、`runtime/`、`vendor/`

### 7.6 提交规范

- [ ] Commit Message 符合 Conventional Commits 格式
- [ ] 分支命名符合 `{type}/{desc}` 规则
- [ ] 无合并垃圾 Commit（如 `WIP` / `update` / `fix bug`）
- [ ] 本次变更范围合理（单 Commit ≤ 500 行变更，超过则拆分）

### 7.7 代码简洁与可读性

- [ ] 未对已声明类型、验证器/Schema 已覆盖的字段重复校验
- [ ] 无恒真/不可达分支，无 `isset && !empty` 冗余写法
- [ ] 无仅透传下层方法的包装方法（接口契约/横切逻辑除外）
- [ ] 重复 ≥2 次的逻辑已提取为语义清晰的私有/保护方法
- [ ] 同一数据未重复查询，相同查询结果已复用
- [ ] 无死代码、未使用变量/导入/私有方法、无注释掉的代码
- [ ] 方法嵌套不超过 3 层、长度建议 ≤80 行，命名直白
- [ ] 必要的写结果、事务、并发、库存/金额、状态、权限、系统边界校验仍保留
- [ ] 配置读取走统一入口，未硬编码配置值，未在业务代码中质疑配置值

### 7.8 工具检查（可选但推荐）

- [ ] PHP-CS-Fixer 通过（或手动运行 `php-cs-fixer fix` 后提交）
- [ ] PHPStan level 1+ 通过
- [ ] 无 PHP Warning/Notice（`error_reporting(E_ALL)` 下测试）

---

## 附录：工具配置建议

### PHP-CS-Fixer（PSR-12 + 自定义规则）

```json
// .php-cs-fixer.php 配置建议
return (new PhpCsFixer\Config())
    ->setRules([
        '@PSR12' => true,
        'declare_strict_types' => true,
        'line_length' => ['limit' => 120],
        'no_unused_imports' => true,
        'single_import_per_statement' => true,
        'ordered_imports' => ['sort_algorithm' => 'alpha'],
    ])
    ->setRiskyAllowed(true)
    ->setFinder(PhpCsFixer\Finder::create()
        ->in(__DIR__ . '/app')
        ->in(__DIR__ . '/support')
        ->in(__DIR__ . '/config')
        ->exclude('vendor'));
```

### PHPStan

```neon
# phpstan.neon
parameters:
    level: 1
    paths:
        - app
        - support
    excludePaths:
        - vendor/*
```

---

> **文档维护说明**：本规范随 Gaia 版本迭代更新。新增或修改规则时，必须同步更新 Code Review Checklist 和 Skill 配置。标注「待补充」的章节在信息明确后补全。

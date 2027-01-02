---
name: gaia
description: 为 Gaia Workerman 框架开发 PHP CLI 常驻内存服务 当用户要求创建进程 服务 指令 注册业务逻辑 使用 HTTP ORM 缓存 队列 定时任务 跨进程通信 WebSocket 内网穿透等插件能力 或调试 Workerman 常驻内存问题时使用
---

# Gaia 框架开发技能

你正在为 Gaia 项目开发代码——这是一款基于 Workerman 的 PHP 8.4 CLI 常驻内存多进程服务框架。**所有生成的代码必须严格遵循下方约定。**

---

## 🔔 触发关键词

当用户输入包含以下任意关键词时，**必须触发本技能**：

| 关键词 | 典型请求 |
|--------|----------|
| `Gaia` / `gaia` | "帮我用 Gaia 写个 Redis 队列消费进程" |
| `Workerman 进程` / `常驻内存` | "Workerman 常驻内存怎么写定时器？" |
| `php gaia` | "php gaia app 报未定义启动进程怎么修？" |
| `make:process` / `make:cmd` | "帮我生成一个 make:process" |
| `gaia\Process` / `gaia Process` | "gaia\Process 怎么注册？" |
| `Timer 泄漏` / `定时器泄漏` | "Workerman Timer add 后要 del 吗？" |
| `多进程` / `进程管理` | "Gaia 怎么配置多进程？" |
| `Worker` / `WorkerStart` / `WorkerStop` | "onWorkerStop 要清理什么？" |
| `进程驱动` / `进程配置` | "生成的进程 listen 填什么？" |
| `AppCommand` | "AppCommand 的 process 数组怎么填？" |
| `Service 单例` / `use Instance` | "Gaia 的 Service 必须用单例吗？" |
| `锁服务` / `Redis 连接池` | "帮我写个 Gaia 的 LockService" |
| `phar 打包` / `build:phar` | "Gaia 怎么打包成 phar？" |
| `Gaia 指令` / `CLI 指令` | "帮我加个清理缓存的 CLI 指令" |
| `HTTP` / `接口` / `路由` / `中间件` / `Controller` | "用 Gaia 写个登录接口" |
| `mon-http` / `vendor:publish` / `插件` | "mon-http 怎么发布配置？" |
| `ORM` / `Dao` / `数据库` / `查询` / `事务` | "写个 UserDao 查询用户" |
| `缓存` / `Cache` / `mon-cache` | "用缓存存验证码" |
| `队列` / `Queue` / `消费者` / `延迟队列` / `消息` | "订单支付后发个队列消息" |
| `定时任务` / `定时` / `Crontab` / `Cron` | "每天凌晨清理日志" |
| `跨进程` / `进程通信` / `Channel` / `广播` / `发布订阅` | "多进程间广播事件" |
| `WebSocket` / `长连接` / `Gateway` / `推送` | "写个 WebSocket 聊天室" |
| `内网穿透` / `NAT` / `外网访问` | "把本地服务穿透到外网" |

### 触发示例

**用户说**："帮我写一个 Gaia 进程，监听 9000 端口消费 Redis 队列"
→ **触发**："Gaia" + "进程" → 生成 Process 代码 + 注册到 AppCommand

**用户说**："新增一个 Redis 锁的 Service"
→ **触发**："Gaia Service" → 生成 Service 骨架 + 单例模式

**用户说**："php gaia app 报未定义启动进程"
→ **触发**："php gaia" → 检查 AppCommand::$process 是否为空

**用户说**："Workerman 的 Timer 要清理吗？"
→ **触发**："Workerman" + "Timer" → 告知红线规则 + 代码示例

**用户说**："用 Gaia 写个用户登录接口"
→ **触发**："HTTP" + "接口" → `mon-http` 插件 → 路由 + 控制器 + 中间件

**用户说**："订单支付成功后异步发短信"
→ **触发**："队列" → `gaia-queue` 插件 → 消费者 + `QueueService::syncSend`

**用户说**："每天凌晨 2 点清理过期订单"
→ **触发**："定时任务" → `gaia-crontab` 插件 → Task 类 + job 配置

**用户说**："多个进程之间怎么广播消息"
→ **触发**："跨进程" → `gaia-channel` 插件 → `ChannelService::publish/on`

---

## 🚀 快速命令速查

| 操作 | 命令 / 步骤 |
|------|-------------|
| 查看所有 CLI 指令 | `php gaia` |
| 启动（前台） | `php gaia app start` |
| 启动（守护进程） | `php gaia app start -d`（仅 Linux；Windows 为前台运行） |
| 平滑重载 | `php gaia app reload`（**Linux 改代码后必须执行**；Windows 无此指令，由 Monitor 自动重启，见下方说明） |
| 停止 / 重启 / 状态 | `php gaia app stop` / `php gaia app restart` / `php gaia app status` |
| 查看配置 | `php gaia config:get [key.path]` |
| 查看全部路由 | `php gaia route:show` |
| 生成进程驱动类 | `php gaia make:process 进程名` → 编辑 `$processConfig['listen']` → 注册到 `AppCommand::$process` |
| 生成 CLI 指令 | `php gaia make:cmd 指令名` → 自动注册 |
| 生成 Service 服务 | 手动创建 `app/service/名称Service.php`，**优先** `use Instance` 单例（不强制） |
| 打包 phar | `php gaia build:phar` |
| 代码规范检查 | `php skills/gaia/scripts/lint.php` |
| 安装插件 | `composer require mongdch/<插件包名>` |
| 发布插件资源 | `php gaia vendor:publish <发布命名空间>` |
| 启动插件服务 | `php bin/<插件>.php start [-d]` |

> **Windows 环境**：Workerman 不支持 `start` / `stop` / `reload` / `status` 等指令。直接运行 `php gaia app` 即启动（效果等同前台 start），框架用 `proc_open` 管理各进程；内置 `gaia\process\Monitor`（`vendor/mongdch/gaia-framework/src/process/Monitor.php`）每秒扫描 `.php` 变更，先 `php -l` 语法检查，通过后 `taskkill` 重启子进程，所以**改代码无需 reload**；要停止则 **`Ctrl+C`** 结束前台进程。

---

## 🔌 插件能力索引（需求 → 插件）

**遇到以下需求时，优先使用对应插件，禁止自己从零手撸实现。**

| 需求 | 插件 | composer 包名 | 发布命名空间 | 核心类 / 入口 |
|------|------|---------------|--------------|---------------|
| HTTP 接口、路由、中间件、Session | mon-http | `mongdch/mon-http` | `mon\http` | `mon\http\Route`、`support\http\process\Http`、`bin/http.php` |
| 数据库查询、事务、Dao | think-orm | `mongdch/think-orm` | `mon\thinkORM` | `mon\thinkORM\Dao`、`mon\thinkORM\Db`、`mon\thinkORM\ORM::register()` |
| 缓存读写 | mon-cache | `mongdch/mon-cache` | `mon\cache` | `support\cache\CacheService::instance()` |
| 异步任务、削峰、延迟执行 | gaia-queue | `mongdch/gaia-queue` | `gaia\queue` | `gaia\queue\ConsumerInterface`、`support\queue\QueueService`、`bin/queue.php` |
| 定时执行任务 | gaia-crontab | `mongdch/gaia-crontab` | `gaia\crontab` | `app\crontab\XxxTask`、`config/crontab/job.php`、`bin/crontab.php` |
| 跨进程事件广播 / 事件队列 | gaia-channel | `mongdch/gaia-channel` | `gaia\channel` | `support\channel\ChannelService::instance()`、`bin/channel.php` |
| WebSocket 推送、长连接 | gaia-gateway | `mongdch/gaia-gateway` | `gaia\gateway` | `app\gateway\Event`、`support\gateway\GatewayService`、`bin/gateway.php` |
| 本地服务暴露到外网 | gaia-nat | `mongdch/gaia-nat` | `gaia\nat` | `bin/nat_server.php`、`bin/nat_client.php` |

**插件接入三步曲**（任何插件都按这个顺序）：

```bash
composer require mongdch/<包名>          # 1. 安装
php gaia vendor:publish <发布命名空间>    # 2. 发布配置/进程/示例代码
php bin/<插件>.php start [-d]            # 3. 启动（或把进程注册到 AppCommand::$process）
```

> 完整插件用法（配置项、API 清单、常驻内存注意事项、典型场景代码）见
> → [references/plugins.md](references/plugins.md)

---

## 📁 项目目录结构（业务代码落位）

**所有业务代码必须写在 `app/` 下，禁止在 `support/` 写业务代码。** 新建文件前先按下表确定落位：

```
├── app/                            # 业务代码（命名空间前缀 app\）
│   ├── command/                    # 自定义命令行（php gaia xxx），*Command.php
│   ├── contract/                   # 契约层：枚举、接口、业务异常
│   │   ├── enum/                   # 枚举（app\contract\enum）
│   │   ├── exception/              # 业务自定义异常，*Exception.php
│   │   └── interface/              # 业务接口（按业务模块分子目录）
│   ├── crontab/                    # 定时任务，*Task.php，入口方法统一 handler()
│   ├── dao/                        # 数据访问层，*Dao.php（按业务模块分子目录）
│   │   ├── [模块]/                 # 模块 Dao
│   │   └── AdminDao.php ...        # 系统级 Dao 放根目录
│   ├── http/                       # HTTP 接入层
│   │   ├── controller/             # [端]/（如 admin、pda、api），再按模块分子目录
│   │   ├── middleware/             # 中间件（[端] 分端）
│   │   ├── routes/                 # 路由定义（index.php、[端].php + 模块子文件）
│   │   └── view/                   # 服务端渲染视图（[端]/ 按模块分目录）
│   ├── process/                    # 自定义 Workerman 进程（默认空，仅保留 .gitignore）
│   ├── queue/                      # 队列消费者，*Queue.php
│   ├── service/                    # 业务服务层，*Service.php
│   ├── validate/                   # 验证器，*Validate.php（按模块分子目录）
│   └── helpers.php                 # 全局助手函数（谨慎新增）
```

### 落位决策表

| 要写的东西 | 放哪里 | 说明 |
|-----------|--------|------|
| HTTP 接口 | `app/http/controller/[端]/[模块]/XxxController.php` + `app/http/routes/[端].php` | **路由禁止写在 `support/http/Route.php`**，该文件只做 `Route::load(APP_PATH . '/http/routes')`；端内可按模块再拆子文件，由端路由文件自行加载 |
| 鉴权/限流/上下文 | `app/http/middleware/[端]/XxxMiddleware.php` | 在 `config/http/middleware.php` 或路由 `group(['middleware' => ...])` 挂载 |
| 页面模板 | `app/http/view/[端]/[模块]/` | `support/http/extends/Template.php` 的 `$view_path` 指向 `app/http/view/` |
| SQL / 单表操作 | `app/dao/[模块]/XxxDao.php` | `use Instance`，`XxxDao::instance()` |
| 入参/数据校验 | `app/validate/[模块]/XxxValidate.php` | 继承 `mon\util\Validate`，定义 `$rule` / `$message` / `$scope` |
| 跨表业务编排 | `app/service/XxxService.php` | 默认 `use Instance` |
| 枚举/常量 | `app/contract/enum/XxxEnum.php` | 纯 `enum`（无 backing type），实现 `EnumTransform` 的 `value()` / `text()` |
| 业务异常 | `app/contract/exception/XxxException.php` | 继承内置异常或 `BusinessException` |
| CLI 指令 | `app/command/XxxCommand.php` | 业务逻辑委托 Service |
| 常驻进程 | `app/process/XxxProcess.php` | **必须注册到 `AppCommand::$process`** |
| 定时任务 | `app/crontab/XxxTask.php` | 入口方法固定 `handler()` |
| 队列消费者 | `app/queue/XxxQueue.php` | 实现 `ConsumerInterface`，自动扫描 |

> 新增目录层级（如按模块分子目录）时，命名空间必须同步带上子目录：
> `app/dao/[模块]/StockDao.php` → `namespace app\dao\[模块];`

---

## 🔴 强制规则（不可违反）

### 规则 1：文件头格式【强制】

每个 `.php` 文件**必须**以以下格式开头，**禁止**在 `<?php` 和 `declare` 之间插入版权头：

```php
<?php
declare(strict_types=1);

namespace app\service;

// use ...
```

**反例**：

```php
<?php
/* 版权头 */          // ❌ 禁止
declare(strict_types=1);

<?php declare(strict_types=1);  // ❌ 禁止与 <?php 同行
```

### 规则 2：命名空间映射（PSR-4，根为 ""）【强制】

composer.json 配置 `"": "./"`，文件路径直接对应完全限定名（**含子目录**）：

| 文件路径 | 完全限定名 |
|----------|-----------|
| `app/command/CleanCacheCommand.php` | `app\command\CleanCacheCommand` |
| `app/contract/enum/OrderEnum.php` | `app\contract\enum\OrderEnum` |
| `app/contract/exception/StockException.php` | `app\contract\exception\StockException` |
| `app/contract/interface/[模块]/StockInterface.php` | `app\contract\interface\[模块]\StockInterface` |
| `app/dao/OrderDao.php` | `app\dao\OrderDao` |
| `app/dao/[模块]/StockDao.php` | `app\dao\[模块]\StockDao` |
| `app/http/controller/[端]/UserController.php` | `app\http\controller\[端]\UserController` |
| `app/http/middleware/[端]/LoginMiddleware.php` | `app\http\middleware\[端]\LoginMiddleware` |
| `app/process/WorkerProcess.php` | `app\process\WorkerProcess` |
| `app/queue/OrderQueue.php` | `app\queue\OrderQueue` |
| `app/service/OrderService.php` | `app\service\OrderService` |
| `app/validate/OrderValidate.php` | `app\validate\OrderValidate` |
| `support/Plugin.php` | `support\Plugin` |

**反例**：`app/dao/[模块]/StockDao.php` 里写 `namespace app\dao;` ❌（子目录必须体现在命名空间）

### 规则 3：分层依赖方向（单向）【强制】

```
http/controller ─┬─► service ──► dao ──► think-orm(Db)
                 ├─► dao（单表 CRUD 可直连）
                 └─► model / validate
command ─────────┤
process ─────────┤
crontab / queue ─┘
        ↓
     contract（enum / exception / interface，各层均可依赖）
```

| 分层 | 放什么 | 禁止 |
|------|--------|------|
| `http/controller` | 接参、校验、调 Service / Dao / Model、返回响应 | 在 controller 内直接写 SQL、直接操作 Redis |
| `http/middleware` | 鉴权、限流、上下文注入 | 承载业务逻辑 |
| `service` | 跨 Dao 编排、外部能力封装 | 依赖 controller / process |
| `dao` | 单表数据访问 + 内置验证器 | 跨表复杂编排 |
| `validate` | 规则 / 提示 / 场景 | 查库 |

- `Service` 类**优先**使用 `use mon\util\Instance;`（单例，非强制）；确需每次新建实例（带请求级状态）时可不使用。
- Controller **可以**直接调用 Dao / Model / Service，不强制经 Service 中转；跨表编排、多 Dao 组合、外部能力封装建议落 Service。
- 禁止 `dao` 依赖 `service`、禁止 `service` 依赖 `http/*` 或 `process`。
- `Dao` 类同样 `use Instance`，对外通过 `XxxDao::instance()` 调用。
- 禁止 `dao` 依赖 `service`、禁止 `service` 依赖 `http/*` 或 `process`。

**反例**：

```php
// ❌ Service 反向依赖 Command / Controller
namespace app\service;
use app\command\AppCommand;
use app\http\controller\IndexController;
```

### 规则 4：类角色后缀与落位【强制】

| 角色 | 目录 | 后缀 | 必须继承 / 实现 |
|------|------|------|----------------|
| Command | `app/command/` | `Command` | `mon\console\Command` |
| Controller | `app/http/controller/[端]/[模块]/` | `Controller` | `support\http\Controller` |
| Middleware | `app/http/middleware/[端]/` | `Middleware` | `mon\http\interfaces\MiddlewareInterface` |
| Service | `app/service/` | `Service` | 无（默认 `use Instance`） |
| Dao | `app/dao/[模块]/` | `Dao` | `mon\thinkORM\Dao` + `use Instance` |
| Validate | `app/validate/[模块]/` | `Validate` | `mon\util\Validate` |
| Enum | `app/contract/enum/` | `Enum` | 纯 `enum`（**不声明** backing type）+ `implements app\contract\interface\EnumTransform`（`value()` / `text()`） |
| 业务异常 | `app/contract/exception/` | `Exception` | 内置异常或 `mon\http\exception\BusinessException` |
| 接口契约 | `app/contract/interface/[模块]/` | 无强制 | `interface` |
| 定时任务 | `app/crontab/` | `Task` | 无（入口方法固定 `handler()`） |
| 队列消费者 | `app/queue/` | `Queue` | `gaia\queue\ConsumerInterface` |
| Process | `app/process/` | 推荐 `Process` | `gaia\Process` |

**反例**：

```php
class RedisOperate { }                       // ❌ 没有 Service 后缀
class Foo extends Command { }                // ❌ 没有 Command 后缀
app/service/OrderDao.php                     // ❌ Dao 错放到 service 目录
```

### 规则 5：Workerman 常驻内存 6 条红线【强制】

| 红线 | 说明 | 违反后果 |
|------|------|---------|
| ① Timer 必须清理 | `Timer::add` 返回的 ID **必须**保存；同一业务重复注册前必须先 `Timer::del` 旧 ID；关闭清理通过 `$worker->onWorkerStop` 闭包注册（见规则 9） | Timer 泄漏，进程内存持续增长 |
| ② 长连接必须清理 | Redis/MySQL 长连接必须有保活（ping）或在关闭钩子中 close；`persistent => false` 的短连接随进程销毁，无需处理 | 连接泄漏，连接池耗尽 |
| ③ 禁止静态属性存请求状态 | `self::$count++` 这类写法在常驻内存中跨请求残留 | 数据错乱，多 Worker 状态不一致 |
| ④ 回调必须 try-catch | `onMessage` / `onConnect` 等回调方法外层**必须**包 `try-catch(\Throwable $e)` | 单个请求异常导致整个 Worker 退出 |
| ⑤ 禁止修改超全局变量 | 禁止 `$GLOBALS[...]`、禁止运行时 `define()` 覆盖已有常量 | 进程内全局污染，难以排查 |
| ⑥ 关闭钩子只绑一次 | 类上的 `onWorkerStop()` 方法会被 `Gaia::bindWorker()` 在 `onWorkerStart` 之后绑定为关闭回调；若同时在 `onWorkerStart` 里赋值 `$worker->onWorkerStop` 闭包，方法会**覆盖**闭包，二者只能选一种 | 清理逻辑不执行 / 重复清理 |

> ⚠️ **属性声明陷阱**：`gaia\Process::$processConfig` 在父类中为**无类型**声明，子类必须同样无类型（`protected static $processConfig = [...]`）；`mon\console\Command::$defaultName / $defaultDescription / $defaultGroup` 在父类中为 `protected static mixed`，子类必须声明为 `protected static mixed`（未声明类型或声明 `string` 均会 Fatal Error）。

**红线 ① 正确示例**：

```php
class WorkerProcess extends Process
{
    // ✅ 必须无类型！父类 gaia\Process 声明的是无类型属性，加 array 会 Fatal Error
    protected static $processConfig = [
        'listen' => 'tcp://0.0.0.0:8000',
        'count'  => 4,
    ];

    /** @var array<string, int> Timer ID 映射 */
    protected array $timerIds = [];

    public function onWorkerStart(Worker $worker): void
    {
        // ✅ Timer::add 返回值保存
        $this->timerIds['heartbeat'] = Timer::add(30, function () {
            RedisService::instance()->ping();
        });

        // ✅ 关闭钩子：在此注册闭包（也可改为类上定义 onWorkerStop 方法，二选一）
        $worker->onWorkerStop = function (Worker $worker) {
            foreach ($this->timerIds as $timerId) {
                Timer::del($timerId);
            }
            $this->timerIds = [];
        };
    }
}
```

**红线 ④ 正确示例**：

```php
public function onMessage($connection, $data): void
{
    try {
        // ✅ 业务逻辑包裹
        $result = RedisService::instance()->get('key');
        $connection->send($result);
    } catch (\Throwable $e) {
        Logger::instance()->channel()->error('onMessage 处理失败, data=' . json_encode($data) . ', error=' . $e->getMessage());
        $connection->close();
    }
}
```

**红线 ③ 反例**：

```php
// ❌ 禁止！静态属性在常驻内存中跨请求残留
class StatService
{
    protected static int $count = 0;

    public function incr(): void
    {
        self::$count++;  // 进程内所有请求共享，无法重置
    }
}

// ✅ 正确：用 Redis 做持久化计数
class StatService
{
    use Instance;

    public function incr(string $key): int
    {
        return RedisService::instance()->incrBy('stat:' . $key, 1);
    }
}
```

### 规则 6：Process 必须注册到 AppCommand【强制】

**新建进程（含插件提供的进程）优先统一注册到 `app/command/AppCommand.php` 的 `$process`**，由 `php gaia app` 统一启停：

```php
class AppCommand extends Command
{
    // ↓↓↓ 在这里注册所有要启动的进程 ↓↓↓（无类型声明）
    protected $process = [
        // 插件进程
        'http'           => \support\http\process\Http::class,
        'queue'          => \support\queue\process\Queue::class,
        'crontab-server' => \support\crontab\process\Server::class,
        'crontab-task'   => \support\crontab\process\Task::class,
        'channel'        => \support\channel\process\Channel::class,
        // 自定义进程
        'worker'         => \app\process\WorkerProcess::class,
    ];
}
```

**规则要点**：

| 项 | 要求 |
|----|------|
| 注册位置 | `app/command/AppCommand.php::$process`（**唯一入口**，优先方案） |
| 进程名 | 小写短横线，如 `crontab-server`、`message-worker` |
| 独立部署 | 仅当需要独立伸缩/独立重启时，才用 `bin/xxx.php`（`php gaia make:bin` 生成） |
| 禁止 | 同一进程既注册到 `AppCommand` 又用 `bin/xxx.php` 启动（端口冲突） |

**不注册的后果**：`php gaia app` 报「未定义启动进程!」然后退出，或该进程根本不会启动。

### 规则 7：异常处理【强制】

- 使用 PHP 内置异常类：`RuntimeException` / `InvalidArgumentException` / `BadFunctionCallException`
- catch 块**必须**重新抛出非预期异常：`catch (Throwable $e) { ...; throw $e; }`
- **禁止**静默吞异常
- 异常消息**必须**包含上下文（键名、配置值等）

```php
// ✅ 正例
public function lock(string $uid, string $logic_id): array
{
    $lock_key = 'LOCK:' . $uid . ':' . $logic_id;
    if ($this->getRedis()->exists($lock_key)) {
        throw new RuntimeException('加锁失败, 锁已经存在 => ' . $lock_key);
    }
    // ...
}

// ❌ 反例 1：吞异常
try { $this->lock(); } catch (Throwable $e) { /* 什么都不做 */ }

// ❌ 反例 2：只日志不 throw
try { $this->lock(); } catch (Throwable $e) { Logger::instance()->channel()->error('加锁失败, lock_key=' . $lock_key); }

// ❌ 反例 3：异常消息无上下文
throw new RuntimeException('error');
```

### 规则 8：日志使用【强制】

统一使用 `mon\log\Logger`，**禁止**用 `echo` / `file_put_contents` / `error_log` 写业务日志。

```php
// ✅ 正例：与仓库现有业务代码一致（channel() 不传参走默认通道，上下文用字符串拼接）
use mon\log\Logger;

Logger::instance()->channel()->info('Redis连接成功, host=' . $host . ', port=' . $port);
Logger::instance()->channel()->error('加锁失败, lock_key=' . $lock_key);
Logger::instance()->channel()->warning('连接已存在, key=' . $key);
Logger::instance()->channel()->debug('tryExecCommand, config=' . json_encode($config));

// ⚠️ 静态代理 Logger::info('msg', ['k' => 'v']) 框架可用（__callStatic），但项目内统一用上面的写法，勿混用

// ❌ 反例
file_put_contents(RUNTIME_PATH . '/log/error.log', $e->getMessage(), FILE_APPEND);
echo 'error: ' . $e->getMessage();
```

**日志级别使用**：

| 级别 | 场景 |
|------|------|
| `emergency` | 系统不可用（Redis 全部断连、磁盘满） |
| `alert` | 需要立即修复（进程数异常） |
| `critical` | 严重但非致命 |
| `error` | 业务操作失败（加锁失败、重试耗尽） |
| `warning` | 非预期但可继续（连接已存在、用了默认配置） |
| `notice` | 正常但值得记录（进程启动、配置变更） |
| `info` | 关键业务节点 |
| `debug` | 调试信息（生产关闭 trace） |

### 规则 9：进程关闭钩子与资源清理【强制】

> ✅ **框架行为（gaia-framework 1.2.7 实码，`Gaia::bindWorker()`）**：依次执行「绑定 `onConnect`/`onMessage` 等回调 → 调用 `onWorkerStart()` → 若类上存在 `onWorkerStop()` 方法，则把它绑定为 `$worker->onWorkerStop`」。因此**在 Process 类上定义 `onWorkerStop(Worker $worker): void` 是合法且推荐的写法**，进程退出时会被真正调用，不存在「启动时被同步调用」。
> ⚠️ **两种写法只能选一种**：类上定义 `onWorkerStop()` 方法，**或** 在 `onWorkerStart()` 里赋值 `$worker->onWorkerStop` 闭包。两者同时存在时，`bindWorker` 的方法绑定会覆盖闭包。

关闭钩子中需要清理的资源：

| 资源 | 清理方式（写在 `$worker->onWorkerStop` 闭包内） |
|------|---------|
| Timer | `Timer::del($timerId)` |
| Redis 长连接 | `RedisService::instance()->close()` |
| MySQL PDO | `$pdo = null` |
| 文件句柄 | `fclose($handle)` |

**完整示例**（一个规范的 Process 类）：

```php
<?php
declare(strict_types=1);

namespace app\process;

use gaia\Process;
use Workerman\Worker;
use Workerman\Timer;
use gaia\interfaces\ProcessInterface;
use app\service\RedisService;
use mon\log\Logger;

/**
 * Redis 队列消费进程
 *
 * @author Mon <985558837@qq.com>
 * @version 1.0.0 2026-10-19
 */
class QueueConsumerProcess extends Process implements ProcessInterface
{
    /**
     * 进程配置（必须无类型声明，与父类 gaia\Process 保持一致）
     *
     * @var array
     */
    protected static $processConfig = [
        'listen'     => 'tcp://0.0.0.0:0',  // 内部进程，无需监听端口
        'context'    => [],
        'count'      => 4,                   // 4 个 Worker 进程并行消费
        'transport'  => 'tcp',
        'user'       => '',
        'group'      => '',
        'reusePort'  => false,
        'reloadable' => true,
    ];

    /**
     * Timer ID 映射
     *
     * @var array<string, integer>
     */
    protected array $timerIds = [];

    /**
     * 进程启动
     *
     * @param Worker $worker
     * @return void
     */
    public function onWorkerStart(Worker $worker): void
    {
        Logger::instance()->channel()->info('QueueConsumer 进程启动, worker_id=' . $worker->id);

        // 注册消费定时器
        $this->timerIds['consume'] = Timer::add(1, function () {
            $this->consume();
        });

        // ✅ 进程关闭钩子：闭包写法（与类上定义 onWorkerStop 方法二选一）
        $worker->onWorkerStop = function (Worker $worker) {
            Logger::instance()->channel()->info('QueueConsumer 进程停止, worker_id=' . $worker->id);

            // 清理 Timer
            foreach ($this->timerIds as $timerId) {
                Timer::del($timerId);
            }
            $this->timerIds = [];

            // 关闭 Redis 长连接（短连接无需处理）
            try {
                RedisService::instance()->close();
            } catch (\Throwable $e) {
                Logger::instance()->channel()->warning('Redis 关闭异常, error=' . $e->getMessage());
            }
        };
    }

    /**
     * 消费任务
     *
     * @return void
     */
    protected function consume(): void
    {
        try {
            $task = RedisService::instance()->lPop('task:queue');
            if ($task) {
                Logger::instance()->channel()->info('任务处理完成, task=' . $task);
            }
        } catch (\Throwable $e) {
            Logger::instance()->channel()->error('消费失败, error=' . $e->getMessage());
        }
    }
}
```

### 规则 10：命名总结【强制】

| 类型 | 格式 | 正例 | 反例 |
|------|------|------|------|
| 类名 | PascalCase | `RedisService` `AppCommand` | `redisservice` `App` |
| 方法/属性 | camelCase | `getRedis` `$err_count` | `get_redis` `$RedisPool` |
| 类常量 | UPPER_SNAKE_CASE | `MARK` `HASH_PREFIX` | `mark` `Lock_Prefix` |
| 配置文件 | 小写无下划线 | `redis.php` `app.php` | `RedisConfig.php` `log_config.php` |
| Command `$defaultName` | 冒号分隔或短横线 | `clean:cache` `queue-consume` | `cleancache` |

### 规则 11：插件使用规则【强制】

1. **禁止造轮子**：需求命中「插件能力索引」时，**必须**先安装并 `vendor:publish` 对应插件，再基于插件扩展业务；禁止手写 HTTP 路由分发、Redis 队列消费、Cron 表达式解析等插件已提供的能力。
2. **禁止手抄配置**：插件配置一律来自 `vendor:publish` 发布的 `config/<插件>/*.php`，**禁止**自己新建同名配置文件或凭记忆写配置项。改配置优先改 `.env` 环境变量。
3. **发布会覆盖**：`vendor:publish` 为**强制覆盖**（`$overwrite = true`）。提醒用户：插件升级后重新发布会覆盖已修改的 `config/`、`support/`、`app/` 文件。
4. **进程统一注册**：插件进程优先注册到 `AppCommand::$process`，由 `php gaia app` 统一管理；仅「独立部署/独立伸缩」场景才用插件自带的 `bin/xxx.php`。**同一进程不要两处都启动**，否则端口冲突。
5. **插件代码同样受常驻内存红线约束**：`ORM::register(true)`、`CacheService` 保活、`gaia-queue` 消费进程内部都会注册 `Timer`，自定义 Process 中如调用它们，仍需在 `$worker->onWorkerStop` 闭包中做清理。
6. **消费者/任务类禁止吞异常**：`consume()` / `handler()` 不要 try-catch 后返回字符串——框架已兜住异常（`QueueClient` 按 `max_attempts` 重试、crontab `Task` 记录异常），吞掉会把失败伪装成成功。失败三分法：成功返字符串；临时失败（超时、SMTP 拒收）让异常自然外抛；永久失败（参数非法、模板缺失）先记 error 日志再 `throw new \Workerman\RedisQueue\UnretryableException(...)`。消息体只传业务 ID，消费必须幂等。
7. **命名空间来自 composer**：`vendor:publish` 的参数 = 插件 `composer.json` 中 `autoload.psr-4` 的 key（去掉尾部反斜杠），例如 `mon\http`、`gaia\queue`。不确定时读插件包的 `src/Install.php` 顶部 `namespace`。

### 规则 12：代码简洁与可读性【强制】

> 目标：让开发人员一眼看懂代码。**简洁不等于删掉必要校验**，而是不写重复、无效、绕弯的代码。

| 要求 | 禁止 | 推荐 |
|------|------|------|
| 不过度验证 | 对已声明 `array` 的参数再判 `!is_array()`；验证器已校验必填/类型/范围后又重复判空/判类型 | 信任参数类型、验证器、Schema 的校验结果 |
| 精简条件 | `isset($data['x']) && !empty($data['x'])`；恒真/不可达分支 | `!empty($data['x'])`（`0` 合法时用 `isset`/`array_key_exists`）；删除无效分支 |
| 不过度封装 | 仅转调下层方法的透传包装；单次调用也强行抽 helper；为假设需求预留抽象 | 无接口契约/横切逻辑时不包装；逻辑重复 ≥2 次再提取公共方法 |
| 消除重复 | 同类字段逐项复制粘贴；同一查询执行两遍 | 数组循环处理同类字段；一次查询复用结果 |
| 可读性 | 深层嵌套、无意义命名、死代码、注释掉的代码、`$$变量`、`eval` | 早返回、嵌套 ≤3 层、方法建议 ≤80 行、命名直白、注释解释「为什么」 |
| 配置约定 | 业务代码硬编码配置值，或反复质疑配置值 | 走项目统一配置入口，配置值以 `config/` 与 `.env` 为准，调整前先确认 |

**必须保留的校验**（不属于过度验证）：写入结果/受影响行数校验、事务回滚、并发控制、库存/金额/状态流转/权限等业务不变量、外部输入与系统边界校验。

**正例**：

```php
// 验证器已校验，直接使用
$data = $this->validate()->data($data)->scope('add')->checked();
$price = bcadd((string)$data['price'], '0', 4);

// 重复 ≥2 次的字段组装才抽公共方法
$updateData[] = ['id' => $id] + $this->buildRow($item, $adminID);
```

**反例**：

```php
// ❌ 参数已是 array，is_array 恒真
if (!is_array($rows)) { throw new BusinessException('导入数据不能为空'); }

// ❌ 仅转调下层方法的透传包装
protected function isReadonly(string $sql): bool
{
    return $this->dbService()->isReadonly($sql);
}
```

> 详细规则与正反例见 [references/code-development-spec.md](references/code-development-spec.md) 第 3.8 节。

---

## 🧱 标准骨架代码（唯一事实源：assets/）

**骨架代码只维护一份**，全部放在 [assets/](assets/) 目录，本文档不再复制代码。生成代码时先读对应模板，替换占位符（`{{NAME}}` `{{MODULE}}` `{{DESC}}` `{{DATE}}` `{{TABLE}}` `{{LISTEN}}` `{{PREFIX}}` `{{ENTITY}}` `{{CONFIG_KEY}}` 等）后落位。

| 场景 | 模板 | 落位 |
|------|------|------|
| HTTP 控制器 | [assets/http-controller.php](assets/http-controller.php) | `app/http/controller/[端]/[模块]/XxxController.php` |
| 路由定义 | [assets/route-file.php](assets/route-file.php) | `app/http/routes/[端].php`（端内模块子文件亦可） |
| HTTP 中间件 | [assets/http-middleware.php](assets/http-middleware.php) | `app/http/middleware/[端]/XxxMiddleware.php` |
| Dao | [assets/dao.php](assets/dao.php) | `app/dao/[模块]/XxxDao.php` |
| Validate | [assets/validate.php](assets/validate.php) | `app/validate/[模块]/XxxValidate.php` |
| 枚举 | [assets/enum.php](assets/enum.php) | `app/contract/enum/XxxEnum.php` |
| Service | [assets/service-skeleton.php](assets/service-skeleton.php) | `app/service/XxxService.php` |
| 队列消费者 | [assets/queue-consumer.php](assets/queue-consumer.php) | `app/queue/XxxQueue.php` |
| 定时任务 | [assets/crontab-task.php](assets/crontab-task.php) | `app/crontab/XxxTask.php` |
| Process（纯进程） | [assets/process-skeleton.php](assets/process-skeleton.php) | `app/process/XxxProcess.php` → 注册 `AppCommand::$process` |
| Process（集成插件能力） | [assets/process-plugin.php](assets/process-plugin.php) | 同上，含 `ORM::register(true)` 等初始化 |
| Command | [assets/command-skeleton.php](assets/command-skeleton.php) | `app/command/XxxCommand.php` |
| Config | [assets/config-skeleton.php](assets/config-skeleton.php) | `config/[插件]/xxx.php`（插件配置优先 `vendor:publish` 发布） |

**模板之外的硬约束**（模板里已体现的以模板为准）：

- **Controller**：继承 `support\http\Controller`，基类提供 `success($msg, $data)` / `error($msg)` / `text()` / `json()` / `file()` / `download()` / `fetch()` / `validate()`；路由参数按**参数名**注入，类型化对象参数由容器解析。
- **路由**：禁止写进 `support/http/Route.php`（该文件只做 `Route::load(APP_PATH . '/http/routes')`）；端内按模块拆子文件时由端路由文件自行加载；分组、中间件与 RBAC 写法以具体项目为准（项目内的路由分组/鉴权细则由其项目 skill 约定）。
- **Dao**：`$table` 不含前缀，`$connection` 留空走默认连接，`$allow` 限定可写字段；`use Instance`，对外 `XxxDao::instance()`。
- **Validate**：规则名取自 `mon\util\Validate`（`required` / `isset` / `id` / `int` / `num` / `str` / `money` / `maxLength:N` / `min:N` / `max:N` / `in:0,1` / `array` / `arrayCheck:required,id` / `bool` / `date` / `day`）；`length:N` 是**定长**校验，不要写 `length:1,50`；场景名统一 `{动作}_{实体}`。
- **Enum**：纯 `enum`（不声明 `: int` / `: string`），实现 `EnumTransform`，取值走 `value()`、文案走 `text()`；`use` 引入 `InvalidArgumentException` 与 `app\contract\interface\EnumTransform`。
- **Service**：**优先** `use Instance`（不强制），构造函数 `protected`；调用 `XxxService::instance()->xxx()`。
- **Process**：`$processConfig` **必须无类型**（父类 `gaia\Process` 无类型，加 `array` 会 Fatal Error），`listen` 必填（内部进程用 `tcp://0.0.0.0:0`）；清理逻辑写在类上 `onWorkerStop()` 方法 **或** `onWorkerStart` 中注册的 `$worker->onWorkerStop` 闭包（二选一，勿混用）；Timer 必须保存 ID 并 `Timer::del`；进程必须注册到 `AppCommand::$process`。
- **Command**：`$defaultName` / `$defaultDescription` / `$defaultGroup` **必须声明为 `protected static mixed`**（父类 `mon\console\Command` 为 `mixed`，未声明类型或加 `string` 会 Fatal Error，同时兼容 TypePHP 编译）；`execute()` 内业务委托 Service。
- **日志**：统一 `Logger::instance()->channel()->info('msg' . $ctx)`，禁止 `Logger::info()` 静态式、`echo`、`file_put_contents`。

> 模板自检：`php skills/gaia/scripts/test-templates.php`（替换占位符后逐个 `php -l`）。

---

## ⚠️ Windows vs Linux 差异

| 场景 | Linux | Windows |
|------|-------|---------|
| 启动方式 | `php gaia app start`（前台）/ `php gaia app start -d`（守护） | **只能** `php gaia app`：不支持 `start`/`stop`/`reload`/`status`，启动即 `Gaia::runWin()` 用 `proc_open` 拉起 `runtime/gaia/windows/start_*.php` |
| 热重载 | `php gaia app reload`（改代码后必须执行） | **自动**：`runWin()` 每秒调 `Monitor::checkAllFilesChange()`，`.php` 变更且 `php -l` 通过就 `taskkill /F /T /PID` 后重启子进程，无需手动 reload |
| 停止 | `php gaia app stop` | **`Ctrl+C`** 结束前台进程（没有 stop 指令） |
| 守护进程 | 支持 `-d` 参数 daemon 模式 | 不支持 `-d`，Windows 下为前台运行（可借助 WinSW/NSSM 注册为系统服务） |
| 路径分隔符 | 直接 `/` | **必须**用 `DIRECTORY_SEPARATOR`，禁止硬编码 `/` 或 `\` |
| 进程管理 | `posix_kill` / `Worker::stopAll()` | `proc_open` + `taskkill /F /T /PID` |

---

## ✅ 交付前检查清单

**代码写完后必须逐项确认**：

**目录与分层**：

- [ ] 所有业务文件都在 `app/` 下，未在 `support/` 写业务代码
- [ ] 文件落位符合「目录结构 / 落位决策表」（Controller、Dao、Validate、Enum、Exception 各归其位）
- [ ] 命名空间与目录层级完全一致（含模块子目录，如 `app\dao\[模块]\`）
- [ ] 依赖方向无反向：controller 可直连 service / dao / model；dao 不依赖 service，service 不依赖 http/* 与 process
- [ ] 路由写在 `app/http/routes/*.php`，未写进 `support/http/Route.php`
- [ ] `Dao` / `Validate` / `Enum` 等按模块放在对应子目录

**基础规范**：

- [ ] 每个新文件都有 `declare(strict_types=1);`
- [ ] Service 类优先使用 `use Instance` 单例 trait（不强制，未使用需能说明理由）
- [ ] Dao 类使用 `use Instance`，对外通过 `XxxDao::instance()` 调用
- [ ] Process 类的 `$processConfig` 为**无类型**声明，且 `listen` 不为空（内部进程可用 `tcp://0.0.0.0:0`）
- [ ] Command 的 `$defaultName` / `$defaultDescription` / `$defaultGroup` 为 **`protected static mixed`** 声明（父类为 `mixed`，兼容 TypePHP 编译）
- [ ] 关闭清理写在类上的 `onWorkerStop()` 方法 **或** `onWorkerStart` 中注册的 `$worker->onWorkerStop` 闭包中（二者不混用）；Timer 已 `Timer::del`、长连接已 close
- [ ] 新进程已在 `AppCommand::$process` 注册（与 `bin/xxx.php` 二选一）
- [ ] 无静态属性存请求状态
- [ ] 回调方法（`onMessage` 等）业务逻辑外层有 `try-catch(\Throwable $e)`
- [ ] 日志用 `Logger::instance()->channel()->info/error/warning(...)`（字符串拼接上下文），没有 `Logger::info()` 静态式、`echo` 或 `file_put_contents`
- [ ] 异常消息包含上下文
- [ ] 无对已声明类型、验证器/Schema 已覆盖字段的重复校验；无恒真/不可达分支
- [ ] 无仅透传下层方法的包装方法；重复 ≥2 次的逻辑已提取公共方法；同一数据未重复查询
- [ ] 必要的写结果、事务、并发、库存/金额、状态、权限、系统边界校验仍保留
- [ ] 配置读取走统一入口，未硬编码配置值，未在业务代码中质疑配置值
- [ ] 运行 `php skills/gaia/scripts/lint.php` 通过

**使用了插件时额外确认**：

- [ ] 插件已执行 `composer require` + `php gaia vendor:publish <命名空间>`，配置来自发布文件而非手写
- [ ] 插件进程只在一处启动（`bin/xxx.php` 或 `AppCommand::$process`，不重复）
- [ ] 队列消费者实现 `gaia\queue\ConsumerInterface` 且放在 `app/queue/`，四方法 `connection()`/`queue()`/`describe()`/`consume($data)` 齐全，可选钩子 `onConsumeFailure`/`onConsumeSuccess` 已补业务上下文
- [ ] 队列失败三分法：成功返字符串、临时失败让异常抛出、永久失败记日志后抛 `UnretryableException`；`consume()` 未 try-catch 吞异常，消费逻辑幂等
- [ ] 定时任务类放在 `app/crontab/`，入口方法 `handler()`，起止打 `info` 日志；未用 try-catch 吞异常（调度进程已记录）
- [ ] 常驻内存进程用到 ORM 时调用了 `ORM::register(true)`；用到 HTTP 时注册了 `ORMMiddleware`
- [ ] 已提醒用户 `vendor:publish` 会覆盖已修改的 `config/` / `support/` / `app/` 文件

---

## 📚 详细规范参考

完整开发规范（目录结构图、命名规范、分层模型、Workerman 常驻内存红线、Code Review Checklist）：

→ [references/code-development-spec.md](references/code-development-spec.md)

插件完整用法（安装/发布/配置项/API 清单/常驻内存注意事项/典型场景）：

→ [references/plugins.md](references/plugins.md)

插件代码模板（队列消费者、定时任务、Dao、HTTP 控制器、HTTP 中间件、Gateway 事件）：

→ [assets/](assets/)

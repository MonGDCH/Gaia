<?php
declare(strict_types=1);

namespace app\crontab;

use mon\log\Logger;

/**
 * {{NAME}} 定时任务处理器
 *
 * 异常处理：调度进程（gaia-crontab 的 Task.php）已对 handler() 包了 try-catch 并记录异常，
 * 这里不要再包一层 try-catch，更不要 catch 后 return 掉——那会把失败伪装成成功。
 *
 * @author Mon <985558837@qq.com>
 * @version 1.0.0 {{DATE}}
 */
class {{NAME}}Task
{
    /**
     * 执行定时任务
     *
     * 入口方法默认 handler，可在 config/crontab/job.php 中用 `Class@method` 指定其他方法
     *
     * @return mixed
     */
    public function handler()
    {
        $start = microtime(true);
        Logger::instance()->channel()->info('{{NAME}} Task Start');

        // TODO: 业务逻辑，委托给 Service 处理；数据量大时用 chunk() 分批，禁止全表加载

        Logger::instance()->channel()->info('{{NAME}} Task End, cost=' . round(microtime(true) - $start, 3) . 's');

        return '{{NAME}} Task done';
    }
}

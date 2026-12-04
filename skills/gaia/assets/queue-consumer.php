<?php
declare(strict_types=1);

namespace app\queue;

use Throwable;
use mon\util\Instance;
use mon\log\Logger;
use gaia\queue\ConsumerInterface;
use support\queue\QueueService;
use Workerman\RedisQueue\UnretryableException;

/**
 * {{NAME}} 消息队列消费者
 *
 * 失败三分法（框架 QueueClient 已对回调 try-catch，不要在 consume() 里自行吞异常）：
 * ① 成功：返回字符串（如 'ok: ' . $id）
 * ② 临时失败（网络超时、SMTP 拒收）：让异常自然抛出，框架按 max_attempts 重试
 * ③ 永久失败（参数非法、模板缺失）：先记 error 日志，再 throw UnretryableException，直接进 failed 不重试
 *
 * @author Mon <985558837@qq.com>
 * @version 1.0.0 {{DATE}}
 */
class {{NAME}}Queue implements ConsumerInterface
{
    use Instance;

    /**
     * 使用的队列连接配置名，对应 config/queue/queue.php 的 connections
     *
     * @return string
     */
    public function connection(): string
    {
        return 'default';
    }

    /**
     * 监听的队列名
     *
     * @return string
     */
    public function queue(): string
    {
        return '{{QUEUE_NAME}}';
    }

    /**
     * 队列描述信息
     *
     * @return string
     */
    public function describe(): string
    {
        return '{{DESCRIBE}}';
    }

    /**
     * 消费处理
     *
     * 消息体只传业务 ID，消费时必须回查数据库并保证幂等（重复投递不得产生重复数据）
     *
     * @param mixed $data 消息数据
     * @return mixed
     */
    public function consume($data)
    {
        $id = intval($data['id'] ?? 0);
        if ($id <= 0) {
            // 永久失败：先记日志再抛不可重试异常（UnretryableException 路径不会触发 onConsumeFailure）
            Logger::instance()->channel()->error('{{NAME}} 队列消息体非法：' . json_encode($data));

            throw new UnretryableException('{{NAME}} 队列消息体非法，缺少 id');
        }

        // TODO: 业务逻辑，委托给 Service 处理
        // 例：$affected = {{NAME}}Dao::instance()->where('id', $id)->where('status', 0)->update(['status' => 1]);
        //     if ($affected === 0) { return 'already processed: ' . $id; }

        return 'ok: ' . $id;
    }

    /**
     * 投递消息（便捷方法，可选）
     *
     * @param array $data 消息数据
     * @param integer $delay 延迟执行秒数
     * @return boolean
     */
    public function sendQuery(array $data = [], int $delay = 0): bool
    {
        return QueueService::syncSend($this->queue(), $data, $delay, $this->connection());
    }

    /**
     * 消费失败回调（可选，框架按 method_exists 调用）
     *
     * 框架只记 (string)$e，这里补业务上下文（单号、消息摘要、尝试次数）
     *
     * @param Throwable $e
     * @param array $package
     * @return mixed
     */
    public function onConsumeFailure(Throwable $e, array $package)
    {
        Logger::instance()->channel()->error('{{NAME}} 队列消费失败：' . $e->getMessage() . '，queue=' . ($package['queue'] ?? '') . '，attempts=' . ($package['attempts'] ?? 0));
    }

    /**
     * 消费成功回调（可选，框架按 method_exists 调用）
     *
     * @param mixed $result
     * @param array $package
     * @return void
     */
    public function onConsumeSuccess($result, array $package)
    {
        Logger::instance()->channel()->info('{{NAME}} 队列消费成功：' . (string) $result . '，queue=' . ($package['queue'] ?? ''));
    }
}

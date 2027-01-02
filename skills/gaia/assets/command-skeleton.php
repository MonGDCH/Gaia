<?php
declare(strict_types=1);

namespace app\command;

use mon\console\Input;
use mon\console\Output;
use mon\console\Command;

/**
 * {{NAME}} 指令
 *
 * @author Mon <985558837@qq.com>
 * @version 1.0.0 {{DATE}}
 */
class {{NAME}}Command extends Command
{
    // 父类 mon\console\Command 同名属性为 protected static mixed，子类必须同样声明 mixed（兼容 TypePHP 编译）
    protected static mixed $defaultName = '{{DEFAULT_NAME}}';
    protected static mixed $defaultDescription = '{{DESCRIPTION}}';
    protected static mixed $defaultGroup = 'app';

    /**
     * 执行指令
     *
     * @param Input $input
     * @param Output $output
     * @return int
     */
    public function execute(Input $input, Output $output): int
    {
        // 委托给 Service，不要直接写业务逻辑
        return $output->write('Done.');
    }
}

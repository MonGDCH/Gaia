<?php

declare(strict_types=1);

namespace app\contract\enum;

use InvalidArgumentException;
use app\contract\interface\EnumTransform;

/**
 * {{DESC}} 枚举
 *
 * 枚举统一为「纯 enum」（不声明 backing type）+ 实现 EnumTransform，
 * 取值走 value()、文案走 text()，禁止写成 enum XxxEnum: int 后用 $case->value
 *
 * @author Mon <985558837@qq.com>
 * @version 1.0.0 {{DATE}}
 */
enum {{NAME}}Enum implements EnumTransform
{
    /** 禁用 */
    case Status_Disable;

    /** 启用 */
    case Status_Enable;

    /**
     * 获取枚举值
     *
     * @return integer
     */
    public function value(): int
    {
        return match ($this) {
            self::Status_Disable => 0,
            self::Status_Enable => 1,
            default => throw new InvalidArgumentException('无效的枚举类型值'),
        };
    }

    /**
     * 获取枚举描述
     *
     * @return string
     */
    public function text(): string
    {
        return match ($this) {
            self::Status_Disable => '禁用',
            self::Status_Enable => '启用',
            default => throw new InvalidArgumentException('无效的枚举类型值'),
        };
    }

    /**
     * 获取状态映射
     *
     * @return array
     */
    public static function getStatusMap(): array
    {
        return [
            self::Status_Disable->value() => self::Status_Disable->text(),
            self::Status_Enable->value() => self::Status_Enable->text(),
        ];
    }
}

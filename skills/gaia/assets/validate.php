<?php

declare(strict_types=1);

namespace app\validate\{{MODULE}};

use mon\util\Validate;

/**
 * {{DESC}} 验证器
 *
 * @author Mon <985558837@qq.com>
 * @version 1.0.0 {{DATE}}
 */
class {{NAME}}Validate extends Validate
{
    /**
     * 验证规则
     *
     * 规则名取自 mon\util\Validate：required / isset / id / int / num / str / money /
     * maxLength:N / min:N / max:N / in:0,1 / array / arrayCheck:required,id / bool / date / day
     * 注意：length:N 是「定长」校验（getLength($value) == N），不要写成 length:1,50
     *
     * @var array
     */
    public $rule = [
        'id'      => ['required', 'id'],
        'ids'     => ['required', 'array', 'arrayCheck:required,id'],
        'title'   => ['required', 'str', 'maxLength:200'],
        'code'    => ['required', 'str', 'maxLength:50'],
        'qty'     => ['required', 'int', 'min:0'],
        'amount'  => ['isset', 'money', 'min:0'],
        'status'  => ['required', 'int', 'min:0'],
        'remark'  => ['isset', 'str', 'maxLength:250'],
    ];

    /**
     * 错误提示
     *
     * @var array
     */
    public $message = [
        'id'     => '参数异常',
        'ids'    => '请选择要操作的数据',
        'title'  => '名称格式错误',
        'code'   => '编码格式错误',
        'qty'    => '数量格式错误',
        'amount' => '金额格式错误',
        'status' => '状态值错误',
        'remark' => '备注最多 250 字',
    ];

    /**
     * 验证场景
     *
     * 场景名统一 {动作}_{实体}，如 add_brand / edit_brand / save_compose
     *
     * @var array
     */
    public $scope = [
        // 新增
        'add_{{ENTITY}}'  => ['title', 'code', 'qty', 'amount', 'status', 'remark'],
        // 编辑
        'edit_{{ENTITY}}' => ['id', 'title', 'code', 'qty', 'amount', 'status', 'remark'],
    ];
}

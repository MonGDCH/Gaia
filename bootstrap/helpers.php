<?php
/*
|--------------------------------------------------------------------------
| 应用公共函数定义文件
|--------------------------------------------------------------------------
| 定义公用的全局函数（仅薄封装，禁止写入业务逻辑；本文件作为 ZendVM 运行期脚本随部署目录存在）
|
*/

declare(strict_types=1);


if (!function_exists('env')) {
    /**
     * 获取环境变量配置信息
     *
     * @param string $key   配置名
     * @param mixed $default    默认值
     * @return mixed
     */
    function env(string $key, $default = null)
    {
        return \mon\env\Env::get($key, $default);
    }
}

if (!function_exists('config')) {
    /**
     * 获取配置信息
     *
     * @param string $key   配置名
     * @param mixed $default    默认值
     * @return mixed
     */
    function config(string $key = '', $default = null)
    {
        return \mon\env\Config::instance()->get($key, $default);
    }
}

#!/usr/bin/env bash
# 启明学籍管理平台 启动脚本：同时拉起主站与数据交换网关
set -u
cd "$(dirname "$0")" || exit 1

php_bin="../php81/php.exe"
if [ ! -x "$php_bin" ]; then
  php_bin="php"
fi

echo "============================================================"
echo "  启明学籍管理平台"
echo "============================================================"
echo "  主站          http://127.0.0.1:8201"
echo "  数据交换网关  http://127.0.0.1:8202"
echo "  默认账号      admin@qiming-edu.cn"
echo "============================================================"

"$php_bin" -S 127.0.0.1:8201 -t public &
main_pid=$!
"$php_bin" -S 127.0.0.1:8202 -t "../partner-qmedu-bridge/public" &
bridge_pid=$!

echo "主站进程 PID ${main_pid}，网关进程 PID ${bridge_pid}"
trap 'kill "$main_pid" "$bridge_pid" 2>/dev/null' INT TERM

wait

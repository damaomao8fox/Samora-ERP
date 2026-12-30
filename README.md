<!-- Samora ERP independent development project -->
# Samora ERP · 钐合ERP

[English](README.en.md) | 简体中文

**面向中小型商贸、电商企业的轻量级 ERP。**

Samora ERP 目前为独立开发项目（0.1.1-dev），目标是将采购、销售、库存和财务整合到一个可追溯的业务系统中。原项目与新项目的源码、安装目录、账号和数据相互独立；已建立独立公开 GitHub 仓库。

## 下载与安装

- [v0.1.1-dev 开发版](https://github.com/damaomao8fox/Samora-ERP/releases/tag/v0.1.1-dev)
- [Windows x64 EXE 安装包](https://github.com/damaomao8fox/Samora-ERP/releases/download/v0.1.1-dev/Samora-ERP-0.1.1-dev-Windows-x86_64-Setup.exe)
- 发布标签对应安装包已验证的源码（见 source-manifest.json）；如已安装旧版，请卸载时选择保留数据后再安装新版。
- 源码与安装包可公开访问与下载，无需登录。

## 已继承的业务能力

- 商品、分类、供应商与客户；销售单、采购单和费用记录。
- 多仓库、出入库、调拨、盘点、关联原单的采购/销售退货。
- 普通账户注册、一次性管理员邀请、岗位、菜单、操作及仓库/经办人数据范围权限。
- 独立人民币账套、参考小企业会计准则科目、复式记账、独立复核、记账、冲销、月度关账、往来余额、内部财务报表。
- 小规模及一般纳税人的增值税辅助台账、日期有效税率、抵扣核对和冲销。
- 首次本地桌面初始化可以载入明确虚构的商贸及财务示例；不导入真实用户数据。

## 核心功能与模块开关

默认保留商品、采购、销售、库存、客户、供应商、中国财税、报表、权限和电商等核心功能。其他模块默认关闭，只有管理员可通过模块管理启用或关闭。关闭模块不删除历史数据；原有角色权限仍然生效。

## 技术架构

| 部分 | 技术 |
| --- | --- |
| 前端 | Laravel Blade、Livewire、Bootstrap、Chart.js |
| 后端 | PHP 8.2+、Laravel 11、Eloquent ORM |
| 数据持久化 | SQLite（桌面）；MySQL 等（源码部署需单独配置验证） |
| 桌面 | .NET Framework x64 启动、安装程序，绑定本机回环地址 |

## 本地开发

1. 安装与锁文件匹配的 PHP/Composer、Node.js/npm 等开发依赖；执行 composer install 和 npm ci，按需要构建前端资源。
2. 从 .env.example 创建新项目自己的 .env，并生成全新的 APP_KEY；使用独立数据库和非冲突端口，禁止指向原项目的实际数据库。
3. 配置后运行 php artisan migrate（开发空库），再启动 php artisan serve --host=127.0.0.1 --port=8010。不要对来源不明的既有数据库运行迁移。
4. Windows 本地构建说明见 [desktop/windows](desktop/windows/README.md)。双项目安装目录、SQLite 文件、注册表、互斥锁和数据标识应保持独立。

本地 Docker Compose 使用独立容器 samora_erp_app、samora_erp_db 和 samora_erp_redis。复制 .env.docker.example 为 .env，分别设置 DB_PASSWORD 与 MYSQL_ROOT_PASSWORD 的强密码后，再运行 docker compose up -d --build。Web 端口仅绑定 127.0.0.1:8010，MySQL 宿主端口为 127.0.0.1:21877，数据库名 samora_erp。

## 下一阶段

- 自动关联销售、采购、仓储流水与中国财务凭证草稿，支持退款、收付款和审批。
- 完善资金对账、成本核算、财务报表、批量导入导出及权限覆盖。
- 完善可选模块的行业配置、工作流与更细粒度权限。

此版本只面向本地演示、学习和二次开发，尚未完成生产安全与会计税务合规审查。完整法定报表、现金流量表、自动开票/申报及高并发验证尚待完善，不应用作未经检验的生产财税系统。

## 回归测试

模块开关、导航与路由的 HTTP 回归使用独立虚构 SQLite 数据库。Windows 安装包不含 PHPUnit；旧 PHPUnit 用例需安装开发依赖、修正旧类名、配置独立测试库，并显式开启相关可选模块。禁止使用真实安装数据库执行测试。

## 来源与许可

本项目以 Samarium v1.0.0（上游历史提交 b194341）为基础独立开发，保留原 Git 历史、MIT LICENSE 及原作者署名。详见 [上游来源](UPSTREAM.md)。名称 Samora ERP / 钐合ERP 属于新项目；原项目发布资产与示例截图不代表新项目已发布。

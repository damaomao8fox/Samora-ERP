# Samarium - 企业经营管理系统

[English](README.en.md) | 简体中文

<div align="center">

[![版本: v1.0.0](https://img.shields.io/badge/Version-v1.0.0-green.svg)](https://github.com/damaomao8fox/samarium/releases/tag/v1.0.0)
[![开源协议: MIT](https://img.shields.io/badge/License-MIT-green.svg)](https://opensource.org/licenses/MIT)
[![PHP](https://img.shields.io/badge/PHP->=8.2-777BB4?logo=php&logoColor=white)](https://php.net/)
[![Laravel](https://img.shields.io/badge/Laravel-Framework-FF2D20?logo=laravel&logoColor=white)](https://laravel.com/)
[![MySQL](https://img.shields.io/badge/MySQL->=8.0-4479A1?logo=mysql&logoColor=white)](https://mysql.com/)
[![Docker](https://img.shields.io/badge/Docker-Ready-2496ED?logo=docker&logoColor=white)](https://docker.com/)

**面向小型企业的轻量级 ERP 系统，正在持续开发与完善。**

[Windows 安装包](#windows-x64-安装包) • [快速开始](#快速开始) • [现有功能](#现有功能) • [安装](#安装) • [参与贡献](#参与贡献)

![简体中文工作台截图](screenshots/dashboard-zh_CN.png)

*0.9.6-zh2 真实中文工作台（独立演示数据库，无真实业务数据）。*

</div>

---

## 关于 Samarium

Samarium 是一套仍在开发中的企业经营管理系统，旨在帮助小型企业在同一个平台处理开票、库存和客户管理等基础经营事务。许多功能仍在完善，但对于简单的业务需求，已经具备一定实用性。

项目最初是一个学习练习，后来逐渐发展为可帮助有基础经营管理需求、又不想承担企业级解决方案复杂度和成本的用户的工具。本仓库保留 [原项目](https://github.com/shyamsitaula/samarium) 的 MIT 协议和历史，并提供简体中文本地化。

## 最新版本：v1.0.0

[查看发布说明与下载安装包](https://github.com/damaomao8fox/samarium/releases/tag/v1.0.0)

- 中文本地经营演示版：库存、采购、销售、客户和供应商、财务及权限管理。
- 普通账号自助注册；管理员需通过邮箱绑定一次性邀请注册。
- 多仓库、出入库、调拨、盘点及关联原始单据的采购/销售退货。
- 岗位、菜单、操作及仓库/经办人数据范围限制。
- 独立人民币财务账套：小企业准则科目、借贷凭证、独立复核、记账、冲销及月度结账；一般及小规模纳税人的增值税辅助台账。
- 首次 Windows 安装提供虚构商贸业务及两套人民币财务演示账套；旧版保留数据升级会先备份。
- 当前为本地教学、面试和二次开发版本。业务单据与中国财务模块尚未全自动联动，法定报表、现金流量表、税务申报和完整安全审计仍待完善。

## Windows x64 安装包

1. 从 [v1.0.0 Release](https://github.com/damaomao8fox/samarium/releases/tag/v1.0.0) 下载 **Samarium-ZH-1.0.0-Windows-x86_64-Setup.exe**。
2. 如已安装旧版中文桌面程序，请先卸载；若需要保留账号和业务数据，卸载时选择保留数据。
3. 双击安装包，按提示完成安装。首次启动时创建管理员账号，程序会在本机浏览器中打开中文界面。

安装包包含 PHP 8.3 x64、应用及 SQLite 所需组件，无须单独配置 PHP、Node.js 或 MySQL。应用仅监听本机回环地址，适用于本地体验与二次开发测试，不建议直接作为公网生产服务。桌面版数据独立保存在用户的本地应用数据目录中（`%LOCALAPPDATA%\SamariumERP\ChineseDesktop`）；升级前建议备份。安装包未做代码签名，请从此仓库的 Release 下载并核对 SHA-256 校验值。

v1.0.0 的 Windows 启动器、安装器、数据库升级与虚构演示数据源码见 [desktop/windows](desktop/windows/README.md)。发布资产附 SHA-256 校验文件。

## 注册普通账户与管理员账户

首次使用 Windows 桌面版时，仍由安装向导创建第一个管理员。之后，普通用户可以自行注册；新增管理员需要一位已有管理员发出邀请。

| 用途 | 操作 |
| --- | --- |
| 注册普通账户 | 在登录页点 **注册账户**，选择 **普通账户**，填写姓名、邮箱和密码。注册完成后可进入个人中心，不能进入 ERP 管理工作台。 |
| 邀请管理员 | 已验证的管理员登录后，进入 **用户管理 → 邀请管理员**，填写受邀人的邮箱。立即复制页面上显示的一次性邀请码，私下交给对方；系统不会自动发送邀请码。 |
| 注册管理员账户 | 受邀者在同一套 Samarium 的注册页选择 **管理员账户**，用受邀邮箱和邀请码完成注册。邀请码限该邮箱使用，24 小时内有效，成功使用一次后失效。 |

桌面版仅在本机运行，账户保存在这台电脑上，无需收取验证邮件。在同一台电脑上演示两种账户时，可以用浏览器的无痕窗口打开注册页，保留原管理员的登录状态。自行部署的网页版仍需配置邮件服务，注册者通过邮件验证后才能使用受保护页面。

**版本说明：** v1.0.0 安装包包含上述注册流程；历史 v0.9.6-zh2 安装包不包含。更新源码部署时，先备份数据库并执行 php artisan migrate --force。

## 现有功能

### 中国财务与增值税（演示开发版）

新增 **中国财务账套** 和 **中国增值税** 两个管理员入口。新账套以人民币按分保存金额，准则标识与纳税人类别独立维护，既有业务单据、旧会计账簿、用户及库存数据不自动转换。创建账套前应确认核算主体、适用准则和起账期间。

- 总账采用借贷复式记账，凭证经过制单、独立复核、记账；结账后不能改写历史，已记账凭证更正需走冲销流程。业务单据可作为手工编制凭证的依据，不会自动形成第二份账。
- 提供试算平衡、科目明细、往来余额、简化资产负债表与利润表（内部管理视图）；现金流量表、完整法定报表、完整期末结转与各类税费尚待完善。
- 新装演示版预置两个虚构人民币账套（小规模、一般纳税人），含期初及模拟赊销草稿和各自增值税台账。没有伪造复核账号，没有自动记账；使用现有管理员邀请码注册第二名管理员后方可共同演示。保留数据升级不会自动导入示例账套或改写历史金额。
- 增值税台账区分小规模及一般纳税人、含税和不含税金额、销项及可抵扣进项；税率规则含适用期，优惠资格、发票类型、抵扣条件需要人工核实。税务台账不等于总账，也不直接开票、报税或缴税。
- 法规参考：[财政部《小企业会计准则》及附录](https://kjs.mof.gov.cn/zhengcefabu/201111/t20111107_605525.htm)、[《中华人民共和国增值税法》](https://shanghai.chinatax.gov.cn/sjtax/ztzl/yshj/ldjj/202412/t474700.html)、[增值税法实施条例](https://www.mee.gov.cn/zcwj/gwywj/202512/t20251231_1139498.shtml)、[2026 年增值税优惠政策衔接公告](https://szs.mof.gov.cn/zhengcefabu/202601/t20260131_3983036.htm)。
- 将来扩展企业会计准则时，应通过独立标准与科目映射、余额转换、调整凭证和历史期间保留进行迁移，而非简单切换。参考[《企业会计准则第38号——首次执行企业会计准则》](https://kjs.mof.gov.cn/zt/kjzzss/kuaijizhunzeshishi/200806/t20080618_46243.htm)。
- 目前是教学、面试及二次开发用途的财务基础模块，未完成注册会计师或税务专业审查，不能直接替代法定财务报告、合规开票和纳税申报。正式生产前需要审计、核算政策及税务规则完整复核。

### 岗位与细粒度权限

管理员可进入 **用户管理 → 岗位权限** 配置仓管、销售查询、采购查询、财务查询、退货经办等岗位，并为普通账户分配一个或多个有效岗位。

- **岗位**：配置、启用或停用岗位；可随时给普通账户分配和撤销岗位，不会改变账户的基础管理员/普通身份。
- **菜单**：仓库、退货、销售单、采购单、费用单的授权业务菜单按岗位显示；无岗位的普通用户仍可访问自己的账户页面。
- **操作**：新建仓库、入库、出库、调拨、盘点、办理退货可单独授予，且需要对应菜单权限。跨仓操作必须由同一个有效岗位同时授权两端仓库。
- **数据**：可限制为本人经办或全部单据，并限制为指定仓库或全部仓库；菜单、操作、数据范围须由同一个岗位满足，不能将不同岗位的权限拼接扩大范围。已授权的普通用户登录后进入独立岗位工作台。
- **兼容与安全边界**：已有管理员保持全权限，升级不自动授予岗位。其他尚未接入细粒度控制的旧后台功能仍仅管理员可访问；销售、采购、费用按授权提供只读查询，老业务单据统一归属默认仓，尚未提供员工岗位直接修改这些单据。此版本是本地演示/开发版，不表示全部业务模块或所有第三方依赖已通过安全审计。


### 多仓库进销存业务

登录管理员账户，进入 **库存 → 仓库与库存流水**。系统将原有库存余额迁移至默认仓库（MAIN），原始商品及历史采购、销售单据不变。

- **仓库与出入库**：建立独立仓库、查询每仓商品库存，登记入库和出库数量及业务事由。
- **调拨**：在不同仓库之间成对登记转出和转入流水，总库存不变；库存不足时拒绝调拨或出库。
- **盘点**：根据实际盘点数量调整单个仓库商品库存；如果账面数量在盘点期间已改变，系统要求重新核对。盘盈/盘亏自动记录差异。
- **退货**：从库存模块选择销售退货或采购退货，关联已完成的原始单据与商品行，核对累计可退数量；销售退货入库，采购退货出库，原始单据及价格不被覆盖。
- **库存流水**：记录经办人、仓库、变动数量、变动前后余额与来源，用于追溯；不能通过修改已登账记录纠正历史，应登记补偿操作。

现有销售、采购单据默认在 MAIN 仓记账；其他仓库可独立收发及调拨。当前为小型 ERP 基础多仓库版本，不包含完整仓库级审批、批次/序列号、成本核算和自动销售退款或财务红字凭证。退货金额仅供财务核对，收付款及财务凭证需独立处理。Windows 演示包新建数据库仍会生成虚构业务案例，已有数据库升级前会创建备份。


**注意：** 多项功能仍在开发和改进中。目前已提供：

### 基础 ERP 功能

- 基础发票生成
- 基本财务记录（收入与支出）
- 客户资料管理
- 基础库存跟踪

### 销售点（POS）

- 简单结账流程
- 基础收据生成
- 商品管理

### 网站管理

- 基础内容管理系统（CMS）
- 基本页面（关于、联系等）
- 基础内容管理

### 其他工具

- 基础任务管理
- 日历系统
- 公告栏
- 简单分析工作台

### 自定义选项

- 模块化架构（启用或禁用功能）
- 基础主题自定义
- 配置选项

## 适用人群

- 希望使用简单、免费的替代方案来降低软件成本的小型企业
- 希望参与贡献或学习基于 Laravel 的经营管理系统的开发者
- 需要基础经营管理工具、并理解该项目仍处于发展阶段的用户

## 快速开始

### 使用 Docker（推荐）

```bash
git clone https://github.com/damaomao8fox/samarium.git
cd samarium
cp .env.docker.example .env
docker-compose up --build -d

# 仅首次安装时执行
docker exec -it samarium_app npm run dev
docker exec -it samarium_app composer dump-autoload
docker exec -it samarium_app php artisan migrate
docker exec -it samarium_app php artisan key:generate
docker exec -it samarium_app php artisan storage:link
docker exec -it samarium_app php artisan db:seed

# 网站：http://127.0.0.1:8000
# 工作台：http://127.0.0.1:8000/dashboard
```

## 安装

<details>
<summary>手动安装（需要 PHP、MySQL 等）</summary>

### 环境要求

- PHP 8.2 或更高版本
- MySQL 8.0 或更高版本
- Composer
- Node.js 和 npm

### 安装步骤

```bash
git clone https://github.com/damaomao8fox/samarium.git
cd samarium
cp .env.example .env

# 创建数据库，并更新 .env 中的数据库连接配置：
# DB_DATABASE=your_database_name
# DB_USERNAME=your_username
# DB_PASSWORD=your_password

composer install
npm install
npm run dev

php artisan migrate
php artisan key:generate
php artisan storage:link
php artisan db:seed

php artisan serve
```

访问 `http://127.0.0.1:8000`。

</details>

## 配置

### 界面语言

本地化版默认采用简体中文（`zh_CN`）。在项目的 `.env` 中设置：

```dotenv
APP_LOCALE=zh_CN
```

如需恢复英文界面，改为 `APP_LOCALE=en`。更改后运行 `php artisan config:clear` 和 `php artisan view:clear`，并刷新页面。

中文语言资源位于 `lang/zh_CN.json` 和 `lang/zh_CN/`。本地化不变更业务数据、路由、权限、金额计算、币种、尼泊尔历或税务规则。用户录入的商品名称、公司名称和内容不会被自动翻译。

### 功能模块

在 `config/app.php` 中启用或禁用模块：

```php
'modules' => [
    'dashboard' => true,
    'product' => true,
    'shop' => true,
    'calendar' => true,
    'analytics' => false, // 禁用不用的功能
],
```

同一个文件中可自定义主题颜色：

```php
'app_menu_bg_color' => 'bg-dark',
'app_top_menu_bg_color' => 'bg-light',
```

## 当前限制

- 许多功能仍较基础，需要进一步完善。
- 文档有待补充。
- 部分模块尚未完成。
- 部分页面的界面和交互体验需要改进。
- 自动化测试覆盖有限。
- 性能仍有优化空间。

## 参与贡献

欢迎提交：

- **缺陷报告**：功能表现不符合预期
- **功能建议**：提出改进思路
- **代码贡献**：修复缺陷或增加功能
- **文档贡献**：完善说明
- **测试贡献**：协助发现问题

可以提交 Issue 或 Pull Request。任何细小的改进都值得感谢。

## 技术栈

- **后端**：Laravel（PHP）、Livewire
- **前端**：Bootstrap、Livewire
- **数据库**：MySQL（Web 部署）、SQLite（Windows 桌面版）
- **容器化**：支持 Docker

## 开源协议

本项目采用 [MIT License](LICENSE)，允许使用、修改和分发。保留原有作者署名及许可证。

## 说明

项目仍在发展中。虽然已经能够满足部分基础需求，但请将其视作早期阶段的软件。如果使用过程中发现问题或有建议，欢迎反馈，帮助项目变得更完善。

感谢关注 Samarium。

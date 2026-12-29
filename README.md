# Samarium - 企业经营管理系统

[English](README.en.md) | 简体中文

<div align="center">

[![版本: 0.9.6](https://img.shields.io/badge/Version-0.9.6-green.svg)](https://github.com/damaomao8fox/samarium)
[![开源协议: MIT](https://img.shields.io/badge/License-MIT-green.svg)](https://opensource.org/licenses/MIT)
[![PHP](https://img.shields.io/badge/PHP->=8.2-777BB4?logo=php&logoColor=white)](https://php.net/)
[![Laravel](https://img.shields.io/badge/Laravel-Framework-FF2D20?logo=laravel&logoColor=white)](https://laravel.com/)
[![MySQL](https://img.shields.io/badge/MySQL->=8.0-4479A1?logo=mysql&logoColor=white)](https://mysql.com/)
[![Docker](https://img.shields.io/badge/Docker-Ready-2496ED?logo=docker&logoColor=white)](https://docker.com/)

**面向小型企业的轻量级 ERP 系统，正在持续开发与完善。**

[快速开始](#快速开始) • [现有功能](#现有功能) • [安装](#安装) • [参与贡献](#参与贡献)

![原版仪表盘截图](screenshots/dashboard-screenshot-1.png)

</div>

---

## 关于 Samarium

Samarium 是一套仍在开发中的企业经营管理系统，旨在帮助小型企业在同一个平台处理开票、库存和客户管理等基础经营事务。许多功能仍在完善，但对于简单的业务需求，已经具备一定实用性。

项目最初是一个学习练习，后来逐渐发展为可帮助有基础经营管理需求、又不想承担企业级解决方案复杂度和成本的用户的工具。本仓库保留 [原项目](https://github.com/shyamsitaula/samarium) 的 MIT 协议和历史，并提供简体中文本地化。

## 现有功能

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
- **数据库**：MySQL
- **容器化**：支持 Docker

## 开源协议

本项目采用 [MIT License](LICENSE)，允许使用、修改和分发。保留原有作者署名及许可证。

## 说明

项目仍在发展中。虽然已经能够满足部分基础需求，但请将其视作早期阶段的软件。如果使用过程中发现问题或有建议，欢迎反馈，帮助项目变得更完善。

感谢关注 Samarium。

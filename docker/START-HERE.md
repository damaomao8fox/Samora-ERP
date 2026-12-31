# 钐合ERP：Linux x86_64 离线安装 / Offline Linux installation

**版本：v0.1.2-dev。** 适合在本机运行 ERP 功能演示或开发验证。包含钐合ERP应用和 MySQL 8.0 两个 Linux/amd64 镜像；启动不需要访问镜像仓库、安装 PHP、Composer 或 Node.js。需要已安装并运行的 Docker Engine、Docker Compose v2 插件，以及 `sh`、OpenSSL、GNU tar 和 sha256sum。ARM64 和公网生产部署不在本次验证范围内。

## 1. 下载、校验、导入

在 [GitHub 发布页](https://github.com/damaomao8fox/Samora-ERP/releases/tag/v0.1.2-dev) 下载下列压缩包和同名 `.sha256` 到同一目录，在 Linux 终端运行：

```sh
B=Samora-ERP-0.1.2-dev-Linux-amd64-Docker
sha256sum -c "$B.tar.gz.sha256"  # 必须显示 OK
tar -xzf "$B.tar.gz"
cd "$B"
sha256sum -c CONTENTS.sha256
docker load -i images.tar
```

`BUILD-INFO.txt` 记录了源码提交、镜像 ID 和上游数据库镜像摘要。本包不含 .env、用户资料、数据库副本或默认管理员密码。

## 2. 首次启动并创建管理员

先进入解压目录；以下命令的项目名固定为 `samora-erp-demo`。如果已部署同名项目，不要复用其数据库卷；要开启另一套独立演示，请换一个未使用的项目名、端口和凭据文件。

```sh
sh docker/init-env.sh .env.docker  # 仅首次：生成随机 APP_KEY 和两个数据库密码
docker compose -p samora-erp-demo --env-file .env.docker -f compose.yaml up -d --no-build --pull never --wait --wait-timeout 300
docker compose -p samora-erp-demo --env-file .env.docker -f compose.yaml exec app php docker/create-admin.php
```

按终端提示输入自己的姓名、邮箱和密码，再打开 **<http://127.0.0.1:8010/login>** 登录。若端口已被占用，在第一次启动前向 `.env.docker` 追加 `SAMORA_HTTP_PORT=8011` 和 `APP_URL=http://127.0.0.1:8011`（端口可替换），使两者端口一致。应用仅监听宿主机回环地址；MySQL 不对宿主机发布端口。镜像没有内置用户；Linux 初始数据仅包括系统运行需要的基础记录，不复制 Windows/SQLite 专用的面试样例、企业账套或原安装的数据。

## 3. 停止、重启与备份

```sh
# 停止；保留数据。不要添加 -v。
docker compose -p samora-erp-demo --env-file .env.docker -f compose.yaml down
# 用原项目名、原凭据和原卷重新启动
docker compose -p samora-erp-demo --env-file .env.docker -f compose.yaml up -d --no-build --pull never --wait --wait-timeout 300
```

数据库及应用文件保存在 Docker 命名卷中。请妥善保管 **.env.docker（包含密钥）、数据库备份和上传文件的备份**；先验证备份可恢复，再升级。运行 `down -v`、删除命名卷或更改项目名可能分别导致数据被删除或看不到原数据。不要重新生成现有安装的密钥，不要把 .env 文件上传到 Git。不要将此演示版直接开放到公网或用于真实财税申报。

## English quick reference

Download the matching archive and checksum from the release page. On x86_64 Linux with Docker Engine, Compose v2 and OpenSSL installed, follow the three command blocks above. Verify both checksums, load the two included images, then create a private environment file. Start Compose with `--no-build --pull never` and create your first administrator at the interactive terminal prompt. Sign in at **http://127.0.0.1:8010/login**. This release initializes core database records only; it does not contain Windows interview fixtures, real data or shared credentials.

Use the same Compose project name, private environment and named volumes on restart. `down` keeps the volumes; **do not use `down -v`** for an installation you want to keep. Back up the database and uploaded files together with the private keys before upgrading. Only the application is published on loopback. This is a local demonstration/development build, not a hardened public service or certified accounting system.

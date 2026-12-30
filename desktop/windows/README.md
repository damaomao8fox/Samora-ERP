## Windows x64 安装程序源码（v1.0.0）

本目录包含 .NET Framework x64 启动器、安装器和卸载器，Laravel 桌面初始化/迁移脚本，以及仅供新装的虚构演示业务数据。不会提交 PHP 二进制、vendor、已编译前端运行时、真实用户数据库、密钥或安装包二进制。

### 构建

需要 Windows、64 位 .NET Framework 的 C# 编译器、Python 3.11+、Git 和一个已验证的桌面运行时 payload.zip（包括 PHP 8.3 x64、锁定的 Composer 依赖、已经编译的 CSS/JS 和对应基础源码）。此版本以原 zh6 的功能提交 7eb8b6b 为运行时基础。基础源代码/锁文件与 payload 必须相符。从源码重新生成启动器、卸载器和安装器：

```
powershell -File desktop/windows/build.ps1 -RuntimePayload C:\path\payload.zip -BaseRef 7eb8b6b -OutputDirectory C:\path\new-build
```

构建目录必须不存在。构建脚本会查验 Git 工作树清洁、依赖锁一致、AMD64 PE 架构、归档完整性以及无 .env/.sqlite/.key 等私有文件。若依赖或前端输入发生变更，应先重新生成并验证完整运行时。该构建是经验证运行时的增量源码构建，不是从零下载依赖的完整可复现 CI。

### 测试与发布

通过安装程序 --self-test 选项并提供全新临时路径可运行独立安装/启动/卸载回归。数据库升级测试必须使用合成测试库，不使用真实安装的数据。

实际 Windows 用户先退出并卸载旧应用（选择保留数据），再安装新版本。原有 SQLite 数据库不随安装包分发；首次启动备份并执行白名单中的必要数据库迁移。新装才导入合成示例数据。中国财税模块仅为教学及开发基础版，不是法定财务、开票或税务申报产品。

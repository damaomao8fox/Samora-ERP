# Samora ERP（钐合ERP）Windows x64 构建

安装器、卸载器、桌面启动器和示例数据从此目录打包。Windows 与 Linux 使用同一 Git 提交和根目录的 `VERSION`，不单独维护 Windows 版本号。发布时使用干净的已提交源码；安装包是未签名的 x86_64 EXE。许可及上游信息见根目录的 UPSTREAM.md 和 LICENSE。

## 从已验证运行时构建

需要 Windows x64、.NET Framework 4.x 的 64 位 C# 编译器、Git、Python 3.11+，以及原始、未安装的可信 payload.zip。构建脚本重新编译桌面程序，重打包应用源码，对锁文件、归档清单和依赖输入进行校验。仅重用对应已验证基础版本的 PHP、Composer vendor 和预编译 CSS/JS；依赖或前端构建输入发生变化时，应先重建和验证运行时并更新摘要，不能从真实安装目录或用户数据目录提取。

本次使用 Samora ERP 0.1.1-dev 公开版的归档：Git 基线 `27e527518418b6b8e394df72ed10bb087bb7f498`；payload.zip SHA-256 为 `a0ee0a9b10f2673e2b4aef9c14163b5da7ddcfac2a271cfba32e8d96922fcd17`。也接受打包脚本列明的 Samora 0.1.0-dev、Samarium v1.0.0 原始基线。未知的基线或不匹配的摘要会被拒绝。

~~~powershell
# 在仓库根目录执行；RuntimePayload 指向可信归档，输出目录必须尚不存在。
.\desktop\windows\build.ps1 -RuntimePayload .\..\inputs\payload.zip -BaseRef 27e5275 -OutputDirectory ..\windows-release
.\desktop\windows\verify.ps1 -OutputDirectory ..\windows-release
~~~

输出文件为 `Samora-ERP-<VERSION>-Windows-x86_64-Setup.exe`、`SHA256SUMS.txt` 和 `source-manifest.json`。验证脚本核对当前提交、PE 版本、AMD64 架构和校验和，隔离运行安装包自测，成功后才写入 `windows-build.json`。本地开发可显式使用 `-WorkingTree`，但这种产物不能通过正式发布验证。

## 首次运行、回归和卸载

- 程序目录：%LOCALAPPDATA%\Programs\SamoraERP；启动器：Samora.exe。
- 独立数据目录：%LOCALAPPDATA%\SamoraERP\Desktop。其中 samora.sqlite、app.key、上传文件、会话和日志仅属于本项目，不自动迁移或覆盖其他产品的数据。
- 首次启动时创建自己的管理员账户并导入虚构业务数据。后续启动保留本项目的数据。卸载时默认保留数据，可明确选择清除本项目数据。
- 本地回归测试：在 PowerShell 中以 Start-Process -Wait -PassThru 启动该安装包，并传入 --self-test 和全新测试目录；检查退出码及测试目录下的 result.txt。测试仅使用临时目录、测试注册表项及合成数据，不修改正常安装路径。
- 中国财税等功能仅供教学和开发演示，不能替代开票或税务申报系统。

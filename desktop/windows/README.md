# Samora ERP（钐合ERP）Windows x64 开发构建

这里是 0.1.1-dev 本地开发版的启动器、安装和卸载程序、首次启动脚本及虚构演示数据，不代表已经发布了正式版本。源码不包含 PHP 二进制、Composer vendor、真实用户数据库或密钥。上游源码来源与许可证见项目根目录的 UPSTREAM.md 和 LICENSE。

## 从已验证运行时构建

需要 Windows x64、.NET Framework 4.x 的 64 位 C# 编译器、Git、Python 3.11+，以及与基础提交 a37e8ed 匹配并通过摘要校验的**原始运行时归档**。使用上游 Samarium v1.0.0 的干净 payload.zip 作为 PHP、vendor 和预编译 CSS/JS 的来源；不要从已安装的软件提取运行时。打包会重新编译桌面程序，替换前端图标和默认标志，移除上游启动器，并校验锁文件、依赖输入、文件清单、包完整性和 AMD64 架构。

也可使用经校验的 Samora 0.1.0-dev payload.zip，对应 -BaseRef 79a2bfc，不通过实际安装目录生成基础归档。

~~~powershell
# 在项目根目录执行；输出目录必须尚不存在。-WorkingTree 仅用于本地未提交的开发改动。
.\desktop\windows\build.ps1 -RuntimePayload C:\build-inputs\payload.zip -BaseRef a37e8ed -OutputDirectory C:\builds\samora-dev -WorkingTree
~~~

如构建已提交的干净修订，请省略 -WorkingTree。构建输出包含 Samora-ERP-0.1.1-dev-Windows-x86_64-Setup.exe、SHA256SUMS.txt 和 source-manifest.json。依赖或待编译的前端源码变化后，需要先重新构建、验证并更新基础运行时，不能复用不兼容的归档。

## 首次运行、回归和卸载

- 程序目录：%LOCALAPPDATA%\Programs\SamoraERP；启动器：Samora.exe。
- 独立数据目录：%LOCALAPPDATA%\SamoraERP\Desktop。其中 samora.sqlite、app.key、上传文件、会话和日志仅属于本项目，不自动迁移或覆盖其他产品的数据。
- 首次启动时创建自己的管理员账户并导入虚构业务数据。后续启动保留本项目的数据。卸载时默认保留数据，可明确选择清除本项目数据。
- 本地回归测试：在 PowerShell 中以 Start-Process -Wait -PassThru 启动该安装包，并传入 --self-test 和全新测试目录；检查退出码及测试目录下的 result.txt。测试仅使用临时目录、测试注册表项及合成数据，不修改正常安装路径。
- 中国财税等功能仅供教学和开发演示，不能替代开票或税务申报系统。

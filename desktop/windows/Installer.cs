using System;
using System.IO;
using System.IO.Compression;
using System.Reflection;
using System.Diagnostics;
using System.Threading;
using System.Windows.Forms;
using Microsoft.Win32;
using System.Linq;

[assembly: AssemblyTitle("Samora ERP（钐合ERP）安装程序")]
[assembly: AssemblyProduct("Samora ERP（钐合ERP）")]
[assembly: AssemblyDescription("Samora ERP x64 offline installer")]

internal static class InstallPaths {
    internal const string Source="samora-erp-"+ReleaseVersion.Value;
    internal const string Marker="SamoraERP-Desktop:"+Source;
    internal const string DataMarker="SamoraERP-Desktop:data-v1";
    internal const string UninstallKey=@"Software\Microsoft\Windows\CurrentVersion\Uninstall\SamoraERPDesktop";
    internal const string RunningMutex=@"Local\SamoraERP_Desktop";
    internal static string App {get{return Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.LocalApplicationData),"Programs","SamoraERP");}}
    internal static string Data {get{return Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.LocalApplicationData),"SamoraERP","Desktop");}}
    internal static string Shortcut {get{return Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.DesktopDirectory),"Samora ERP（钐合ERP）.lnk");}}
    internal static string Quote(string path){return "\""+path.Replace("\"","\\\"")+"\"";}
    internal static bool ProcessActive(){try{using(var m=Mutex.OpenExisting(RunningMutex)){try{if(!m.WaitOne(0))return true;m.ReleaseMutex();return false;}catch(AbandonedMutexException){m.ReleaseMutex();return false;}}}catch(WaitHandleCannotBeOpenedException){return false;}}
    internal static void RequireNoLinks(string path){var d=new DirectoryInfo(path);for(;d!=null;d=d.Parent)if(d.Exists&&(d.Attributes&FileAttributes.ReparsePoint)!=0)throw new IOException("Unsafe linked directory: "+d.FullName);}
    internal static void AssertMarker(string path,string name,string expected){RequireNoLinks(path);var marker=Path.Combine(path,name);if(!File.Exists(marker)||(File.GetAttributes(marker)&FileAttributes.ReparsePoint)!=0||File.ReadAllText(marker).Trim()!=expected)throw new IOException("安装或数据目录标识不匹配，拒绝操作："+path);}
    internal static void ValidateTree(string root,string dir){
        string prefix=Path.GetFullPath(root).TrimEnd(Path.DirectorySeparatorChar)+Path.DirectorySeparatorChar;
        foreach(string item in Directory.GetFileSystemEntries(dir)){
            var full=Path.GetFullPath(item);if(!full.StartsWith(prefix,StringComparison.OrdinalIgnoreCase))throw new IOException("Path outside selected directory.");
            var attrs=File.GetAttributes(item);
            if((attrs&FileAttributes.ReparsePoint)!=0)throw new IOException("发现链接，拒绝递归清理："+item);
            if((attrs&FileAttributes.Directory)!=0)ValidateTree(root,item);
        }
    }
    internal static void DeleteMarkedTree(string path,string marker,string expected){
        if(!Directory.Exists(path))return;
        AssertMarker(path,marker,expected);ValidateTree(path,path);DeleteChecked(path);
    }
    static void DeleteChecked(string dir){
        foreach(string f in Directory.GetFiles(dir)){if((File.GetAttributes(f)&FileAttributes.ReparsePoint)!=0)throw new IOException("Linked file");File.SetAttributes(f,FileAttributes.Normal);File.Delete(f);}
        foreach(string d in Directory.GetDirectories(dir)){if((File.GetAttributes(d)&FileAttributes.ReparsePoint)!=0)throw new IOException("Linked folder");DeleteChecked(d);}
        Directory.Delete(dir);
    }
    internal static void VerifyInstalled(string root){
        AssertMarker(root,"install.marker",Marker);
        foreach(string name in new[]{"Samora.exe","Uninstall.exe","php/php.exe","php/php.ini","app/vendor/autoload.php","app/lang/zh_CN.json","app/public/css/app.css","app/public/js/app.js","app/public/favicon.ico","app/storage/app/public/samora-erp.svg","app/desktop-init.php","app/desktop-upgrade.php","app/desktop-upgrade-migrations.json","app/database/migrations/2026_12_30_000050_create_module_flags_table.php","app/config/modules.php","app/desktop-demo-seed.php","app/desktop-demo-data.json","app/desktop-router.php","app/LICENSE","app/README.md","app/VERSION"})
            if(!File.Exists(Path.Combine(root,name.Replace('/',Path.DirectorySeparatorChar))))throw new IOException("安装文件缺失："+name);
        if(File.ReadAllText(Path.Combine(root,"app","VERSION")).Trim()!=ReleaseVersion.Value)throw new InvalidDataException("Installer and application release versions do not match.");
    }
    internal static void SetupRegistration(string root,string keyPath=null,string shortcutPath=null){ keyPath=keyPath??UninstallKey;shortcutPath=shortcutPath??Shortcut;
        using(var key=Registry.CurrentUser.CreateSubKey(keyPath)){
            var existing=key.GetValue("InstallLocation") as string;
            if(!string.IsNullOrEmpty(existing)&&!string.Equals(existing,root,StringComparison.OrdinalIgnoreCase))throw new IOException("已有不同的卸载登记。");
            key.SetValue("DisplayName","Samora ERP（钐合ERP）");key.SetValue("DisplayVersion",ReleaseVersion.Value);key.SetValue("Publisher","Samora ERP");key.SetValue("InstallLocation",root);
            key.SetValue("DisplayIcon",Path.Combine(root,"Samora.exe"));key.SetValue("UninstallString",Quote(Path.Combine(root,"Uninstall.exe")));key.SetValue("NoModify",1,RegistryValueKind.DWord);key.SetValue("NoRepair",1,RegistryValueKind.DWord);
        }
        if(File.Exists(shortcutPath))throw new IOException("桌面已存在同名快捷方式，请先移除或重命名。");
        dynamic shell=Activator.CreateInstance(Type.GetTypeFromProgID("WScript.Shell"));dynamic link=shell.CreateShortcut(shortcutPath);
        link.TargetPath=Path.Combine(root,"Samora.exe");link.WorkingDirectory=root;link.Description="Samora ERP 企业经营管理系统";link.IconLocation=Path.Combine(root,"Samora.exe")+",0";link.Save();
    }
    internal static void RemoveRegistration(string root,string keyPath=null,string shortcutPath=null){ keyPath=keyPath??UninstallKey;shortcutPath=shortcutPath??Shortcut;
        if(File.Exists(shortcutPath)){
            dynamic shell=Activator.CreateInstance(Type.GetTypeFromProgID("WScript.Shell"));dynamic link=shell.CreateShortcut(shortcutPath);
            if(string.Equals((string)link.TargetPath,Path.Combine(root,"Samora.exe"),StringComparison.OrdinalIgnoreCase))File.Delete(shortcutPath);
        }
        using(var key=Registry.CurrentUser.OpenSubKey(keyPath,false)){
            if(key!=null&&string.Equals(key.GetValue("InstallLocation") as string,root,StringComparison.OrdinalIgnoreCase)){
                key.Close();Registry.CurrentUser.DeleteSubKeyTree(keyPath,false);
            }
        }
    }
}

internal static class Setup {
    [STAThread] public static int Main(string[] args){
        if(!Environment.Is64BitOperatingSystem)return 2;
        if(args.Length==2&&args[0]=="--self-test")return Smoke(Path.GetFullPath(args[1]));
        Application.EnableVisualStyles();Application.SetCompatibleTextRenderingDefault(false);
        var path=InstallPaths.App;
        try{
            if(Directory.Exists(path)){MessageBox.Show("已存在钐合ERP安装目录。请先通过卸载程序选择保留数据，再安装新版。\r\n"+path,"Samora ERP 安装",MessageBoxButtons.OK,MessageBoxIcon.Information);return 1;}
            if(MessageBox.Show("安装 Samora ERP（钐合ERP） "+ReleaseVersion.Value+" · 核心模块版（Windows x64）？\r\n\r\n安装目录："+path+"\r\n\r\n无需单独安装 PHP、Node.js 或 MySQL。新建数据库时预置虚构演示数据；不导入或覆盖其他应用的数据。","Samora ERP 安装",MessageBoxButtons.YesNo,MessageBoxIcon.Question,MessageBoxDefaultButton.Button2)!=DialogResult.Yes)return 0;
            using(var gate=new Mutex(false,@"Local\SamoraERP_Desktop_Setup")){
                if(!gate.WaitOne(0))throw new IOException("另一个安装程序正在运行。");
                try{
                    Extract(path);
                    InstallPaths.SetupRegistration(path);
                    if(MessageBox.Show("安装完成！\r\n是否立即启动 Samora ERP？","安装完成",MessageBoxButtons.YesNo,MessageBoxIcon.Information,MessageBoxDefaultButton.Button1)==DialogResult.Yes)Process.Start(Path.Combine(path,"Samora.exe"));
                }finally{gate.ReleaseMutex();}
            }
            return 0;
        }catch(Exception e){MessageBox.Show("安装未完全完成："+e.Message+"\r\n如果程序已解包，可在安装目录中运行卸载器后重试。","安装错误",MessageBoxButtons.OK,MessageBoxIcon.Error);return 1;}
    }
    internal static void Extract(string target){
        target=Path.GetFullPath(target);if(Directory.Exists(target)||File.Exists(target))throw new IOException("安装路径已存在，不覆盖。");
        string parent=Path.GetDirectoryName(target);InstallPaths.RequireNoLinks(parent);Directory.CreateDirectory(parent);
        string stage=Path.Combine(parent,"samora-stage-"+Guid.NewGuid().ToString("N").Substring(0,8));Directory.CreateDirectory(stage);
        File.WriteAllText(Path.Combine(stage,"install.marker"),InstallPaths.Marker);
        try{
            string prefix=Path.GetFullPath(stage)+Path.DirectorySeparatorChar;
            using(Stream input=Assembly.GetExecutingAssembly().GetManifestResourceStream("payload")){
                if(input==null)throw new InvalidDataException("安装资源缺失。");
                using(var zip=new ZipArchive(input,ZipArchiveMode.Read)){
                    if(zip.Entries.Count>30000)throw new InvalidDataException("Too many entries.");
                    long size=0;
                    foreach(var entry in zip.Entries){
                        if(entry.FullName.IndexOf(':')>=0||entry.FullName.Contains("\\")||entry.FullName.StartsWith("/")||entry.FullName.Split('/').Contains(".."))throw new InvalidDataException("Unsafe entry.");
                        var dest=Path.GetFullPath(Path.Combine(stage,entry.FullName.Replace('/',Path.DirectorySeparatorChar)));
                        if(!dest.StartsWith(prefix,StringComparison.OrdinalIgnoreCase))throw new InvalidDataException("Unsafe extraction path.");
                        if(string.IsNullOrEmpty(entry.Name)){Directory.CreateDirectory(dest);continue;}
                        size+=entry.Length;if(size>1024L*1024*1024)throw new InvalidDataException("Unexpected uncompressed size.");
                        Directory.CreateDirectory(Path.GetDirectoryName(dest));
                        using(var src=entry.Open())using(var output=File.Open(dest,FileMode.CreateNew,FileAccess.Write))src.CopyTo(output);
                    }
                }
            }
            InstallPaths.VerifyInstalled(stage);Directory.Move(stage,target);
        }catch{try{InstallPaths.DeleteMarkedTree(stage,"install.marker",InstallPaths.Marker);}catch{}throw;}
    }
    static int Smoke(string root){
        if(Directory.Exists(root)||File.Exists(root))return 4;
        Directory.CreateDirectory(root);
        try{
            string app=Path.Combine(root,"a"),data=Path.Combine(root,"d");
            Extract(app);InstallPaths.VerifyInstalled(app);
            string qaKey=@"Software\SamoraERP-QA\"+Guid.NewGuid().ToString("N"); string qaShortcut=Path.Combine(root,"qa.lnk"); try {InstallPaths.SetupRegistration(app,qaKey,qaShortcut); using(var key=Registry.CurrentUser.OpenSubKey(qaKey)){if(key==null||(string)key.GetValue("DisplayVersion")!=ReleaseVersion.Value||!string.Equals(key.GetValue("InstallLocation") as string,app,StringComparison.OrdinalIgnoreCase)||!File.Exists(qaShortcut))throw new IOException("Registration smoke failed");} } finally {InstallPaths.RemoveRegistration(app,qaKey,qaShortcut);} if(File.Exists(qaShortcut)||Registry.CurrentUser.OpenSubKey(qaKey)!=null)throw new IOException("Registration cleanup failed");
            var p=Process.Start(new ProcessStartInfo(Path.Combine(app,"Samora.exe"),"--smoke-test "+InstallPaths.Quote(data)){UseShellExecute=false,CreateNoWindow=true});
            if(!p.WaitForExit(240000)){p.Kill();throw new TimeoutException("Launcher smoke timed out");}
            if(p.ExitCode!=0)throw new Exception(File.Exists(Path.Combine(data,"smoke-result.txt"))?File.ReadAllText(Path.Combine(data,"smoke-result.txt")):"Launcher smoke failed");
            var result=File.ReadAllText(Path.Combine(data,"smoke-result.txt"));
            InstallPaths.DeleteMarkedTree(app,"install.marker",InstallPaths.Marker);
            if(Directory.Exists(app)||!File.Exists(Path.Combine(data,"samora.sqlite")))throw new IOException("Keep-data uninstall failed");
            Extract(app);InstallPaths.VerifyInstalled(app);
            InstallPaths.DeleteMarkedTree(app,"install.marker",InstallPaths.Marker);
            InstallPaths.DeleteMarkedTree(data,"data.marker",InstallPaths.DataMarker);
            if(Directory.Exists(app)||Directory.Exists(data))throw new IOException("Purge uninstall failed");
            File.WriteAllText(Path.Combine(root,"result.txt"),result+"\r\nPASS: x64 setup extracts real payload; registry and shortcut creation/cleanup; uninstall preserves data, reinstall, optional purge.");
            return 0;
        }catch(Exception e){File.WriteAllText(Path.Combine(root,"result.txt"),"FAIL: "+e);return 1;}
    }
}

internal static class Remove {
    [STAThread] public static int Main(string[] args){
        Application.EnableVisualStyles();Application.SetCompatibleTextRenderingDefault(false);
        string root=InstallPaths.App;string self=Assembly.GetExecutingAssembly().Location;
        try{
            if(args.Length==4&&args[0]=="--remove"){
                string temp=Path.GetFullPath(Path.GetTempPath()).TrimEnd(Path.DirectorySeparatorChar)+Path.DirectorySeparatorChar;
                if(!Path.GetFullPath(self).StartsWith(temp+"SamoraERP-Remove-",StringComparison.OrdinalIgnoreCase))throw new IOException("Invalid uninstall helper.");
                int pid;if(!int.TryParse(args[1],out pid))throw new IOException("Invalid parent.");
                try{using(var proc=Process.GetProcessById(pid)){if(!proc.WaitForExit(15000))throw new IOException("Uninstaller still active.");}}catch(ArgumentException){}
                if(InstallPaths.ProcessActive())throw new IOException("请先关闭 Samora ERP。");
                InstallPaths.AssertMarker(root,"install.marker",InstallPaths.Marker);
                string tokenFile=Path.Combine(root,"uninstall-request");
                if(!File.Exists(tokenFile)||File.ReadAllText(tokenFile).Trim()!=args[2]+":"+args[3])throw new IOException("卸载确认信息无效。");
                bool purge=args[3]=="purge";
                if(purge&&Directory.Exists(InstallPaths.Data)){InstallPaths.AssertMarker(InstallPaths.Data,"data.marker",InstallPaths.DataMarker);InstallPaths.ValidateTree(InstallPaths.Data,InstallPaths.Data);}
                InstallPaths.DeleteMarkedTree(root,"install.marker",InstallPaths.Marker);
                InstallPaths.RemoveRegistration(root);
                if(purge)InstallPaths.DeleteMarkedTree(InstallPaths.Data,"data.marker",InstallPaths.DataMarker);
                MessageBox.Show(purge?"卸载完成，钐合ERP数据已清除。":"卸载完成，数据库和上传文件已保留，可重新安装继续使用。","Samora ERP",MessageBoxButtons.OK,MessageBoxIcon.Information);
                return 0;
            }
            if(!string.Equals(Path.GetFullPath(self),Path.Combine(root,"Uninstall.exe"),StringComparison.OrdinalIgnoreCase))throw new IOException("请从安装目录运行卸载程序。");
            InstallPaths.VerifyInstalled(root);
            if(InstallPaths.ProcessActive())throw new IOException("请先关闭 Samora ERP 控制窗口。");
            if(MessageBox.Show("确定要卸载 Samora ERP（钐合ERP）吗？","卸载确认",MessageBoxButtons.YesNo,MessageBoxIcon.Question,MessageBoxDefaultButton.Button2)!=DialogResult.Yes)return 0;
            bool removeData=MessageBox.Show("是否同时永久删除钐合ERP的数据库、上传文件、日志和配置？\r\n选择“否”将保留数据；其他应用的数据不会受影响。","是否清理数据",MessageBoxButtons.YesNo,MessageBoxIcon.Warning,MessageBoxDefaultButton.Button2)==DialogResult.Yes;
            string action=removeData?"purge":"keep";string token=Guid.NewGuid().ToString("N");
            File.WriteAllText(Path.Combine(root,"uninstall-request"),token+":"+action);
            string helper=Path.Combine(Path.GetTempPath(),"SamoraERP-Remove-"+Guid.NewGuid().ToString("N")+".exe");File.Copy(self,helper,false);
            Process.Start(new ProcessStartInfo(helper,"--remove "+Process.GetCurrentProcess().Id+" "+token+" "+action){UseShellExecute=false,CreateNoWindow=true});
            return 0;
        }catch(Exception e){MessageBox.Show("卸载未完成："+e.Message,"Samora ERP",MessageBoxButtons.OK,MessageBoxIcon.Error);return 1;}
    }
}

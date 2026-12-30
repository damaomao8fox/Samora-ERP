using System;
using System.IO;
using System.Text;
using System.Text.RegularExpressions;
using System.Net;
using System.Net.Sockets;
using System.Net.Mail;
using System.Threading;
using System.Diagnostics;
using System.Security.Cryptography;
using System.Windows.Forms;
using System.Drawing;
using System.Reflection;

[assembly: AssemblyTitle("Samora ERP（钐合ERP）")]
[assembly: AssemblyProduct("Samora ERP")]
[assembly: AssemblyDescription("Samora ERP Chinese Windows x64 launcher")]
[assembly: AssemblyVersion("0.1.1.0")]
[assembly: AssemblyFileVersion("0.1.1.0")]
[assembly: AssemblyInformationalVersion("0.1.1-dev")]

internal static class Program {
    internal static string LocalData {get {return Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.LocalApplicationData),"SamoraERP","Desktop");}}
    internal const string MutexName=@"Local\SamoraERP_Desktop";
    [STAThread] static int Main(string[] args) {
        string appRoot=Path.GetDirectoryName(Assembly.GetExecutingAssembly().Location);
        if(args.Length==2 && args[0]=="--smoke-test") {
            string data=Path.GetFullPath(args[1]);
            if(Directory.Exists(data)||File.Exists(data))return 4;
            Directory.CreateDirectory(data);
            try { using(var host=new Host(appRoot,data)) {
                string password=Host.Secret();
                host.Init("QA 管理员","qa@example.invalid",password);
                host.Start();host.Smoke(password);host.Stop();host.Start();host.Smoke(password);
                File.WriteAllText(Path.Combine(data,"smoke-result.txt"),"PASS: core public/admin routes, Chinese login, default-off module route protection, administrator module toggle and re-disable, CSS, restart, persistence and uploaded file storage; preloaded demo products and customers visible.");
            } return 0; }
            catch(Exception e){File.WriteAllText(Path.Combine(data,"smoke-result.txt"),"FAIL: "+e);return 1;}
        }
        Application.EnableVisualStyles();Application.SetCompatibleTextRenderingDefault(false);
        bool created;
        using(var gate=new Mutex(true,MutexName,out created)) {
            if(!created){MessageBox.Show("钐合ERP 已在运行，请使用已有的控制窗口。","Samora ERP");return 0;}
            try {using(var host=new Host(appRoot,LocalData))using(var form=new Control(host))Application.Run(form);}
            catch(Exception e){MessageBox.Show("启动失败："+e.Message,"Samora ERP",MessageBoxButtons.OK,MessageBoxIcon.Error);return 1;}
        } return 0;
    }
}

internal sealed class Host:IDisposable {
    public readonly string App,Php,Data,Db,Key,Log,Storage;
    string appKey;Process server;int port;
    public bool Running {get{return server!=null&&!server.HasExited;}}
    public bool Initialized {get{return File.Exists(Db);}}
    public string Url {get{return "http://127.0.0.1:"+port;}}
    public Host(string root,string data) {
        App=Path.Combine(root,"app");Php=Path.Combine(root,"php");Data=Path.GetFullPath(data);
        Db=Path.Combine(Data,"samora.sqlite");Key=Path.Combine(Data,"app.key");Log=Path.Combine(Data,"launcher.log");Storage=Path.Combine(Data,"storage");
        if(!File.Exists(Path.Combine(Php,"php.exe"))||!File.Exists(Path.Combine(App,"vendor","autoload.php")))throw new IOException("安装文件不完整，请重新安装。");
        Directory.CreateDirectory(Data); string marker=Path.Combine(Data,"data.marker"); if(!File.Exists(marker)){if(Directory.GetFileSystemEntries(Data).Length!=0)throw new IOException("Existing unmarked data directory; refusing to overwrite."); File.WriteAllText(marker,"SamoraERP-Desktop:data-v1");} else if(File.ReadAllText(marker).Trim()!="SamoraERP-Desktop:data-v1")throw new IOException("Invalid data marker.");
        foreach(string path in new[]{"app","app/public","app/private","framework/cache/data","framework/sessions","framework/views","logs"})Directory.CreateDirectory(Path.Combine(Storage,path));
        if(File.Exists(Key))appKey=File.ReadAllText(Key).Trim();
        else {if(Initialized)throw new IOException("已有数据库缺少应用密钥，拒绝覆盖数据。");appKey="base64:"+Convert.ToBase64String(RandomBytes(32));using(var file=File.Open(Key,FileMode.CreateNew))using(var writer=new StreamWriter(file))writer.WriteLine(appKey);}
        if(!appKey.StartsWith("base64:")||Convert.FromBase64String(appKey.Substring(7)).Length!=32)throw new IOException("应用密钥无效。");
    }
    static byte[] RandomBytes(int n){var b=new byte[n];using(var rng=new RNGCryptoServiceProvider())rng.GetBytes(b);return b;}
    public static string Secret(){return Convert.ToBase64String(RandomBytes(18));}
    static string Q(string path){return "\""+path.Replace("\"","\\\"")+"\"";}
    ProcessStartInfo PhpInfo(string command,string database){
        var p=new ProcessStartInfo(Path.Combine(Php,"php.exe"),"-c "+Q(Path.Combine(Php,"php.ini"))+" -d "+Q("extension_dir="+Path.Combine(Php,"ext"))+" "+command);
        p.WorkingDirectory=App;p.UseShellExecute=false;p.CreateNoWindow=true;
        var e=p.EnvironmentVariables;
        foreach(string key in new[]{"APP_BASE_PATH","DATABASE_URL","DB_URL","APP_CONFIG_CACHE","APP_SERVICES_CACHE","APP_PACKAGES_CACHE","APP_ROUTES_CACHE","APP_EVENTS_CACHE","SESSION_DOMAIN","SESSION_SECURE_COOKIE","ASSET_URL"})e.Remove(key);
        e["APP_NAME"]="Samora ERP";e["APP_ENV"]="production";e["APP_DEBUG"]="false";e["APP_KEY"]=appKey;e["APP_LOCALE"]="zh_CN";
        e["APP_URL"]=port==0?"http://127.0.0.1:8000":Url;e["DB_CONNECTION"]="sqlite";e["DB_DATABASE"]=database;e["DB_FOREIGN_KEYS"]="true";
        e["CACHE_STORE"]="file";e["CACHE_DRIVER"]="file";e["SESSION_DRIVER"]="file";e["SESSION_COOKIE"]="samora_erp_session";e["QUEUE_CONNECTION"]="sync";
        e["MAIL_MAILER"]="log";e["LOG_CHANNEL"]="single";e["FILESYSTEM_DRIVER"]="local";e["SITE_TYPE"]="erp";e["CMP_TYPE"]="cafe";e["PHP_INI_SCAN_DIR"]="";e["SAMORA_DESKTOP"]="1";
        e["LARAVEL_STORAGE_PATH"]=Storage;
        return p;
    }
    public void Init(string name,string email,string password){
        if(Initialized)return;
        if(string.IsNullOrWhiteSpace(name)||name.Length>100||password.Length<10||password.Length>128||new MailAddress(email).Address!=email)throw new ArgumentException("请填写有效的管理员姓名、邮箱和至少 10 位密码。");
        string db=Path.Combine(Data,"new-"+Guid.NewGuid().ToString("N").Substring(0,8)+".sqlite");
        using(File.Create(db)) {}
        var info=PhpInfo("desktop-init.php",db);
        info.EnvironmentVariables["SAMORA_INIT"]="1";info.EnvironmentVariables["SAMORA_ADMIN_NAME"]=name;info.EnvironmentVariables["SAMORA_ADMIN_EMAIL"]=email;info.EnvironmentVariables["SAMORA_ADMIN_PASSWORD"]=password;
        info.RedirectStandardOutput=true;info.RedirectStandardError=true;
        using(var p=Process.Start(info)){
            var output=p.StandardOutput.ReadToEndAsync();var error=p.StandardError.ReadToEndAsync();
            if(!p.WaitForExit(180000)){p.Kill();throw new TimeoutException("数据库初始化超时。");}
            string result=output.Result+"\r\n"+error.Result;Append(result);
            if(p.ExitCode!=0)throw new IOException("数据库初始化失败，请检查日志："+Log);
        }
        File.Move(db,Db);
    }
    static int Port(){var socket=new TcpListener(IPAddress.Loopback,0);try{socket.Start();return ((IPEndPoint)socket.LocalEndpoint).Port;}finally{socket.Stop();}}
    void EnsureInventorySchema(){
        var info=PhpInfo("desktop-upgrade.php",Db);
        info.EnvironmentVariables["SAMORA_UPGRADE"]="1";
        info.RedirectStandardOutput=true;info.RedirectStandardError=true;
        using(var p=Process.Start(info)){
            var output=p.StandardOutput.ReadToEndAsync();var error=p.StandardError.ReadToEndAsync();
            if(!p.WaitForExit(180000)){p.Kill();throw new TimeoutException("数据库升级超时。");}
            Append(output.Result+"\r\n"+error.Result);
            if(p.ExitCode!=0)throw new IOException("库存数据库升级失败；已有数据不会被覆盖，详见日志："+Log);
        }
    }
    public void Start(){
        if(Running)return;if(!Initialized)throw new InvalidOperationException("请先初始化数据库。");Stop();EnsureInventorySchema();
        for(int attempt=0;attempt<3;attempt++){
            port=Port();var info=PhpInfo("-S 127.0.0.1:"+port+" -t "+Q(Path.Combine(App,"public"))+" "+Q(Path.Combine(App,"desktop-router.php")),Db);
            info.RedirectStandardError=true;info.RedirectStandardOutput=true;
            server=new Process();server.StartInfo=info;server.EnableRaisingEvents=true;
            server.ErrorDataReceived+=(s,e)=>{if(e.Data!=null)Append(e.Data);};server.OutputDataReceived+=(s,e)=>{if(e.Data!=null)Append(e.Data);};
            server.Start();server.BeginErrorReadLine();server.BeginOutputReadLine();
            for(int i=0;i<100;i++){
                if(server.HasExited)break;
                try {using(var client=new Client()){string page=client.DownloadString(Url+"/login");if(page.Contains("name=\"_token\"")&&page.Contains("登录")&&Running)return;}}
                catch(WebException){}
                Thread.Sleep(120);
            }
            Stop();
        }
        throw new IOException("本地服务未成功启动，请查看日志："+Log);
    }
    public void Stop(){if(server!=null){try{if(!server.HasExited){server.Kill();server.WaitForExit(5000);}}catch(InvalidOperationException){}finally{server.Dispose();server=null;}}}
    public void Dispose(){Stop();}
    void Append(string text){try{lock(this){File.AppendAllText(Log,DateTime.Now.ToString("s")+" "+text+"\r\n");}}catch(IOException){}}
    public void Smoke(string password){
        using(var c=new Client()){
            foreach(var path in new[]{"/","/products","/checkout","/user/signup","/login"}){string page=GetPage(c,path);if(path=="/checkout"&&!page.Contains("购物车为空"))throw new Exception("Empty checkout translation missing");}
            foreach(var path in new[]{"/home","/about-us","/calendar","/noticeboard","/gallery","/contact-us","/write-testimonial"}) Expect404(c,path);
            if(!c.DownloadString(Url+"/storage/samora-erp.svg").Contains("<svg"))throw new Exception("Bundled brand logo missing");
            string login=c.DownloadString(Url+"/login");
            if(!c.HasCookie(new Uri(Url),"samora_erp_session"))throw new Exception("Isolated session cookie missing");
            if(!login.Contains("登录")||!login.Contains("请输入密码"))throw new Exception("Chinese login missing");
            var m=Regex.Match(login,"name=\"_token\"\\s+value=\"([^\"]+)\"");
            if(!m.Success)throw new Exception("CSRF token missing");
            string form="_token="+Uri.EscapeDataString(WebUtility.HtmlDecode(m.Groups[1].Value))+"&email=qa%40example.invalid&password="+Uri.EscapeDataString(password);
            c.Headers[HttpRequestHeader.ContentType]="application/x-www-form-urlencoded";
            string result=c.UploadString(Url+"/login",form);
            if(!result.Contains("工作台"))throw new Exception("Login failed");
            foreach(var item in new[]{new[]{"dashboard","工作台"},new[]{"dashboard/product","商品"},new[]{"dashboard/china-accounting","会计"},new[]{"dashboard/purchase","采购"},new[]{"dashboard/customer","客户"}}){
                var page=GetPage(c,"/"+item[0]);if(!page.Contains(item[1])||page.Contains("请输入密码"))throw new Exception("Page failed "+item[0]);
            }
            foreach(var path in new[]{"/dashboard","/dashboard/product-category","/dashboard/product","/dashboard/sale","/dashboard/sale-quotation","/dashboard/expense","/dashboard/purchase","/dashboard/customer","/dashboard/vendor","/dashboard/daybook","/dashboard/weekbook","/dashboard/product-vendor","/dashboard/product-question","/dashboard/onlineorder","/dashboard/settings","/dashboard/company","/dashboard/report","/dashboard/changePassword","/dashboard/inventory","/dashboard/help","/dashboard/users","/dashboard/user-group","/dashboard/own-profile","/dashboard/modules","/dashboard/china-accounting","/dashboard/china-vat","/dashboard/positions","/dashboard/inventory/warehouses","/dashboard/inventory/returns"}){string page=GetPage(c,path);if(page.Contains("请输入密码")&&!page.Contains("工作台"))throw new Exception("Unexpected login redirect: "+path);}
            foreach(var path in new[]{"/dashboard/takeaway","/dashboard/cafesale","/dashboard/accounting","/dashboard/vat","/dashboard/todo","/dashboard/team","/dashboard/contact-form","/dashboard/appointment","/dashboard/vacancy","/dashboard/testimonial","/dashboard/document/url-link","/dashboard/document/file","/dashboard/educ/institution","/dashboard/calendar/calendar","/dashboard/calendar/calendar-group","/dashboard/quick-contacts","/dashboard/sponsors","/dashboard/organizing-committee","/dashboard/newsletter-subscription","/cms/webpage","/cms/post","/cms/navMenu","/cms/theme","/cms/gallery"}) Expect404(c,path);
            SetModule(c,"collaboration",true);
            if(string.IsNullOrEmpty(c.DownloadString(Url+"/dashboard/todo")))throw new Exception("Enabled module unavailable");
            SetModule(c,"collaboration",false);
            Expect404(c,"/dashboard/todo");
            if(!c.DownloadString(Url+"/dashboard/product").Contains("礼品套装") || !c.DownloadString(Url+"/dashboard/customer").Contains("拾光花店"))throw new Exception("Demo fixture not rendered");
            if(c.DownloadData(Url+"/css/app.css").Length<10000)throw new Exception("CSS unavailable");
            File.WriteAllText(Path.Combine(Storage,"app","public","test-asset.txt"),"synthetic test");
            if(c.DownloadString(Url+"/storage/test-asset.txt")!="synthetic test")throw new Exception("Persistent public storage failed");
        }
    }
    string GetPage(Client c,string path){
        try {return c.DownloadString(Url+path);}
        catch(WebException e){throw new Exception("Core page failed: "+path,e);}
    }
    void Expect404(Client c,string path){
        try { c.DownloadString(Url+path); throw new Exception("Disabled module returned a successful response: "+path); }
        catch(WebException e) { var response=e.Response as HttpWebResponse; if(response==null)throw; using(response){ if(response.StatusCode!=HttpStatusCode.NotFound) throw new Exception("Expected disabled module 404: "+path+" returned "+response.StatusCode); } }
    }
    void SetModule(Client c,string key,bool enabled){
        string page=c.DownloadString(Url+"/dashboard/modules");
        var m=Regex.Match(page,"name=\"_token\"\\s+value=\"([^\"]+)\"");
        if(!m.Success)throw new Exception("Module configuration CSRF token missing");
        c.Headers[HttpRequestHeader.ContentType]="application/x-www-form-urlencoded";
        c.UploadString(Url+"/dashboard/modules/"+key,"_token="+Uri.EscapeDataString(WebUtility.HtmlDecode(m.Groups[1].Value))+"&enabled="+(enabled?"1":"0"));
    }
    sealed class Client:WebClient{
        readonly CookieContainer cookies=new CookieContainer();
        public bool HasCookie(Uri uri,string name){return cookies.GetCookies(uri)[name]!=null;}
        public Client(){Encoding=Encoding.UTF8;Proxy=null;}
        protected override WebRequest GetWebRequest(Uri address){var w=(HttpWebRequest)base.GetWebRequest(address);w.CookieContainer=cookies;w.Timeout=5000;w.ReadWriteTimeout=5000;return w;}
    }
}

internal sealed class Control:Form {
    readonly Host host;readonly Label status;readonly Button open,stop;
    public Control(Host h){host=h;Text="Samora ERP · 钐合ERP";Size=new Size(510,260);FormBorderStyle=FormBorderStyle.FixedDialog;MaximizeBox=false;StartPosition=FormStartPosition.CenterScreen;Font=new Font("Microsoft YaHei UI",10);
        var title=new Label(){Text="钐合ERP · 企业经营管理系统",Font=new Font("Microsoft YaHei UI",15,FontStyle.Bold),Left=24,Top=18,Width=450,Height=35};Controls.Add(title);
        status=new Label(){Left=25,Top=64,Width=450,Height=52,Text="准备启动本地系统……"};Controls.Add(status);
        open=new Button(){Text="打开工作台",Left=24,Top=128,Width=140,Height=38};stop=new Button(){Text="停止服务",Left=179,Top=128,Width=130,Height=38};var data=new Button(){Text="数据文件夹",Left=325,Top=128,Width=140,Height=38};
        Controls.AddRange(new System.Windows.Forms.Control[]{open,stop,data});open.Click+=(s,e)=>Launch();stop.Click+=(s,e)=>{host.Stop();status.Text="本地服务已停止。";};data.Click+=(s,e)=>Process.Start("explorer.exe", "\""+host.Data+"\"");
        Shown+=(s,e)=>BeginInvoke(new Action(Launch));FormClosing+=(s,e)=>host.Stop();
    }
    void Launch(){
        try {
            if(!host.Initialized){
                using(var dlg=new SetupAccount()){if(dlg.ShowDialog(this)!=DialogResult.OK){status.Text="尚未初始化，请点击“打开工作台”继续。";return;}status.Text="正在初始化数据库……";Refresh();host.Init(dlg.AdminName,dlg.Email,dlg.Password);}
            }
            status.Text="正在启动……";Refresh();host.Start();status.Text="本机服务运行中："+host.Url+"\r\n关闭窗口会停止服务。";Process.Start(host.Url);
        }catch(Exception ex){status.Text="操作失败；日志位于数据文件夹。";MessageBox.Show(ex.Message,"Samora ERP",MessageBoxButtons.OK,MessageBoxIcon.Error);}
    }
}
internal sealed class SetupAccount:Form{
    readonly TextBox name,email,password,confirm;
    public string AdminName{get{return name.Text.Trim();}}public string Email{get{return email.Text.Trim();}}public string Password{get{return password.Text;}}
    TextBox Field(string label,int top,bool secret=false){Controls.Add(new Label(){Text=label,Left=20,Top=top+3,Width=140});var tb=new TextBox(){Left=155,Top=top,Width=250,UseSystemPasswordChar=secret};Controls.Add(tb);return tb;}
    public SetupAccount(){Text="首次使用 · 创建管理员（预置虚构演示数据）";Font=new Font("Microsoft YaHei UI",10);Size=new Size(460,310);StartPosition=FormStartPosition.CenterParent;FormBorderStyle=FormBorderStyle.FixedDialog;MaximizeBox=false;MinimizeBox=false;
        name=Field("管理员姓名",24);email=Field("电子邮箱",62);password=Field("密码（至少10位）",100,true);confirm=Field("确认密码",138,true);
        var ok=new Button(){Text="创建并启动",Left=155,Top=198,Width=120,Height=35};var cancel=new Button(){Text="取消",Left=291,Top=198,Width=110,Height=35,DialogResult=DialogResult.Cancel};Controls.AddRange(new System.Windows.Forms.Control[]{ok,cancel});
        ok.Click+=(s,e)=>{try{if(string.IsNullOrWhiteSpace(AdminName)||AdminName.Length>100||new MailAddress(Email).Address!=Email||Password.Length<10||Password.Length>128||Password!=confirm.Text)throw new FormatException();DialogResult=DialogResult.OK;Close();}catch(FormatException){MessageBox.Show("请填写有效的姓名、邮箱及两次一致的至少10位密码。","检查信息");}};
        AcceptButton=ok;CancelButton=cancel;
    }
}

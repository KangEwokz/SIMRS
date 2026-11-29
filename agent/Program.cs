// ============================================================================
// Agent PC user untuk SIMRS IT Worklog (asal: acj_nexus/nexus-agent/Program.cs).
// Perubahan 30 Nov 2026 (ditandai komentar bahasa Indonesia):
//   - Alamat server TIDAK lagi tertulis mati: dibaca dari server.txt di folder instalasi
//     (baris 1 = alamat aktif, baris 2 = alamat cadangan / terakhir berhasil).
//   - Saat instal: alamat diambil dari argumen --server <url> atau server.txt di samping exe.
//   - Setiap cek, server mengirim "agent": {server_url, interval_detik} dari menu Pengaturan Agent;
//     agent otomatis pindah alamat & mengatur jeda cek.
//   - Pengaman: alamat baru yang tidak bisa dihubungi 1 menit → kembali ke alamat cadangan.
// Build: agent\build.bat (csc .NET Framework 4, C# 5).
// ============================================================================
using System;
using System.Diagnostics;
using System.Drawing;
using System.IO;
using System.Net;
using System.Net.NetworkInformation;
using System.Net.Sockets;
using System.Reflection;
using System.Text.RegularExpressions;
using System.Threading;
using System.Windows.Forms;
using System.Web.Script.Serialization;
using Microsoft.Win32;

namespace ACJNexusAgent
{
    internal static class Program
    {
        private const string MutexName = @"Local\ACJNexusDesktopAgentMutex";
        private const string DefaultBaseUrl = "http://10.10.10.220:8000";
        private const string StartupRegPath = @"Software\Microsoft\Windows\CurrentVersion\Run";
        private const string StartupValueName = "ACJNexusAgent";

        private static string InstallDir
        {
            get
            {
                return Path.Combine(
                    Environment.GetFolderPath(Environment.SpecialFolder.LocalApplicationData),
                    "ACJNexusAgent"
                );
            }
        }

        private static string InstalledExePath
        {
            get { return Path.Combine(InstallDir, "ACJNexusAgent.exe"); }
        }

        // Nama file pengaturan alamat server
        private const string ServerFileName = "server.txt";

        // Lokasi server.txt di folder instalasi
        internal static string ServerFilePath
        {
            // %LocalAppData%\ACJNexusAgent\server.txt
            get { return Path.Combine(InstallDir, ServerFileName); }
        }

        // Alamat bawaan kalau server.txt belum ada (alamat lama acj_nexus)
        internal static string DefaultServerUrl
        {
            // Kembalikan konstanta lama
            get { return DefaultBaseUrl; }
        }

        // Cek alamat server valid: http/https absolut, tanpa query, maks. 200 karakter
        internal static bool IsValidServerUrl(string url)
        {
            // Kosong / terlalu panjang
            if (string.IsNullOrWhiteSpace(url) || url.Length > 200)
            {
                // Tidak valid
                return false;
            }
            // Hasil parsing alamat
            Uri u;
            // Harus alamat absolut http / https tanpa query
            return Uri.TryCreate(url.Trim(), UriKind.Absolute, out u)
                && (u.Scheme == Uri.UriSchemeHttp || u.Scheme == Uri.UriSchemeHttps)
                && string.IsNullOrEmpty(u.Query);
        }

        // Rapikan alamat: hapus spasi & garis miring di belakang
        internal static string NormalizeServerUrl(string url)
        {
            // Rapikan
            return (url ?? "").Trim().TrimEnd('/');
        }

        // Baca server.txt: [0] = alamat aktif, [1] = alamat cadangan. Kosong / rusak → alamat bawaan
        internal static string[] ReadServerConfig()
        {
            // Bawaan
            string aktif = DefaultServerUrl;
            // Cadangan bawaan
            string cadangan = DefaultServerUrl;
            // Baca file kalau ada
            try
            {
                // File ada
                if (File.Exists(ServerFilePath))
                {
                    // Semua baris
                    string[] baris = File.ReadAllLines(ServerFilePath);
                    // Baris 1 = aktif
                    if (baris.Length > 0 && IsValidServerUrl(baris[0]))
                    {
                        // Pakai
                        aktif = NormalizeServerUrl(baris[0]);
                        // Cadangan awal = aktif
                        cadangan = aktif;
                    }
                    // Baris 2 = cadangan
                    if (baris.Length > 1 && IsValidServerUrl(baris[1]))
                    {
                        // Pakai
                        cadangan = NormalizeServerUrl(baris[1]);
                    }
                }
            }
            catch { }

            // Hasil
            return new[] { aktif, cadangan };
        }

        // Tulis server.txt (alamat aktif + cadangan)
        internal static void WriteServerConfig(string aktif, string cadangan)
        {
            // Abaikan kalau gagal (mis. folder terkunci), agent tetap jalan dengan alamat di memori
            try
            {
                // Buat folder kalau belum ada
                if (!Directory.Exists(InstallDir))
                {
                    // Buat
                    Directory.CreateDirectory(InstallDir);
                }
                // Tulis 2 baris
                File.WriteAllLines(ServerFilePath, new[] { NormalizeServerUrl(aktif), NormalizeServerUrl(cadangan) });
            }
            catch { }
        }

        // Ambil nilai argumen --server <url> (null kalau tidak ada / tidak valid)
        private static string ServerFromArgs(string[] args)
        {
            // Cari pasangan --server url
            for (int i = 0; args != null && i < args.Length - 1; i++)
            {
                // Ketemu
                if (string.Equals(args[i], "--server", StringComparison.OrdinalIgnoreCase) && IsValidServerUrl(args[i + 1]))
                {
                    // Kembalikan
                    return NormalizeServerUrl(args[i + 1]);
                }
            }

            // Tidak ada
            return null;
        }

        [STAThread]
        private static void Main(string[] args)
        {
            if (args != null && args.Length > 0 && string.Equals(args[0], "--cleanup", StringComparison.OrdinalIgnoreCase))
            {
                RunCleanup();
                return;
            }

            string currentExe = Assembly.GetExecutingAssembly().Location;

            // Alamat dari argumen --server (boleh kosong)
            string serverArg = ServerFromArgs(args);

            if (!IsRunningFromInstallDir(currentExe))
            {
                // Instal ke folder tetap + simpan alamat server
                SelfInstallAndLaunch(currentExe, serverArg);
                return;
            }

            // Dijalankan dari folder instalasi dengan --server: simpan alamat baru
            if (serverArg != null)
            {
                // Aktif = cadangan = alamat baru
                WriteServerConfig(serverArg, serverArg);
            }

            bool createdNew;
            using (var mutex = new Mutex(true, MutexName, out createdNew))
            {
                if (!createdNew)
                {
                    return;
                }

                EnsureStartupRegistry();
                Application.EnableVisualStyles();
                Application.SetCompatibleTextRenderingDefault(false);
                Application.Run(new TrayAgentContext());
            }
        }

        private static bool IsRunningFromInstallDir(string currentExe)
        {
            try
            {
                string a = Path.GetFullPath(currentExe).TrimEnd('\\');
                string b = Path.GetFullPath(InstalledExePath).TrimEnd('\\');
                return string.Equals(a, b, StringComparison.OrdinalIgnoreCase);
            }
            catch
            {
                return false;
            }
        }

        private static void SelfInstallAndLaunch(string sourceExe, string serverArg)
        {
            try
            {
                int myPid = Process.GetCurrentProcess().Id;
                foreach (Process p in Process.GetProcessesByName("ACJNexusAgent"))
                {
                    if (p.Id != myPid)
                    {
                        try
                        {
                            p.Kill();
                            p.WaitForExit(2000);
                        }
                        catch { }
                    }
                }

                if (!Directory.Exists(InstallDir))
                {
                    Directory.CreateDirectory(InstallDir);
                }

                File.Copy(sourceExe, InstalledExePath, true);

                // Alamat server: argumen --server, lalu server.txt di samping exe yang dijalankan
                string url = serverArg;
                // Belum ada dari argumen
                if (url == null)
                {
                    // server.txt di folder exe sumber (diunduh dari menu Pengaturan Agent)
                    string disamping = Path.Combine(Path.GetDirectoryName(sourceExe) ?? "", ServerFileName);
                    // Ada dan baris pertamanya valid
                    if (File.Exists(disamping))
                    {
                        // Semua baris
                        string[] baris = File.ReadAllLines(disamping);
                        // Pakai baris pertama
                        if (baris.Length > 0 && IsValidServerUrl(baris[0]))
                        {
                            // Alamat
                            url = NormalizeServerUrl(baris[0]);
                        }
                    }
                }
                // Ada alamat baru: tulis server.txt di folder instalasi (pemasangan ulang tanpa alamat = server.txt lama tetap)
                if (url != null)
                {
                    // Aktif = cadangan = alamat baru
                    WriteServerConfig(url, url);
                }
                EnsureStartupRegistry();

                Process.Start(new ProcessStartInfo
                {
                    FileName = InstalledExePath,
                    WorkingDirectory = InstallDir,
                    UseShellExecute = true
                });

                MessageBox.Show(
                    "ACJ Nexus Client Agent berhasil dipasang dan aktif di System Tray (pojok kanan bawah).\n\nServer: " + ReadServerConfig()[0] + "\n\nUntuk menghapus nanti: klik kanan ikon perisai di System Tray lalu pilih 'Uninstall Agent'.",
                    "ACJ Nexus Agent",
                    MessageBoxButtons.OK,
                    MessageBoxIcon.Information
                );
            }
            catch (Exception ex)
            {
                MessageBox.Show(
                    "Gagal memasang ACJ Nexus Agent:\n" + ex.Message,
                    "ACJ Nexus Agent",
                    MessageBoxButtons.OK,
                    MessageBoxIcon.Error
                );
            }
        }

        internal static void EnsureStartupRegistry()
        {
            try
            {
                using (RegistryKey key = Registry.CurrentUser.OpenSubKey(StartupRegPath, true))
                {
                    if (key != null)
                    {
                        key.SetValue(StartupValueName, "\"" + InstalledExePath + "\"", RegistryValueKind.String);
                    }
                }
            }
            catch { }
        }

        internal static void RemoveStartupRegistry()
        {
            try
            {
                using (RegistryKey key = Registry.CurrentUser.OpenSubKey(StartupRegPath, true))
                {
                    if (key != null && key.GetValue(StartupValueName) != null)
                    {
                        key.DeleteValue(StartupValueName, false);
                    }
                }
            }
            catch { }
        }

        internal static void StartSelfUninstall()
        {
            RemoveStartupRegistry();

            string currentExe = Assembly.GetExecutingAssembly().Location;
            string tempCleanupExe = Path.Combine(Path.GetTempPath(), "ACJNexusAgent_uninstall_" + Guid.NewGuid().ToString("N") + ".exe");

            try
            {
                File.Copy(currentExe, tempCleanupExe, true);
                Process.Start(new ProcessStartInfo
                {
                    FileName = tempCleanupExe,
                    Arguments = "--cleanup",
                    UseShellExecute = true,
                    WindowStyle = ProcessWindowStyle.Hidden
                });
            }
            catch { }
        }

        private static void RunCleanup()
        {
            Thread.Sleep(1500);
            try
            {
                if (Directory.Exists(InstallDir))
                {
                    Directory.Delete(InstallDir, true);
                }
            }
            catch { }

            MessageBox.Show(
                "ACJ Nexus Client Agent berhasil dihapus dari komputer ini.",
                "Uninstall Selesai",
                MessageBoxButtons.OK,
                MessageBoxIcon.Information
            );
        }
    }

    internal sealed class AlertItem
    {
        public string Id { get; set; }
        public string TargetIp { get; set; }
        public string DeviceName { get; set; }
        public string Title { get; set; }
        public string Message { get; set; }
        public string Mode { get; set; }
        public string Status { get; set; }
        public string CreatedAt { get; set; }

        public string GetKey()
        {
            return (Id ?? "") + "|" + (Title ?? "") + "|" + (Message ?? "");
        }
    }

    internal sealed class TrayAgentContext : ApplicationContext
    {
        // Alamat server aktif (bisa berubah dari menu Pengaturan Agent)
        private string _baseUrl;
        // Alamat cadangan: alamat terakhir yang berhasil dihubungi
        private string _fallbackUrl;
        // Jumlah gagal berturut-turut di alamat aktif
        private int _failCount;
        // Baris menu tray yang menampilkan alamat server
        private ToolStripMenuItem _serverItem;
        private readonly NotifyIcon _trayIcon;
        private readonly System.Windows.Forms.Timer _pollTimer;
        private AlertLockForm _activeForm;
        private bool _allowFormClose;
        private bool _isChecking;

        public TrayAgentContext()
        {
            // Alamat dari server.txt (atau bawaan)
            string[] cfg = Program.ReadServerConfig();
            // Alamat aktif
            _baseUrl = cfg[0];
            // Alamat cadangan
            _fallbackUrl = cfg[1];

            var contextMenu = new ContextMenuStrip();
            var statusItem = new ToolStripMenuItem("ACJ Nexus Agent (Aktif)") { Enabled = false };
            var checkNowItem = new ToolStripMenuItem("Cek Peringatan Sekarang", null, (s, e) => PollServer());
            var uninstallItem = new ToolStripMenuItem("Uninstall Agent", null, (s, e) => UninstallApplication());
            var exitItem = new ToolStripMenuItem("Keluar Sementara", null, (s, e) => ExitApplication());

            contextMenu.Items.Add(statusItem);
            // Baris info alamat server (tidak bisa diklik, supaya user tidak mengganti alamat sendiri)
            _serverItem = new ToolStripMenuItem("Server: " + _baseUrl) { Enabled = false };
            contextMenu.Items.Add(_serverItem);
            contextMenu.Items.Add(new ToolStripSeparator());
            contextMenu.Items.Add(checkNowItem);
            contextMenu.Items.Add(exitItem);
            contextMenu.Items.Add(new ToolStripSeparator());
            contextMenu.Items.Add(uninstallItem);

            _trayIcon = new NotifyIcon
            {
                Icon = SystemIcons.Shield,
                Text = "ACJ Nexus Client Agent",
                ContextMenuStrip = contextMenu,
                Visible = true
            };

            _pollTimer = new System.Windows.Forms.Timer
            {
                Interval = 3000
            };
            _pollTimer.Tick += (s, e) => PollServer();
            _pollTimer.Start();

            PollServer();
        }

        private void PollServer()
        {
            if (_isChecking)
            {
                return;
            }

            _isChecking = true;
            try
            {
                string localIp = GetLocalIpAddress();
                if (string.IsNullOrWhiteSpace(localIp))
                {
                    return;
                }

                string url = _baseUrl + "/api/client-alert/check?ip=" + Uri.EscapeDataString(localIp);
                // Jawaban server
                string body;
                // Server tidak bisa dihubungi: hitung gagal (layar yang terkunci TETAP terkunci)
                try
                {
                    // Panggil API
                    body = FetchJson(url);
                }
                catch
                {
                    // Catat gagal, mungkin kembali ke alamat cadangan
                    HandleFailure();
                    return;
                }
                if (string.IsNullOrWhiteSpace(body))
                {
                    // Jawaban kosong dihitung gagal
                    HandleFailure();
                    return;
                }
                // Berhasil: alamat ini jadi cadangan, terapkan pengaturan dari server
                HandleSuccess(body);

                AlertItem alert = ParseActiveAlert(body);
                if (alert == null || string.IsNullOrWhiteSpace(alert.Id))
                {
                    CloseAlertWindow();
                    return;
                }

                if (_activeForm != null && !_activeForm.IsDisposed)
                {
                    _activeForm.UpdateAlert(alert);
                    _activeForm.EnforceTopLock();
                    return;
                }

                ShowAlertWindow(alert);
            }
            catch { }
            finally
            {
                _isChecking = false;
            }
        }

        // Cek berhasil: alamat aktif tersimpan sebagai cadangan, lalu terapkan "agent" dari server
        private void HandleSuccess(string body)
        {
            // Hitungan gagal diulang
            _failCount = 0;
            // Alamat aktif terbukti bisa dihubungi → jadi cadangan
            if (!string.Equals(_fallbackUrl, _baseUrl, StringComparison.OrdinalIgnoreCase))
            {
                // Simpan
                _fallbackUrl = _baseUrl;
                Program.WriteServerConfig(_baseUrl, _fallbackUrl);
            }
            // Terapkan pengaturan dari menu Pengaturan Agent
            ApplyAgentSettings(body);
        }

        // Cek gagal: setelah ±1 menit gagal terus di alamat baru, kembali ke alamat cadangan
        private void HandleFailure()
        {
            // Tambah hitungan
            _failCount++;
            // Batas gagal = 60 detik / jeda cek (minimal 5 kali)
            int batas = Math.Max(5, 60000 / Math.Max(1000, _pollTimer.Interval));
            // Sudah lewat batas dan alamat aktif berbeda dengan cadangan
            if (_failCount >= batas && !string.Equals(_fallbackUrl, _baseUrl, StringComparison.OrdinalIgnoreCase))
            {
                // Kembali ke cadangan
                SwitchServer(_fallbackUrl, _fallbackUrl);
            }
        }

        // Baca kunci "agent" dari jawaban server: server_url & interval_detik
        private void ApplyAgentSettings(string body)
        {
            // Abaikan jawaban yang tidak bisa dibaca
            try
            {
                // Parse JSON
                var root = new JavaScriptSerializer().DeserializeObject(body) as System.Collections.Generic.IDictionary<string, object>;
                // Tidak ada kunci agent (server lama)
                if (root == null || !root.ContainsKey("agent"))
                {
                    // Selesai
                    return;
                }
                // Objek agent
                var agent = root["agent"] as System.Collections.Generic.IDictionary<string, object>;
                // Kosong
                if (agent == null)
                {
                    // Selesai
                    return;
                }
                // Jeda cek 3–60 detik
                if (agent.ContainsKey("interval_detik") && agent["interval_detik"] != null)
                {
                    // Angka detik
                    int detik;
                    // Valid
                    if (int.TryParse(agent["interval_detik"].ToString(), out detik) && detik >= 3 && detik <= 60 && _pollTimer.Interval != detik * 1000)
                    {
                        // Terapkan
                        _pollTimer.Interval = detik * 1000;
                    }
                }
                // Alamat server baru
                if (agent.ContainsKey("server_url") && agent["server_url"] != null)
                {
                    // Alamat
                    string baru = Program.NormalizeServerUrl(agent["server_url"].ToString());
                    // Valid dan berbeda: pindah, alamat sekarang (yang terbukti jalan) jadi cadangan
                    if (Program.IsValidServerUrl(baru) && !string.Equals(baru, _baseUrl, StringComparison.OrdinalIgnoreCase))
                    {
                        // Pindah
                        SwitchServer(baru, _baseUrl);
                    }
                }
            }
            catch { }
        }

        // Ganti alamat aktif + cadangan, simpan ke server.txt, perbarui menu tray
        private void SwitchServer(string aktif, string cadangan)
        {
            // Simpan di memori
            _baseUrl = aktif;
            _fallbackUrl = cadangan;
            // Hitungan gagal diulang
            _failCount = 0;
            // Simpan ke file
            Program.WriteServerConfig(_baseUrl, _fallbackUrl);
            // Perbarui teks menu tray
            if (_serverItem != null)
            {
                // Teks baru
                _serverItem.Text = "Server: " + _baseUrl;
            }
        }

        private void ShowAlertWindow(AlertItem alert)
        {
            _allowFormClose = false;
            _activeForm = new AlertLockForm(alert);
            _activeForm.FormClosing += (s, e) =>
            {
                if (!_allowFormClose)
                {
                    e.Cancel = true;
                    _activeForm.EnforceTopLock();
                }
            };
            _activeForm.FormClosed += (s, e) =>
            {
                if (_activeForm != null)
                {
                    _activeForm.Dispose();
                    _activeForm = null;
                }
            };
            _activeForm.Show();
            _activeForm.EnforceTopLock();
        }

        private void CloseAlertWindow()
        {
            if (_activeForm != null && !_activeForm.IsDisposed)
            {
                _allowFormClose = true;
                _activeForm.Close();
                _activeForm = null;
            }
        }

        private static string FetchJson(string url)
        {
            var request = (HttpWebRequest)WebRequest.Create(url);
            request.Method = "GET";
            request.Timeout = 3000;
            request.ReadWriteTimeout = 3000;
            request.Accept = "application/json";

            using (var response = (HttpWebResponse)request.GetResponse())
            using (var reader = new StreamReader(response.GetResponseStream()))
            {
                return reader.ReadToEnd();
            }
        }

        private static AlertItem ParseActiveAlert(string json)
        {
            if (Regex.IsMatch(json, "\"alert\"\\s*:\\s*null", RegexOptions.IgnoreCase))
            {
                return null;
            }

            var serializer = new JavaScriptSerializer();
            var root = serializer.DeserializeObject(json) as System.Collections.Generic.IDictionary<string, object>;
            if (root == null || !root.ContainsKey("alert") || root["alert"] == null)
            {
                return null;
            }

            var alertObj = root["alert"] as System.Collections.Generic.IDictionary<string, object>;
            if (alertObj == null)
            {
                return null;
            }

            string status = GetStringValue(alertObj, "status");
            if (!string.IsNullOrWhiteSpace(status) && !string.Equals(status, "active", StringComparison.OrdinalIgnoreCase))
            {
                return null;
            }

            string id = GetStringValue(alertObj, "id");
            if (string.IsNullOrWhiteSpace(id))
            {
                return null;
            }

            return new AlertItem
            {
                Id = id,
                TargetIp = GetStringValue(alertObj, "target_ip"),
                DeviceName = GetStringValue(alertObj, "device_name"),
                Title = GetStringValue(alertObj, "title"),
                Message = GetStringValue(alertObj, "message"),
                Mode = GetStringValue(alertObj, "mode"),
                Status = status,
                CreatedAt = GetStringValue(alertObj, "created_at")
            };
        }

        private static string GetStringValue(System.Collections.Generic.IDictionary<string, object> dict, string key)
        {
            if (dict != null && dict.ContainsKey(key) && dict[key] != null)
            {
                return dict[key].ToString();
            }
            return "";
        }

        private static string GetLocalIpAddress()
        {
            try
            {
                foreach (NetworkInterface ni in NetworkInterface.GetAllNetworkInterfaces())
                {
                    if (ni.OperationalStatus != OperationalStatus.Up)
                    {
                        continue;
                    }
                    if (ni.NetworkInterfaceType == NetworkInterfaceType.Loopback)
                    {
                        continue;
                    }

                    IPInterfaceProperties props = ni.GetIPProperties();
                    foreach (UnicastIPAddressInformation ip in props.UnicastAddresses)
                    {
                        if (ip.Address.AddressFamily == AddressFamily.InterNetwork)
                        {
                            string addr = ip.Address.ToString();
                            if (!addr.StartsWith("127.") && !addr.StartsWith("169.254."))
                            {
                                return addr;
                            }
                        }
                    }
                }
            }
            catch { }

            try
            {
                IPHostEntry host = Dns.GetHostEntry(Dns.GetHostName());
                foreach (IPAddress ip in host.AddressList)
                {
                    if (ip.AddressFamily == AddressFamily.InterNetwork)
                    {
                        string addr = ip.ToString();
                        if (!addr.StartsWith("127.") && !addr.StartsWith("169.254."))
                        {
                            return addr;
                        }
                    }
                }
            }
            catch { }

            return null;
        }

        private void UninstallApplication()
        {
            DialogResult confirm = MessageBox.Show(
                "Hapus ACJ Nexus Client Agent dari komputer ini?",
                "Konfirmasi Uninstall",
                MessageBoxButtons.YesNo,
                MessageBoxIcon.Question
            );

            if (confirm != DialogResult.Yes)
            {
                return;
            }

            Program.StartSelfUninstall();
            ExitApplication();
        }

        private void ExitApplication()
        {
            _pollTimer.Stop();
            _pollTimer.Dispose();
            CloseAlertWindow();

            _trayIcon.Visible = false;
            _trayIcon.Dispose();
            Application.ExitThread();
        }
    }

    internal sealed class AlertLockForm : Form
    {
        private readonly Panel _containerPanel;
        private readonly Panel _headerPanel;
        private readonly Label _lblBadge;
        private readonly Label _lblTitle;
        private readonly Label _lblSub;
        private readonly Label _lblSection;
        private readonly Panel _messageCard;
        private readonly RichTextBox _txtMessage;
        private readonly Label _lblFooterNotice;
        private readonly Label _lblSent;
        private readonly System.Windows.Forms.Timer _lockTimer;

        public AlertLockForm(AlertItem alert)
        {
            Text = "PERINGATAN KEAMANAN IT - ACJ NEXUS";
            FormBorderStyle = FormBorderStyle.None;
            StartPosition = FormStartPosition.Manual;
            Bounds = Screen.PrimaryScreen.Bounds;
            TopMost = true;
            ShowInTaskbar = false;
            KeyPreview = true;
            BackColor = Color.FromArgb(18, 6, 8);
            Font = new Font("Segoe UI", 12F);

            _containerPanel = new Panel
            {
                BackColor = Color.FromArgb(28, 10, 14),
                BorderStyle = BorderStyle.FixedSingle
            };
            Controls.Add(_containerPanel);

            _headerPanel = new Panel
            {
                Dock = DockStyle.Top,
                Height = 175,
                BackColor = Color.FromArgb(127, 29, 29)
            };
            _containerPanel.Controls.Add(_headerPanel);

            var stripe = new Panel
            {
                Dock = DockStyle.Left,
                Width = 14,
                BackColor = Color.FromArgb(239, 68, 68)
            };
            _headerPanel.Controls.Add(stripe);

            _lblBadge = new Label
            {
                Text = "AKSES KOMPUTER DIKUNCI SEMENTARA  |  KONFIRMASI KE TIM IT WAJIB",
                ForeColor = Color.FromArgb(254, 202, 202),
                Font = new Font("Segoe UI", 11F, FontStyle.Bold),
                Location = new Point(36, 20),
                AutoSize = true
            };
            _headerPanel.Controls.Add(_lblBadge);

            _lblTitle = new Label
            {
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 30F, FontStyle.Bold),
                Location = new Point(34, 52),
                AutoEllipsis = true,
                UseMnemonic = false
            };
            _headerPanel.Controls.Add(_lblTitle);

            _lblSub = new Label
            {
                Text = "PERINGATAN RESMI KEAMANAN JARINGAN",
                ForeColor = Color.FromArgb(252, 165, 165),
                Font = new Font("Segoe UI", 11F, FontStyle.Bold),
                Location = new Point(36, 124),
                AutoSize = true
            };
            _headerPanel.Controls.Add(_lblSub);

            _lblSection = new Label
            {
                Text = "RINCIAN PERINGATAN & TINDAKAN",
                ForeColor = Color.FromArgb(248, 113, 113),
                Font = new Font("Segoe UI", 12F, FontStyle.Bold),
                Location = new Point(36, 198),
                AutoSize = true
            };
            _containerPanel.Controls.Add(_lblSection);

            _messageCard = new Panel
            {
                BackColor = Color.FromArgb(15, 5, 7),
                BorderStyle = BorderStyle.FixedSingle
            };
            _containerPanel.Controls.Add(_messageCard);

            _txtMessage = new RichTextBox
            {
                ReadOnly = true,
                BorderStyle = BorderStyle.None,
                BackColor = Color.FromArgb(15, 5, 7),
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 22F, FontStyle.Bold),
                ScrollBars = RichTextBoxScrollBars.Vertical,
                DetectUrls = false,
                TabStop = false
            };
            _txtMessage.Enter += (s, e) => _containerPanel.Focus();
            _messageCard.Controls.Add(_txtMessage);

            _lblFooterNotice = new Label
            {
                Text = "Layar akan terbuka otomatis setelah di verifikasi dan menghentikan peringatan.",
                ForeColor = Color.FromArgb(254, 202, 202),
                Font = new Font("Segoe UI", 12F, FontStyle.Bold),
                AutoEllipsis = true
            };
            _containerPanel.Controls.Add(_lblFooterNotice);

            _lblSent = new Label
            {
                ForeColor = Color.FromArgb(203, 213, 225),
                Font = new Font("Segoe UI", 11F)
            };
            _containerPanel.Controls.Add(_lblSent);

            LayoutControls();
            UpdateAlert(alert);

            _lockTimer = new System.Windows.Forms.Timer
            {
                Interval = 800
            };
            _lockTimer.Tick += (s, e) => EnforceTopLock();
            _lockTimer.Start();
        }

        private void LayoutControls()
        {
            Rectangle screenBounds = Screen.PrimaryScreen.Bounds;
            Bounds = screenBounds;

            int marginX = Math.Max(40, screenBounds.Width / 14);
            int marginY = Math.Max(36, screenBounds.Height / 14);

            _containerPanel.Location = new Point(marginX, marginY);
            _containerPanel.Size = new Size(
                Math.Max(600, screenBounds.Width - (marginX * 2)),
                Math.Max(420, screenBounds.Height - (marginY * 2))
            );

            int innerWidth = _containerPanel.ClientSize.Width;
            int innerHeight = _containerPanel.ClientSize.Height;

            _lblTitle.Size = new Size(Math.Max(200, innerWidth - 72), 62);

            int cardTop = _headerPanel.Height + 56;
            int footerHeight = 76;
            int cardHeight = Math.Max(140, innerHeight - cardTop - footerHeight - 24);

            _messageCard.Location = new Point(36, cardTop);
            _messageCard.Size = new Size(Math.Max(200, innerWidth - 72), cardHeight);

            _txtMessage.Location = new Point(24, 20);
            _txtMessage.Size = new Size(
                Math.Max(160, _messageCard.ClientSize.Width - 48),
                Math.Max(100, _messageCard.ClientSize.Height - 40)
            );

            int footerTop = _messageCard.Bottom + 18;
            _lblFooterNotice.Location = new Point(36, footerTop);
            _lblFooterNotice.Size = new Size(Math.Max(200, innerWidth - 72), 30);

            _lblSent.Location = new Point(36, footerTop + 32);
            _lblSent.Size = new Size(Math.Max(200, innerWidth - 72), 26);
        }

        public void EnforceTopLock()
        {
            if (IsDisposed)
            {
                return;
            }

            Rectangle screenBounds = Screen.PrimaryScreen.Bounds;
            if (Bounds != screenBounds)
            {
                Bounds = screenBounds;
                LayoutControls();
            }

            TopMost = true;
            BringToFront();
            Activate();
        }

        protected override void OnKeyDown(KeyEventArgs e)
        {
            if (e.Alt && (e.KeyCode == Keys.F4 || e.KeyCode == Keys.Tab))
            {
                e.Handled = true;
                e.SuppressKeyPress = true;
                return;
            }
            base.OnKeyDown(e);
        }

        protected override void OnFormClosed(FormClosedEventArgs e)
        {
            if (_lockTimer != null)
            {
                _lockTimer.Stop();
                _lockTimer.Dispose();
            }
            base.OnFormClosed(e);
        }

        public void UpdateAlert(AlertItem alert)
        {
            if (alert == null)
            {
                return;
            }

            string title = string.IsNullOrWhiteSpace(alert.Title)
                ? "PERINGATAN KEAMANAN IT"
                : alert.Title.ToUpperInvariant();

            _lblTitle.Text = title;
            _txtMessage.Text = alert.Message ?? "";

            string infoLine = !string.IsNullOrWhiteSpace(alert.DeviceName)
                ? "Target: " + alert.DeviceName + " (" + alert.TargetIp + ")"
                : "Target IP: " + alert.TargetIp;

            if (!string.IsNullOrWhiteSpace(alert.CreatedAt))
            {
                infoLine += "  |  Waktu: " + alert.CreatedAt;
            }

            _lblSent.Text = infoLine;
        }
    }
}
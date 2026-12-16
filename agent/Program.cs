// ============================================================================
// Agent PC user untuk SIMRS IT Worklog (asal: acj_nexus/nexus-agent/Program.cs).
// Perubahan 30 Nov 2026 (ditandai komentar bahasa Indonesia):
//   - Alamat server TIDAK lagi tertulis mati: dibaca dari server.txt di folder instalasi
//     (baris 1 = alamat aktif, baris 2 = alamat cadangan / terakhir berhasil).
//   - Saat instal: alamat diambil dari argumen --server <url> atau server.txt di samping exe.
//   - Setiap cek, server mengirim "agent": {server_url, interval_detik} dari menu Pengaturan Agent;
//     agent otomatis pindah alamat & mengatur jeda cek.
//   - Pengaman: alamat baru yang tidak bisa dihubungi 1 menit → kembali ke alamat cadangan.
// Perubahan 17 Des 2026 (Tahap 14.5):
//   - Tetap 1 .exe (ACJNexusAgent.exe) dengan 2 tema:
//     1) Kunci Layar (prioritas utama, default, alur lama 100% utuh): tema Merah, tanpa hitung mundur.
//     2) Peringatan Pertama (prioritas 2, kunci JSON "peringatan_pertama"): tema Hitam & Hijau bergaya CLI,
//        header "PERINGATAN PERTAMA", hitung mundur sisa detik, blokir Alt+F4/Alt+Tab + EnforceTopLock 800ms,
//        melapor progres detik ke server selama tampil di layar (cara alternatif: tahan PC dimatikan/restart),
//        otomatis tutup saat 00:00. Jika IT klik Kunci Layar di tengah jalan, Kunci Layar langsung menggantikan.
// Build: agent\build.bat (csc .NET Framework 4, C# 5).
// ============================================================================
using System;
using System.Collections.Generic;
using System.Diagnostics;
using System.Drawing;
using System.IO;
using System.Net;
using System.Net.NetworkInformation;
using System.Net.Sockets;
using System.Reflection;
using System.Text;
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

        // Tulis ringkasan singkat hasil cek terakhir (1 file kecil tertimpa, untuk bantu diagnostik IT)
        internal static void WriteStatusLog(string text)
        {
            // Abaikan jika gagal menulis agar tidak mengganggu operasi agent
            try
            {
                if (!Directory.Exists(InstallDir))
                {
                    Directory.CreateDirectory(InstallDir);
                }
                File.WriteAllText(Path.Combine(InstallDir, "status.log"), DateTime.Now.ToString("yyyy-MM-dd HH:mm:ss") + " | " + (text ?? ""));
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

            // Uninstall oleh IT (admin): jalankan "ACJNexusAgent.exe --uninstall" dari folder instalasi.
            // Tanpa jendela, tanpa konfirmasi: hapus autostart, hentikan agent yang berjalan, lalu hapus foldernya.
            if (args != null && args.Length > 0 && string.Equals(args[0], "--uninstall", StringComparison.OrdinalIgnoreCase))
            {
                RunAdminUninstall();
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

                // Pesan pemasangan hanya untuk IT yang memasang (agent setelah ini berjalan diam tanpa ikon).
                // Uninstall dilakukan IT dengan menjalankan exe di folder instalasi memakai argumen --uninstall.
                MessageBox.Show(
                    "ACJ Nexus Client Agent v2.0 (Kunci Layar + Peringatan Pertama CLI) terpasang dan berjalan di latar belakang (tanpa ikon).\n\nServer: " + ReadServerConfig()[0]
                        + "\n\nCara menghapus (khusus IT):\n\"" + InstalledExePath + "\" --uninstall",
                    "ACJ Nexus Agent v2.0",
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

        // Uninstall oleh IT lewat perintah "--uninstall" (senyap, tanpa konfirmasi, tanpa pesan ke user).
        // Hentikan semua instance agent yang sedang berjalan, lalu hapus autostart + folder instalasi.
        internal static void RunAdminUninstall()
        {
            // Hentikan agent yang sedang berjalan (instance lain, bukan proses --uninstall ini)
            try
            {
                // PID proses saat ini
                int myPid = Process.GetCurrentProcess().Id;
                // Semua proses ACJNexusAgent
                foreach (Process p in Process.GetProcessesByName("ACJNexusAgent"))
                {
                    // Lewati diri sendiri
                    if (p.Id == myPid)
                    {
                        continue;
                    }
                    // Paksa tutup
                    try { p.Kill(); p.WaitForExit(3000); } catch { }
                }
            }
            catch { }

            // Hapus autostart + salin ke temp lalu hapus folder instalasi (senyap)
            StartSelfUninstall();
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
            // Tanpa pesan apa pun: uninstall berlangsung senyap supaya tidak terlihat oleh user PC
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

    // Data Peringatan Pertama (cabang baru Tahap 14.5, terpisah dari AlertItem Kunci Layar)
    internal sealed class FirstWarningItem
    {
        // ID baris pengingat_klien di server (untuk melapor progres sisa detik)
        public string Id { get; set; }
        // Alamat IP target
        public string TargetIp { get; set; }
        // Nama perangkat target
        public string DeviceName { get; set; }
        // Judul peringatan
        public string Title { get; set; }
        // Isi narasi peringatan
        public string Message { get; set; }
        // Total durasi awal (detik)
        public int DurasiDetik { get; set; }
        // Sisa durasi yang belum ditonton (detik)
        public int SisaDetik { get; set; }
        // Status dari server (aktif / selesai)
        public string Status { get; set; }
        // Waktu dikirim (teks WIB)
        public string CreatedAt { get; set; }
    }

    internal sealed class TrayAgentContext : ApplicationContext
    {
        // Alamat server aktif (bisa berubah dari menu Pengaturan Agent)
        private string _baseUrl;
        // Alamat cadangan: alamat terakhir yang berhasil dihubungi
        private string _fallbackUrl;
        // Jumlah gagal berturut-turut di alamat aktif
        private int _failCount;
        // Agent berjalan DIAM tanpa ikon tray (permintaan Mas Rahman 1 Des 2026): supaya keberadaannya tidak
        // terlihat user PC dan tidak bisa dimatikan sendiri. Uninstall hanya oleh IT lewat "--uninstall".
        private readonly System.Windows.Forms.Timer _pollTimer;
        private AlertLockForm _activeForm;
        private bool _allowFormClose;
        // Jendela Peringatan Pertama (tema CLI hitam-hijau, terpisah dari Kunci Layar Merah)
        private FirstWarningCliForm _firstWarningForm;
        // Izin tutup jendela Peringatan Pertama (hanya true saat 00:00 selesai, terganti Kunci Layar, atau uninstall)
        private bool _allowFirstWarningClose;
        private bool _isChecking;

        public TrayAgentContext()
        {
            // Alamat dari server.txt (atau bawaan)
            string[] cfg = Program.ReadServerConfig();
            // Alamat aktif
            _baseUrl = cfg[0];
            // Alamat cadangan
            _fallbackUrl = cfg[1];

            // Tidak ada NotifyIcon / menu tray: agent berjalan tanpa jejak tampilan.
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

                // PRIORITAS 1 (Kunci Layar Merah — alur lama dipertahankan utuh sebagai default)
                AlertItem alert = ParseActiveAlert(body);
                if (alert != null && !string.IsNullOrWhiteSpace(alert.Id))
                {
                    Program.WriteStatusLog("OK v2.0 | IP=" + localIp + " | url=" + _baseUrl + " | alert=ID:" + alert.Id);
                    // Jika sedang tampil Peringatan Pertama, tutup segera agar Kunci Layar langsung menang tanpa konflik
                    CloseFirstWarningWindow();

                    if (_activeForm != null && !_activeForm.IsDisposed)
                    {
                        _activeForm.UpdateAlert(alert);
                        _activeForm.EnforceTopLock();
                        return;
                    }

                    ShowAlertWindow(alert);
                    return;
                }

                // Tidak sedang dikunci Kunci Layar → tutup Kunci Layar bila sebelumnya terbuka
                CloseAlertWindow();

                // PRIORITAS 2 (Hanya jika tidak sedang dikunci): cek Peringatan Pertama (tema CLI hitam-hijau)
                FirstWarningItem warning = ParseFirstWarning(body);
                if (warning == null || string.IsNullOrWhiteSpace(warning.Id) || warning.SisaDetik <= 0)
                {
                    Program.WriteStatusLog("OK v2.0 | IP=" + localIp + " | url=" + _baseUrl + " | alert=null | pp=null");
                    // Tidak ada Peringatan Pertama aktif → pastikan jendela Peringatan Pertama tertutup
                    CloseFirstWarningWindow();
                    return;
                }

                Program.WriteStatusLog("OK v2.0 | IP=" + localIp + " | url=" + _baseUrl + " | alert=null | pp=ID:" + warning.Id + " sisa=" + warning.SisaDetik);

                // Jika jendela Peringatan Pertama sudah terbuka
                if (_firstWarningForm != null && !_firstWarningForm.IsDisposed)
                {
                    // ID sama: pertahankan hitung mundur berjalan dan jaga tetap di posisi paling atas
                    if (string.Equals(_firstWarningForm.WarningId, warning.Id, StringComparison.OrdinalIgnoreCase))
                    {
                        _firstWarningForm.EnforceTopLock();
                        return;
                    }
                    // ID berbeda (peringatan baru): tutup yang lama dulu
                    CloseFirstWarningWindow();
                }

                // Tampilkan jendela Peringatan Pertama tema CLI hitam-hijau
                ShowFirstWarningWindow(warning, localIp);
            }
            catch (Exception ex)
            {
                // Catat galat terakhir supaya mudah dilacak IT bila ada kendala
                Program.WriteStatusLog("ERR v2.0 | " + ex.GetType().Name + ": " + ex.Message);
            }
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
            // Simpan ke file (tidak ada menu tray yang perlu diperbarui)
            Program.WriteServerConfig(_baseUrl, _fallbackUrl);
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

        // Tampilkan jendela Peringatan Pertama (tema CLI hitam-hijau + hitung mundur + lapor progres ke server)
        private void ShowFirstWarningWindow(FirstWarningItem warning, string localIp)
        {
            // Kunci penutupan paksa selama durasi belum habis
            _allowFirstWarningClose = false;
            // Buat form CLI hitam-hijau dengan callback lapor progres (cara alternatif) & callback selesai
            _firstWarningForm = new FirstWarningCliForm(
                warning,
                localIp,
                ReportFirstWarningProgress,
                CloseFirstWarningWindow
            );
            // Tolak segala upaya menutup jendela sebelum waktu habis (Alt+F4 / close message)
            _firstWarningForm.FormClosing += (s, e) =>
            {
                // Hanya boleh tutup jika diizinkan sistem (00:00 selesai / terganti Kunci Layar / uninstall)
                if (!_allowFirstWarningClose)
                {
                    // Batalkan penutupan
                    e.Cancel = true;
                    // Paksa kembali ke atas layar
                    _firstWarningForm.EnforceTopLock();
                }
            };
            // Bersihkan referensi saat form benar-benar tertutup
            _firstWarningForm.FormClosed += (s, e) =>
            {
                // Lepas resource form
                if (_firstWarningForm != null)
                {
                    _firstWarningForm.Dispose();
                    _firstWarningForm = null;
                }
            };
            // Tampilkan layar penuh dan paksa paling depan
            _firstWarningForm.Show();
            _firstWarningForm.EnforceTopLock();
        }

        // Tutup jendela Peringatan Pertama secara sah (setelah 00:00 habis, terganti Kunci Layar, atau keluar)
        private void CloseFirstWarningWindow()
        {
            // Pastikan form masih ada dan belum dibuang
            if (_firstWarningForm != null && !_firstWarningForm.IsDisposed)
            {
                // Izinkan FormClosing
                _allowFirstWarningClose = true;
                // Tutup form
                _firstWarningForm.Close();
                // Kosongkan referensi
                _firstWarningForm = null;
            }
        }

        // Kirim laporan progres Peringatan Pertama ke server (dipanggil di thread latar belakang dari form CLI).
        // Mengembalikan sisa_detik terbaru dari server (>= 0), atau -1 jika jaringan gagal.
        private int ReportFirstWarningProgress(string warningId, string localIp, int detikTampil)
        {
            // Parse ID menjadi angka bulat
            int parsedId;
            if (!int.TryParse(warningId, out parsedId) || parsedId <= 0)
            {
                // ID tidak valid
                return -1;
            }

            // Susun alamat endpoint progres Peringatan Pertama
            string url = _baseUrl + "/api/client-alert/peringatan-pertama/progres";
            // Susun objek JSON kiriman
            var payload = new Dictionary<string, object>();
            // ID pengingat_klien
            payload["id"] = parsedId;
            // IP lokal PC
            payload["ip"] = localIp ?? "";
            // Jumlah detik yang baru saja benar-benar tampil di layar
            payload["detik_tampil"] = detikTampil;

            try
            {
                // Ubah ke teks JSON
                string jsonBody = new JavaScriptSerializer().Serialize(payload);
                // Kirim HTTP POST ke server
                string resp = PostJson(url, jsonBody);
                // Jika kosong dianggap gagal
                if (string.IsNullOrWhiteSpace(resp))
                {
                    return -1;
                }
                // Parse jawaban JSON server
                var root = new JavaScriptSerializer().DeserializeObject(resp) as IDictionary<string, object>;
                if (root == null)
                {
                    return -1;
                }
                // Jika status sudah selesai → kembalikan 0
                string status = GetStringValue(root, "status");
                if (string.Equals(status, "selesai", StringComparison.OrdinalIgnoreCase))
                {
                    return 0;
                }
                // Ambil sisa_detik terbaru dari server
                int sisaServer;
                if (int.TryParse(GetStringValue(root, "sisa_detik"), out sisaServer))
                {
                    return Math.Max(0, sisaServer);
                }
            }
            catch
            {
                // Gagal hubungi server → coba lagi pada siklus berikutnya
            }

            // Tandai gagal menghubungi server
            return -1;
        }

        // Kirim HTTP POST JSON sederhana (timeout 3 detik) untuk melapor progres Peringatan Pertama
        private static string PostJson(string url, string jsonBody)
        {
            // Buat permintaan HTTP POST
            var request = (HttpWebRequest)WebRequest.Create(url);
            // Metode POST
            request.Method = "POST";
            // Batas tunggu koneksi 3 detik
            request.Timeout = 3000;
            // Batas tunggu baca/tulis 3 detik
            request.ReadWriteTimeout = 3000;
            // Format kirim & terima JSON
            request.ContentType = "application/json";
            request.Accept = "application/json";

            // Ubah body JSON menjadi byte UTF-8
            byte[] bytes = Encoding.UTF8.GetBytes(jsonBody ?? "{}");
            // Panjang isi
            request.ContentLength = bytes.Length;
            // Tulis ke stream permintaan
            using (Stream reqStream = request.GetRequestStream())
            {
                reqStream.Write(bytes, 0, bytes.Length);
            }

            // Baca jawaban server
            using (var response = (HttpWebResponse)request.GetResponse())
            using (var reader = new StreamReader(response.GetResponseStream()))
            {
                return reader.ReadToEnd();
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

        // Baca kunci "peringatan_pertama" dari jawaban /api/client-alert/check (Tahap 14.5)
        private static FirstWarningItem ParseFirstWarning(string json)
        {
            try
            {
                // Parse objek JSON akar
                var serializer = new JavaScriptSerializer();
                var root = serializer.DeserializeObject(json) as IDictionary<string, object>;
                // Tidak ada kunci peringatan_pertama atau nilainya null
                if (root == null || !root.ContainsKey("peringatan_pertama") || root["peringatan_pertama"] == null)
                {
                    return null;
                }

                // Ambil objek peringatan_pertama
                var obj = root["peringatan_pertama"] as IDictionary<string, object>;
                if (obj == null)
                {
                    return null;
                }

                // Hanya proses yang berstatus aktif
                string status = GetStringValue(obj, "status");
                if (!string.IsNullOrWhiteSpace(status) && !string.Equals(status, "aktif", StringComparison.OrdinalIgnoreCase))
                {
                    return null;
                }

                // ID wajib ada
                string id = GetStringValue(obj, "id");
                if (string.IsNullOrWhiteSpace(id))
                {
                    return null;
                }

                // Parse durasi awal & sisa detik
                int durasi;
                if (!int.TryParse(GetStringValue(obj, "durasi_detik"), out durasi) || durasi <= 0)
                {
                    durasi = 60;
                }
                int sisa;
                if (!int.TryParse(GetStringValue(obj, "sisa_detik"), out sisa) || sisa <= 0)
                {
                    return null;
                }

                // Kembalikan item Peringatan Pertama yang siap ditampilkan
                return new FirstWarningItem
                {
                    Id = id,
                    TargetIp = GetStringValue(obj, "target_ip"),
                    DeviceName = GetStringValue(obj, "device_name"),
                    Title = GetStringValue(obj, "title"),
                    Message = GetStringValue(obj, "message"),
                    DurasiDetik = durasi,
                    SisaDetik = sisa,
                    Status = status,
                    CreatedAt = GetStringValue(obj, "created_at")
                };
            }
            catch
            {
                // Jika JSON tidak terbaca, abaikan dengan aman
                return null;
            }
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

        private void ExitApplication()
        {
            // Hentikan timer cek + tutup pop-up kunci / peringatan pertama kalau ada, lalu keluar dari message loop
            _pollTimer.Stop();
            _pollTimer.Dispose();
            CloseAlertWindow();
            CloseFirstWarningWindow();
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

    // Jendela Peringatan Pertama (Tahap 14.5): tema Hitam & Hijau bergaya CLI (kontras total dengan Kunci Layar Merah).
    // Ketat selama durasi belum habis: blokir Alt+F4/Alt+Tab, FormClosing ditolak, EnforceTopLock tiap 800ms, tanpa tombol tutup.
    // Cara alternatif: melapor pengurangan detik ke server selama tampil di layar PC (tahan PC dimatikan/restart),
    // lalu otomatis tertutup sendiri saat hitungan mundur habis (00:00) dan server mengonfirmasi selesai.
    internal sealed class FirstWarningCliForm : Form
    {
        // ID baris pengingat_klien yang sedang ditampilkan
        private readonly string _warningId;
        // IP lokal PC ini
        private readonly string _localIp;
        // Total durasi awal (untuk tampilan bilah progres CLI)
        private readonly int _durasiAwal;
        // Callback pengiriman progres ke server: (id, ip, detikTampil) => sisaDetikServer (-1 jika gagal)
        private readonly Func<string, string, int, int> _reportProgress;
        // Callback penutupan sah setelah durasi habis
        private readonly Action _onFinished;
        // Sisa detik di layar saat ini
        private int _sisaDetik;
        // Akumulasi detik tampil yang belum dilaporkan ke server
        private int _pendingDetik;
        // Pengunci agar tidak mengirim 2 HTTP POST progres secara bersamaan (volatile aman lintas thread)
        private volatile bool _isReporting;
        // Panel bingkai terminal utama
        private readonly Panel _containerPanel;
        // Panel kepala CLI
        private readonly Panel _headerPanel;
        // Baris prompt CLI atas
        private readonly Label _lblPrompt;
        // Header besar "PERINGATAN PERTAMA"
        private readonly Label _lblHeader;
        // Sub-judul templat dari Master Pengingat
        private readonly Label _lblSubTitle;
        // Penampil hitung mundur besar (MM:SS)
        private readonly Label _lblCountdown;
        // Bilah progres ASCII bergaya CLI
        private readonly Label _lblProgressBar;
        // Judul bagian pesan
        private readonly Label _lblSection;
        // Kotak terminal isi narasi peringatan
        private readonly Panel _messageCard;
        // Teks narasi peringatan (read-only)
        private readonly RichTextBox _txtMessage;
        // Keterangan kaki sistem CLI
        private readonly Label _lblFooterNotice;
        // Info target IP, perangkat, dan waktu kirim
        private readonly Label _lblSent;
        // Pewaktu pengunci layar paling atas (800ms, sama ketatnya dengan Kunci Layar)
        private readonly System.Windows.Forms.Timer _lockTimer;
        // Pewaktu hitung mundur 1 detik & pemicu lapor progres tiap 3 detik
        private readonly System.Windows.Forms.Timer _countdownTimer;

        // Properti ID peringatan untuk pemeriksaan di PollServer
        public string WarningId
        {
            // Kembalikan ID pengingat_klien
            get { return _warningId; }
        }

        // Bangun jendela Peringatan Pertama tema CLI Hitam & Hijau
        public FirstWarningCliForm(
            FirstWarningItem warning,
            string localIp,
            Func<string, string, int, int> reportProgress,
            Action onFinished)
        {
            // Simpan identitas & callback
            _warningId = warning.Id ?? "";
            _localIp = localIp ?? "";
            _durasiAwal = Math.Max(1, warning.DurasiDetik);
            _sisaDetik = Math.Max(1, warning.SisaDetik);
            _pendingDetik = 0;
            _isReporting = false;
            _reportProgress = reportProgress;
            _onFinished = onFinished;

            // Pengaturan jendela layar penuh tanpa bingkai & selalu di atas (sama ketat dengan Kunci Layar)
            Text = "PERINGATAN PERTAMA - IT MONITORING RSBH";
            FormBorderStyle = FormBorderStyle.None;
            StartPosition = FormStartPosition.Manual;
            Bounds = Screen.PrimaryScreen.Bounds;
            TopMost = true;
            ShowInTaskbar = false;
            KeyPreview = true;
            // Latar belakang hitam pekat khas terminal CLI
            BackColor = Color.FromArgb(6, 10, 8);
            Font = new Font("Consolas", 11F);

            // Bingkai terminal utama
            _containerPanel = new Panel
            {
                BackColor = Color.FromArgb(10, 16, 12),
                BorderStyle = BorderStyle.FixedSingle
            };
            Controls.Add(_containerPanel);

            // Kepala terminal hijau gelap
            _headerPanel = new Panel
            {
                Dock = DockStyle.Top,
                Height = 190,
                BackColor = Color.FromArgb(12, 36, 20)
            };
            _containerPanel.Controls.Add(_headerPanel);

            // Garis aksen hijau neon di sisi kiri kepala
            var stripe = new Panel
            {
                Dock = DockStyle.Left,
                Width = 14,
                BackColor = Color.FromArgb(34, 197, 94)
            };
            _headerPanel.Controls.Add(stripe);

            // Baris prompt bergaya CLI
            _lblPrompt = new Label
            {
                Text = "C:\\RSBH\\IT-MONITORING> PERINGATAN_PERTAMA --STATUS=AKTIF --AUTO_CLOSE=00:00",
                ForeColor = Color.FromArgb(74, 222, 128),
                Font = new Font("Consolas", 11F, FontStyle.Bold),
                Location = new Point(36, 18),
                AutoSize = true
            };
            _headerPanel.Controls.Add(_lblPrompt);

            // Header utama wajib: PERINGATAN PERTAMA
            _lblHeader = new Label
            {
                Text = "PERINGATAN PERTAMA",
                ForeColor = Color.FromArgb(34, 197, 94),
                Font = new Font("Consolas", 30F, FontStyle.Bold),
                Location = new Point(34, 48),
                AutoEllipsis = true,
                UseMnemonic = false
            };
            _headerPanel.Controls.Add(_lblHeader);

            // Sub-judul dari Master Pengingat (bila judul khusus berbeda dari PERINGATAN PERTAMA)
            string subJudul = string.IsNullOrWhiteSpace(warning.Title)
                ? "PERINGATAN SEMENTARA PENGGUNAAN JARINGAN RS BHAKTI HUSADA II"
                : warning.Title.ToUpperInvariant();
            _lblSubTitle = new Label
            {
                Text = "> " + subJudul,
                ForeColor = Color.FromArgb(134, 239, 172),
                Font = new Font("Consolas", 12F, FontStyle.Bold),
                Location = new Point(36, 114),
                AutoEllipsis = true,
                UseMnemonic = false
            };
            _headerPanel.Controls.Add(_lblSubTitle);

            // Hitung mundur besar + bilah progres ASCII di bagian bawah kepala
            _lblCountdown = new Label
            {
                ForeColor = Color.FromArgb(187, 247, 208),
                Font = new Font("Consolas", 16F, FontStyle.Bold),
                Location = new Point(36, 148),
                AutoSize = true
            };
            _headerPanel.Controls.Add(_lblCountdown);

            // Bilah progres ASCII CLI
            _lblProgressBar = new Label
            {
                ForeColor = Color.FromArgb(34, 197, 94),
                Font = new Font("Consolas", 13F, FontStyle.Bold),
                Location = new Point(330, 151),
                AutoSize = true
            };
            _headerPanel.Controls.Add(_lblProgressBar);

            // Judul seksi isi pesan CLI
            _lblSection = new Label
            {
                Text = "[PESAN DARI TIM IT RSBH]",
                ForeColor = Color.FromArgb(74, 222, 128),
                Font = new Font("Consolas", 12F, FontStyle.Bold),
                Location = new Point(36, 212),
                AutoSize = true
            };
            _containerPanel.Controls.Add(_lblSection);

            // Kotak terminal hitam pekat untuk narasi peringatan
            _messageCard = new Panel
            {
                BackColor = Color.FromArgb(4, 8, 6),
                BorderStyle = BorderStyle.FixedSingle
            };
            _containerPanel.Controls.Add(_messageCard);

            // Kotak teks narasi peringatan (font monospace hijau terang)
            _txtMessage = new RichTextBox
            {
                ReadOnly = true,
                BorderStyle = BorderStyle.None,
                BackColor = Color.FromArgb(4, 8, 6),
                ForeColor = Color.FromArgb(187, 247, 208),
                Font = new Font("Consolas", 20F, FontStyle.Bold),
                ScrollBars = RichTextBoxScrollBars.Vertical,
                DetectUrls = false,
                TabStop = false,
                Text = "> " + (warning.Message ?? "")
            };
            // Cegah kursor teks berkedip di dalam RichTextBox
            _txtMessage.Enter += (s, e) => _containerPanel.Focus();
            _messageCard.Controls.Add(_txtMessage);

            // Keterangan kaki: tidak bisa ditutup sebelum waktu habis
            _lblFooterNotice = new Label
            {
                Text = "[SYSTEM] Jendela tertutup otomatis saat hitungan mundur mencapai 00:00. Jika pelanggaran berlanjut, layar akan dikunci penuh oleh Tim IT.",
                ForeColor = Color.FromArgb(74, 222, 128),
                Font = new Font("Consolas", 11F, FontStyle.Bold),
                AutoEllipsis = true
            };
            _containerPanel.Controls.Add(_lblFooterNotice);

            // Info target IP, nama perangkat, dan waktu kirim
            string infoLine = !string.IsNullOrWhiteSpace(warning.DeviceName)
                ? "TARGET: " + warning.DeviceName + " (" + warning.TargetIp + ")"
                : "TARGET IP: " + warning.TargetIp;
            if (!string.IsNullOrWhiteSpace(warning.CreatedAt))
            {
                infoLine += "  |  WAKTU: " + warning.CreatedAt;
            }
            _lblSent = new Label
            {
                Text = infoLine,
                ForeColor = Color.FromArgb(110, 165, 130),
                Font = new Font("Consolas", 10.5F)
            };
            _containerPanel.Controls.Add(_lblSent);

            // Susun ukuran dan posisi semua kontrol mengikuti resolusi layar
            LayoutControls();
            // Tampilkan angka hitung mundur & bilah progres awal
            UpdateCountdownDisplay();

            // Pewaktu 800ms untuk menjaga layar tetap fullscreen paling depan (persis Kunci Layar)
            _lockTimer = new System.Windows.Forms.Timer
            {
                Interval = 800
            };
            _lockTimer.Tick += (s, e) => EnforceTopLock();
            _lockTimer.Start();

            // Pewaktu 1 detik untuk hitung mundur & laporan progres berkala tiap 3 detik
            _countdownTimer = new System.Windows.Forms.Timer
            {
                Interval = 1000
            };
            _countdownTimer.Tick += (s, e) => OnCountdownTick();
            _countdownTimer.Start();
        }

        // Saat jendela pertama kali benar-benar tampil di layar: lapor 0 detik ke server untuk mencatat mulai_tampil_at
        protected override void OnShown(EventArgs e)
        {
            base.OnShown(e);
            SendProgressAsync(0, false);
        }

        // Atur posisi & ukuran kontrol secara responsif terhadap resolusi monitor
        private void LayoutControls()
        {
            // Ukuran layar utama
            Rectangle screenBounds = Screen.PrimaryScreen.Bounds;
            Bounds = screenBounds;

            // Margin luar terminal
            int marginX = Math.Max(40, screenBounds.Width / 14);
            int marginY = Math.Max(36, screenBounds.Height / 14);

            // Posisi & ukuran panel utama
            _containerPanel.Location = new Point(marginX, marginY);
            _containerPanel.Size = new Size(
                Math.Max(600, screenBounds.Width - (marginX * 2)),
                Math.Max(420, screenBounds.Height - (marginY * 2))
            );

            // Ukuran area dalam panel utama
            int innerWidth = _containerPanel.ClientSize.Width;
            int innerHeight = _containerPanel.ClientSize.Height;

            // Lebar judul & subjudul mengikuti panel
            _lblHeader.Size = new Size(Math.Max(200, innerWidth - 72), 58);
            _lblSubTitle.Size = new Size(Math.Max(200, innerWidth - 72), 28);

            // Ukuran kotak pesan terminal
            int cardTop = _headerPanel.Height + 52;
            int footerHeight = 76;
            int cardHeight = Math.Max(140, innerHeight - cardTop - footerHeight - 24);

            _messageCard.Location = new Point(36, cardTop);
            _messageCard.Size = new Size(Math.Max(200, innerWidth - 72), cardHeight);

            // Area teks di dalam kotak pesan
            _txtMessage.Location = new Point(24, 20);
            _txtMessage.Size = new Size(
                Math.Max(160, _messageCard.ClientSize.Width - 48),
                Math.Max(100, _messageCard.ClientSize.Height - 40)
            );

            // Area keterangan bawah
            int footerTop = _messageCard.Bottom + 18;
            _lblFooterNotice.Location = new Point(36, footerTop);
            _lblFooterNotice.Size = new Size(Math.Max(200, innerWidth - 72), 30);

            _lblSent.Location = new Point(36, footerTop + 32);
            _lblSent.Size = new Size(Math.Max(200, innerWidth - 72), 26);
        }

        // Perbarui tampilan hitung mundur MM:SS dan bilah progres ASCII CLI
        private void UpdateCountdownDisplay()
        {
            // Hitung menit & detik tersisa
            int sisa = Math.Max(0, _sisaDetik);
            int menit = sisa / 60;
            int detik = sisa % 60;
            // Format teks SISA WAKTU: MM:SS
            _lblCountdown.Text = "SISA WAKTU: " + menit.ToString("00") + ":" + detik.ToString("00");

            // Hitung persentase yang sudah ditonton
            int ditonton = Math.Max(0, _durasiAwal - sisa);
            int persen = Math.Min(100, (int)Math.Round((ditonton * 100.0) / Math.Max(1, _durasiAwal)));
            // Susun bilah progres ASCII 20 karakter
            int terisi = Math.Min(20, (persen * 20) / 100);
            string bar = "[" + new string('#', terisi) + new string('-', 20 - terisi) + "] " + persen + "%";
            // Tampilkan bilah progres di sebelah hitung mundur
            _lblProgressBar.Text = bar;
            _lblProgressBar.Location = new Point(_lblCountdown.Right + 24, 151);
        }

        // Dipanggil setiap 1 detik saat jendela Peringatan Pertama tampil di layar
        private void OnCountdownTick()
        {
            // Lewati bila form sudah dibuang
            if (IsDisposed)
            {
                return;
            }

            // Kurangi sisa detik lokal & tambah hitungan detik yang sudah ditonton
            if (_sisaDetik > 0)
            {
                _sisaDetik--;
                _pendingDetik++;
                UpdateCountdownDisplay();
            }

            // Jika sisa detik mencapai 00:00 → segera lapor penyelesaian ke server
            if (_sisaDetik <= 0)
            {
                // Kirim sisa detik tampil terakhir (minimal 1 jika masih ada yang belum terkirim)
                int kirim = _pendingDetik > 0 ? _pendingDetik : 1;
                SendProgressAsync(kirim, true);
                return;
            }

            // Selama belum habis, lapor progres setiap 3 detik ke server agar tahan restart / mati lampu
            if (_pendingDetik >= 3)
            {
                SendProgressAsync(_pendingDetik, false);
            }
        }

        // Kirim laporan progres ke server di thread latar belakang supaya UI hitung mundur tetap mulus
        private void SendProgressAsync(int detikKirim, bool cekSelesai)
        {
            // Jangan tumpuk dua pengiriman bersamaan
            if (_isReporting || _reportProgress == null)
            {
                return;
            }

            // Kunci status kirim dan kurangi penampung pending
            _isReporting = true;
            int dikurangi = Math.Min(_pendingDetik, Math.Max(0, detikKirim));
            _pendingDetik -= dikurangi;

            // Jalankan HTTP POST di ThreadPool
            ThreadPool.QueueUserWorkItem(delegate
            {
                // Panggil endpoint progres server
                int sisaServer = _reportProgress(_warningId, _localIp, detikKirim);

                // Kembali ke UI thread untuk menyelaraskan tampilan / menutup form saat selesai
                try
                {
                    if (!IsDisposed && IsHandleCreated)
                    {
                        BeginInvoke((MethodInvoker)delegate
                        {
                            // Buka kunci kirim
                            _isReporting = false;
                            if (IsDisposed)
                            {
                                return;
                            }

                            // Jika gagal hubungi server: kembalikan detik yang belum terlaporkan (maks 15) untuk dicoba lagi
                            if (sisaServer < 0)
                            {
                                _pendingDetik = Math.Min(15, _pendingDetik + dikurangi);
                                return;
                            }

                            // Server mengonfirmasi selesai (0 detik) → tutup otomatis jendela Peringatan Pertama
                            if (sisaServer == 0)
                            {
                                _sisaDetik = 0;
                                UpdateCountdownDisplay();
                                if (_onFinished != null)
                                {
                                    _onFinished();
                                }
                                return;
                            }

                            // Jika lokal sudah 00:00 tetapi server masih menyisakan detik (selisih clock/jitter), lanjutkan sisa server
                            if (cekSelesai && sisaServer > 0)
                            {
                                _sisaDetik = sisaServer;
                                UpdateCountdownDisplay();
                            }
                        });
                    }
                    else
                    {
                        _isReporting = false;
                    }
                }
                catch
                {
                    _isReporting = false;
                }
            });
        }

        // Paksa jendela tetap fullscreen dan paling depan (identik dengan Kunci Layar)
        public void EnforceTopLock()
        {
            // Abaikan bila sudah dibuang
            if (IsDisposed)
            {
                return;
            }

            // Pastikan ukuran selalu menutupi seluruh layar utama
            Rectangle screenBounds = Screen.PrimaryScreen.Bounds;
            if (Bounds != screenBounds)
            {
                Bounds = screenBounds;
                LayoutControls();
            }

            // Paksa selalu di atas semua aplikasi
            TopMost = true;
            BringToFront();
            Activate();
        }

        // Blokir Alt+F4 dan Alt+Tab selama durasi Peringatan Pertama belum habis
        protected override void OnKeyDown(KeyEventArgs e)
        {
            // Tolak kombinasi Alt+F4 dan Alt+Tab
            if (e.Alt && (e.KeyCode == Keys.F4 || e.KeyCode == Keys.Tab))
            {
                e.Handled = true;
                e.SuppressKeyPress = true;
                return;
            }
            base.OnKeyDown(e);
        }

        // Hentikan & buang kedua pewaktu saat jendela ditutup
        protected override void OnFormClosed(FormClosedEventArgs e)
        {
            // Hentikan pewaktu pengunci 800ms
            if (_lockTimer != null)
            {
                _lockTimer.Stop();
                _lockTimer.Dispose();
            }
            // Hentikan pewaktu hitung mundur 1 detik
            if (_countdownTimer != null)
            {
                _countdownTimer.Stop();
                _countdownTimer.Dispose();
            }
            base.OnFormClosed(e);
        }
    }
}
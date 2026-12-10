// SIMRS-LogDNS.exe — penjalan penerima log DNS MikroTik dengan IKON TRAY (permintaan Mas Rahman 5 Des 2026).
// PASANG (10 Des 2026): file ini boleh dijalankan dari folder mana saja (mis. Downloads). Klik dua kali → exe menyalin
// dirinya ke %LocalAppData%\SIMRS-LogDNS, membuat pintasan "SIMRS Log DNS" di Start Menu & Desktop, mendaftarkan
// jalan otomatis saat Windows login, lalu menyala. Setelah itu file unduhan BOLEH DIHAPUS. Menjalankan file versi
// baru dengan cara yang sama = memperbarui (versi lama dihentikan & ditimpa).
// Folder proyek SIMRS: diingat; kalau tidak ketemu (exe di luar proyek) ditanyakan sekali lewat jendela pilih folder.
// php.exe: dicari di PATH & lokasi umum; kalau tidak ketemu ditanyakan sekali lewat jendela pilih file.
// Ikon di area panah "Show hidden icons" pojok kanan bawah taskbar. Hijau = berjalan, abu-abu = dihentikan,
// merah = gagal (dicoba ulang otomatis). Klik kanan ikon: Start / Stop / Restart, Tampilkan log (live, berisiko merah),
// Buka folder log, centang "Jalan otomatis saat Windows login", Ganti folder proyek, Keluar, Uninstall.
// Di belakang layar menjalankan "php artisan log-dns:terima --tampil --ansi" TANPA jendela terminal.
// UNINSTALL: klik kanan ikon → Uninstall, atau Windows+R / CMD: "%LocalAppData%\SIMRS-LogDNS\SIMRS-LogDNS.exe" --uninstall
// (hentikan penerima, hapus autostart, pintasan, pengaturan, dan folder pasang; log DNS yang tersimpan tidak terhapus).
// Ditulis untuk compiler C# bawaan Windows (.NET Framework 4, C# 5): tanpa string interpolation / operator ?. dll.

// Pustaka dasar (Environment, Exception, IntPtr)
using System;
// Proses (menjalankan php.exe)
using System.Diagnostics;
// Gambar ikon & warna
using System.Drawing;
// File & folder
using System.IO;
// Pemanggilan fungsi Windows (Job Object)
using System.Runtime.InteropServices;
// Pemanggilan objek COM (membuat pintasan .lnk)
using System.Reflection;
// Penyandian teks UTF-8
using System.Text;
// Pola teks (membuang kode warna ANSI)
using System.Text.RegularExpressions;
// Mutex & sinyal antar-instance
using System.Threading;
// Ikon tray, menu, jendela log
using System.Windows.Forms;
// Registry (autostart HKCU Run)
using Microsoft.Win32;

// Namespace program
namespace SimrsLogDns
{
    // Program utama
    internal static class Program
    {
        // Nama mutex supaya hanya satu SIMRS-LogDNS berjalan per Windows
        internal const string NamaMutex = "Global\\SIMRS-LogDNS";
        // Nama sinyal "tampilkan jendela log" (dikirim saat exe diklik lagi padahal sudah berjalan)
        private const string NamaSinyalTampil = "Global\\SIMRS-LogDNS-Tampil";
        // Nama sinyal "keluar" (dikirim oleh --uninstall)
        private const string NamaSinyalKeluar = "Global\\SIMRS-LogDNS-Keluar";

        // Titik masuk (STA wajib untuk WinForms)
        [STAThread]
        private static int Main(string[] args)
        {
            // Gaya visual Windows (tombol, menu, dan jendela pilih folder modern)
            Application.EnableVisualStyles();
            // Teks memakai GDI+ bawaan
            Application.SetCompatibleTextRenderingDefault(false);

            // Mode uninstall: hentikan yang berjalan, hapus autostart, pintasan, pengaturan, dan folder pasang
            if (args.Length > 0 && args[0].Equals("--uninstall", StringComparison.OrdinalIgnoreCase))
            {
                // Kirim sinyal keluar ke instance yang berjalan (kalau ada)
                KirimSinyal(NamaSinyalKeluar);
                // Info singkat (ditampilkan dulu: selama pesan terbuka exe ini masih berjalan dan mengunci foldernya)
                MessageBox.Show("SIMRS-LogDNS sudah di-uninstall:\n- penerima dihentikan\n- tidak lagi jalan otomatis saat Windows login\n- pintasan Start Menu & Desktop dihapus", "SIMRS - Log DNS", MessageBoxButtons.OK, MessageBoxIcon.Information);
                // Hapus semua jejak pemasangan (folder pasang dihapus ±5 detik kemudian, saat exe ini sudah keluar)
                Pemasangan.Hapus();
                // Selesai
                return 0;
            }

            // Dijalankan dari luar folder pasang (mis. hasil unduhan / folder proyek) = PASANG atau PERBARUI
            if (!Pemasangan.SedangDariLokasiPasang())
            {
                // Pasang lalu jalankan salinan yang terpasang
                return Pemasangan.Pasang(NamaSinyalKeluar) ? 0 : 1;
            }

            // Penanda apakah mutex baru dibuat (= belum ada instance lain)
            bool baru;
            // Ambil mutex satu-instance
            using (Mutex mutex = new Mutex(true, NamaMutex, out baru))
            {
                // Sudah ada yang berjalan
                if (!baru)
                {
                    // Minta instance itu menampilkan jendela log, lalu keluar
                    KirimSinyal(NamaSinyalTampil);
                    // Selesai
                    return 0;
                }

                // Folder project: yang diingat → cari dari folder exe → tanya lewat jendela pilih folder
                string project = AmbilProject();
                // Dibatalkan / tidak ketemu
                if (project == null)
                {
                    // Gagal (pesan sudah ditampilkan)
                    return 1;
                }

                // php.exe: yang diingat → PATH & lokasi umum → tanya lewat jendela pilih file
                string php = AmbilPhp();
                // Dibatalkan / tidak ketemu
                if (php == null)
                {
                    // Gagal (pesan sudah ditampilkan)
                    return 1;
                }

                // Jalankan aplikasi tray
                using (AplikasiTray app = new AplikasiTray(php, project, NamaSinyalTampil, NamaSinyalKeluar))
                {
                    // Putaran pesan Windows sampai Keluar
                    Application.Run(app);
                }
            }

            // Selesai normal
            return 0;
        }

        // Kirim sinyal bernama ke instance lain (diabaikan kalau tidak ada yang mendengarkan)
        internal static void KirimSinyal(string nama)
        {
            // Tangkap kalau sinyal belum ada / tidak boleh dibuka
            try
            {
                // Buka sinyal yang sudah dibuat instance berjalan
                using (EventWaitHandle sinyal = EventWaitHandle.OpenExisting(nama))
                {
                    // Nyalakan
                    sinyal.Set();
                }
            }
            catch (Exception)
            {
                // Tidak ada instance yang berjalan: abaikan
            }
        }

        // Apakah SIMRS-LogDNS lain sedang berjalan (kunci satu-instance masih dipegang)?
        internal static bool AdaYangBerjalan()
        {
            // Tangkap kalau kunci tidak ada / tidak boleh dibuka
            try
            {
                // Coba buka kunci milik instance yang berjalan
                using (Mutex m = Mutex.OpenExisting(NamaMutex))
                {
                    // Masih ada
                    return true;
                }
            }
            catch (WaitHandleCannotBeOpenedException)
            {
                // Tidak ada yang berjalan
                return false;
            }
            catch (Exception)
            {
                // Ada tapi tidak boleh dibuka = tetap dianggap berjalan
                return true;
            }
        }

        // Naik dari folder exe sampai menemukan folder yang berisi file "artisan" (maks. 6 tingkat)
        internal static string CariProject(string mulai)
        {
            // Folder saat ini
            DirectoryInfo folder = new DirectoryInfo(mulai);
            // Naik maks. 6 tingkat
            for (int i = 0; i < 6 && folder != null; i++)
            {
                // Ada artisan = folder project Laravel
                if (File.Exists(Path.Combine(folder.FullName, "artisan")))
                {
                    // Ketemu
                    return folder.FullName;
                }
                // Naik satu tingkat
                folder = folder.Parent;
            }

            // Tidak ketemu
            return null;
        }

        // Cari php.exe: di PATH Windows dulu, lalu lokasi umum (XAMPP laptop, server D:\worklog)
        private static string CariPhp()
        {
            // Isi PATH
            string path = Environment.GetEnvironmentVariable("PATH") ?? "";
            // Setiap folder di PATH
            foreach (string folder in path.Split(';'))
            {
                // Lewati yang kosong
                if (folder.Trim().Length == 0)
                {
                    // Lanjut
                    continue;
                }
                // Tangkap folder dengan karakter aneh
                try
                {
                    // Calon
                    string calon = Path.Combine(folder.Trim().Trim('"'), "php.exe");
                    // Ada
                    if (File.Exists(calon))
                    {
                        // Ketemu
                        return calon;
                    }
                }
                catch (Exception)
                {
                    // Abaikan folder yang tidak valid
                }
            }
            // Lokasi umum
            string[] umum = { @"D:\worklog\php\php.exe", @"C:\xampp\php\php.exe", @"D:\xampp\php\php.exe" };
            // Setiap calon
            foreach (string calon in umum)
            {
                // Ada
                if (File.Exists(calon))
                {
                    // Ketemu
                    return calon;
                }
            }

            // Tidak ketemu
            return null;
        }

        // Apakah folder ini folder project SIMRS (berisi file "artisan")?
        internal static bool FolderProjectSah(string folder)
        {
            // Kosong = tidak sah
            if (string.IsNullOrEmpty(folder))
            {
                // Tidak sah
                return false;
            }
            // Tangkap path dengan karakter aneh
            try
            {
                // Ada artisan = sah
                return File.Exists(Path.Combine(folder, "artisan"));
            }
            catch (Exception)
            {
                // Path tidak valid
                return false;
            }
        }

        // Folder project: yang diingat di registry → dicari dari folder exe → ditanyakan ke petugas (lalu diingat)
        private static string AmbilProject()
        {
            // Yang diingat (diisi saat pasang / dipilih sebelumnya)
            string ingat = Pengaturan.Baca("Project");
            // Masih ada
            if (FolderProjectSah(ingat))
            {
                // Pakai
                return ingat;
            }
            // Cari naik dari folder exe (kalau exe kebetulan ada di dalam project)
            string cari = CariProject(AppDomain.CurrentDomain.BaseDirectory);
            // Ketemu
            if (cari != null)
            {
                // Ingat
                Pengaturan.Simpan("Project", cari);
                // Pakai
                return cari;
            }
            // Tanya petugas
            return PilihProject(null);
        }

        // Jendela pilih folder project SIMRS; diulang sampai folder sah atau dibatalkan. Hasil sah diingat.
        internal static string PilihProject(string awal)
        {
            // Terus bertanya sampai benar / batal
            while (true)
            {
                // Jendela pilih folder
                using (FolderBrowserDialog dlg = new FolderBrowserDialog())
                {
                    // Petunjuk di atas daftar folder
                    dlg.Description = "Pilih folder proyek SIMRS (folder yang berisi file \"artisan\", mis. D:\\worklog\\simrs).";
                    // Tidak perlu tombol buat folder baru
                    dlg.ShowNewFolderButton = false;
                    // Mulai dari folder sebelumnya (kalau ada)
                    if (!string.IsNullOrEmpty(awal) && Directory.Exists(awal))
                    {
                        // Folder awal
                        dlg.SelectedPath = awal;
                    }
                    // Dibatalkan
                    if (dlg.ShowDialog() != DialogResult.OK)
                    {
                        // Pesan
                        MessageBox.Show("Folder proyek SIMRS belum dipilih, penerima log DNS tidak dijalankan.\nJalankan lagi SIMRS-LogDNS dan pilih foldernya.", "SIMRS - Log DNS", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                        // Batal
                        return null;
                    }
                    // Sah
                    if (FolderProjectSah(dlg.SelectedPath))
                    {
                        // Ingat
                        Pengaturan.Simpan("Project", dlg.SelectedPath);
                        // Pakai
                        return dlg.SelectedPath;
                    }
                    // Tidak sah: beri tahu lalu ulangi
                    MessageBox.Show("Folder ini bukan folder proyek SIMRS (tidak ada file \"artisan\").\nPilih folder yang benar.", "SIMRS - Log DNS", MessageBoxButtons.OK, MessageBoxIcon.Error);
                    // Ulangi dari folder ini
                    awal = dlg.SelectedPath;
                }
            }
        }

        // php.exe: yang diingat → PATH & lokasi umum → ditanyakan ke petugas (lalu diingat)
        private static string AmbilPhp()
        {
            // Yang diingat
            string ingat = Pengaturan.Baca("Php");
            // Masih ada
            if (!string.IsNullOrEmpty(ingat) && File.Exists(ingat))
            {
                // Pakai
                return ingat;
            }
            // Cari otomatis
            string cari = CariPhp();
            // Ketemu
            if (cari != null)
            {
                // Pakai (tidak diingat, supaya kalau PATH berubah ikut berubah)
                return cari;
            }
            // Jendela pilih file
            using (OpenFileDialog dlg = new OpenFileDialog())
            {
                // Judul
                dlg.Title = "php.exe tidak ditemukan — pilih php.exe (mis. D:\\worklog\\php\\php.exe atau C:\\xampp\\php\\php.exe)";
                // Hanya php.exe
                dlg.Filter = "php.exe|php.exe";
                // Dibatalkan
                if (dlg.ShowDialog() != DialogResult.OK)
                {
                    // Pesan
                    MessageBox.Show("php.exe belum dipilih, penerima log DNS tidak dijalankan.", "SIMRS - Log DNS", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                    // Batal
                    return null;
                }
                // Ingat
                Pengaturan.Simpan("Php", dlg.FileName);
                // Pakai
                return dlg.FileName;
            }
        }
    }

    // Aplikasi tray: memegang ikon, menu, jendela log, dan proses penerima
    internal sealed class AplikasiTray : ApplicationContext
    {
        // Lokasi php.exe
        private readonly string php;
        // Folder project SIMRS (bisa diganti lewat menu "Ganti folder proyek")
        private string project;
        // Ikon di area notifikasi
        private readonly NotifyIcon ikon;
        // Jendela log (dibuat sekali, disembunyikan saat ditutup)
        private readonly JendelaLog jendela;
        // Menu: baris status (tidak bisa diklik)
        private readonly ToolStripMenuItem menuStatus;
        // Menu: Start
        private readonly ToolStripMenuItem menuStart;
        // Menu: Stop
        private readonly ToolStripMenuItem menuStop;
        // Menu: Restart
        private readonly ToolStripMenuItem menuRestart;
        // Menu: centang autostart
        private readonly ToolStripMenuItem menuAutostart;
        // Pengatur jeda nyala ulang otomatis kalau penerima berhenti sendiri
        private readonly System.Windows.Forms.Timer timerUlang;
        // Ikon hijau (berjalan)
        private readonly Icon ikonJalan;
        // Ikon abu-abu (dihentikan)
        private readonly Icon ikonBerhenti;
        // Ikon merah (gagal, menunggu dicoba ulang)
        private readonly Icon ikonGagal;
        // Job Object: php.exe ikut mati kalau exe ini ditutup paksa (port 514 tidak tertahan)
        private readonly JobObject job;
        // Sinyal "tampilkan jendela" dari instance kedua
        private readonly EventWaitHandle sinyalTampil;
        // Sinyal "keluar" dari --uninstall
        private readonly EventWaitHandle sinyalKeluar;

        // Proses penerima yang sedang berjalan (null = tidak ada)
        private Process proses;
        // true = pengguna ingin penerima berjalan (Start), false = sengaja dihentikan (Stop)
        private bool diinginkanJalan;
        // Waktu proses terakhir dinyalakan (mendeteksi gagal langsung, mis. port dipakai program lain)
        private DateTime mulaiAt;
        // Sedang keluar dari aplikasi (jangan nyalakan ulang)
        private bool keluar;

        // Siapkan semua komponen lalu langsung Start
        public AplikasiTray(string php, string project, string namaSinyalTampil, string namaSinyalKeluar)
        {
            // Simpan lokasi php
            this.php = php;
            // Simpan folder project
            this.project = project;

            // Buat 3 ikon berwarna (sekali saja)
            ikonJalan = BuatIkon(Color.FromArgb(15, 110, 102));
            // Ikon dihentikan
            ikonBerhenti = BuatIkon(Color.FromArgb(120, 130, 138));
            // Ikon gagal
            ikonGagal = BuatIkon(Color.FromArgb(180, 35, 24));

            // Job Object untuk proses php
            job = new JobObject();

            // Jendela log
            jendela = new JendelaLog();
            // Paksa handle jendela dibuat supaya BeginInvoke dari thread lain aman walau jendela belum pernah tampil
            IntPtr paksaHandle = jendela.Handle;

            // Baris status di atas menu (hanya info)
            menuStatus = new ToolStripMenuItem("Status: -");
            // Tidak bisa diklik
            menuStatus.Enabled = false;
            // Menu Start
            menuStart = new ToolStripMenuItem("Start penerima", null, delegate { Mulai(); });
            // Menu Stop
            menuStop = new ToolStripMenuItem("Stop penerima", null, delegate { Hentikan(); });
            // Menu Restart
            menuRestart = new ToolStripMenuItem("Restart penerima", null, delegate { Hentikan(); Mulai(); });
            // Menu Tampilkan log
            ToolStripMenuItem menuLog = new ToolStripMenuItem("Tampilkan log", null, delegate { TampilkanJendela(); });
            // Tebal = aksi bawaan saat ikon diklik dua kali
            menuLog.Font = new Font(menuLog.Font, FontStyle.Bold);
            // Menu Buka folder log harian
            ToolStripMenuItem menuFolder = new ToolStripMenuItem("Buka folder log", null, delegate { BukaFolderLog(); });
            // Menu centang autostart
            menuAutostart = new ToolStripMenuItem("Jalan otomatis saat Windows login", null, delegate { UbahAutostart(); });
            // Menu ganti folder proyek (kalau proyek SIMRS dipindah)
            ToolStripMenuItem menuProject = new ToolStripMenuItem("Ganti folder proyek...", null, delegate { GantiProject(); });
            // Menu Keluar
            ToolStripMenuItem menuKeluar = new ToolStripMenuItem("Keluar", null, delegate { Keluar(true); });
            // Menu uninstall (hapus dari PC ini)
            ToolStripMenuItem menuUninstall = new ToolStripMenuItem("Uninstall...", null, delegate { Uninstall(); });

            // Susun menu klik kanan
            ContextMenuStrip menu = new ContextMenuStrip();
            // Status
            menu.Items.Add(menuStatus);
            // Garis
            menu.Items.Add(new ToolStripSeparator());
            // Start
            menu.Items.Add(menuStart);
            // Stop
            menu.Items.Add(menuStop);
            // Restart
            menu.Items.Add(menuRestart);
            // Garis
            menu.Items.Add(new ToolStripSeparator());
            // Log
            menu.Items.Add(menuLog);
            // Folder
            menu.Items.Add(menuFolder);
            // Garis
            menu.Items.Add(new ToolStripSeparator());
            // Autostart
            menu.Items.Add(menuAutostart);
            // Ganti folder proyek
            menu.Items.Add(menuProject);
            // Garis
            menu.Items.Add(new ToolStripSeparator());
            // Keluar
            menu.Items.Add(menuKeluar);
            // Uninstall
            menu.Items.Add(menuUninstall);

            // Ikon tray
            ikon = new NotifyIcon();
            // Menu klik kanan
            ikon.ContextMenuStrip = menu;
            // Ikon awal
            ikon.Icon = ikonBerhenti;
            // Teks saat kursor di atas ikon (maks. 63 karakter)
            ikon.Text = "SIMRS Log DNS";
            // Klik dua kali = tampilkan log
            ikon.DoubleClick += delegate { TampilkanJendela(); };
            // Klik balon notifikasi = tampilkan log
            ikon.BalloonTipClicked += delegate { TampilkanJendela(); };
            // Munculkan ikon
            ikon.Visible = true;

            // Pengatur nyala ulang (sekali jalan per jeda)
            timerUlang = new System.Windows.Forms.Timer();
            // Saat jeda habis: nyalakan lagi kalau masih diinginkan
            timerUlang.Tick += delegate { timerUlang.Stop(); if (diinginkanJalan && !keluar) { JalankanProses(); } };

            // Sinyal antar-instance (dibuat di sini, ditunggu di thread latar)
            sinyalTampil = new EventWaitHandle(false, EventResetMode.AutoReset, namaSinyalTampil);
            // Sinyal keluar
            sinyalKeluar = new EventWaitHandle(false, EventResetMode.AutoReset, namaSinyalKeluar);
            // Thread latar penunggu sinyal
            Thread penunggu = new Thread(TungguSinyal);
            // Ikut mati saat aplikasi keluar
            penunggu.IsBackground = true;
            // Mulai menunggu
            penunggu.Start();

            // Baru dipasang (ditandai pemasang) atau autostart belum terdaftar → tampilkan balon "terpasang"
            bool pertamaKali = "1".Equals(Pengaturan.Baca("BaruDipasang")) || !Autostart.Terpasang();
            // Tanda cukup dipakai sekali
            Pengaturan.HapusNilai("BaruDipasang");
            // Ikuti pilihan terakhir (bawaan: aktif)
            if (Autostart.PilihanAktif())
            {
                // Daftarkan / perbarui path (kalau folder project dipindah)
                Autostart.Pasang(Application.ExecutablePath);
            }
            // Centang menu sesuai keadaan registry
            menuAutostart.Checked = Autostart.Terpasang();

            // Catat info awal di log
            jendela.Tambah("SIMRS - Penerima Log DNS", Color.LightGreen);
            // Lokasi project
            jendela.Tambah("Project : " + project, Color.Gainsboro);
            // Lokasi PHP
            jendela.Tambah("PHP     : " + php, Color.Gainsboro);
            // Garis
            jendela.Tambah(new string('-', 70), Color.Gray);

            // Langsung jalankan penerima
            Mulai();

            // Beri tahu letak ikon saat pertama dipasang
            if (pertamaKali && menuAutostart.Checked)
            {
                // Balon notifikasi
                ikon.ShowBalloonTip(10000, "SIMRS Log DNS terpasang", "Penerima berjalan & otomatis menyala saat Windows login. Start/Stop lewat ikon ini (panah ^ kanan bawah). File unduhan boleh dihapus.", ToolTipIcon.Info);
            }
        }

        // Start: tandai ingin berjalan lalu nyalakan proses (kalau belum)
        private void Mulai()
        {
            // Pengguna ingin berjalan
            diinginkanJalan = true;
            // Batalkan jadwal nyala ulang yang tertunda
            timerUlang.Stop();
            // Sudah berjalan: cukup perbarui tampilan
            if (proses != null)
            {
                // Perbarui
                PerbaruiTampilan(null);
                // Selesai
                return;
            }
            // Nyalakan
            JalankanProses();
        }

        // Stop: tandai sengaja dihentikan lalu matikan proses
        private void Hentikan()
        {
            // Tidak ingin berjalan (supaya tidak dinyalakan ulang otomatis)
            diinginkanJalan = false;
            // Batalkan jadwal nyala ulang
            timerUlang.Stop();
            // Matikan proses
            MatikanProses();
            // Catat
            jendela.Tambah(Jam() + " Penerima DIHENTIKAN oleh petugas.", Color.Khaki);
            // Perbarui ikon & menu
            PerbaruiTampilan(null);
        }

        // Jalankan "php artisan log-dns:terima --tampil --ansi" tanpa jendela, keluaran ditangkap ke jendela log
        private void JalankanProses()
        {
            // Tangkap error menjalankan proses
            try
            {
                // Pengaturan proses
                ProcessStartInfo info = new ProcessStartInfo();
                // Program
                info.FileName = php;
                // Argumen: --ansi supaya warna (berisiko = merah) tetap dikirim walau keluaran dialihkan
                info.Arguments = "artisan log-dns:terima --tampil --ansi";
                // Folder kerja = project
                info.WorkingDirectory = project;
                // Wajib false supaya keluaran bisa ditangkap
                info.UseShellExecute = false;
                // Tanpa jendela terminal
                info.CreateNoWindow = true;
                // Tangkap keluaran normal
                info.RedirectStandardOutput = true;
                // Tangkap keluaran error
                info.RedirectStandardError = true;
                // Keluaran PHP memakai UTF-8 (tanda → dan ·)
                info.StandardOutputEncoding = Encoding.UTF8;
                // Sama untuk error
                info.StandardErrorEncoding = Encoding.UTF8;

                // Objek proses
                Process p = new Process();
                // Pengaturan
                p.StartInfo = info;
                // Aktifkan event Exited
                p.EnableRaisingEvents = true;
                // Setiap baris keluaran → jendela log
                p.OutputDataReceived += delegate(object s, DataReceivedEventArgs e) { if (e.Data != null) { jendela.TambahAnsi(e.Data); } };
                // Setiap baris error → jendela log (merah)
                p.ErrorDataReceived += delegate(object s, DataReceivedEventArgs e) { if (e.Data != null) { jendela.TambahAnsi("\u001b[31m" + e.Data); } };
                // Saat berhenti → tangani di thread UI
                p.Exited += delegate { jendela.BeginInvoke(new MethodInvoker(delegate { ProsesBerhenti(p); })); };
                // Catat waktu mulai
                mulaiAt = DateTime.Now;
                // Jalankan
                p.Start();
                // Masukkan ke Job Object (ikut mati kalau exe ini ditutup paksa)
                job.Tambah(p);
                // Mulai baca keluaran
                p.BeginOutputReadLine();
                // Mulai baca error
                p.BeginErrorReadLine();
                // Simpan
                proses = p;
                // Catat
                jendela.Tambah(Jam() + " Penerima DIJALANKAN.", Color.LightGreen);
                // Perbarui ikon & menu
                PerbaruiTampilan(null);
            }
            catch (Exception e)
            {
                // Catat error
                jendela.Tambah(Jam() + " Gagal menjalankan PHP: " + e.Message, Color.Tomato);
                // Tidak ada proses
                proses = null;
                // Coba lagi nanti
                JadwalkanUlang(15, "Gagal menjalankan PHP");
            }
        }

        // Dipanggil (di thread UI) saat proses php berhenti
        private void ProsesBerhenti(Process p)
        {
            // Bukan proses yang sedang dipegang (sudah diganti / dimatikan): abaikan
            if (p != proses)
            {
                // Bersihkan
                p.Dispose();
                // Selesai
                return;
            }
            // Kode keluar
            int kode = -1;
            // Tangkap kalau kode tidak bisa dibaca
            try
            {
                // Baca kode
                kode = p.ExitCode;
            }
            catch (Exception)
            {
                // Biarkan -1
            }
            // Lepas proses
            proses = null;
            // Bersihkan
            p.Dispose();
            // Sedang keluar / sengaja dihentikan: cukup perbarui tampilan
            if (keluar || !diinginkanJalan)
            {
                // Perbarui
                PerbaruiTampilan(null);
                // Selesai
                return;
            }
            // Lama berjalan (detik)
            double lama = (DateTime.Now - mulaiAt).TotalSeconds;
            // Jeda: lebih lama kalau langsung gagal (mis. port 514 dipakai program lain)
            int jeda = lama < 10 ? 15 : 5;
            // Catat
            jendela.Tambah(Jam() + " Penerima berhenti sendiri (kode " + kode + "). Menyalakan ulang dalam " + jeda + " detik...", Color.Khaki);
            // Jadwalkan nyala ulang
            JadwalkanUlang(jeda, "Berhenti (kode " + kode + ")");
        }

        // Jadwalkan nyala ulang otomatis setelah sekian detik
        private void JadwalkanUlang(int detik, string alasan)
        {
            // Jeda dalam milidetik
            timerUlang.Interval = detik * 1000;
            // Mulai hitung
            timerUlang.Start();
            // Tampilkan keadaan gagal
            PerbaruiTampilan(alasan + ", coba lagi " + detik + " dtk");
        }

        // Matikan proses php yang sedang berjalan (kalau ada)
        private void MatikanProses()
        {
            // Tidak ada
            if (proses == null)
            {
                // Selesai
                return;
            }
            // Pegang lalu lepas dulu supaya event Exited tidak dianggap berhenti sendiri
            Process p = proses;
            // Lepas
            proses = null;
            // Tangkap kalau proses sudah mati duluan
            try
            {
                // Masih hidup
                if (!p.HasExited)
                {
                    // Matikan
                    p.Kill();
                    // Tunggu sebentar sampai port 514 dilepas
                    p.WaitForExit(3000);
                }
            }
            catch (Exception)
            {
                // Abaikan
            }
        }

        // Ikon, teks tooltip, dan menu mengikuti keadaan (gagal = teks alasan, null = normal)
        private void PerbaruiTampilan(string gagal)
        {
            // Teks status
            string status;
            // Proses berjalan
            if (proses != null)
            {
                // Hijau
                ikon.Icon = ikonJalan;
                // Teks
                status = "Berjalan";
            }
            else if (diinginkanJalan && gagal != null)
            {
                // Merah
                ikon.Icon = ikonGagal;
                // Teks
                status = gagal;
            }
            else
            {
                // Abu-abu
                ikon.Icon = ikonBerhenti;
                // Teks
                status = "Dihentikan";
            }
            // Tooltip (dipotong ke batas Windows 63 karakter)
            string tooltip = "SIMRS Log DNS - " + status;
            // Potong
            ikon.Text = tooltip.Length > 63 ? tooltip.Substring(0, 63) : tooltip;
            // Baris status menu
            menuStatus.Text = "Status: " + status;
            // Start hanya aktif saat tidak diinginkan berjalan
            menuStart.Enabled = !diinginkanJalan;
            // Stop aktif saat diinginkan berjalan (termasuk sedang menunggu nyala ulang)
            menuStop.Enabled = diinginkanJalan;
            // Restart aktif saat diinginkan berjalan
            menuRestart.Enabled = diinginkanJalan;
            // Judul jendela log ikut status
            jendela.Text = "SIMRS - Log DNS (" + status + ")";
        }

        // Tampilkan jendela log di depan
        private void TampilkanJendela()
        {
            // Munculkan
            jendela.Show();
            // Kembalikan kalau sedang diperkecil
            if (jendela.WindowState == FormWindowState.Minimized)
            {
                // Normal
                jendela.WindowState = FormWindowState.Normal;
            }
            // Bawa ke depan
            jendela.Activate();
        }

        // Buka folder file log harian (bawaan storage\app\log-dns) di Explorer
        private void BukaFolderLog()
        {
            // Folder bawaan
            string folder = Path.Combine(project, "storage\\app\\log-dns");
            // Belum ada (penerima belum pernah menyimpan)
            if (!Directory.Exists(folder))
            {
                // Pakai folder project
                folder = project;
            }
            // Tangkap kalau Explorer gagal dibuka
            try
            {
                // Buka Explorer
                Process.Start("explorer.exe", "\"" + folder + "\"");
            }
            catch (Exception e)
            {
                // Catat
                jendela.Tambah(Jam() + " Gagal membuka folder: " + e.Message, Color.Tomato);
            }
        }

        // Centang / hapus centang autostart
        private void UbahAutostart()
        {
            // Sedang terpasang → hapus
            if (Autostart.Terpasang())
            {
                // Hapus dari registry
                Autostart.Hapus();
                // Ingat pilihan
                Autostart.SimpanPilihan(false);
            }
            else
            {
                // Daftarkan
                Autostart.Pasang(Application.ExecutablePath);
                // Ingat pilihan
                Autostart.SimpanPilihan(true);
            }
            // Centang sesuai keadaan sebenarnya
            menuAutostart.Checked = Autostart.Terpasang();
        }

        // Keluar dari aplikasi (tanya dulu kalau dari menu)
        private void Keluar(bool tanya)
        {
            // Konfirmasi supaya tidak tertutup tidak sengaja
            if (tanya && MessageBox.Show("Penerima log DNS akan BERHENTI dan ikon hilang.\nUntuk menyalakan lagi: buka Start Menu, ketik \"SIMRS Log DNS\", Enter (atau tunggu Windows login berikutnya).\n\nYakin keluar?", "SIMRS - Log DNS", MessageBoxButtons.YesNo, MessageBoxIcon.Warning) != DialogResult.Yes)
            {
                // Batal
                return;
            }
            // Tandai keluar
            keluar = true;
            // Hentikan nyala ulang
            timerUlang.Stop();
            // Matikan php
            MatikanProses();
            // Sembunyikan ikon (supaya tidak tertinggal di tray)
            ikon.Visible = false;
            // Tutup jendela betulan
            jendela.TutupBetulan();
            // Akhiri putaran pesan
            ExitThread();
        }

        // Ganti folder proyek SIMRS lalu nyalakan ulang penerima dengan folder baru
        private void GantiProject()
        {
            // Tanya folder baru (mulai dari folder sekarang)
            string baru = Program.PilihProject(project);
            // Dibatalkan
            if (baru == null)
            {
                // Tetap pakai yang lama
                return;
            }
            // Pakai folder baru
            project = baru;
            // Catat
            jendela.Tambah(Jam() + " Folder proyek diganti: " + project, Color.Khaki);
            // Nyalakan ulang penerima dengan folder baru
            Hentikan();
            // Start lagi
            Mulai();
        }

        // Uninstall dari menu: konfirmasi, hapus semua jejak, lalu keluar
        private void Uninstall()
        {
            // Konfirmasi
            if (MessageBox.Show("SIMRS-LogDNS akan dihapus dari PC ini:\n- penerima log DNS dihentikan\n- tidak lagi jalan otomatis saat Windows login\n- pintasan Start Menu & Desktop dihapus\n\nLog DNS yang sudah tersimpan TIDAK ikut terhapus.\nYakin uninstall?", "SIMRS - Log DNS", MessageBoxButtons.YesNo, MessageBoxIcon.Warning) != DialogResult.Yes)
            {
                // Batal
                return;
            }
            // Hentikan penerima dulu (php mati, port 514 dilepas)
            Hentikan();
            // Sembunyikan ikon supaya terlihat sudah hilang
            ikon.Visible = false;
            // Kabari petugas (selama pesan terbuka exe masih berjalan, jadi folder pasang belum dihapus)
            MessageBox.Show("SIMRS-LogDNS sudah di-uninstall:\n- penerima dihentikan\n- tidak lagi jalan otomatis saat Windows login\n- pintasan Start Menu & Desktop dihapus", "SIMRS - Log DNS", MessageBoxButtons.OK, MessageBoxIcon.Information);
            // Hapus autostart, pintasan, pengaturan, dan jadwalkan hapus folder pasang (±5 detik, saat exe sudah keluar)
            Pemasangan.Hapus();
            // Keluar tanpa tanya lagi
            Keluar(false);
        }

        // Thread latar: tunggu sinyal dari instance lain
        private void TungguSinyal()
        {
            // Daftar sinyal
            WaitHandle[] daftar = { sinyalTampil, sinyalKeluar };
            // Terus menunggu
            while (true)
            {
                // Tunggu salah satu
                int i = WaitHandle.WaitAny(daftar);
                // Tangkap kalau jendela sudah ditutup
                try
                {
                    // Sinyal tampil
                    if (i == 0)
                    {
                        // Tampilkan di thread UI
                        jendela.BeginInvoke(new MethodInvoker(TampilkanJendela));
                    }
                    else
                    {
                        // Keluar tanpa tanya (dari --uninstall)
                        jendela.BeginInvoke(new MethodInvoker(delegate { Keluar(false); }));
                        // Berhenti menunggu
                        return;
                    }
                }
                catch (Exception)
                {
                    // Aplikasi sedang ditutup
                    return;
                }
            }
        }

        // Jam sekarang untuk awalan pesan
        private static string Jam()
        {
            // Format jam:menit:detik
            return DateTime.Now.ToString("HH:mm:ss");
        }

        // Gambar ikon bulat berwarna dengan huruf "D" (DNS)
        private static Icon BuatIkon(Color warna)
        {
            // Kanvas 32x32 (Windows memperkecil sesuai skala layar)
            using (Bitmap bmp = new Bitmap(32, 32))
            {
                // Alat gambar
                using (Graphics g = Graphics.FromImage(bmp))
                {
                    // Tepi halus
                    g.SmoothingMode = System.Drawing.Drawing2D.SmoothingMode.AntiAlias;
                    // Teks halus
                    g.TextRenderingHint = System.Drawing.Text.TextRenderingHint.AntiAliasGridFit;
                    // Lingkaran berwarna
                    using (SolidBrush isi = new SolidBrush(warna))
                    {
                        // Gambar lingkaran
                        g.FillEllipse(isi, 1, 1, 30, 30);
                    }
                    // Huruf D putih di tengah
                    using (Font huruf = new Font("Segoe UI", 15, FontStyle.Bold, GraphicsUnit.Pixel))
                    {
                        // Rata tengah
                        StringFormat tengah = new StringFormat();
                        // Horizontal
                        tengah.Alignment = StringAlignment.Center;
                        // Vertikal
                        tengah.LineAlignment = StringAlignment.Center;
                        // Tulis
                        g.DrawString("D", huruf, Brushes.White, new RectangleF(0, 1, 32, 32), tengah);
                    }
                }
                // Ubah bitmap jadi ikon
                return Icon.FromHandle(bmp.GetHicon());
            }
        }

        // Bersihkan saat aplikasi ditutup
        protected override void Dispose(bool disposing)
        {
            // Hanya saat dispose terkelola
            if (disposing)
            {
                // Pastikan php mati
                MatikanProses();
                // Lepas ikon tray
                ikon.Dispose();
                // Lepas pengatur waktu
                timerUlang.Dispose();
                // Tutup Job Object (sisa proses ikut mati)
                job.Dispose();
            }
            // Lanjutkan pembersihan bawaan
            base.Dispose(disposing);
        }
    }

    // Jendela log live (latar gelap, platform berisiko merah, platform lain biru muda)
    internal sealed class JendelaLog : Form
    {
        // Batas baris yang disimpan di jendela (supaya memori tidak membengkak)
        private const int MaksBaris = 3000;
        // Pola kode warna ANSI (\e[31;1m dll.)
        private static readonly Regex PolaAnsi = new Regex("\u001b\\[([0-9;]*)m");
        // Kotak teks berwarna
        private readonly RichTextBox kotak;
        // true = jendela boleh benar-benar ditutup (saat Keluar)
        private bool bolehTutup;

        // Susun jendela
        public JendelaLog()
        {
            // Judul awal
            Text = "SIMRS - Log DNS";
            // Ukuran awal
            Size = new Size(900, 520);
            // Muncul di tengah layar
            StartPosition = FormStartPosition.CenterScreen;
            // Tampil di taskbar hanya selama jendela dibuka (saat disembunyikan, hanya ikon tray yang ada)
            ShowInTaskbar = true;
            // Kotak teks
            kotak = new RichTextBox();
            // Isi penuh jendela
            kotak.Dock = DockStyle.Fill;
            // Hanya baca
            kotak.ReadOnly = true;
            // Latar gelap seperti terminal
            kotak.BackColor = Color.FromArgb(22, 34, 43);
            // Warna teks bawaan
            kotak.ForeColor = Color.Gainsboro;
            // Huruf lebar tetap
            kotak.Font = new Font("Consolas", 10);
            // Tanpa bingkai
            kotak.BorderStyle = BorderStyle.None;
            // Tanpa pemotongan baris
            kotak.WordWrap = false;
            // Pasang
            Controls.Add(kotak);
        }

        // Tombol X = sembunyikan saja (penerima tetap berjalan), kecuali sedang Keluar
        protected override void OnFormClosing(FormClosingEventArgs e)
        {
            // Tutup oleh pengguna dan bukan saat Keluar
            if (!bolehTutup && e.CloseReason == CloseReason.UserClosing)
            {
                // Batalkan penutupan
                e.Cancel = true;
                // Sembunyikan
                Hide();
                // Selesai
                return;
            }
            // Penutupan sungguhan
            base.OnFormClosing(e);
        }

        // Tutup jendela sungguhan (dipanggil saat Keluar)
        public void TutupBetulan()
        {
            // Izinkan
            bolehTutup = true;
            // Tutup
            Close();
        }

        // Tambah satu baris yang mungkin berisi kode warna ANSI dari Symfony Console
        public void TambahAnsi(string baris)
        {
            // Warna bawaan
            Color warna = Color.Gainsboro;
            // Kode warna pertama di baris
            Match m = PolaAnsi.Match(baris);
            // Ada kode warna
            if (m.Success)
            {
                // Bagian angka kode, dipisah titik koma
                string[] kode = m.Groups[1].Value.Split(';');
                // Periksa setiap angka
                foreach (string k in kode)
                {
                    // Merah (teks) atau latar merah (error) = berisiko / error
                    if (k == "31" || k == "41") { warna = Color.FromArgb(255, 110, 100); break; }
                    // Hijau = info
                    if (k == "32") { warna = Color.LightGreen; }
                    // Kuning = peringatan
                    if (k == "33") { warna = Color.Khaki; }
                    // Biru muda = platform lain
                    if (k == "36") { warna = Color.LightSkyBlue; }
                }
            }
            // Buang semua kode warna lalu tulis
            Tambah(PolaAnsi.Replace(baris, ""), warna);
        }

        // Tambah satu baris berwarna (aman dipanggil dari thread mana pun)
        public void Tambah(string teks, Color warna)
        {
            // Dipanggil dari thread pembaca proses → pindah ke thread UI
            if (InvokeRequired)
            {
                // Tangkap kalau jendela sudah ditutup
                try
                {
                    // Jadwalkan di thread UI
                    BeginInvoke(new MethodInvoker(delegate { Tambah(teks, warna); }));
                }
                catch (Exception)
                {
                    // Abaikan
                }
                // Selesai
                return;
            }
            // Pangkas baris lama kalau sudah terlalu banyak
            if (kotak.Lines.Length > MaksBaris)
            {
                // Posisi akhir 500 baris pertama
                int akhir = kotak.GetFirstCharIndexFromLine(500);
                // Pilih
                kotak.Select(0, akhir);
                // Izinkan hapus sementara
                kotak.ReadOnly = false;
                // Hapus
                kotak.SelectedText = "";
                // Kembali hanya baca
                kotak.ReadOnly = true;
            }
            // Ke akhir teks
            kotak.SelectionStart = kotak.TextLength;
            // Tanpa seleksi
            kotak.SelectionLength = 0;
            // Warna baris ini
            kotak.SelectionColor = warna;
            // Tulis
            kotak.AppendText(teks + Environment.NewLine);
            // Gulir ke bawah
            kotak.ScrollToCaret();
        }
    }

    // Pengaturan yang diingat per pengguna Windows: HKCU\Software\SIMRS\LogDNS (Project, Php, Autostart, BaruDipasang)
    internal static class Pengaturan
    {
        // Kunci registry (sama dengan kunci pilihan autostart)
        internal const string Kunci = @"Software\SIMRS\LogDNS";

        // Baca satu nilai (null kalau belum ada)
        public static string Baca(string nama)
        {
            // Buka kunci (baca saja)
            using (RegistryKey k = Registry.CurrentUser.OpenSubKey(Kunci))
            {
                // Belum ada kunci
                if (k == null)
                {
                    // Kosong
                    return null;
                }
                // Ambil nilai
                object nilai = k.GetValue(nama);
                // Ubah ke teks
                return nilai == null ? null : nilai.ToString();
            }
        }

        // Simpan satu nilai
        public static void Simpan(string nama, string nilai)
        {
            // Buka / buat kunci
            using (RegistryKey k = Registry.CurrentUser.CreateSubKey(Kunci))
            {
                // Tulis
                k.SetValue(nama, nilai);
            }
        }

        // Hapus satu nilai (abaikan kalau tidak ada)
        public static void HapusNilai(string nama)
        {
            // Buka kunci (boleh tulis)
            using (RegistryKey k = Registry.CurrentUser.OpenSubKey(Kunci, true))
            {
                // Ada kunci
                if (k != null)
                {
                    // Hapus tanpa error kalau tidak ada
                    k.DeleteValue(nama, false);
                }
            }
        }

        // Hapus semua pengaturan (saat uninstall)
        public static void HapusSemua()
        {
            // Hapus kunci LogDNS beserta isinya (tanpa error kalau tidak ada)
            Registry.CurrentUser.DeleteSubKeyTree(Kunci, false);
            // Kunci induk "SIMRS" ikut dihapus kalau sudah kosong
            using (RegistryKey induk = Registry.CurrentUser.OpenSubKey(@"Software\SIMRS", true))
            {
                // Ada dan kosong
                if (induk != null && induk.SubKeyCount == 0 && induk.ValueCount == 0)
                {
                    // Tutup dulu sebelum dihapus
                    induk.Close();
                    // Hapus
                    Registry.CurrentUser.DeleteSubKey(@"Software\SIMRS", false);
                }
            }
        }
    }

    // Pemasangan: salin exe ke folder tetap, pintasan Start Menu & Desktop, autostart; dan kebalikannya (uninstall)
    internal static class Pemasangan
    {
        // Nama file pintasan
        private const string NamaPintasan = "SIMRS Log DNS.lnk";

        // Folder pasang tetap: %LocalAppData%\SIMRS-LogDNS (tidak butuh hak admin, tidak terlihat di Desktop)
        internal static string FolderPasang
        {
            // Hitung dari folder AppData\Local pengguna
            get { return Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.LocalApplicationData), "SIMRS-LogDNS"); }
        }

        // Lokasi exe terpasang
        internal static string ExePasang
        {
            // Di dalam folder pasang
            get { return Path.Combine(FolderPasang, "SIMRS-LogDNS.exe"); }
        }

        // Lokasi pintasan Start Menu (Start → ketik "SIMRS Log DNS")
        private static string PintasanStart
        {
            // Folder Programs Start Menu pengguna
            get { return Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.Programs), NamaPintasan); }
        }

        // Lokasi pintasan Desktop
        private static string PintasanDesktop
        {
            // Folder Desktop pengguna
            get { return Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.DesktopDirectory), NamaPintasan); }
        }

        // Apakah exe ini sedang dijalankan dari folder pasang?
        public static bool SedangDariLokasiPasang()
        {
            // Bandingkan path lengkap tanpa beda huruf besar/kecil
            return string.Equals(Path.GetFullPath(Application.ExecutablePath), Path.GetFullPath(ExePasang), StringComparison.OrdinalIgnoreCase);
        }

        // Pasang / perbarui: hentikan versi yang berjalan, salin exe, buat pintasan & autostart, lalu jalankan salinannya
        public static bool Pasang(string namaSinyalKeluar)
        {
            // Lokasi exe ini (hasil unduhan / di folder proyek)
            string sumber = Application.ExecutablePath;
            // Kalau exe ini ada di dalam folder proyek, ingat folder proyeknya (tidak perlu ditanya lagi)
            string project = Program.CariProject(Path.GetDirectoryName(sumber));
            // Ketemu
            if (project != null)
            {
                // Ingat
                Pengaturan.Simpan("Project", project);
            }

            // Hentikan SIMRS-LogDNS yang sedang berjalan (versi lama) supaya file bisa ditimpa & port 514 dilepas
            Program.KirimSinyal(namaSinyalKeluar);

            // Tangkap semua kegagalan pemasangan
            try
            {
                // Buat folder pasang
                Directory.CreateDirectory(FolderPasang);
                // Penanda berhasil disalin
                bool tersalin = false;
                // Pesan kegagalan terakhir
                string galat = "";
                // Coba sampai ±10 detik (menunggu versi lama benar-benar keluar)
                for (int i = 0; i < 50 && !tersalin; i++)
                {
                    // Tangkap file sedang dipakai
                    try
                    {
                        // Salin (timpa versi lama)
                        File.Copy(sumber, ExePasang, true);
                        // Berhasil
                        tersalin = true;
                    }
                    catch (IOException e)
                    {
                        // Simpan pesan lalu tunggu sebentar
                        galat = e.Message;
                        // Jeda
                        Thread.Sleep(200);
                    }
                    catch (UnauthorizedAccessException e)
                    {
                        // Simpan pesan lalu tunggu sebentar
                        galat = e.Message;
                        // Jeda
                        Thread.Sleep(200);
                    }
                }
                // Tetap gagal
                if (!tersalin)
                {
                    // Pesan
                    MessageBox.Show("Gagal memasang SIMRS-LogDNS:\n" + galat + "\n\nTutup SIMRS-LogDNS yang sedang berjalan (klik kanan ikon → Keluar), lalu coba lagi.", "SIMRS - Log DNS", MessageBoxButtons.OK, MessageBoxIcon.Error);
                    // Gagal
                    return false;
                }

                // Pintasan Start Menu
                BuatPintasan(PintasanStart);
                // Pintasan Desktop
                BuatPintasan(PintasanDesktop);
                // Jalan otomatis saat Windows login → ke salinan terpasang
                Autostart.Pasang(ExePasang);
                // Ingat pilihan autostart = aktif (memasang ulang setelah uninstall = sengaja)
                Autostart.SimpanPilihan(true);
                // Tanda untuk salinan terpasang: tampilkan balon "terpasang"
                Pengaturan.Simpan("BaruDipasang", "1");

                // Tunggu versi lama melepas kunci satu-instance (maks. ±10 detik)
                for (int i = 0; i < 50 && Program.AdaYangBerjalan(); i++)
                {
                    // Jeda
                    Thread.Sleep(200);
                }

                // Jalankan salinan terpasang
                Process.Start(ExePasang);
                // Berhasil
                return true;
            }
            catch (Exception e)
            {
                // Pesan
                MessageBox.Show("Gagal memasang SIMRS-LogDNS:\n" + e.Message, "SIMRS - Log DNS", MessageBoxButtons.OK, MessageBoxIcon.Error);
                // Gagal
                return false;
            }
        }

        // Uninstall: hapus autostart, pintasan, pengaturan, lalu folder pasang (setelah exe berhenti)
        public static void Hapus()
        {
            // Hapus dari startup Windows
            Autostart.Hapus();
            // Hapus pintasan Start Menu
            HapusFile(PintasanStart);
            // Hapus pintasan Desktop
            HapusFile(PintasanDesktop);
            // Hapus pengaturan tersimpan (folder proyek, php, pilihan autostart)
            Pengaturan.HapusSemua();
            // Folder pasang dihapus oleh cmd tersembunyi setelah ±5 detik (exe yang sedang berjalan sudah keluar)
            if (Directory.Exists(FolderPasang))
            {
                // Tangkap kalau cmd gagal dijalankan
                try
                {
                    // Perintah: tunggu ±5 detik (ping), lalu hapus folder beserta isinya
                    ProcessStartInfo info = new ProcessStartInfo("cmd.exe", "/c ping 127.0.0.1 -n 6 > nul & rmdir /s /q \"" + FolderPasang + "\"");
                    // Folder kerja cmd di folder Temp: folder yang sedang "ditempati" proses tidak bisa dihapus Windows
                    // (sebelumnya cmd mewarisi folder kerja exe = folder pasang, sehingga rmdir gagal)
                    info.WorkingDirectory = Path.GetTempPath();
                    // Tanpa jendela
                    info.CreateNoWindow = true;
                    // Jalankan langsung (bukan lewat shell) supaya jendela benar-benar tersembunyi
                    info.UseShellExecute = false;
                    // Jalankan
                    Process.Start(info);
                }
                catch (Exception)
                {
                    // Folder tertinggal tidak berbahaya (tanpa autostart & pintasan, exe tidak jalan sendiri)
                }
            }
        }

        // Hapus satu file tanpa error
        private static void HapusFile(string path)
        {
            // Tangkap file terkunci / tidak ada izin
            try
            {
                // Ada
                if (File.Exists(path))
                {
                    // Hapus
                    File.Delete(path);
                }
            }
            catch (Exception)
            {
                // Abaikan
            }
        }

        // Buat pintasan .lnk ke exe terpasang lewat WScript.Shell (bawaan Windows, tanpa pustaka tambahan)
        private static void BuatPintasan(string path)
        {
            // Tangkap kegagalan (pintasan hanya pelengkap)
            try
            {
                // Tipe COM WScript.Shell
                Type tipeShell = Type.GetTypeFromProgID("WScript.Shell");
                // Objek shell
                object shell = Activator.CreateInstance(tipeShell);
                // Buat objek pintasan
                object lnk = tipeShell.InvokeMember("CreateShortcut", BindingFlags.InvokeMethod, null, shell, new object[] { path });
                // Tipe objek pintasan
                Type tipeLnk = lnk.GetType();
                // Tujuan: exe terpasang
                tipeLnk.InvokeMember("TargetPath", BindingFlags.SetProperty, null, lnk, new object[] { ExePasang });
                // Folder kerja
                tipeLnk.InvokeMember("WorkingDirectory", BindingFlags.SetProperty, null, lnk, new object[] { FolderPasang });
                // Keterangan saat kursor di atas pintasan
                tipeLnk.InvokeMember("Description", BindingFlags.SetProperty, null, lnk, new object[] { "Menyalakan penerima log DNS MikroTik (SIMRS)" });
                // Simpan file .lnk
                tipeLnk.InvokeMember("Save", BindingFlags.InvokeMethod, null, lnk, null);
                // Lepas objek COM
                Marshal.FinalReleaseComObject(lnk);
                // Lepas objek COM
                Marshal.FinalReleaseComObject(shell);
            }
            catch (Exception)
            {
                // Abaikan: penerima tetap bisa dijalankan dari folder pasang / autostart
            }
        }
    }

    // Autostart lewat HKCU\...\Run (jalan saat pengguna Windows login) + pilihan tersimpan
    internal static class Autostart
    {
        // Kunci registry autostart pengguna
        private const string KunciRun = @"Software\Microsoft\Windows\CurrentVersion\Run";
        // Nama nilai di kunci Run
        private const string NamaNilai = "SIMRS-LogDNS";
        // Kunci penyimpan pilihan
        private const string KunciPilihan = @"Software\SIMRS\LogDNS";

        // Sudah terdaftar di Run?
        public static bool Terpasang()
        {
            // Buka kunci Run (baca saja)
            using (RegistryKey k = Registry.CurrentUser.OpenSubKey(KunciRun))
            {
                // Ada nilainya = terpasang
                return k != null && k.GetValue(NamaNilai) != null;
            }
        }

        // Daftarkan path exe ke Run
        public static void Pasang(string exe)
        {
            // Buka / buat kunci Run
            using (RegistryKey k = Registry.CurrentUser.CreateSubKey(KunciRun))
            {
                // Path diberi tanda kutip (folder bisa berisi spasi)
                k.SetValue(NamaNilai, "\"" + exe + "\"");
            }
        }

        // Hapus dari Run
        public static void Hapus()
        {
            // Buka kunci Run (boleh tulis)
            using (RegistryKey k = Registry.CurrentUser.OpenSubKey(KunciRun, true))
            {
                // Ada → hapus nilainya
                if (k != null)
                {
                    // Hapus tanpa error kalau tidak ada
                    k.DeleteValue(NamaNilai, false);
                }
            }
        }

        // Pilihan terakhir pengguna (bawaan: aktif)
        public static bool PilihanAktif()
        {
            // Buka kunci pilihan
            using (RegistryKey k = Registry.CurrentUser.OpenSubKey(KunciPilihan))
            {
                // Belum pernah disimpan = aktif
                if (k == null)
                {
                    // Bawaan
                    return true;
                }
                // Nilai 0 = dimatikan
                object nilai = k.GetValue("Autostart");
                // Selain 0 dianggap aktif
                return nilai == null || !"0".Equals(nilai.ToString());
            }
        }

        // Simpan pilihan pengguna
        public static void SimpanPilihan(bool aktif)
        {
            // Buka / buat kunci pilihan
            using (RegistryKey k = Registry.CurrentUser.CreateSubKey(KunciPilihan))
            {
                // 1 = aktif, 0 = dimatikan
                k.SetValue("Autostart", aktif ? "1" : "0");
            }
        }
    }

    // Job Object Windows: semua proses di dalamnya mati saat handle job ditutup (termasuk kalau exe ini dimatikan paksa)
    internal sealed class JobObject : IDisposable
    {
        // Batas dasar job
        [StructLayout(LayoutKind.Sequential)]
        private struct BatasDasar
        {
            // Batas waktu CPU per proses
            public long PerProcessUserTimeLimit;
            // Batas waktu CPU per job
            public long PerJobUserTimeLimit;
            // Bendera batas
            public uint LimitFlags;
            // Working set minimum
            public UIntPtr MinimumWorkingSetSize;
            // Working set maksimum
            public UIntPtr MaximumWorkingSetSize;
            // Batas jumlah proses
            public uint ActiveProcessLimit;
            // Afinitas CPU
            public UIntPtr Affinity;
            // Kelas prioritas
            public uint PriorityClass;
            // Kelas penjadwalan
            public uint SchedulingClass;
        }

        // Hitungan I/O (tidak dipakai, wajib ada di struktur)
        [StructLayout(LayoutKind.Sequential)]
        private struct HitunganIo
        {
            // Operasi baca
            public ulong ReadOperationCount;
            // Operasi tulis
            public ulong WriteOperationCount;
            // Operasi lain
            public ulong OtherOperationCount;
            // Byte dibaca
            public ulong ReadTransferCount;
            // Byte ditulis
            public ulong WriteTransferCount;
            // Byte lain
            public ulong OtherTransferCount;
        }

        // Batas lengkap job (JOBOBJECT_EXTENDED_LIMIT_INFORMATION)
        [StructLayout(LayoutKind.Sequential)]
        private struct BatasLengkap
        {
            // Batas dasar
            public BatasDasar Dasar;
            // Hitungan I/O
            public HitunganIo Io;
            // Batas memori per proses
            public UIntPtr ProcessMemoryLimit;
            // Batas memori job
            public UIntPtr JobMemoryLimit;
            // Puncak memori proses
            public UIntPtr PeakProcessMemoryUsed;
            // Puncak memori job
            public UIntPtr PeakJobMemoryUsed;
        }

        // Buat job
        [DllImport("kernel32.dll", CharSet = CharSet.Unicode)]
        private static extern IntPtr CreateJobObject(IntPtr atribut, string nama);
        // Atur batas job
        [DllImport("kernel32.dll")]
        private static extern bool SetInformationJobObject(IntPtr job, int kelas, ref BatasLengkap info, uint panjang);
        // Masukkan proses ke job
        [DllImport("kernel32.dll")]
        private static extern bool AssignProcessToJobObject(IntPtr job, IntPtr proses);
        // Tutup handle
        [DllImport("kernel32.dll")]
        private static extern bool CloseHandle(IntPtr handle);

        // Kelas info "batas lengkap"
        private const int KelasBatasLengkap = 9;
        // Bendera: matikan semua proses saat handle job ditutup
        private const uint MatikanSaatDitutup = 0x2000;
        // Handle job
        private IntPtr handle;

        // Buat job dengan bendera matikan-saat-ditutup
        public JobObject()
        {
            // Buat job tanpa nama
            handle = CreateJobObject(IntPtr.Zero, null);
            // Gagal dibuat: lanjut tanpa job (fitur tambahan saja)
            if (handle == IntPtr.Zero)
            {
                // Selesai
                return;
            }
            // Isi batas
            BatasLengkap info = new BatasLengkap();
            // Bendera matikan saat ditutup
            info.Dasar.LimitFlags = MatikanSaatDitutup;
            // Terapkan
            SetInformationJobObject(handle, KelasBatasLengkap, ref info, (uint)Marshal.SizeOf(typeof(BatasLengkap)));
        }

        // Masukkan proses ke job (gagal diabaikan)
        public void Tambah(Process p)
        {
            // Ada job
            if (handle != IntPtr.Zero)
            {
                // Tangkap kalau proses sudah mati
                try
                {
                    // Masukkan
                    AssignProcessToJobObject(handle, p.Handle);
                }
                catch (Exception)
                {
                    // Abaikan
                }
            }
        }

        // Tutup job (proses di dalamnya ikut mati)
        public void Dispose()
        {
            // Ada handle
            if (handle != IntPtr.Zero)
            {
                // Tutup
                CloseHandle(handle);
                // Kosongkan
                handle = IntPtr.Zero;
            }
        }
    }
}

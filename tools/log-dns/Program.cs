// SIMRS-LogDNS.exe — penampil & penjalan penerima log DNS MikroTik (keputusan Mas Rahman 4 Des 2026).
// Klik dua kali → muncul jendela terminal yang menjalankan "php artisan log-dns:terima --tampil" dan
// menampilkan log DNS secara LIVE (platform berisiko berwarna merah). Tidak perlu membuka CMD / mengetik perintah.
// Letak: <project>\tools\log-dns\dist\SIMRS-LogDNS.exe — folder project dicari otomatis (naik ke atas sampai ada file "artisan").
// Kalau penerima berhenti (error / port dipakai), dinyalakan ulang otomatis. Tutup jendela / Ctrl+C = berhenti.
// Ditulis untuk compiler C# bawaan Windows (.NET Framework 4, C# 5): tanpa string interpolation / operator ?. dll.

// Pustaka dasar (Console, Environment, Exception)
using System;
// Proses (menjalankan php.exe)
using System.Diagnostics;
// File & folder
using System.IO;
// Jeda (Thread.Sleep)
using System.Threading;

// Namespace program
namespace SimrsLogDns
{
    // Program utama
    internal static class Program
    {
        // Titik masuk
        private static int Main(string[] args)
        {
            // Judul jendela supaya orang lain tahu jendela ini jangan ditutup
            Console.Title = "SIMRS - Penerima Log DNS (jangan ditutup)";
            // Huruf UTF-8 (panah, tanda baca)
            Console.OutputEncoding = System.Text.Encoding.UTF8;

            // Cari folder project (yang berisi file "artisan")
            string project = CariProject(AppDomain.CurrentDomain.BaseDirectory);
            // Tidak ketemu
            if (project == null)
            {
                // Pesan
                Tulis(ConsoleColor.Red, "Folder project SIMRS tidak ditemukan. Letakkan exe ini di <project>\\tools\\log-dns\\dist\\.");
                // Tunggu tombol supaya pesan terbaca
                Tunggu();
                // Gagal
                return 1;
            }

            // Cari php.exe
            string php = CariPhp();
            // Tidak ketemu
            if (php == null)
            {
                // Pesan
                Tulis(ConsoleColor.Red, "php.exe tidak ditemukan. Pastikan folder PHP ada di PATH Windows (mis. C:\\xampp\\php atau D:\\worklog\\php).");
                // Tunggu tombol
                Tunggu();
                // Gagal
                return 1;
            }

            // Info awal
            Tulis(ConsoleColor.Green, "SIMRS - Penerima Log DNS");
            // Lokasi project
            Console.WriteLine("Project : " + project);
            // Lokasi PHP
            Console.WriteLine("PHP     : " + php);
            // Cara berhenti
            Console.WriteLine("Tutup jendela ini atau tekan Ctrl+C untuk berhenti.");
            // Garis
            Console.WriteLine(new string('-', 70));

            // Putaran: jalankan penerima, nyalakan ulang kalau berhenti
            while (true)
            {
                // Waktu mulai (untuk mendeteksi berhenti terlalu cepat)
                DateTime mulai = DateTime.Now;
                // Kode keluar penerima
                int kode = Jalankan(php, project);
                // Lama berjalan (detik)
                double lama = (DateTime.Now - mulai).TotalSeconds;
                // Jeda sebelum menyalakan ulang: lebih lama kalau langsung gagal (mis. port 514 dipakai program lain)
                int jeda = lama < 10 ? 15 : 5;
                // Pesan
                Tulis(ConsoleColor.Yellow, DateTime.Now.ToString("HH:mm:ss") + " Penerima berhenti (kode " + kode + "). Menyalakan ulang dalam " + jeda + " detik...");
                // Jeda
                Thread.Sleep(jeda * 1000);
            }
        }

        // Jalankan "php artisan log-dns:terima --tampil" di jendela ini (keluaran & warna langsung tampil), tunggu sampai berhenti
        private static int Jalankan(string php, string project)
        {
            // Tangkap error menjalankan proses
            try
            {
                // Pengaturan proses
                ProcessStartInfo info = new ProcessStartInfo();
                // Program
                info.FileName = php;
                // Argumen
                info.Arguments = "artisan log-dns:terima --tampil";
                // Folder kerja = project
                info.WorkingDirectory = project;
                // Tanpa shell, keluaran memakai jendela ini (tidak dialihkan)
                info.UseShellExecute = false;
                // Jalankan
                using (Process p = Process.Start(info))
                {
                    // Tunggu sampai berhenti
                    p.WaitForExit();

                    // Kode keluar
                    return p.ExitCode;
                }
            }
            catch (Exception e)
            {
                // Pesan error
                Tulis(ConsoleColor.Red, "Gagal menjalankan PHP: " + e.Message);

                // Kode gagal
                return -1;
            }
        }

        // Naik dari folder exe sampai menemukan folder yang berisi file "artisan" (maks. 6 tingkat)
        private static string CariProject(string mulai)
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

        // Tulis satu baris berwarna lalu kembalikan warna semula
        private static void Tulis(ConsoleColor warna, string teks)
        {
            // Warna semula
            ConsoleColor lama = Console.ForegroundColor;
            // Ganti warna
            Console.ForegroundColor = warna;
            // Tulis
            Console.WriteLine(teks);
            // Kembalikan
            Console.ForegroundColor = lama;
        }

        // Tunggu tombol apa saja (supaya pesan error sempat dibaca sebelum jendela tertutup)
        private static void Tunggu()
        {
            // Pesan
            Console.WriteLine("Tekan tombol apa saja untuk menutup...");
            // Tunggu
            Console.ReadKey();
        }
    }
}

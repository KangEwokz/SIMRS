// Komponen Alpine halaman Monitoring jaringan (MikroTik & server Linux). Dimuat HANYA di halaman Monitoring,
// SEBELUM app.js, lalu mendaftarkan diri saat Alpine mulai (event alpine:init).
// Semua data dari router/server ditampilkan dengan x-text (otomatis aman dari sisipan HTML / XSS).

// Daftarkan komponen saat Alpine (dari app.js) mulai
document.addEventListener('alpine:init', () => {
    // Komponen "monitoringJaringan": daftarPerangkat = data dari server, izin = hak akses tombol,
    // kasusAktif = IP yang sedang dikunci/diblokir, urlTindakan = alamat kunci layar & blokir (modul Penyalahgunaan)
    window.Alpine.data('monitoringJaringan', (daftarPerangkat, izin, kasusAktif, urlTindakan) => ({
        // Daftar perangkat aktif (id, nama, ip, port, kategori, unit, url)
        perangkat: daftarPerangkat,
        // Hak akses: putus (putus sesi), tindak (kunci layar & blokir)
        izin: izin,
        // IP yang sedang ditindak: { ip: { id, kunci, blokir } } (JSON kosong dari PHP bisa berupa [])
        kasusAktif: Array.isArray(kasusAktif) ? {} : (kasusAktif || {}),
        // Alamat tindakan: { kunci, blokir }
        urlTindakan: urlTindakan,
        // Temuan situs per IP dari "Cek website" (untuk mengisi otomatis kolom temuan)
        temuanIp: {},
        // Filter tampilan: semua / mikrotik / server_linux
        filter: 'semua',
        // Tampilkan keluaran mentah CLI semua perangkat
        mentahSemua: false,
        // Keluaran mentah per perangkat yang dibuka manual
        mentahBuka: {},
        // Hasil monitoring per id perangkat: { status, galat, d, r, mentah, waktu }
        hasil: {},
        // Pengunci supaya satu perangkat tidak diambil dua kali bersamaan
        sedangMuat: {},
        // Status tabel pengguna per perangkat: { tab, hotspot: {hal, per, cari}, dhcp: {...} }
        tabel: {},
        // Status live torch per perangkat
        torch: {},
        // Jam sinkron terakhir
        terakhir: '--:--:--',
        // Isi pop-up aksi (null = tertutup)
        modal: null,

        // Dijalankan otomatis saat halaman siap
        init() {
            // Siapkan status tabel & torch tiap perangkat
            this.perangkat.forEach((p) => {
                // Tabel hotspot/DHCP: 10 baris per halaman
                this.tabel[p.id] = { tab: 'hotspot', hotspot: { hal: 1, per: 10, cari: '' }, dhcp: { hal: 1, per: 10, cari: '' } };
                // Torch: belum dijalankan
                this.torch[p.id] = { iface: '', item: [], memuat: false, galat: '', ringkasan: '', dimuat: false, hal: 1, per: 10, cari: '' };
            });
            // Ambil data semua perangkat sekarang
            this.muatSemua(false);
            // Segarkan otomatis tiap 30 detik, hanya saat tab browser sedang dilihat (hemat SSH)
            this.pewaktu = setInterval(() => { if (! document.hidden) this.muatSemua(false); }, 30000);
        },

        // Dijalankan saat komponen dibuang (pindah halaman)
        destroy() {
            // Hentikan pewaktu
            clearInterval(this.pewaktu);
        },

        // Panggil endpoint JSON aplikasi (dengan token CSRF & cookie login). Selalu mengembalikan objek
        async ambilJson(url, opsi = {}) {
            // Batas tunggu 30 detik, supaya tombol tidak macet "memproses" selamanya kalau server tidak menjawab
            const batas = new AbortController();
            // Pewaktu pembatal
            const pewaktuBatas = setTimeout(() => batas.abort(), 30000);
            // Jawaban server
            let res;
            // Tangkap jaringan putus / waktu habis
            try {
                // Kirim permintaan
                res = await this.kirim(url, opsi, batas.signal);
            } catch (e) {
                // Kembalikan error yang bisa ditampilkan (bukan melempar error yang menghentikan aksi)
                return { ok: false, galat: e?.name === 'AbortError' ? 'Server tidak menjawab dalam 30 detik. Coba lagi.' : 'Tidak bisa menghubungi server aplikasi. Periksa jaringan lalu coba lagi.' };
            } finally {
                // Hentikan pewaktu
                clearTimeout(pewaktuBatas);
            }
            // Baca sebagai teks dulu (server bisa mengirim HTML kalau sesi habis)
            const teks = await res.text().catch(() => '');
            // Ubah ke objek
            let data;
            // Coba JSON
            try {
                // Berhasil
                data = JSON.parse(teks);
            } catch {
                // Bukan JSON
                data = {};
            }
            // Sesi habis / token kadaluarsa
            if (res.status === 419 || res.status === 401) data.galat = 'Sesi login habis. Muat ulang halaman lalu login lagi.';
            // Tidak punya izin
            if (res.status === 403) data.galat = 'Anda tidak punya izin untuk aksi ini.';
            // Error validasi Laravel: ambil pesan pertama
            if (res.status === 422 && data.errors) data.galat = Object.values(data.errors)[0][0];
            // Error lain tanpa pesan
            if (! res.ok && ! data.galat) data.galat = data.message || `Server menjawab error ${res.status}.`;
            // Tandai berhasil/gagal
            data.ok = res.ok;

            // Kembalikan hasil
            return data;
        },

        // Kirim permintaan ke aplikasi (dengan token CSRF & cookie login), bisa dibatalkan lewat sinyal
        kirim(url, opsi, sinyal) {
            // fetch bawaan browser
            return fetch(url, {
                // GET / POST
                method: opsi.method || 'GET',
                // Kepala permintaan
                headers: {
                    // Minta jawaban JSON
                    Accept: 'application/json',
                    // Isi dikirim sebagai JSON
                    'Content-Type': 'application/json',
                    // Token keamanan dari <meta name="csrf-token">
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                // Isi permintaan (POST)
                body: opsi.body ? JSON.stringify(opsi.body) : undefined,
                // Kirim cookie sesi
                credentials: 'same-origin',
                // Sinyal pembatal (batas waktu)
                signal: sinyal,
            });
        },

        // ===== Ambil data perangkat =====

        // Ambil data semua perangkat (paralel)
        muatSemua(segarkan) {
            // Setiap perangkat
            this.perangkat.forEach((p) => this.muat(p, segarkan));
            // Catat jam sinkron
            this.terakhir = new Date().toLocaleTimeString('id-ID');
        },

        // Ambil data satu perangkat
        async muat(p, segarkan = false) {
            // Sedang diambil dan bukan paksa: lewati
            if (this.sedangMuat[p.id] && ! segarkan) return;
            // Kunci
            this.sedangMuat[p.id] = true;
            // Tanda "memuat" hanya kalau belum ada data, atau saat dipaksa segarkan
            if (! this.hasil[p.id] || segarkan) this.hasil[p.id] = { ...(this.hasil[p.id] || {}), status: 'memuat' };
            // Ambil
            try {
                // Panggil endpoint resource
                const json = await this.ambilJson(p.url.resource + (segarkan ? '?segarkan=1' : ''));
                // Data monitoring
                const m = json.monitoring;
                // Gagal panggil aplikasi
                if (! json.ok || ! m) {
                    // Status error
                    this.hasil[p.id] = { status: 'error', galat: json.galat || 'Gagal mengambil data dari aplikasi.' };
                } else if (! m.online) {
                    // Perangkat offline
                    this.hasil[p.id] = { status: 'offline', galat: m.galat || 'Perangkat tidak merespons.' };
                } else {
                    // Perangkat online
                    this.hasil[p.id] = { status: 'online', d: m.data, r: m.ringkasan || {}, mentah: m.mentah || '', waktu: json.diambil_pada };
                    // Isi pilihan interface torch (MikroTik)
                    if (p.kategori === 'mikrotik') this.isiInterfaceTorch(p.id);
                }
            } catch {
                // Jaringan ke aplikasi putus
                this.hasil[p.id] = { status: 'error', galat: 'Tidak bisa menghubungi aplikasi.' };
            } finally {
                // Buka kunci
                this.sedangMuat[p.id] = false;
            }
        },

        // ===== Ringkasan atas =====

        // Perangkat yang tampil sesuai filter
        get perangkatTampil() {
            // Saring kategori
            return this.perangkat.filter((p) => this.filter === 'semua' || p.kategori === this.filter);
        },

        // Hasil yang sudah selesai dimuat
        get selesai() {
            // Hanya status online/offline/error
            return this.perangkat.map((p) => ({ p, h: this.hasil[p.id] })).filter((x) => x.h && x.h.status !== 'memuat');
        },

        // Jumlah online
        get jumlahOnline() {
            // Hitung
            return this.selesai.filter((x) => x.h.status === 'online').length;
        },

        // Jumlah offline / error
        get jumlahOffline() {
            // Hitung
            return this.selesai.filter((x) => x.h.status !== 'online').length;
        },

        // MikroTik yang online
        get mikrotikOnline() {
            // Saring
            return this.selesai.filter((x) => x.p.kategori === 'mikrotik' && x.h.status === 'online');
        },

        // Total user hotspot semua MikroTik
        get totalHotspot() {
            // Jumlahkan
            return this.mikrotikOnline.reduce((n, x) => n + (x.h.d.jumlah_hotspot || 0), 0);
        },

        // Total client DHCP semua MikroTik
        get totalDhcp() {
            // Jumlahkan
            return this.mikrotikOnline.reduce((n, x) => n + (x.h.d.jumlah_dhcp || 0), 0);
        },

        // CPU MikroTik tertinggi
        get cpuMikrotik() {
            // Belum ada data
            if (! this.mikrotikOnline.length) return null;

            // Nilai tertinggi
            return Math.max(...this.mikrotikOnline.map((x) => x.h.d.cpu || 0));
        },

        // Kalimat ringkasan semua perangkat
        get kalimatRingkasan() {
            // Belum ada yang selesai
            if (! this.selesai.length) return 'Sedang memeriksa kondisi perangkat…';

            // Gabung kalimat per perangkat
            return this.selesai.map((x) => (x.h.status === 'online' ? (x.h.r.router || x.h.r.resource) : `${x.p.nama} tidak dapat dihubungi.`)).filter(Boolean).join(' · ');
        },

        // ===== Helper tampilan =====

        // Warna badge status perangkat
        warnaStatus(id) {
            // Status
            const s = this.hasil[id]?.status;

            // online hijau, offline/error merah, memuat oranye
            return s === 'online' ? 'bg-selesai-latar text-selesai' : (s === 'memuat' || ! s ? 'bg-antri-latar text-antri' : 'bg-rusak-latar text-rusak');
        },

        // Label status perangkat
        labelStatus(id) {
            // Status
            const s = this.hasil[id]?.status;

            // Terjemahan
            return { online: 'Online', offline: 'Offline', error: 'Error', memuat: 'Memeriksa…' }[s] || 'Memeriksa…';
        },

        // Warna batang persen: hijau < 60, oranye < 80, merah ≥ 80
        warnaBatang(persen) {
            // Pilih warna
            return persen < 60 ? 'bg-selesai' : (persen < 80 ? 'bg-antri' : 'bg-rusak');
        },

        // Kelompok IP (mis. 10.11.12.x) dari daftar baris
        segmen(baris, cadangan) {
            // Kumpulan awalan IP unik
            const awalan = [...new Set((baris || []).map((b) => String(b.ip || '').split('.')).filter((x) => x.length === 4).map((x) => `${x[0]}.${x[1]}.${x[2]}.x`))];
            // Kosong
            if (! awalan.length) return cadangan;

            // Maksimal 2 disebut
            return awalan.length <= 2 ? awalan.join(', ') : `${awalan.slice(0, 2).join(', ')} +${awalan.length - 2}`;
        },

        // Client DHCP dikelompokkan per server DHCP: { dhcp1: [...], dhcp2: [...] }
        grupDhcp(id) {
            // Penampung
            const grup = {};
            // Setiap client
            (this.hasil[id]?.d?.dhcp || []).forEach((c) => {
                // Nama server (kosong = "dhcp")
                const srv = c.server && c.server !== '-' ? c.server : 'dhcp';
                // Tambah ke grup
                (grup[srv] = grup[srv] || []).push(c);
            });

            // Hasil
            return grup;
        },

        // Daftar tab: hotspot + satu tab per server DHCP
        tabPengguna(id) {
            // Data
            const d = this.hasil[id]?.d;
            // Grup DHCP
            const grup = this.grupDhcp(id);

            // Tab hotspot lalu DHCP urut nama
            return [
                // Hotspot
                { kunci: 'hotspot', ikon: 'wifi', label: `Hotspot — ${this.segmen(d?.hotspot, 'Hotspot')} (${d?.jumlah_hotspot ?? 0})` },
                // Setiap server DHCP
                ...Object.keys(grup).sort().map((srv) => ({ kunci: `dhcp:${srv}`, ikon: 'laptop', label: `LAN ${srv} — ${this.segmen(grup[srv], srv)} (${grup[srv].length})` })),
            ];
        },

        // Baris tabel yang sedang tampil + info halaman (cari & pagination di browser)
        barisPengguna(id) {
            // Status tabel
            const t = this.tabel[id];
            // Tab hotspot?
            const hotspot = t.tab === 'hotspot';
            // Pengaturan cari/halaman
            const st = hotspot ? t.hotspot : t.dhcp;
            // Sumber baris
            const sumber = hotspot ? (this.hasil[id]?.d?.hotspot || []) : (this.grupDhcp(id)[t.tab.slice(5)] || []);

            // Saring + potong halaman
            return this.halaman(sumber.filter((b) => this.cocok(st.cari, [b.user, b.nama, b.ip, b.mac])), st);
        },

        // Cocokkan kata kunci ke beberapa nilai (tanpa beda huruf)
        cocok(kata, nilai) {
            // Kata kosong = cocok
            const k = String(kata || '').trim().toLowerCase();

            // Ada salah satu yang mengandung kata
            return ! k || nilai.some((v) => String(v ?? '').toLowerCase().includes(k));
        },

        // Potong daftar sesuai halaman: { baris, total, dari, sampai, hal, jumlahHal }
        halaman(daftar, st) {
            // Total baris
            const total = daftar.length;
            // Baris per halaman ("semua" = seluruhnya)
            const per = st.per === 'semua' ? Math.max(total, 1) : Number(st.per);
            // Jumlah halaman
            const jumlahHal = Math.max(1, Math.ceil(total / per));
            // Halaman tidak boleh melewati batas
            st.hal = Math.min(Math.max(1, st.hal), jumlahHal);
            // Indeks awal
            const awal = (st.hal - 1) * per;
            // Potongan
            const baris = daftar.slice(awal, awal + per);

            // Info halaman
            return { baris, total, dari: total ? awal + 1 : 0, sampai: awal + baris.length, hal: st.hal, jumlahHal };
        },

        // Ganti tab tabel pengguna
        gantiTab(id, kunci) {
            // Simpan tab
            this.tabel[id].tab = kunci;
            // Halaman pertama
            this.tabel[id].dhcp.hal = 1;
        },

        // Pengaturan cari/halaman tabel yang sedang aktif
        stTabel(id) {
            // Hotspot atau DHCP
            return this.tabel[id].tab === 'hotspot' ? this.tabel[id].hotspot : this.tabel[id].dhcp;
        },

        // Nama & MAC sebuah IP dari data router (address-list, hotspot, DHCP, ARP)
        infoIp(id, ip) {
            // Data router
            const d = this.hasil[id]?.d;
            // Belum ada data
            if (! d) return { nama: '-', mac: '-' };
            // Nilai bersih
            const isi = (v) => (v && v !== '-' ? v : '');
            // Nama dari address-list
            const label = isi(d.label_ip?.[ip]);
            // User hotspot
            const hs = (d.hotspot || []).find((u) => u.ip === ip);
            // Ada di hotspot
            if (hs) return { nama: label || isi(hs.user) || 'User hotspot', mac: isi(hs.mac) || '-' };
            // Client DHCP
            const dh = (d.dhcp || []).find((c) => c.ip === ip);
            // Ada di DHCP
            if (dh) return { nama: label || isi(dh.nama) || 'Client DHCP', mac: isi(dh.mac) || '-' };
            // Tabel ARP
            const arp = (d.arp || []).find((a) => a.ip === ip);
            // Ada di ARP
            if (arp) return { nama: label || isi(arp.komentar) || 'Client LAN (statis)', mac: isi(arp.mac) || '-' };

            // Tidak dikenal
            return { nama: label || '-', mac: '-' };
        },

        // ===== Live torch =====

        // Isi pilihan interface torch dari data router (yang aktif & terhubung dulu)
        isiInterfaceTorch(id) {
            // Interface yang tidak dimatikan
            const daftar = (this.hasil[id]?.d?.interface || []).filter((i) => ! i.mati);
            // Yang terhubung kabel
            const jalan = daftar.filter((i) => i.jalan);
            // Sumber pilihan
            const sumber = jalan.length ? jalan : daftar;
            // Pilihan lama masih ada? kalau tidak, pilih yang pertama
            if (! sumber.some((i) => i.nama === this.torch[id].iface)) this.torch[id].iface = sumber[0]?.nama || '';
        },

        // Pilihan interface torch
        interfaceTorch(id) {
            // Interface tidak dimatikan, yang terhubung dulu
            const daftar = (this.hasil[id]?.d?.interface || []).filter((i) => ! i.mati);
            // Yang terhubung
            const jalan = daftar.filter((i) => i.jalan);

            // Sumber
            return jalan.length ? jalan : daftar;
        },

        // Jalankan torch 2 detik
        async jalankanTorch(p) {
            // Status torch perangkat ini
            const t = this.torch[p.id];
            // Belum pilih interface
            if (! t.iface) {
                // Pesan
                t.galat = 'Pilih interface dulu.';

                // Berhenti
                return;
            }
            // Mulai memuat
            t.memuat = true;
            // Hapus pesan lama
            t.galat = '';
            // Panggil endpoint torch
            const json = await this.ambilJson(`${p.url.torch}?interface=${encodeURIComponent(t.iface)}`);
            // Selesai memuat
            t.memuat = false;
            // Gagal
            if (! json.ok || ! json.berhasil) {
                // Pesan error
                t.galat = json.galat || 'Gagal menjalankan live torch.';

                // Berhenti
                return;
            }
            // Simpan hasil
            t.item = json.item || [];
            // Tandai sudah pernah dijalankan
            t.dimuat = true;
            // Halaman pertama
            t.hal = 1;
            // Kalimat ringkasan
            t.ringkasan = t.item.length ? `Trafik tertinggi di ${t.iface}: IP ${t.item[0].ip} (upload ${t.item[0].tx} / download ${t.item[0].rx}).` : `Tidak ada trafik aktif di interface ${t.iface} saat ini.`;
        },

        // Baris torch yang tampil (dilengkapi nama & MAC)
        barisTorch(id) {
            // Status torch
            const t = this.torch[id];
            // Lengkapi nama & MAC
            const daftar = t.item.map((i) => ({ ...i, ...this.infoIp(id, i.ip) }));

            // Saring + halaman
            return this.halaman(daftar.filter((b) => this.cocok(t.cari, [b.ip, b.nama, b.mac])), t);
        },

        // ===== Pop-up aksi =====

        // Buka pop-up
        bukaModal(isi) {
            // Isi pop-up
            this.modal = { memuat: false, galat: '', hasil: null, pesan: '', ...isi };
        },

        // Tutup pop-up
        tutupModal() {
            // Kosongkan
            this.modal = null;
        },

        // Ping & cek port
        async cekJaringan(p) {
            // Buka pop-up memuat
            this.bukaModal({ jenis: 'jaringan', judul: `Ping & port — ${p.nama}`, memuat: true });
            // Panggil endpoint
            const json = await this.ambilJson(p.url.jaringan);
            // Pop-up masih terbuka untuk aksi ini
            if (this.modal?.jenis !== 'jaringan') return;
            // Simpan hasil
            Object.assign(this.modal, { memuat: false, hasil: json, galat: json.ok ? '' : json.galat });
        },

        // Log server Linux
        async bacaLog(p, jenis = 'syslog') {
            // Buka pop-up memuat
            this.bukaModal({ jenis: 'log', judul: `Log server — ${p.nama}`, p, log: jenis, memuat: true });
            // Panggil endpoint
            const json = await this.ambilJson(`${p.url.log}?jenis=${encodeURIComponent(jenis)}`);
            // Pop-up masih untuk log ini
            if (this.modal?.jenis !== 'log' || this.modal.log !== jenis) return;
            // Simpan hasil
            Object.assign(this.modal, { memuat: false, hasil: json, galat: json.ok ? (json.berhasil ? '' : json.galat) : json.galat });
        },

        // Update Ubuntu tertunda
        async cekUpdate(p, segarkan = false) {
            // Buka pop-up memuat
            this.bukaModal({ jenis: 'update', judul: `Update Ubuntu — ${p.nama}`, p, memuat: true });
            // Panggil endpoint
            const json = await this.ambilJson(p.url.update + (segarkan ? '?segarkan=1' : ''));
            // Pop-up masih untuk update
            if (this.modal?.jenis !== 'update') return;
            // Simpan hasil
            Object.assign(this.modal, { memuat: false, hasil: json, galat: json.ok ? '' : json.galat });
        },

        // Website yang sedang dibuka satu IP
        async cekAktivitas(p, ip) {
            // Nama & MAC
            const info = this.infoIp(p.id, ip);
            // Buka pop-up memuat
            this.bukaModal({ jenis: 'aktivitas', judul: `Aktivitas web ${ip}`, p, ip, info, memuat: true });
            // Panggil endpoint
            const json = await this.ambilJson(`${p.url.aktivitas}?ip=${encodeURIComponent(ip)}`);
            // Pop-up masih untuk IP ini
            if (this.modal?.jenis !== 'aktivitas' || this.modal.ip !== ip) return;
            // Simpan hasil
            Object.assign(this.modal, { memuat: false, hasil: json, galat: json.ok && json.berhasil ? '' : (json.galat || 'Gagal memeriksa aktivitas.') });
            // Ingat temuan IP ini (dipakai mengisi otomatis kolom "Temuan" saat kunci layar / blokir)
            if (json.ok && json.berhasil) {
                // Jam singkat "HH:MM" dari jam log ("20:55:54" atau "dec/01 23:59:58")
                const jam = (t) => String(t || '').split(' ').pop().slice(0, 5);
                // Riwayat DNS PC ini (bukti dari log router) didahulukan, lengkap dengan domain + jam (3 Des 2026)
                const r = json.riwayat || {};
                // Platform dikenal: "LK21 / Film ilegal (social.d21.team, 20:55)"
                let nama = (r.platform || []).map((x) => `${x.nama} (${(x.domain || [])[0] || '-'}, ${jam(x.terakhir)})`);
                // Tidak ada platform dikenal: situs lain dari riwayat, maks. 4
                if (! nama.length) nama = (r.domain_lain || []).slice(0, 4).map((x) => `${x.domain} (${jam(x.terakhir)})`);
                // Riwayat kosong (logging mati / DNS PC tidak lewat router): cara lama (koneksi aktif × DNS cache)
                if (! nama.length) nama = (json.platform || []).map((x) => x.nama).concat(json.domain_lain || []).slice(0, 6);
                // Simpan (kolom Temuan maks. 1000 karakter)
                this.temuanIp[ip] = nama.length ? nama.join(', ').slice(0, 1000) : '';
            }
        },

        // Konfirmasi putus sesi
        konfirmasiPutus(p, ip) {
            // Buka pop-up konfirmasi
            this.bukaModal({ jenis: 'putus', judul: 'Putus sesi sementara', p, ip, info: this.infoIp(p.id, ip) });
        },

        // Jalankan putus sesi
        async putus() {
            // Data pop-up
            const m = this.modal;
            // Memuat
            m.memuat = true;
            // Panggil endpoint
            const json = await this.ambilJson(m.p.url.putus, { method: 'POST', body: { ip: m.ip } });
            // Selesai
            Object.assign(m, { memuat: false, galat: json.ok ? '' : json.galat, pesan: json.ok ? json.pesan : '' });
            // Berhasil: segarkan data perangkat
            if (json.ok) this.muat(m.p, true);
        },

        // ===== Tindakan penyalahgunaan (tercatat di menu Penyalahgunaan Internet) =====

        // Status tindakan sebuah IP: { id, kunci: bool, blokir: 'ip'|'mac'|null } atau null
        statusIp(ip) {
            // Dari peta kasus belum dibuka
            return this.kasusAktif[ip] || null;
        },

        // Simpan hasil tindakan: peta kasus terbaru + pesan + tautan kasus
        selesaiTindakan(m, json) {
            // Selesai memuat
            m.memuat = false;
            // Pesan error / berhasil
            m.galat = json.ok ? '' : json.galat;
            m.pesan = json.ok ? json.pesan : '';
            // Tautan ke kasus
            m.urlKasus = json.url_kasus || '';
            // Peta kasus terbaru dari server (penanda di tabel ikut berubah)
            if (json.kasus_aktif) this.kasusAktif = Array.isArray(json.kasus_aktif) ? {} : json.kasus_aktif;
        },

        // Form blokir (IP atau MAC)
        konfirmasiBlokir(p, ip) {
            // Nama & MAC
            const info = this.infoIp(p.id, ip);
            // Buka pop-up form blokir
            this.bukaModal({ jenis: 'blokir', judul: 'Blokir perangkat', p, ip, info, form: { jenis: 'ip', daftar: 'PENYUSUP', batas_waktu: '', mac: info.mac !== '-' ? info.mac : '', label: info.nama !== '-' ? info.nama : '', temuan: this.temuanIp[ip] || '' } });
        },

        // Jalankan blokir di MikroTik + catat kasus
        async blokir() {
            // Data pop-up
            const m = this.modal;
            // Memuat
            m.memuat = true;
            // Panggil endpoint modul Penyalahgunaan
            const json = await this.ambilJson(this.urlTindakan.blokir, { method: 'POST', body: { ...m.form, ip: m.ip, perangkat_jaringan_id: m.p.id, nama_perangkat: m.info.nama !== '-' ? m.info.nama : '' } });
            // Selesai
            this.selesaiTindakan(m, json);
        },

        // Form kunci layar PC (pop-up tanpa tombol tutup di PC user)
        formPeringatan(p, ip) {
            // Nama & MAC
            const info = this.infoIp(p.id, ip);
            // Buka pop-up form
            this.bukaModal({
                // Jenis pop-up
                jenis: 'peringatan',
                // Judul
                judul: `Kunci layar — ${ip}`,
                // Perangkat MikroTik
                p,
                // IP tujuan
                ip,
                // Nama & MAC
                info,
                // Isian form
                form: { judul: 'PERINGATAN IT RSBH', pesan: 'Aktivitas browsing tidak wajar terdeteksi di komputer Anda. Harap segera lapor atau telepon Tim IT untuk membuka kembali layar ini.', temuan: this.temuanIp[ip] || '' },
            });
        },

        // Kunci layar + catat kasus
        async kirimPeringatan() {
            // Data pop-up
            const m = this.modal;
            // Pesan wajib
            if (! m.form.pesan.trim()) {
                // Pesan error
                m.galat = 'Isi pesan peringatan tidak boleh kosong.';

                // Berhenti
                return;
            }
            // Memuat
            m.memuat = true;
            // Panggil endpoint modul Penyalahgunaan
            const json = await this.ambilJson(this.urlTindakan.kunci, {
                // POST
                method: 'POST',
                // Isi
                body: { alamat_ip: m.ip, perangkat_jaringan_id: m.p.id, mac: m.info.mac !== '-' ? m.info.mac : null, nama_perangkat: m.info.nama !== '-' ? m.info.nama : '', judul: m.form.judul, pesan: m.form.pesan, temuan: m.form.temuan },
            });
            // Selesai
            this.selesaiTindakan(m, json);
        },
    }));
});

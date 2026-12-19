// Komponen Alpine halaman Monitoring jaringan (MikroTik & server Linux). Dimuat HANYA di halaman Monitoring,
// SEBELUM app.js, lalu mendaftarkan diri saat Alpine mulai (event alpine:init).
// Semua data dari router/server ditampilkan dengan x-text (otomatis aman dari sisipan HTML / XSS).

// Daftarkan komponen saat Alpine (dari app.js) mulai
document.addEventListener('alpine:init', () => {
    // Komponen "monitoringJaringan": daftarPerangkat = data dari server, izin = hak akses tombol,
    // kasusAktif = IP yang sedang dikunci/diblokir, urlTindakan = alamat Peringatkan + Kunci Layar & Blokir,
    // masterPengingat = daftar templat Master Pengingat aktif, peringatanBulanIni = hitungan Peringatan Pertama bulan berjalan per IP
    window.Alpine.data('monitoringJaringan', (daftarPerangkat, izin, kasusAktif, urlTindakan, masterPengingat = [], peringatanBulanIni = {}) => ({
        // Daftar perangkat aktif (id, nama, ip, port, kategori, unit, url)
        perangkat: daftarPerangkat,
        // Hak akses: peringatkan (kirim Peringatan Pertama), tindak (kunci layar & blokir)
        izin: izin,
        // IP yang sedang ditindak: { ip: { id, kunci, blokir } } (JSON kosong dari PHP bisa berupa [])
        kasusAktif: Array.isArray(kasusAktif) ? {} : (kasusAktif || {}),
        // Alamat tindakan: { peringatkan, temuanDns, kunci, blokir }
        urlTindakan: urlTindakan,
        // Daftar templat aktif dari Master Pengingat (templat Default berada di urutan paling atas)
        masterPengingat: Array.isArray(masterPengingat) ? masterPengingat : [],
        // Hitungan Peringatan Pertama bulan berjalan per IP: { ip: jumlah } (otomatis reset awal bulan 00:00)
        peringatanBulanIni: Array.isArray(peringatanBulanIni) ? {} : (peringatanBulanIni || {}),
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
        // Status tabel pengguna per perangkat: { tab, hotspot: {hal, per, cari}, arp: {hal, per, cari, iface, urut} }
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
                // Tabel hotspot/LAN (ARP): 10 baris per halaman; LAN (ARP) bawaan urut IP A–Z (kecil ke besar)
                this.tabel[p.id] = { tab: 'hotspot', hotspot: { hal: 1, per: 10, cari: '' }, arp: { hal: 1, per: 10, cari: '', iface: '', urut: 'ip:asc' } };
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
                    // Isi pilihan interface torch & pastikan filter interface ARP masih ada (MikroTik)
                    if (p.kategori === 'mikrotik') {
                        // Pilihan interface torch
                        this.isiInterfaceTorch(p.id);
                        // Reset filter interface ARP kalau interface tersebut sudah tidak muncul di tabel ARP
                        if (this.tabel[p.id].arp.iface && ! this.interfaceArp(p.id).includes(this.tabel[p.id].arp.iface)) this.tabel[p.id].arp.iface = '';
                    }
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

        // Total perangkat LAN (ARP) semua MikroTik (cadangan hitung array bila cache lama belum punya jumlah_arp)
        get totalArp() {
            // Jumlahkan
            return this.mikrotikOnline.reduce((n, x) => n + (x.h.d.jumlah_arp ?? (x.h.d.arp || []).length), 0);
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

        // Daftar nama interface unik dari tabel ARP (untuk filter Tab LAN)
        interfaceArp(id) {
            // Ambil interface yang terisi lalu urutkan abjad
            return [...new Set((this.hasil[id]?.d?.arp || []).map((a) => a.interface).filter((v) => v && v !== '-'))].sort();
        },

        // Daftar tab: Hotspot + LAN (ARP)
        tabPengguna(id) {
            // Data router
            const d = this.hasil[id]?.d;
            // Jumlah perangkat ARP (cadangan hitung array bila cache lama belum punya jumlah_arp)
            const jumlahArp = d?.jumlah_arp ?? (d?.arp || []).length;

            // Tab hotspot lalu LAN (ARP)
            return [
                // Hotspot
                { kunci: 'hotspot', ikon: 'wifi', label: `Hotspot — ${this.segmen(d?.hotspot, 'Hotspot')} (${d?.jumlah_hotspot ?? 0})` },
                // LAN dari tabel ARP MikroTik
                { kunci: 'arp', ikon: 'laptop', label: `LAN (ARP) — ${this.segmen(d?.arp, 'ARP')} (${jumlahArp})` },
            ];
        },

        // Bandingkan dua IPv4 secara angka per oktet (10.10.10.2 di atas 10.10.10.10)
        bandingIp(a, b) {
            // Pecah tiap oktet menjadi angka
            const pa = String(a || '').split('.').map(Number);
            // Pecah oktet pembanding
            const pb = String(b || '').split('.').map(Number);
            // Jika bukan format IPv4 biasa, pakai urutan teks alami
            if (pa.length !== 4 || pb.length !== 4 || pa.some(Number.isNaN) || pb.some(Number.isNaN)) {
                // Urutan teks alami
                return String(a || '').localeCompare(String(b || ''), 'id', { numeric: true, sensitivity: 'base' });
            }
            // Bandingkan oktet 1 sampai 4
            for (let i = 0; i < 4; i++) {
                // Ada selisih pada oktet ini
                if (pa[i] !== pb[i]) return pa[i] - pb[i];
            }

            // IP sama persis
            return 0;
        },

        // Urutkan baris LAN (ARP) berdasarkan "kolom:arah" (asc = A–Z, desc = Z–A)
        urutkanArp(daftar, urut) {
            // Pisahkan nama kolom dan arah urut
            const [kolom, arah] = String(urut || 'ip:asc').split(':');
            // Urutan asli MikroTik: tidak diurutkan ulang
            if (kolom === 'asli') return daftar;
            // Pengali arah: 1 untuk A–Z, -1 untuk Z–A
            const faktor = arah === 'desc' ? -1 : 1;

            // Urutkan hasil saringan (tidak mengubah array sumber d.arp)
            return daftar.sort((a, b) => {
                // Kolom IP diurutkan per angka oktet
                if (kolom === 'ip') return this.bandingIp(a.ip, b.ip) * faktor;
                // Nilai teks kolom terpilih
                const va = String(a[kolom] ?? '').trim();
                // Nilai teks pembanding
                const vb = String(b[kolom] ?? '').trim();
                // Nilai kosong / "-" selalu di bagian bawah supaya urutan A–Z dan Z–A tetap rapi
                const kosongA = ! va || va === '-';
                // Pembanding kosong / "-"
                const kosongB = ! vb || vb === '-';
                // Salah satu kosong: dorong ke bawah
                if (kosongA !== kosongB) return kosongA ? 1 : -1;
                // Bandingkan teks secara alami (PC-2 sebelum PC-10, ether2 sebelum ether10)
                const beda = kosongA ? 0 : va.localeCompare(vb, 'id', { numeric: true, sensitivity: 'base' }) * faktor;

                // Nilai sama: rapikan berdasarkan IP kecil ke besar
                return beda !== 0 ? beda : this.bandingIp(a.ip, b.ip);
            });
        },

        // Klik judul kolom tabel LAN (ARP): balik A–Z ↔ Z–A
        ubahUrutArp(id, kolom) {
            // Pengaturan tabel ARP perangkat ini
            const st = this.tabel[id].arp;
            // Jika sudah A–Z maka balik ke Z–A, selain itu mulai dari A–Z
            st.urut = st.urut === `${kolom}:asc` ? `${kolom}:desc` : `${kolom}:asc`;
            // Kembali ke halaman pertama
            st.hal = 1;
        },

        // Penanda panah urut pada judul kolom tabel LAN (ARP)
        ikonUrutArp(id, kolom) {
            // Pilihan urut aktif
            const u = this.tabel[id]?.arp?.urut || '';
            // Sedang urut A–Z
            if (u === `${kolom}:asc`) return '↑';
            // Sedang urut Z–A
            if (u === `${kolom}:desc`) return '↓';

            // Bisa diklik untuk mengurutkan
            return '↕';
        },

        // Baris tabel yang sedang tampil + info halaman (cari, filter interface, urut, & pagination di browser)
        barisPengguna(id) {
            // Status tabel
            const t = this.tabel[id];
            // Tab hotspot?
            const hotspot = t.tab === 'hotspot';
            // Pengaturan cari/halaman
            const st = hotspot ? t.hotspot : t.arp;
            // Sumber baris (Hotspot atau ARP)
            const sumber = hotspot ? (this.hasil[id]?.d?.hotspot || []) : (this.hasil[id]?.d?.arp || []);
            // Saring sesuai tab: hotspot cari user/IP/MAC; LAN (ARP) filter interface + cari + urutkan
            const tersaring = hotspot
                // Saring baris hotspot
                ? sumber.filter((b) => this.cocok(st.cari, [b.user, b.ip, b.mac]))
                // Saring baris ARP (interface + kata kunci), lalu urutkan A–Z / Z–A
                : this.urutkanArp(
                    // Hasil saringan baru
                    sumber.filter((b) => (! st.iface || b.interface === st.iface) && this.cocok(st.cari, [b.ip, b.mac, b.interface, b.komentar])),
                    // Pilihan urut aktif
                    st.urut,
                );

            // Potong halaman
            return this.halaman(tersaring, st);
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
            // Kembali ke halaman pertama tab tujuan
            if (kunci === 'hotspot') this.tabel[id].hotspot.hal = 1;
            // Halaman pertama tab LAN (ARP)
            else this.tabel[id].arp.hal = 1;
        },

        // Pengaturan cari/halaman tabel yang sedang aktif
        stTabel(id) {
            // Hotspot atau LAN (ARP)
            return this.tabel[id].tab === 'hotspot' ? this.tabel[id].hotspot : this.tabel[id].arp;
        },

        // Nama & MAC sebuah IP dari data router (address-list, hotspot, ARP, DHCP)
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
            // Baris ARP
            const arp = (d.arp || []).find((a) => a.ip === ip);
            // Client DHCP (cadangan nama host bila comment ARP kosong)
            const dh = (d.dhcp || []).find((c) => c.ip === ip);
            // Nama host DHCP yang bermakna
            const namaDhcp = dh && dh.nama !== 'Perangkat tanpa nama' ? isi(dh.nama) : '';
            // Ada di hotspot
            if (hs) return { nama: label || isi(hs.user) || isi(arp?.komentar) || 'User hotspot', mac: isi(hs.mac) || isi(arp?.mac) || '-' };
            // Ada di tabel ARP
            if (arp) return { nama: label || isi(arp.komentar) || namaDhcp || 'Perangkat LAN', mac: isi(arp.mac) || isi(dh?.mac) || '-' };
            // Ada di DHCP
            if (dh) return { nama: label || namaDhcp || 'Client DHCP', mac: isi(dh.mac) || '-' };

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

        // ===== Peringatan Pertama (tombol Peringatkan — terpisah total dari Kunci Layar & Penyalahgunaan) =====

        // Teks penanda kolom Status peringatan di 3 tabel Monitoring: kosong jika belum pernah bulan ini, "Sudah 1x Diperingatkan" jika sudah
        teksPeringatanBulanIni(ip) {
            // Jumlah peringatan bulan berjalan untuk IP ini
            const jumlah = Number(this.peringatanBulanIni?.[ip] || 0);
            // Kosongkan kolom bila belum pernah diperingatkan bulan ini
            if (jumlah <= 0) return '';

            // Tampilkan jumlah peringatan bulan berjalan
            return `Sudah ${jumlah}x Diperingatkan`;
        },

        // Ambil templat Default dari daftar Master Pengingat aktif (cadangan templat pertama bila belum ada tanda Default)
        templatPengingatDefault() {
            // Cari yang bertanda Default, jika tidak ada pakai item pertama
            return this.masterPengingat.find((t) => t.is_default) || this.masterPengingat[0] || null;
        },

        // Buka pop-up Peringatan Pertama: langsung terisi otomatis oleh templat Default + temuan Log DNS (1 jam terakhir, hanya platform berisiko)
        async formPeringatanPertama(p, ip) {
            // Nama & MAC dari data router
            const info = this.infoIp(p.id, ip);
            // Templat Default aktif
            const def = this.templatPengingatDefault();
            // Buka pop-up dengan isian bawaan Default; temuan diambil langsung dari Log DNS
            this.bukaModal({
                // Jenis pop-up khusus Peringatan Pertama
                jenis: 'peringatan_pertama',
                // Judul pop-up
                judul: `Peringatkan (Peringatan Pertama) — ${ip}`,
                // Perangkat MikroTik
                p,
                // IP tujuan
                ip,
                // Nama & MAC
                info,
                // Penanda sedang mengambil temuan dari Log DNS
                memuatTemuan: Boolean(this.urlTindakan?.temuanDns),
                // Keterangan hasil pengambilan Log DNS
                infoTemuan: '',
                // Penanda apakah petugas sudah mengubah kolom Temuan secara manual
                temuanDiubah: false,
                // Isian form terisi otomatis dari templat Default
                form: {
                    // ID templat Master Pengingat terpilih (string agar sinkron dengan <select>)
                    master_pengingat_id: def ? String(def.id) : '',
                    // Judul peringatan
                    judul: def?.judul || 'PERINGATAN PERTAMA',
                    // Narasi peringatan
                    pesan: def?.narasi || '',
                    // Durasi tampil dalam detik
                    durasi_detik: Number(def?.durasi_detik || 60),
                    // Temuan URL diisi otomatis dari Log DNS (minimal 1 jam terakhir, hanya platform berisiko)
                    temuan: '',
                },
            });
            // Ambil temuan akurat langsung dari Log DNS (minimal 1 jam ke belakang sampai real-time, hanya platform berisiko)
            if (! this.urlTindakan?.temuanDns) return;
            const json = await this.ambilJson(`${this.urlTindakan.temuanDns}?ip=${encodeURIComponent(ip)}`);
            // Pastikan pop-up masih terbuka untuk IP yang sama
            if (this.modal?.jenis !== 'peringatan_pertama' || this.modal.ip !== ip) return;
            // Selesai memuat temuan
            this.modal.memuatTemuan = false;
            // Gagal mengambil data dari server
            if (! json.ok || ! json.berhasil) {
                this.modal.infoTemuan = json.galat || 'Gagal mengambil temuan dari Log DNS.';

                return;
            }
            // Isi otomatis kolom Temuan jika petugas belum mengetik manual
            if (! this.modal.temuanDiubah && json.temuan) {
                this.modal.form.temuan = json.temuan;
            }
            // Keterangan sumber & rentang waktu Log DNS
            if (! json.ada_berkas) {
                this.modal.infoTemuan = 'File Log DNS belum tersedia — isi temuan secara manual jika perlu.';
            } else if (json.temuan) {
                this.modal.infoTemuan = `Diambil dari Log DNS (${json.dari}–${json.sampai} WIB, hanya platform berisiko).`;
            } else {
                this.modal.infoTemuan = `Tidak ada URL platform berisiko di Log DNS (${json.dari}–${json.sampai} WIB).`;
            }
        },

        // Saat dropdown templat Master Pengingat diganti di pop-up: isi ulang judul, narasi, dan durasi
        pilihTemplatPengingat(id) {
            // Cari templat sesuai ID
            const tpl = this.masterPengingat.find((t) => String(t.id) === String(id));
            // Jika ketemu dan modal sedang terbuka, salin nilainya ke form
            if (tpl && this.modal?.form) {
                // Salin judul
                this.modal.form.judul = tpl.judul;
                // Salin narasi
                this.modal.form.pesan = tpl.narasi;
                // Salin durasi (detik)
                this.modal.form.durasi_detik = Number(tpl.durasi_detik);
            }
        },

        // Kirim Peringatan Pertama ke server (hanya menulis ke pengingat_klien, 0 perubahan pada Kunci Layar)
        async kirimPeringatanPertama() {
            // Data pop-up aktif
            const m = this.modal;
            // Validasi ringan di browser sebelum kirim
            if (! String(m.form.judul || '').trim()) {
                // Pesan error judul kosong
                m.galat = 'Judul peringatan tidak boleh kosong.';

                // Berhenti
                return;
            }
            // Narasi wajib diisi
            if (! String(m.form.pesan || '').trim()) {
                // Pesan error narasi kosong
                m.galat = 'Narasi peringatan tidak boleh kosong.';

                // Berhenti
                return;
            }
            // Durasi wajib dalam rentang aman (5–3600 detik)
            const durasi = Number(m.form.durasi_detik);
            if (! Number.isInteger(durasi) || durasi < 5 || durasi > 3600) {
                // Pesan error durasi tidak valid
                m.galat = 'Durasi tampil harus antara 5 sampai 3600 detik.';

                // Berhenti
                return;
            }
            // Mulai memuat
            m.memuat = true;
            // Bersihkan galat lama
            m.galat = '';
            // Panggil endpoint POST /monitoring/peringatkan
            const json = await this.ambilJson(this.urlTindakan.peringatkan, {
                // Metode POST
                method: 'POST',
                // Data kiriman JSON
                body: {
                    // Alamat IP tujuan
                    alamat_ip: m.ip,
                    // ID perangkat MikroTik asal
                    perangkat_jaringan_id: m.p.id,
                    // ID templat Master Pengingat asal (atau null)
                    master_pengingat_id: m.form.master_pengingat_id ? Number(m.form.master_pengingat_id) : null,
                    // Nama perangkat dari Monitoring
                    nama_perangkat: m.info.nama !== '-' ? m.info.nama : '',
                    // Judul peringatan
                    judul: m.form.judul,
                    // Narasi peringatan
                    pesan: m.form.pesan,
                    // Durasi tampil (detik)
                    durasi_detik: durasi,
                    // Temuan URL
                    temuan: m.form.temuan,
                },
            });
            // Selesai memuat
            m.memuat = false;
            // Tampilkan pesan error atau sukses
            m.galat = json.ok ? '' : json.galat;
            m.pesan = json.ok ? json.pesan : '';
            // Perbarui peta penanda bulan berjalan secara langsung di ketiga tabel Monitoring
            if (json.ok && json.peringatan_bulan_ini) {
                // Ganti peta dengan hasil terbaru dari server
                this.peringatanBulanIni = Array.isArray(json.peringatan_bulan_ini) ? {} : json.peringatan_bulan_ini;
            }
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

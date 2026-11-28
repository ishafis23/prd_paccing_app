# Plan Dev — Sistem Kemitraan Teknisi (Mitra) PACCING

> Disusun 29 Nov 2026 dari `Bagan_Kerja_Kemitraan_PACCING.pdf` (alur 1–15) dan
> `Fitur_Aplikasi_Teknisi_Mitra_PACCING-1 (1).pdf` (rancangan fitur 10 Nov 2026, bagian A–G).
> STATUS: **rencana, belum dieksekusi.** Bagian §3 berisi keputusan bisnis yang harus dijawab klien
> dulu. Tiap keputusan punya *usulan default* supaya pengembangan bisa jalan kalau klien setuju default.

---

## 1. Ringkasan

PACCING tetap punya 4 teknisi karyawan dan menambah **teknisi mitra**: teknisi berpengalaman dengan alat
dan kendaraan sendiri, dibayar **bagi hasil per order** (bukan gaji), dan tidak ikut absensi/jam kerja.
Kontrol mutu, hubungan customer, dan pembayaran tetap di tangan PACCING.

Alur besar (bagan 1–15):

```
01 Rekrut      : Daftar → Seleksi & uji berkas → Training → Uji kerja terbimbing → Mitra aktif
02 Penugasan   : Penawaran order → Terima & datang → Pemeriksaan awal (+setujui biaya) → Kerja → Laporan
03 Penyelesaian: Verifikasi mutu → Serah terima & rating → Rekonsiliasi → Pencairan → Evaluasi mitra
Jalur masalah  : Tolak/tak respons → tawarkan ke mitra lain · Tidak aman → jeda & hubungi admin
                 Laporan belum lolos → revisi · Komplain → tiket → pemulihan → evaluasi
```

### Prinsip arsitektur (keputusan teknis)

1. **Mitra = user ber-role `teknisi` + penanda `users.tipe_teknisi = mitra`** (karyawan tetap `karyawan`).
   Alasan: semua alur order, laporan unit, foto, kendala, pembayaran, API `/api/v1`, dan app mobile
   sudah dibangun untuk role `teknisi`. Membuat role baru berarti menduplikasi semua itu. Perbedaan
   perilaku cukup dicabangkan di titik-titik yang memang berbeda (§2 kolom "Perlu dicabangkan").
2. **Status order (`OrderStatus`) tidak diubah.** Tahap penawaran disimpan di tabel terpisah
   `order_offers`; order baru menjadi milik mitra (`orders.teknisi_id`) setelah tawaran diterima.
3. **Penghasilan mitra dipisah dari payroll karyawan.** Dasar hitung memakai `payments.omset_jasa`
   yang sudah ada (pemisahan jasa/material, dev-plan 24), dicatat per order di tabel baru.
4. **Dibangun bertahap, dipilot ke 1–3 mitra** sebelum dibuka luas (sesuai PDF hal. 5).
5. Backend & panel admin di repo ini; app mobile di `D:\myproject\crm_paccing_mobile` mengikuti
   endpoint baru (§7). Portal web teknisi (`/teknisi/...`, Livewire) ikut disesuaikan minimal.

---

## 2. Pemetaan: yang sudah ada vs yang perlu dibangun

| Kebutuhan PDF | Sudah ada di sistem | Status untuk mitra |
|---|---|---|
| Akun & login teknisi | `users` + role `teknisi`, Sanctum API, middleware `PastikanTeknisiAktif` | **Pakai ulang**, + `tipe_teknisi` & status kemitraan |
| Jadwal, detail order, berangkat, check-in, kendala, tutup | `Api/V1/OrderController`, `JadwalController`, Livewire `Teknisi/*` | **Pakai ulang** |
| Laporan per unit AC, foto before/after, video | `OrderUnitReport`, `OrderPhoto`, `OrderVideo`, `CustomerAcUnit.kode_unit` | **Pakai ulang**; + checklist per jenis layanan (Fase 3) |
| Persetujuan pekerjaan tambahan | `orders.perbaikan_menunggu_konfirmasi`, `perbaikan_estimasi_harga` | **Pakai ulang**, + catat persetujuan customer (Fase 3) |
| Jasa vs material terpisah | `payments.omset_jasa` / `omset_material` | **Pakai ulang** sebagai dasar bagi hasil |
| Setoran tunai | `CashHandover`, Livewire `SetoranTunai` | **Pakai ulang**, + netting bagian mitra (Fase 4) |
| Rating customer | `OrderReview` (rating + komentar, lewat resi publik `/resi/{order}/{token}/ulasan`) | **Perluas**: rating per aspek (Fase 5) |
| Klaim garansi | `orders.is_klaim` (order klaim = order baru bertanda klaim) | **Perluas** jadi tiket komplain (Fase 5) |
| Pengingat servis & QR | `ServiceReminder`, `interval_servis_bulan`, `kode_unit` | Pakai ulang (Fase 6) |
| Audit siapa ubah/setujui | `AuditLog` | Pakai ulang untuk semua aksi admin baru |
| Absensi, wajib absen sebelum berangkat | `TeknisiService` (gate absen), `DailyAttendance` | **Perlu dicabangkan**: mitra dikecualikan |
| Pelacakan lokasi jam kerja | `LacakLokasiService` (hanya antara absen datang–pulang) | **Perlu dicabangkan**: mitra dilacak hanya saat order aktif (berangkat → selesai) |
| Gaji, kasbon, potongan, games/insentif | `PayrollRun`, `TechnicianAdvance`, `TechnicianIncentiveService` | **Perlu dicabangkan**: mitra dikecualikan |
| Pendaftaran publik, verifikasi berkas, kompetensi, training | — | **Baru** (Fase 1) |
| Penawaran order, batas waktu respons, pencocokan | — | **Baru** (Fase 2) |
| Verifikasi mutu laporan (terima / kembalikan + revisi) | — | **Baru** (Fase 3) |
| Bagi hasil, status penghasilan, pencairan, keberatan | — | **Baru** (Fase 4) |
| Tiket komplain, kunjungan ulang, evaluasi mitra | — | **Baru** (Fase 5) |

---

## 3. Keputusan bisnis yang harus dijawab klien (BLOCKING)

PDF hal. 5 menyebut ini belum ditetapkan. Kolom kanan = usulan default kalau klien tidak punya preferensi.

| # | Keputusan | Usulan default | Memblokir |
|---|---|---|---|
| K1 | Kategori kompetensi | Ikut `ServiceType`: cuci AC, service AC, tambah freon, instalasi, relokasi, bongkar. Pengadaan AC tidak untuk mitra. | Fase 1 |
| K2 | Standar kelulusan | Lulus berkas + tes pemahaman SOP (nilai ≥ 70) + 1–3 uji kerja terbimbing dinilai "layak" oleh penilai | Fase 1 |
| K3 | Rumus bagi hasil | `bagian mitra = persen × omset jasa`. Persen diatur per mitra, boleh beda per kategori layanan (mis. 60%). Material, sparepart, pengadaan unit **tidak** dibagi. | Fase 2 & 4 |
| K4 | Transport/material yang dibeli mitra | Diganti sesuai nota (reimburse) lewat pengeluaran yang disetujui admin, di luar bagi hasil | Fase 4 |
| K5 | Batas waktu respons tawaran | 30 menit (order hari yang sama: 10 menit); habis → otomatis ke mitra berikutnya | Fase 2 |
| K6 | Cara menawarkan | Berurutan (satu mitra per kali, urut skor kecocokan). Opsi broadcast menyusul bila perlu. | Fase 2 |
| K7 | Aturan pembatalan setelah menerima | Wajib alasan; > 2 pembatalan/bulan masuk catatan evaluasi. Tidak ada denda uang di tahap pilot. | Fase 2 |
| K8 | Mitra boleh terima tunai? | Boleh, lalu wajib setor **netto** (tunai diterima − bagian mitra) maks. H+1 | Fase 4 |
| K9 | Syarat & jadwal pencairan | Mingguan (mis. tiap Senin) untuk order yang sudah lolos verifikasi mutu **dan** sudah dibayar customer | Fase 4 |
| K10 | Lingkup garansi & pembebanan biaya | Garansi 30 hari untuk jasa; biaya kunjungan ulang ditanggung mitra hanya bila penyebab terbukti kesalahan kerja | Fase 5 |
| K11 | Rating: aspek, bobot, ambang | 5 aspek bobot sama; tinjauan otomatis bila rata-rata < 3,5 dari ≥ 5 penilaian dalam 30 hari, atau ada 1 laporan keselamatan | Fase 5 |
| K12 | Penilai teknis & evaluator mutu | Role baru `penilai` (atau pakai `admin`) — siapa orangnya ditentukan klien | Fase 1 & 3 |
| K13 | Mitra & tim | Tahap pilot: mitra bekerja **sendiri** per order (tidak dicampur tim karyawan) | Fase 2 |
| K14 | Mitra bawa pelanggan sendiri | Ditunda ke Fase 6; tandai `orders.asal_pelanggan` dulu tanpa aturan imbalan | Fase 6 |

---

## 4. Model data (migrasi baru)

Nama kolom mengikuti gaya proyek (bahasa Indonesia, snake_case). Semua aksi admin ditulis ke `audit_logs`.

### 4.1 Fondasi & kelayakan (Fase 0–1)

```
users
  + tipe_teknisi        enum(karyawan, mitra)  default karyawan   -- hanya bermakna utk role teknisi

mitra_profiles                       -- 1:1 users (tipe mitra)
  id, user_id (unique, nullable sampai akun dibuat), kode_mitra (unique)
  status                enum(pendaftaran, perbaikan_berkas, seleksi, training, uji_kerja,
                             aktif, pembinaan, dinonaktifkan, ditolak)
  status_alasan         text null    -- alasan & langkah berikutnya, tampil ke mitra
  nama, phone, email, nik, alamat, foto_ktp, foto_selfie
  pengalaman_tahun, pengalaman_catatan
  area_layanan          json         -- daftar CustomerArea / titik_id
  kendaraan_jenis, kendaraan_plat, foto_stnk
  bank_nama, bank_no_rekening, bank_atas_nama
  persen_bagi_hasil     decimal(5,2) -- default dari setting (K3)
  bersedia_terima_order bool default false   -- "Siap menerima order" (toggle mitra)
  disetujui_pada, disetujui_oleh, dinonaktifkan_pada
  timestamps, softDeletes

mitra_tools                          -- daftar alat
  id, mitra_profile_id, nama_alat, kondisi enum(baik, perlu_perbaikan), foto, terverifikasi bool,
  diverifikasi_oleh, diverifikasi_pada

mitra_status_logs                    -- riwayat perubahan status kemitraan
  id, mitra_profile_id, dari, ke, alasan, oleh_user_id, created_at

mitra_competencies                   -- hak menerima kategori pekerjaan
  id, mitra_profile_id, jenis_layanan (ServiceType), status enum(training, lulus, dicabut),
  persen_bagi_hasil decimal null (override per kategori), dinilai_oleh, dinilai_pada, catatan

mitra_trainings                      -- materi SOP / video
  id, judul, jenis_layanan null, konten (html), video_url, soal json, nilai_lulus, aktif, urutan

mitra_training_results
  id, mitra_profile_id, mitra_training_id, nilai, lulus bool, jawaban json, dikerjakan_pada

mitra_assessments                    -- uji praktik / uji kerja terbimbing (bagan langkah 4)
  id, mitra_profile_id, order_id null, jenis_layanan, penilai_id, hasil enum(layak, perlu_ulang, tidak_layak),
  nilai json (per aspek), catatan, created_at

mitra_agreements                     -- kesepakatan kemitraan (versi dokumen + persetujuan)
  id, versi, isi (html), berlaku_mulai
mitra_agreement_acceptances
  id, mitra_profile_id, mitra_agreement_id, disetujui_pada, ip, user_agent
```

### 4.2 Penawaran order (Fase 2)

```
order_offers
  id, order_id, mitra_id (users.id), urutan
  status        enum(menunggu, diterima, ditolak, kedaluwarsa, dibatalkan_admin)
  perkiraan_bagian_mitra decimal  -- dihitung saat tawaran dibuat, ditampilkan sebelum diterima
  skor_kecocokan decimal null
  dikirim_pada, kedaluwarsa_pada, direspons_pada, alasan_tolak
  dibuat_oleh

order_commitment_events              -- pembatalan setelah menerima / jadwal ulang / pengalihan
  id, order_id, mitra_id, jenis enum(batal_mitra, minta_jadwal_ulang, dialihkan_admin),
  alasan, oleh_user_id, created_at

orders
  + mode_penugasan  enum(langsung, tawaran) default langsung
  + asal_pelanggan  enum(paccing, mitra) default paccing      -- Fase 6, kolom disiapkan dulu
```

### 4.3 Pelaksanaan & mutu (Fase 3)

```
service_checklists                   -- template checklist per jenis layanan (K1)
  id, jenis_layanan, item json [{kode, label, wajib, tipe: centang|angka|foto}], aktif

order_unit_reports
  + checklist json                   -- jawaban checklist per unit (pakai tabel yg sudah ada)

order_quality_reviews                -- verifikasi mutu (bagan langkah 11)
  id, order_id, putaran (1,2,…), hasil enum(diterima, dikembalikan),
  bagian_perbaikan json (unit/foto/checklist yg harus diperbaiki), catatan, penilai_id, created_at
orders
  + mutu_status enum(belum_diperiksa, menunggu_revisi, diterima) null   -- hanya utk order mitra

order_additional_work_approvals      -- persetujuan pekerjaan tambahan yang tercatat
  id, order_id, usulan (dari perbaikan_catatan), nominal, disetujui_admin_oleh/pada,
  disetujui_customer_pada, cara_persetujuan enum(link, wa_dicatat_admin), bukti

order_safety_pauses                  -- "hentikan sementara & minta arahan"
  id, order_id, mitra_id, alasan, foto, dibuka_pada, ditutup_pada, arahan_admin, ditutup_oleh
```

### 4.4 Penghasilan & pencairan (Fase 4)

```
mitra_earnings                       -- 1 baris per order mitra
  id, order_id (unique), mitra_id, dasar_omset_jasa, persen, nominal_bagian_mitra,
  nominal_bagian_paccing, penyesuaian (json: [{nominal, alasan, disetujui_oleh}]), nominal_akhir
  status enum(perkiraan, menunggu_verifikasi, siap_dibayar, dibayar, ditahan)
  mitra_payout_id null, catatan

mitra_payouts                        -- batch pencairan (bagan langkah 14)
  id, mitra_id, periode_mulai, periode_selesai, total, potongan_setoran_tunai,
  nominal_transfer, rekening_snapshot json, bukti_transfer, status enum(draft, dibayar),
  dibayar_pada, dibayar_oleh

mitra_earning_disputes               -- ajukan keberatan
  id, mitra_earning_id, mitra_id, isi, bukti, status enum(terbuka, diterima, ditolak),
  jawaban_admin, dijawab_oleh, dijawab_pada
```

### 4.5 Rating, komplain, evaluasi (Fase 5)

```
order_reviews
  + aspek json    {kualitas, ketepatan_waktu, komunikasi, kebersihan, kepatuhan_biaya} (1–5)
  + alasan_tidak_puas, bukti, tanggapan_teknisi, ditanggapi_pada, riwayat json

complaint_tickets
  id, kode, order_id, customer_ac_unit_id null, sumber enum(customer, admin, rating_rendah),
  urgensi enum(rendah, sedang, tinggi, keselamatan), isi, bukti json
  status enum(baru, diperiksa, pemulihan, verifikasi_ulang, menunggu_konfirmasi, ditutup)
  penyebab enum(kerja_mitra, unit_customer, material, admin_sistem, lainnya) null
  biaya_ditanggung enum(paccing, mitra, customer, tidak_ada) null
  order_kunjungan_ulang_id null (order baru is_klaim=true), ditutup_pada, ditutup_oleh

mitra_evaluations                    -- bagan langkah 15 + "Keputusan evaluasi"
  id, mitra_id, periode_mulai, periode_selesai, ringkasan json (rating per aspek, jml order,
  % dinilai, ketepatan waktu, revisi laporan, komplain terverifikasi, pembatalan),
  keputusan enum(layak, pembinaan, indikasi_pelanggaran), tindakan, target_perbaikan,
  tanggapan_mitra, dievaluasi_oleh, created_at
```

---

## 5. Fase pengembangan

Estimasi kasar berasumsi 1 developer; termasuk tes Pest. App mobile dihitung terpisah (§7).

### Fase 0 — Fondasi mitra (± 2–3 hari)

Tujuan: mitra bisa login dan memakai alur order yang ada **tanpa** terkena aturan karyawan.

- [ ] Migrasi `users.tipe_teknisi`, `mitra_profiles`, `mitra_status_logs`.
- [ ] Helper `User::isMitra()` / scope `karyawan()` & `mitra()`.
- [ ] Cabangkan aturan karyawan — mitra **dikecualikan** dari:
  - gate "wajib absen datang sebelum berangkat" (`TeknisiService`, API & web),
  - daftar absensi, rekap kehadiran, pulang cepat, hari off, cuci motor,
  - payroll run, kasbon, profil payroll, bonus admin,
  - perhitungan Games/insentif (`TechnicianIncentiveService`) dan papan capaian karyawan.
- [ ] `LacakLokasiService`: untuk mitra, terima titik lokasi hanya saat ada order aktif
      (status `menuju_lokasi`/`dikerjakan` milik dia), bukan jam kerja.
- [ ] Middleware: mitra dengan `mitra_profiles.status ≠ aktif` boleh login tapi **tidak** bisa melihat/
      menerima order (bagan: "Akses order belum dibuka"); endpoint mengembalikan `code: mitra_belum_aktif`.
- [ ] Filament `UserResource`: filter & badge Karyawan/Mitra. Dropdown penugasan teknisi di
      `OrderResource` menampilkan label "(Mitra)".
- [ ] Tes: mitra tidak terkena gate absen, tidak muncul di payroll/games, tidak menerima order saat belum aktif.

### Fase 1 — Kelayakan & kompetensi (PDF A; bagan 1–5) (± 5–7 hari)

- [ ] **Halaman publik pendaftaran** `/mitra/daftar` (Livewire, tanpa login): identitas, KTP, selfie,
      pengalaman, area layanan, kendaraan + STNK, daftar alat + foto, rekening. Throttle + captcha
      sederhana. Hasil: `mitra_profiles.status = pendaftaran`, notifikasi WA ke admin.
- [ ] **Filament `MitraResource`** (admin + penilai):
  - daftar per status (tab: Pendaftaran, Perbaikan berkas, Training, Uji kerja, Aktif, Pembinaan, Nonaktif),
  - verifikasi berkas & alat per item, ubah status dengan **alasan wajib** → `mitra_status_logs` + WA ke kandidat,
  - relation manager Kompetensi (lulus/cabut per jenis layanan), Hasil training, Penilaian uji kerja,
  - tombol "Buat akun" saat lolos seleksi → membuat `users` (role teknisi, tipe mitra) + kirim kredensial via WA.
- [ ] **Training**: Filament `MitraTrainingResource` (materi, video, soal pilihan ganda, nilai lulus).
      Mitra mengerjakan dari app/portal; nilai disimpan di `mitra_training_results`.
- [ ] **Uji kerja terbimbing**: order biasa yang ditugaskan langsung + form penilaian penilai
      (`mitra_assessments`). Uji kerja tidak menghasilkan bagi hasil penuh (ikut keputusan K3).
- [ ] **Kesepakatan kemitraan**: dokumen versi; mitra wajib menyetujui versi terbaru sebelum status
      `aktif` (dan saat versi berubah). Simpan waktu, IP, user agent.
- [ ] Layar status kemitraan untuk mitra: status, alasan, langkah berikutnya, kompetensi yang dimiliki.
- [ ] Tes: alur status lengkap; transisi tak sah ditolak; mitra tanpa kesepakatan tidak bisa aktif.

### Fase 2 — Ketersediaan & penawaran order (PDF B; bagan 6–7) (± 5–7 hari)

- [ ] Toggle **"Siap menerima order"** + pengaturan area (dibedakan dari absensi).
- [ ] **Pencocokan** (`MitraMatchingService`): kandidat = mitra aktif, bersedia, punya kompetensi
      `lulus` untuk semua jenis layanan di order, area cocok, tidak ada order lain yang bentrok di
      jadwal itu (pakai durasi estimasi per layanan). Skor = kecocokan area + rating + beban kerja.
- [ ] **Admin menawarkan** dari halaman order (`OrderResource`): aksi "Tawarkan ke mitra" → pilih
      otomatis (urut skor) atau pilih manual. Membuat `order_offers` + push notif + WA ke mitra.
- [ ] **Isi tawaran sebelum diterima**: jenis pekerjaan, jumlah unit, **kecamatan/area saja**,
      tanggal & jam, kebutuhan alat, **perkiraan bagian mitra**. Alamat lengkap, nama & nomor customer
      **disembunyikan** sampai diterima (sesuaikan `Presenter`/resource API order).
- [ ] **Terima / tolak** dengan batas waktu (K5). Job terjadwal (`schedule`) tiap menit:
      tawaran lewat batas → `kedaluwarsa` → tawarkan ke kandidat berikutnya (K6); bila habis →
      notifikasi admin "order belum dapat mitra".
- [ ] Saat diterima: set `orders.teknisi_id`, `order_technicians`, status `terjadwal`, buka detail.
- [ ] **Pembatalan setelah menerima** (wajib alasan) dan **minta jadwal ulang** → `order_commitment_events`
      + notif admin. Hanya admin yang mengalihkan ke teknisi lain; mitra tidak bisa mengganti pelaksana.
- [ ] Widget admin: tawaran menunggu, kedaluwarsa, order tanpa mitra.
- [ ] Tes: kandidat yang tidak kompeten/bentrok tidak ditawari; kedaluwarsa berpindah; data customer
      tersembunyi sebelum diterima; mitra tidak bisa menerima tawaran milik orang lain/ganda.

### Fase 3 — Pelaksanaan & verifikasi mutu (PDF C; bagan 8–11) (± 5–7 hari)

- [ ] **Checklist per jenis layanan**: Filament `ServiceChecklistResource`; diisi per unit di laporan
      (`order_unit_reports.checklist`); item wajib harus lengkap sebelum laporan bisa dikirim.
- [ ] **Pemeriksaan awal**: foto kondisi awal per unit wajib sebelum status `dikerjakan` (khusus mitra,
      opsional untuk karyawan).
- [ ] **Persetujuan pekerjaan tambahan**: perluas alur `perbaikan_menunggu_konfirmasi` — admin setujui,
      customer setujui lewat link (halaman resi) atau admin mencatat persetujuan WA dengan bukti.
      Item tambahan tidak bisa ditagih sebelum dua persetujuan tercatat.
- [ ] **Jeda keselamatan**: tombol "Hentikan sementara & minta arahan" (alasan + foto) → notif admin
      prioritas; order tertahan sampai admin menutup dengan arahan.
- [ ] **Verifikasi mutu** (order mitra): setelah laporan dikirim → `mutu_status = belum_diperiksa`.
      Halaman Filament "Antrian Verifikasi Mutu": terima, atau kembalikan dengan alasan + bagian yang
      harus diperbaiki → mitra merevisi → putaran berikutnya. Riwayat di `order_quality_reviews`.
      **Laporan ke customer (WA/PDF) baru dikirim setelah mutu diterima.**
- [ ] Offline (app): bukti yang belum tersinkron ditandai "belum terkirim", tidak pernah tampil sebagai
      terverifikasi sebelum diterima server (sudah sesuai prinsip dev-plan 33; cek ulang di layar mitra).
- [ ] Tes: laporan tanpa checklist wajib ditolak; laporan dikembalikan tidak memicu kirim ke customer;
      pekerjaan tambahan tanpa persetujuan tidak masuk tagihan.

### Fase 4 — Penghasilan & pencairan (PDF D; bagan 13–14) (± 5–7 hari)

- [ ] `MitraEarningService`:
  - saat tawaran dibuat → hitung **perkiraan** dari harga katalog (bagian jasa),
  - saat pembayaran dicatat → hitung ulang dari `payments.omset_jasa` × persen (K3), status `menunggu_verifikasi`,
  - saat mutu diterima **dan** pembayaran lunas → `siap_dibayar`,
  - komplain terbuka dengan urgensi tinggi → `ditahan` (sampai tiket ditutup).
- [ ] Penyesuaian nominal hanya oleh admin keuangan, wajib alasan, tercatat (audit).
- [ ] **Rekonsiliasi tunai** (K8): jika mitra menerima tunai, kewajiban setor = tunai − bagian mitra;
      pakai `CashHandover` dengan jenis netting. Setoran yang belum masuk dipotong saat pencairan.
- [ ] **Pencairan**: Filament `MitraPayoutResource` — buat batch per periode (K9) dari earning
      `siap_dibayar`, unggah bukti transfer, tandai dibayar → status earning `dibayar` + notif WA.
- [ ] **Keberatan**: mitra mengajukan dari rincian order (isi + bukti) → admin menjawab → riwayat.
- [ ] Layar **Penghasilan** mitra: per order (nilai jasa, persen, bagian mitra, bagian PACCING,
      penyesuaian, status), ringkasan per status, daftar pencairan + bukti transfer.
      Status pekerjaan dan status pembayaran ditampilkan terpisah.
- [ ] Laporan keuangan admin: total bagi hasil mitra per periode masuk ke rekap pengeluaran/laporan bulanan.
- [ ] Tes: material tidak ikut dibagi; earning tidak siap dibayar sebelum lunas & lolos mutu;
      netting tunai benar; batch tidak bisa memuat earning yang sama dua kali.

### Fase 5 — Rating, komplain & evaluasi (PDF E & G; bagan 12, 15, komplain) (± 5–7 hari)

- [ ] **Rating per aspek** di halaman resi (`ResiController@ulasan`): 5 aspek skala 1–5, komentar,
      alasan tidak puas, bukti opsional. Satu penilaian aktif per order, perubahan disimpan di riwayat.
      Hanya pemegang link resi order itu; teknisi tidak bisa mengisi/mengubah. Belum dinilai ≠ nol.
- [ ] Rating rendah (≤ 2 di aspek mana pun) atau laporan keselamatan → otomatis buat tiket komplain
      `sumber = rating_rendah` + notif admin.
- [ ] **Tiket komplain**: Filament `ComplaintTicketResource` mengikuti alur bagan: tiket → cek urgensi &
      bukti → tentukan penyebab → pemulihan (buat order kunjungan ulang `is_klaim`) → verifikasi ulang →
      konfirmasi customer → tutup. Pembebanan biaya diputuskan setelah penyebab ditetapkan (K10).
      Pastikan alur "Klaim garansi" yang sudah ada di app (PDF hal. 4) diselaraskan, bukan diduplikasi.
- [ ] Mitra dapat melihat masukan & komplain terkait dirinya dan **memberi tanggapan / minta peninjauan**.
- [ ] **Ringkasan kinerja** mitra: rata-rata per aspek, jumlah & % order dinilai, tren, ketepatan
      waktu (check-in vs jadwal), jumlah revisi laporan, komplain terverifikasi, pembatalan.
      Masalah dengan penyebab `admin_sistem` tidak dihitung ke mitra.
- [ ] **Evaluasi mitra**: halaman Filament per mitra → keputusan layak / pembinaan / indikasi pelanggaran
      + tindakan + target. Pembinaan → status `pembinaan` (kompetensi tertentu bisa dicabut sampai uji
      ulang). Pelanggaran wajib ada klarifikasi mitra tercatat sebelum pembatasan. Ambang otomatis (K11)
      hanya **menandai untuk ditinjau**, tidak menghukum otomatis.
- [ ] Tes: validasi rating; tiket otomatis; evaluasi tidak bisa memutuskan pelanggaran tanpa klarifikasi.

### Fase 6 — Menjaga pemesanan lewat PACCING (PDF F) (setelah pilot)

- [ ] `orders.asal_pelanggan` (paccing / mitra) + aturan imbalan (K14).
- [ ] Customer bisa meminta teknisi yang sama (di form order admin & link pemesanan ulang) → tawaran
      diprioritaskan ke mitra itu.
- [ ] QR unit (`kode_unit`) → halaman riwayat AC & tombol pesan ulang; pengingat servis yang ada
      menyertakan nama teknisi sebelumnya.
- [ ] Insentif order berulang untuk mitra (rumus ditentukan klien).

---

## 6. Panel admin (Filament) — ringkasan halaman baru

| Halaman | Fase | Pengguna |
|---|---|---|
| Mitra (pendaftar → aktif, berkas, alat, kompetensi, status) | 1 | admin, penilai |
| Materi Training & Soal | 1 | admin |
| Kesepakatan Kemitraan (versi) | 1 | owner |
| Aksi "Tawarkan ke mitra" + widget tawaran | 2 | admin |
| Template Checklist Layanan | 3 | admin |
| Antrian Verifikasi Mutu | 3 | penilai/admin |
| Jeda Keselamatan (notifikasi prioritas) | 3 | admin |
| Penghasilan Mitra & Pencairan, Keberatan | 4 | finance |
| Tiket Komplain | 5 | admin |
| Evaluasi Mitra & Ringkasan Kinerja | 5 | owner/pengelola |
| Pengaturan Kemitraan (persen default, batas waktu tawaran, jadwal pencairan, ambang rating) | 0–5 | owner |

Hak akses: tambah permission per resource; role `penilai` baru bila K12 memutuskan demikian.

---

## 7. API & app mobile mitra

Kontrak ditambahkan ke `dev-plan/32-api-teknisi-v1.md`. `GET /me` menambah `tipe_teknisi`,
`mitra.status`, `mitra.status_alasan`, `mitra.bersedia_terima_order` supaya app memilih menu.

| Endpoint | Fase |
|---|---|
| `GET /mitra/status`, `GET/POST /mitra/kesepakatan` | 1 |
| `GET /mitra/training`, `GET /mitra/training/{id}`, `POST /mitra/training/{id}/jawab` | 1 |
| `PUT /mitra/ketersediaan` (bersedia + area) | 2 |
| `GET /tawaran`, `GET /tawaran/{id}`, `POST /tawaran/{id}/terima`, `POST /tawaran/{id}/tolak` | 2 |
| `POST /order/{order}/batal-mitra`, `POST /order/{order}/minta-jadwal-ulang` | 2 |
| `GET /layanan/{jenis}/checklist`; `PUT /order/{o}/unit/{u}` menerima `checklist` | 3 |
| `POST /order/{order}/jeda-keselamatan` | 3 |
| `GET /order/{order}/mutu` (status & catatan revisi) | 3 |
| `GET /penghasilan`, `GET /penghasilan/{order}`, `GET /pencairan`, `POST /penghasilan/{id}/keberatan` | 4 |
| `GET /kinerja`, `GET /ulasan` (+aspek), `POST /ulasan/{id}/tanggapan`, `GET /komplain` | 5 |

App (`crm_paccing_mobile`), bila `tipe_teknisi = mitra`:
- Menu: **Beranda · Order · Penghasilan · Bantuan · Profil** (PDF hal. 5). Training, kompetensi,
  kesepakatan, dan kinerja diakses dari Beranda/Profil.
- Sembunyikan: absensi, pulang cepat, cuci motor, gaji, kasbon, Games/capaian karyawan.
- Pelacakan lokasi latar belakang hanya saat order aktif + penjelasan izin lokasi ke mitra.
- Push notif tawaran dengan hitung mundur batas waktu.

Portal web teknisi (Livewire `/teknisi`): minimal tawaran, status kemitraan, dan penghasilan
(cadangan bila app belum dirilis); sisanya cukup via app.

---

## 8. Urutan rilis & pilot

1. **Fase 0 + 1** → rekrut & seleksi 1–3 calon mitra; uji kerja terbimbing memakai penugasan langsung.
2. **Fase 2 + 3 + 4** → pilot terbatas: mitra aktif menerima tawaran nyata; pencairan manual mingguan.
3. Evaluasi pilot 4–6 minggu: mutu layanan, keluhan, waktu penyelesaian, ketepatan pembayaran (PDF hal. 5).
4. **Fase 5**, lalu perluas jumlah mitra. **Fase 6** setelah volume mitra cukup.

Estimasi backend + admin: ± 4–6 minggu (Fase 0–5). App mobile: ± 3–4 minggu, bisa paralel mulai Fase 2.

## 9. Risiko & catatan

- **Bocor aturan karyawan ke mitra** (gate absen, games, payroll). Mitigasi: Fase 0 dulu, dengan tes
  regresi untuk setiap titik di §2 "Perlu dicabangkan".
- **Kebocoran data customer** sebelum tawaran diterima. Mitigasi: masking di satu tempat (Presenter/
  resource API) + tes.
- **Perubahan alur karyawan tanpa sengaja**: semua aturan baru (verifikasi mutu, foto awal wajib,
  checklist wajib) diberlakukan **hanya untuk order mitra** dulu; perluasan ke karyawan = keputusan terpisah.
- Suite tes punya 17 kegagalan lama (dev-plan 33) — catat baseline sebelum mulai agar regresi terlihat.
- Aspek hukum kesepakatan kemitraan (status bukan karyawan, pajak penghasilan mitra/PPh 21 non-pegawai)
  di luar lingkup dev; teks kesepakatan disediakan klien.

## 10. Progres eksekusi

### 29 Nov 2026 — Landing mitra + pendaftaran publik (bagian awal Fase 1) ✅

| Bagian | Berkas |
|---|---|
| Halaman info mitra `/mitra` (benefit, syarat, 5 langkah gabung, alur kerja, skema penghasilan, FAQ) | `MitraController@landing`, `resources/views/mitra/landing.blade.php`, layout `components/layouts/mitra.blade.php` |
| Formulir publik `/mitra/daftar` (data diri, area, keahlian, kendaraan, alat, foto KTP/selfie/STNK/alat, rekening opsional, persetujuan) — honeypot, batas 5x/jam per IP, tolak NIK/WA ganda yang masih berjalan | `Livewire/Mitra/Daftar`, `MitraPendaftaranService` |
| Tabel `mitra_profiles`, `mitra_status_logs` (berkas di disk privat `local`) | migrasi `2026_11_29_000001` |
| Menu admin **Kemitraan → Mitra Teknisi**: tab per status, badge pendaftar baru, lihat berkas, ubah status + alasan (riwayat), chat WA | `Filament/Resources/MitraResource` |
| Foto berkas hanya untuk owner/admin/HR | route `mitra.berkas` |
| Link "Gabung Mitra" di landing utama (menu + footer) | `landing.blade.php` |
| Tes | `tests/Feature/MitraPendaftaranTest.php` (8 tes) |

Revisi 29 Nov 2026 (bendahara/klien): keahlian "Isi / tambah freon" diganti
**"Service Kebocoran (Identifikasi Kebocoran dan Perbaikan)"** (kunci `service_kebocoran`, data lama
dikonversi oleh migrasi `2026_11_29_000002`), dan ditambah pilihan wajib **Jenis AC yang dikuasai**:
Split, Standing, Cassette, VRV (kolom `jenis_ac`). Untuk K1, kompetensi nanti per kategori pekerjaan
**dan** per jenis AC; `service_kebocoran` belum ada di `ServiceType` → perlu dipetakan saat Fase 2.

Catatan: daftar alat & foto alat disederhanakan menjadi kolom JSON di `mitra_profiles` (bukan tabel `mitra_tools`); verifikasi per alat menyusul bila dibutuhkan.

## 11. Langkah berikutnya

1. Kirim §3 (K1–K14) ke klien untuk dijawab/disetujui default-nya.
2. Setelah K1, K3, K12, K13 terjawab → eksekusi **Fase 0**, lalu Fase 1.

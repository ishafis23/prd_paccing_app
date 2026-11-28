/**
 * Alpine component untuk upload foto dengan pilihan kamera/gallery
 * Menggunakan Camera API (getUserMedia) untuk kamera yang lebih reliable
 * Penggunaan: x-data="photoUpload('fieldName', orderId)"
 */
/**
 * Kompres foto di browser sebelum upload.
 *
 * Perbaikan "foto jadi hitam" (keluhan klien 28 Nov 2026):
 *  1. Kanvas diisi PUTIH dulu — JPEG tidak punya transparansi, jadi PNG
 *     transparan (mis. resi/bukti transfer hasil "bagikan" dari e-wallet)
 *     sebelumnya berubah hitam.
 *  2. Foto kamera beresolusi sangat besar (48–200 MP) di HP Android kadang
 *     gagal digambar ke kanvas (memori/GPU habis) dan hasilnya kanvas hitam
 *     polos TANPA error. Sekarang gambar di-decode langsung dalam ukuran
 *     kecil (createImageBitmap + resize) dan hasilnya dicek: bila hitam
 *     polos, dicoba ulang lebih kecil, lalu terakhir kirim file asli.
 */
function compressImageFile(file, maxDimension = 1200, quality = 0.7) {
    return kompresFotoAman(file, maxDimension, quality);
}

function hitungUkuranFoto(width, height, maxDimension) {
    if (width <= maxDimension && height <= maxDimension) {
        return { width, height };
    }

    return width > height
        ? { width: maxDimension, height: Math.max(1, Math.round((height * maxDimension) / width)) }
        : { width: Math.max(1, Math.round((width * maxDimension) / height)), height: maxDimension };
}

function muatGambarElemen(file) {
    return new Promise((resolve, reject) => {
        const img = new Image();
        const url = URL.createObjectURL(file);
        img.onload = () => {
            URL.revokeObjectURL(url);
            resolve(img);
        };
        img.onerror = () => {
            URL.revokeObjectURL(url);
            reject(new Error('Gagal membaca gambar.'));
        };
        img.src = url;
    });
}

/** Decode + skala dalam satu langkah (hemat memori); fallback ke <img>. */
async function muatGambarKecil(file, maxDimension) {
    if (typeof createImageBitmap === 'function') {
        try {
            const asli = await createImageBitmap(file, { imageOrientation: 'from-image' });
            const ukuran = hitungUkuranFoto(asli.width, asli.height, maxDimension);
            asli.close?.();

            const kecil = await createImageBitmap(file, {
                imageOrientation: 'from-image',
                resizeWidth: ukuran.width,
                resizeHeight: ukuran.height,
                resizeQuality: 'high',
            });

            return { sumber: kecil, ...ukuran, tutup: () => kecil.close?.() };
        } catch (err) {
            // Browser lama / format tidak didukung — pakai jalur <img>.
        }
    }

    const img = await muatGambarElemen(file);
    const ukuran = hitungUkuranFoto(img.naturalWidth || img.width, img.naturalHeight || img.height, maxDimension);

    return { sumber: img, ...ukuran, tutup: () => {} };
}

/** True bila kanvas hitam polos (tanda gambar gagal digambar). */
function kanvasHitamPolos(ctx, width, height) {
    try {
        const langkahX = Math.max(1, Math.floor(width / 16));
        const langkahY = Math.max(1, Math.floor(height / 16));
        const data = ctx.getImageData(0, 0, width, height).data;

        for (let y = 0; y < height; y += langkahY) {
            for (let x = 0; x < width; x += langkahX) {
                const i = (y * width + x) * 4;
                if (data[i] > 10 || data[i + 1] > 10 || data[i + 2] > 10) {
                    return false;
                }
            }
        }

        return true;
    } catch (err) {
        return false;
    }
}

async function kompresSekali(file, maxDimension, quality) {
    const gambar = await muatGambarKecil(file, maxDimension);

    try {
        const canvas = document.createElement('canvas');
        canvas.width = gambar.width;
        canvas.height = gambar.height;

        const ctx = canvas.getContext('2d');
        if (!ctx) {
            return null;
        }

        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, gambar.width, gambar.height);
        ctx.drawImage(gambar.sumber, 0, 0, gambar.width, gambar.height);

        if (kanvasHitamPolos(ctx, gambar.width, gambar.height)) {
            return null;
        }

        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', quality));
        canvas.width = canvas.height = 0; // lepas memori kanvas segera (penting di HP)

        if (!blob || blob.size === 0) {
            return null;
        }

        return new File([blob], (file.name || 'foto').replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' });
    } finally {
        gambar.tutup();
    }
}

async function kompresFotoAman(file, maxDimension = 1200, quality = 0.7) {
    for (const ukuran of [maxDimension, 800]) {
        try {
            const hasil = await kompresSekali(file, ukuran, quality);
            if (hasil) {
                return hasil;
            }
        } catch (err) {
            // coba ukuran berikutnya / file asli
        }
    }

    // Kompres gagal (atau hasilnya hitam): kirim file asli bila cukup kecil.
    if (file.size <= 5 * 1024 * 1024) {
        return file;
    }

    throw new Error('Gagal memproses gambar. Coba ambil ulang foto dengan resolusi kamera lebih kecil.');
}

window.kompresFotoAman = kompresFotoAman;

/**
 * Store Alpine global utk melacak berapa upload foto yang masih berjalan.
 * Dipakai tombol submit ("Konfirmasi Selesai"/"Simpan Foto") supaya tidak
 * bisa ditekan selagi masih ada file yang belum selesai diunggah — akar
 * kasus "foto sudah diupload tapi tidak terbaca" (upload yang belum kelar
 * ikut hilang saat form disubmit).
 */
function pastikanStoreFotoUpload() {
    if (window.Alpine && !window.Alpine.store('fotoUpload')) {
        window.Alpine.store('fotoUpload', { inFlight: 0 });
    }
}

document.addEventListener('alpine:init', pastikanStoreFotoUpload);

function fotoUploadMulai() {
    pastikanStoreFotoUpload();

    const store = window.Alpine?.store('fotoUpload');
    if (store) {
        store.inFlight++;
    }

    return store;
}

function fotoUploadSelesai(store) {
    if (store) {
        store.inFlight = Math.max(0, store.inFlight - 1);
    }
}

/**
 * Auto-save foto (dev-plan/28): foto laporan yang dipilih langsung disimpan
 * ke server sebagai draft per slot, supaya tidak hilang saat halaman
 * di-refresh / tertutup. Hanya slot laporan yang dibaca server dari draft
 * (lihat OrderDetail::fotoTempTersedia) yang dipersist.
 */
const SLOT_AUTOSAVE = /^(fotoSebelum$|fotoSesudah$|fotoKategori\.|fotoUnit\.|fotoLengkapi\.)/;

const draftFotoCache = {};

/** Ambil draft foto order ini sekali per halaman: {fieldName: {id, url, ...}}. */
function muatDraftFoto(orderId) {
    if (!draftFotoCache[orderId]) {
        draftFotoCache[orderId] = (async () => {
            const tpl = window.photoUploadConfig?.index;
            if (!tpl) return {};

            try {
                const response = await fetch(tpl.replace('__ORDER__', orderId), {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                if (!response.ok) return {};

                const json = await response.json();
                const data = json.data;

                return Array.isArray(data) ? {} : data || {};
            } catch (err) {
                return {};
            }
        })();
    }

    return draftFotoCache[orderId];
}

function photoUpload(fieldName, orderId, afterUploadMethod = null, afterUploadId = null) {
    return {
        fieldName,
        orderId,
        afterUploadMethod,
        afterUploadId,
        showDialog: false,
        preview: null,
        nama: '',
        uploading: false,
        progress: 0,
        error: null,
        tempPhotoId: null,
        tersimpanOtomatis: false,
        stream: null, // Untuk menyimpan camera stream

        /** Autosave hanya utk slot laporan & bukan alur "simpan langsung". */
        get autosave() {
            return !this.afterUploadMethod && SLOT_AUTOSAVE.test(this.fieldName);
        },

        /**
         * Pulihkan foto draft (hasil auto-save) saat halaman dibuka lagi:
         * refresh / keluar-masuk tidak menghilangkan foto yang sudah dipilih.
         */
        async init() {
            if (!this.autosave || !this.orderId) return;

            const draft = (await muatDraftFoto(this.orderId))[this.fieldName];
            if (draft && !this.preview) {
                this.preview = draft.url;
                this.nama = draft.file_name || '';
                this.tempPhotoId = draft.id;
                this.tersimpanOtomatis = true;
            }
        },

        /**
         * Buka dialog pilihan kamera/gallery
         */
        openDialog() {
            this.showDialog = true;
            this.error = null;
        },

        /**
         * Ambil foto langsung dari kamera.
         *
         * Pakai file input + capture="environment" supaya aplikasi kamera
         * bawaan HP terbuka. Pendekatan getUserMedia sebelumnya dibuang:
         * tidak ada UI preview/shutter, butuh HTTPS/izin khusus, dan sering
         * menghasilkan error "Gagal capture foto dari camera" (video 0x0).
         */
        openCamera() {
            this.showDialog = false;
            this.error = null;

            this.useCameraFileInput();
        },

        /**
         * Fallback: Gunakan file input dengan capture attribute untuk kamera
         */
        useCameraFileInput() {
            this.openFilePicker({ accept: 'image/*', capture: 'environment' });
        },

        /**
         * Ambil foto dari gallery (file input tanpa capture)
         *
         * PENTING: Di Android, accept="image/*" memicu intent yg diklaim
         * aplikasi Kamera (sehingga galeri malah buka kamera). Untuk galeri
         * kita buang accept agar sistem membuka file picker/galeri, bukan
         * intent kamera. Validasi tipe gambar tetap dilakukan di handleFile().
         */
        openGallery() {
            this.showDialog = false;
            this.error = null;

            this.openFilePicker({ accept: '' });
        },

        /**
         * Buat + tempel input ke DOM lalu klik.
         * Menempel ke DOM penting utk WebView Android: input yg terlepas
         * (detached) kadang membuat accept/capture diabaikan.
         */
        openFilePicker({ accept = 'image/*', capture = null } = {}) {
            const input = document.createElement('input');
            input.type = 'file';
            if (accept) {
                input.accept = accept;
            }
            if (capture) {
                input.capture = capture;
            }
            input.style.position = 'fixed';
            input.style.left = '-9999px';
            input.style.width = '1px';
            input.style.height = '1px';
            input.style.opacity = '0';

            const cleanup = () => input.remove();
            input.onchange = (e) => {
                this.handleFile(e);
                cleanup();
            };

            document.body.appendChild(input);
            input.click();

            // Fallback cleanup bila picker dibatalkan (tidak ada event change)
            setTimeout(cleanup, 120000);
        },

        /**
         * Handle file selection (dari gallery atau fallback camera)
         */
        async handleFile(event) {
            const file = event.target.files?.[0];
            if (!file) return;

            this.error = null;
            this.showDialog = false;

            // Validasi
            if (!file.type.startsWith('image/')) {
                this.error = 'File harus berupa gambar';
                return;
            }

            // Preview pakai file asli (cepat, tanpa menunggu kompres)
            this.preview = URL.createObjectURL(file);
            this.nama = file.name;

            // Hitung dari sini (termasuk saat kompres di browser) supaya
            // tombol submit tidak bisa ditekan sebelum file benar-benar
            // terkirim — kalau tidak, foto yang masih diproses/upload ikut
            // hilang saat form disubmit.
            const store = fotoUploadMulai();

            // Kompres dulu supaya tidak kena limit 5 MB & upload cepat
            let compressed = file;
            try {
                compressed = await compressImageFile(file);
            } catch (err) {
                fotoUploadSelesai(store);
                this.error = 'Gagal memproses foto: ' + (err?.message ?? err);
                this.preview = null;
                this.nama = '';
                return;
            }

            if (compressed.size > 5 * 1024 * 1024) {
                fotoUploadSelesai(store);
                this.error = 'Ukuran file maksimal 5 MB';
                return;
            }

            // Upload real-time ke server
            await this.uploadToServer(compressed, store);
        },

        /**
         * Upload file ke server (real-time, bukan saat submit form)
         */
        async uploadToServer(file, store = null) {
            this.uploading = true;
            this.error = null;
            this.progress = 0;

            // Auto-save draft ke server (tetap ada walau halaman di-refresh).
            let draftTersimpan = false;
            const simpanDraft = this.autosave
                ? this.uploadToLegacy(file).then((ok) => {
                      draftTersimpan = ok;
                      this.tersimpanOtomatis = ok;
                      return ok;
                  })
                : Promise.resolve(false);

            // Upload lewat Livewire supaya property di server menjadi
            // UploadedFile yang valid (dipakai saat submit: ->store(),
            // ->getSize(), validasi 'image', dll). Endpoint temp-photo
            // custom tidak dipakai lagi karena dulu mengubah property
            // menjadi string path sehingga submit error
            // "Call to a member function getSize() on string".
            try {
                this.$wire.upload(
                    this.fieldName,
                    file,
                    async () => {
                        // Tunggu draft server selesai juga sebelum submit dibuka.
                        await simpanDraft;
                        fotoUploadSelesai(store);
                        this.uploading = false;

                        // Opsional: setelah upload selesai, panggil method
                        // Livewire otomatis (mis. ganti foto yang sudah
                        // tersimpan). Dipakai tombol "Ganti" di galeri.
                        if (this.afterUploadMethod) {
                            try {
                                this.$wire.call(this.afterUploadMethod, this.afterUploadId);
                            } catch (err) {
                                this.error = 'Gagal menyimpan foto: ' + (err?.message ?? err);
                            }
                        }
                    },
                    (message) => {
                        // Cadangan: kalau upload lewat Livewire gagal (mis. route
                        // upload tidak terjangkau di subfolder), simpan lewat
                        // endpoint temp-photo lama. Server akan mengambil foto dari
                        // record `temporary_photo_uploads` saat tombol simpan ditekan.
                        simpanDraft.then(async (tersimpan) => {
                            const ok = tersimpan || draftTersimpan || (!this.autosave && (await this.uploadToLegacy(file)));
                            fotoUploadSelesai(store);
                            this.uploading = false;
                            if (ok) {
                                this.error = null;

                                return;
                            }

                            this.error = 'Gagal upload foto: ' + message;
                            this.preview = null;
                            this.nama = '';
                        });
                    },
                    (event) => {
                        this.progress = event.detail.progress;
                    }
                );
            } catch (err) {
                fotoUploadSelesai(store);
                this.uploading = false;
                this.error = 'Gagal upload foto: ' + (err?.message ?? err);
            }
        },

        /**
         * Jalur cadangan upload: POST ke endpoint temp-photo lama
         * (`teknisi.temp-photo.store`). Dipakai hanya kalau upload Livewire
         * gagal, supaya foto tetap bisa disimpan.
         */
        async uploadToLegacy(file) {
            if (!this.orderId || !window.photoUploadConfig?.store) {
                return false;
            }

            try {
                const formData = new FormData();
                formData.append('file', file);
                formData.append('field_name', this.fieldName);
                formData.append('order_id', this.orderId);

                const url = window.photoUploadConfig.store.replace('__ORDER__', this.orderId);

                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                        Accept: 'application/json',
                    },
                    body: formData,
                });

                if (!response.ok) return false;

                const json = await response.json().catch(() => null);
                this.tempPhotoId = json?.data?.id ?? this.tempPhotoId;

                // Cache draft ikut diperbarui supaya komponen yang dirender
                // ulang (Livewire morph) langsung memulihkan foto terbaru.
                const cache = await muatDraftFoto(this.orderId);
                if (json?.data) cache[this.fieldName] = json.data;

                return true;
            } catch (err) {
                return false;
            }
        },

        /** Hapus draft di server (foto dibuang teknisi). */
        async hapusDraft() {
            if (!this.tempPhotoId || !window.photoUploadConfig?.destroy) return;

            try {
                await fetch(window.photoUploadConfig.destroy.replace('__ID__', this.tempPhotoId), {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                        Accept: 'application/json',
                    },
                });
            } catch (err) {
                // Draft yatim tidak berbahaya; dibersihkan saat laporan terkirim.
            }

            const cache = await muatDraftFoto(this.orderId);
            delete cache[this.fieldName];
            this.tersimpanOtomatis = false;
        },

        /**
         * Hapus foto yang sudah dipilih
         */
        async removePhoto() {
            if (!confirm('Hapus foto ini?')) return;

            await this.hapusDraft();

            this.$wire.set(this.fieldName, null);
            this.preview = null;
            this.nama = '';
            this.tempPhotoId = null;
            this.error = null;
        },
    };
}

/**
 * Helper untuk auto-restore temporary photos saat page load
 */
async function restoreTemporaryPhotos(orderId) {
    try {
        const response = await fetch(`/teknisi/order/${orderId}/temp-photos`);
        if (!response.ok) return {};

        const data = await response.json();
        return data.data || {};
    } catch (err) {
        console.error('Failed to restore temporary photos:', err);
        return {};
    }
}

/**
 * Helper untuk cleanup temporary photos saat submit berhasil
 */
async function cleanupTemporaryPhotos(orderId) {
    try {
        const response = await fetch(
            `/teknisi/order/${orderId}/temp-photos/cleanup`,
            {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector(
                        'meta[name="csrf-token"]'
                    )?.content,
                },
            }
        );
        return response.ok;
    } catch (err) {
        console.error('Failed to cleanup temporary photos:', err);
        return false;
    }
}

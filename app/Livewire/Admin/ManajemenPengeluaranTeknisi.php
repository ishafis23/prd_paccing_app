<?php

namespace App\Livewire\Admin;

use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Models\TeknisiExpense;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithPagination;

class ManajemenPengeluaranTeknisi extends Component
{
    use WithPagination;

    // Filter
    public string $filterBulan = '';

    public ?int $filterTeknisi = null;

    public string $filterKategori = '';

    public string $filterStatus = '';

    // Tampilan: 'daftar' (tabel + tab status) atau 'rekap' (rekap per kategori)
    public string $tampilan = 'daftar';

    public bool $tampilFilter = false;

    // Approval form
    public ?TeknisiExpense $selectedExpense = null;

    #[Validate('nullable|string|max:500')]
    public string $approvalCatatan = '';

    // Form "tambah manual" (juga dipakai untuk revisi) — admin mencatatkan
    // pengeluaran atas nama teknisi tertentu (mis. kasbon/uang jalan yg dibayar
    // di muka). Catatan teknisi sendiri juga langsung approved (13 Des 2026);
    // admin cukup Tolak atau Revisi bila ada yang salah.
    public bool $showTambah = false;

    /** Id pengeluaran yang sedang direvisi admin; null = tambah manual baru. */
    public ?int $revisiId = null;

    #[Validate('required|exists:users,id')]
    public ?int $formTeknisiId = null;

    #[Validate('required|date|before_or_equal:today')]
    public string $formTanggal = '';

    // Aturan `formKategori` ada di rules() — atribut Validate tidak bisa membaca konstanta.
    public string $formKategori = '';

    #[Validate('required|integer|min:1|max:100000')]
    public $formQty = 1;

    #[Validate('required|integer|min:0')]
    public $formHarga = 0;

    #[Validate('required|integer|min:1000')]
    public $formNominal = 0;

    #[Validate('nullable|string|max:255')]
    public string $formKeterangan = '';

    private const NOMINAL_RULE = 'required|integer|min:1000';

    /** @return array<string, mixed> digabung dengan atribut #[Validate] di properti lain. */
    protected function rules(): array
    {
        return [
            'formKategori' => ['required', Rule::in(TeknisiExpense::KATEGORI)],
        ];
    }

    /**
     * Hanya owner/admin/finance yang boleh memproses pengeluaran.
     */
    private function authorizeAcc(): void
    {
        $user = auth()->user();

        if (! $user || ! $user->hasAnyRole([RoleName::Owner->value, RoleName::Admin->value, RoleName::Finance->value])) {
            throw new AuthorizationException('Anda tidak berwenang memproses pengeluaran.');
        }
    }

    /**
     * Keputusan bisa diubah selama status tujuan berbeda dari status sekarang
     * (pending -> setuju/tolak, tolak -> setuju, setuju -> tolak).
     */
    private function pastikanBisaDiubah(TeknisiExpense $expense, string $statusTujuan): bool
    {
        if ($expense->status === $statusTujuan) {
            session()->flash('error', 'Pengeluaran sudah berstatus tersebut.');

            return false;
        }

        return true;
    }

    public function mount(): void
    {
        $this->filterBulan = today()->format('Y-m');
    }

    /**
     * Jumlah filter yang menyimpang dari bawaan (untuk badge ikon filter).
     */
    #[Computed]
    public function jumlahFilterAktif(): int
    {
        return (int) ($this->filterBulan !== today()->format('Y-m'))
            + (int) ($this->filterTeknisi !== null)
            + (int) ($this->filterKategori !== '');
    }

    public function resetFilter(): void
    {
        $this->filterBulan = today()->format('Y-m');
        $this->filterTeknisi = null;
        $this->filterKategori = '';
        $this->resetPage();
    }

    /**
     * Get summary untuk filter bulan
     */
    #[Computed]
    public function summaryBulan(): array
    {
        $query = TeknisiExpense::query()->byMonth($this->filterBulan);

        $expenses = $query->get();

        return [
            'total_pending' => $expenses->where('status', 'pending')->sum('nominal'),
            'total_approved' => $expenses->where('status', 'approved')->sum('nominal'),
            'total_rejected' => $expenses->where('status', 'rejected')->sum('nominal'),
            'count_pending' => $expenses->where('status', 'pending')->count(),
            'count_approved' => $expenses->where('status', 'approved')->count(),
            'count_rejected' => $expenses->where('status', 'rejected')->count(),
        ];
    }

    /**
     * Get all expenses dengan filter
     */
    #[Computed]
    public function expenses(): LengthAwarePaginator
    {
        $query = TeknisiExpense::query();

        if ($this->filterBulan) {
            $query->byMonth($this->filterBulan);
        }

        if ($this->filterTeknisi) {
            $query->byTeknisi($this->filterTeknisi);
        }

        if ($this->filterKategori) {
            $query->where('kategori', $this->filterKategori);
        }

        if ($this->filterStatus) {
            $query->where('status', $this->filterStatus);
        }

        return $query->with('teknisi', 'approvedBy')
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END") // pending dulu
            ->orderBy('tanggal_input', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(20);
    }

    /**
     * Get list teknisi untuk filter
     */
    #[Computed]
    public function teknisList(): \Illuminate\Database\Eloquent\Collection
    {
        return User::role(RoleName::Teknisi->value)
            ->where('status', UserStatus::Aktif->value)
            ->orderBy('name')
            ->get(['users.id', 'users.name']);
    }

    /**
     * Buka modal tolak (alasan wajib).
     */
    public function openApproval(TeknisiExpense $expense): void
    {
        $this->authorizeAcc();

        if (! $this->pastikanBisaDiubah($expense, 'rejected')) {
            return;
        }

        $this->selectedExpense = $expense;
        $this->approvalCatatan = '';
    }

    public function closeApproval(): void
    {
        $this->selectedExpense = null;
        $this->approvalCatatan = '';
    }

    /**
     * Konfirmasi penolakan dari modal.
     */
    public function submitApproval(): void
    {
        $this->authorizeAcc();

        if (! $this->selectedExpense) {
            return;
        }

        // Segarkan dari DB: status bisa berubah sejak modal dibuka.
        $this->selectedExpense->refresh();

        if (! $this->pastikanBisaDiubah($this->selectedExpense, 'rejected')) {
            $this->closeApproval();

            return;
        }

        $this->validate([
            'approvalCatatan' => 'required|string|min:5|max:500',
        ], [
            'approvalCatatan.required' => 'Catatan penolakan wajib diisi.',
            'approvalCatatan.min' => 'Catatan minimal 5 karakter.',
        ]);

        $this->selectedExpense->update([
            'status' => 'rejected',
            'approved_by' => auth()->id(),
            'catatan_approval' => $this->approvalCatatan,
            'tanggal_approve' => now(),
        ]);

        session()->flash('status', 'Pengeluaran ditolak.');
        $this->closeApproval();
    }

    /**
     * Kembalikan jadi Disetujui: untuk yang ditolak karena salah klik.
     */
    public function quickApprove(TeknisiExpense $expense): void
    {
        $this->authorizeAcc();

        if (! $this->pastikanBisaDiubah($expense, 'approved')) {
            return;
        }

        if (validator(['nominal' => $expense->nominal], ['nominal' => self::NOMINAL_RULE])->fails()) {
            session()->flash('error', 'Nominal minimal Rp1.000; tidak bisa disetujui.');

            return;
        }

        $expense->update([
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'catatan_approval' => null,
            'tanggal_approve' => now(),
        ]);

        session()->flash('status', 'Pengeluaran disetujui.');
    }

    public function updatedFormQty(): void
    {
        $this->recalcFormNominal();
    }

    public function updatedFormHarga(): void
    {
        $this->recalcFormNominal();
    }

    private function recalcFormNominal(): void
    {
        $this->formNominal = ((int) $this->formQty) * ((int) $this->formHarga);
    }

    /**
     * Buka form tambah manual (reset ke default).
     */
    public function bukaTambah(): void
    {
        $this->authorizeAcc();

        $this->reset(['revisiId', 'formTeknisiId', 'formKategori', 'formKeterangan']);
        $this->resetValidation();
        $this->formTanggal = today()->format('Y-m-d');
        $this->formQty = 1;
        $this->formHarga = 0;
        $this->formNominal = 0;
        $this->showTambah = true;
    }

    /** Buka form berisi data pengeluaran yang akan diperbaiki admin. */
    public function bukaRevisi(TeknisiExpense $expense): void
    {
        $this->authorizeAcc();
        $this->resetValidation();

        $this->revisiId = $expense->id;
        $this->formTeknisiId = $expense->teknisi_id;
        $this->formTanggal = $expense->tanggal_input->format('Y-m-d');
        $this->formKategori = $expense->kategori;
        // Data lama tanpa qty/harga: anggap 1 x nominal.
        $this->formQty = $expense->qty ?: 1;
        $this->formHarga = $expense->harga ?: (int) $expense->nominal;
        $this->formNominal = (int) $expense->nominal;
        $this->formKeterangan = (string) $expense->keterangan;
        $this->showTambah = true;
    }

    public function tutupTambah(): void
    {
        $this->showTambah = false;
        $this->revisiId = null;
    }

    /**
     * Simpan pengeluaran teknisi yang dicatat manual oleh admin — langsung
     * berstatus approved, karena admin/finance/owner yg mencatat sudah
     * bertindak sbg pihak yg memverifikasi (bukan klaim teknisi).
     */
    public function simpanManual(): void
    {
        $this->authorizeAcc();

        $this->validate([
            'formTeknisiId' => 'required|exists:users,id',
            'formTanggal' => 'required|date|before_or_equal:today',
            'formKategori' => ['required', Rule::in(TeknisiExpense::KATEGORI)],
            'formQty' => 'required|integer|min:1|max:100000',
            'formHarga' => 'required|integer|min:0',
            'formNominal' => self::NOMINAL_RULE,
            'formKeterangan' => 'nullable|string|max:255',
        ]);

        $data = [
            'teknisi_id' => $this->formTeknisiId,
            'tanggal_input' => $this->formTanggal,
            'kategori' => $this->formKategori,
            'qty' => $this->formQty,
            'harga' => $this->formHarga,
            'nominal' => $this->formNominal,
            'keterangan' => $this->formKeterangan,
            'status' => 'approved',
            'approved_by' => auth()->id(),
        ];

        if ($this->revisiId !== null) {
            $expense = TeknisiExpense::findOrFail($this->revisiId);
            $data['catatan_approval'] = 'Direvisi admin (sebelumnya '.$this->formatRupiah((int) $expense->nominal).').';
            $expense->update($data);
            session()->flash('status', 'Pengeluaran berhasil direvisi.');
        } else {
            TeknisiExpense::create($data);
            session()->flash('status', 'Pengeluaran manual berhasil dicatat.');
        }

        $this->tutupTambah();
    }

    /**
     * Get kategori breakdown
     */
    #[Computed]
    public function kategoriBreakdown(): array
    {
        $query = TeknisiExpense::query();

        if ($this->filterBulan) {
            $query->byMonth($this->filterBulan);
        }

        $expenses = $query->get();

        $result = [];

        foreach (TeknisiExpense::KATEGORI as $kat) {
            $filtered = $expenses->where('kategori', $kat);
            $result[$kat] = [
                'pending' => $filtered->where('status', 'pending')->sum('nominal'),
                'approved' => $filtered->where('status', 'approved')->sum('nominal'),
                // Ditolak tidak dihitung, konsisten dengan 'Total Bulan Ini'.
                'total' => $filtered->whereIn('status', ['pending', 'approved'])->sum('nominal'),
                'count' => $filtered->count(),
            ];
        }

        return $result;
    }

    /**
     * Format rupiah
     */
    public function formatRupiah(int $nominal): string
    {
        return 'Rp ' . number_format($nominal, 0, ',', '.');
    }

    /**
     * Get kategori label
     */
    public function getKategoriLabel(string $kategori): string
    {
        return TeknisiExpense::kategoriLabel($kategori);
    }

    /**
     * Get status badge
     */
    public function getStatusBadge(string $status): array
    {
        return match ($status) {
            'pending' => ['label' => 'Menunggu', 'color' => 'yellow', 'icon' => 'o-clock'],
            'approved' => ['label' => 'Disetujui', 'color' => 'green', 'icon' => 'o-check-circle'],
            'rejected' => ['label' => 'Ditolak', 'color' => 'red', 'icon' => 'o-x-circle'],
            default => ['label' => $status, 'color' => 'gray', 'icon' => 'o-question-mark-circle'],
        };
    }

    public function render()
    {
        return view('livewire.admin.manajemen-pengeluaran-teknisi');
    }
}

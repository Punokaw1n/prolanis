@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto">
    <header class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-x-4">
            <a href="{{ route('admin.prb.index') }}" class="inline-flex justify-center items-center size-10 text-sm font-semibold rounded-lg border border-gray-200 bg-white text-gray-800 shadow-sm hover:bg-gray-50 transition-colors" title="Kembali ke Data Pasien PRB">
                <svg class="flex-shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            </a>
            <div>
                <h1 class="block text-2xl font-bold text-gray-800 sm:text-3xl">Daftar Pasien PRB</h1>
                <p class="mt-1 text-sm text-gray-600">Daftarkan pasien ke dalam Program Rujuk Balik.</p>
            </div>
        </div>
    </header>

    @if(session('error'))
        <div class="bg-red-50 border border-red-200 text-sm text-red-800 rounded-lg p-4 mb-6" role="alert">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="bg-red-50 border border-red-200 text-sm text-red-800 rounded-lg p-4 mb-6" role="alert">
            <p class="font-semibold mb-1">Gagal mendaftarkan pasien:</p>
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6" x-data="prbRegistration()" x-init="init()">
        <form action="{{ route('admin.prb.store') }}" method="POST" @submit="handleSubmit($event)">
            @csrf
            
            {{-- ID Pasien jika sudah terdaftar di sistem --}}
            <input type="hidden" name="pasien_id" :value="status === 'found' ? (patientData.id || '') : ''">

            <!-- Step 1: Input NIK -->
            <div class="mb-6">
                <label for="nik" class="block text-sm font-medium mb-2">Nomor Induk Kependudukan (NIK) <span class="text-red-500">*</span></label>
                <div class="flex gap-3">
                    <input type="text" inputmode="numeric" id="nik" name="nik" x-model="nik" @input="nik = nik.replace(/[^0-9]/g, '').slice(0, 16); resetState()" class="py-3 px-4 block w-full border border-gray-200 rounded-lg text-sm font-mono focus:border-blue-500 focus:ring-blue-500" placeholder="Masukkan 16 digit NIK (hanya angka)..." required maxlength="16" pattern="\d{16}">
                    <button type="button" @click="checkNik" :disabled="nik.length !== 16 || isChecking" class="py-3 px-4 inline-flex items-center gap-x-2 text-sm font-semibold rounded-lg border border-transparent bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-50 min-w-[120px] justify-center transition-colors cursor-pointer">
                        <span x-show="!isChecking">Cari Pasien</span>
                        <span x-show="isChecking" class="animate-spin inline-block size-4 border-[3px] border-current border-t-transparent text-white rounded-full" role="status" aria-label="loading"></span>
                    </button>
                </div>
                <p class="text-xs text-gray-500 mt-2">Ketik 16 digit NIK lalu klik "Cari Pasien" untuk mengecek apakah pasien sudah ada di sistem.</p>
            </div>

            <!-- Existing Patient Found -->
            <template x-if="status === 'found'">
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-5 mb-6">
                    <h3 class="text-blue-800 font-semibold mb-2">Pasien Ditemukan!</h3>
                    <p class="text-sm text-blue-800 mb-4">Pasien berikut sudah terdaftar di sistem. Anda tinggal menandainya sebagai peserta PRB.</p>
                    <div class="grid grid-cols-2 gap-4 text-sm bg-white p-4 rounded-md border border-blue-100">
                        <div>
                            <span class="block text-gray-500 mb-1">Nama Pasien</span>
                            <span class="font-medium text-gray-800" x-text="patientData.nama"></span>
                        </div>
                        <div>
                            <span class="block text-gray-500 mb-1">No. RM</span>
                            <span class="font-medium text-gray-800" x-text="patientData.no_rm || '-'"></span>
                        </div>
                    </div>
                </div>
            </template>

            <!-- Error: Already in PRB -->
            <template x-if="status === 'already_prb'">
                <div class="bg-red-50 border border-red-200 rounded-lg p-5 mb-6">
                    <div class="flex items-center gap-3">
                        <svg class="flex-shrink-0 size-5 text-red-500" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
                        <div>
                            <h3 class="text-red-800 font-semibold">Pendaftaran Ditolak</h3>
                            <p class="text-sm text-red-800 mt-1">Pasien bernama <strong x-text="patientData.nama"></strong> dengan NIK tersebut sudah terdaftar aktif di Program Rujuk Balik (PRB).</p>
                        </div>
                    </div>
                </div>
            </template>

            <!-- New Patient Form -->
            <template x-if="status === 'not_found'">
                <div class="border border-gray-200 rounded-lg p-5 mb-6">
                    <div class="mb-4 pb-4 border-b border-gray-100">
                        <h3 class="text-gray-800 font-semibold">Pasien Belum Terdaftar</h3>
                        <p class="text-sm text-gray-600">Lengkapi formulir di bawah ini untuk mendaftarkan pasien baru sekaligus mendaftarkannya ke PRB.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium mb-2">Nama Lengkap <span class="text-red-500">*</span></label>
                            <input type="text" name="nama" class="py-3 px-4 block w-full border border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:ring-blue-500" required>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium mb-2">Nomor Rekam Medis</label>
                            <input type="text" name="no_rm" class="py-3 px-4 block w-full border border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium mb-2">Nomor Kartu BPJS</label>
                            <input type="text" name="no_bpjs" class="py-3 px-4 block w-full border border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:ring-blue-500" placeholder="13 digit angka...">
                        </div>

                        <div>
                            <label class="block text-sm font-medium mb-2">Nomor Handphone (WhatsApp) <span class="text-red-500">*</span></label>
                            <input type="tel" inputmode="numeric" name="no_hp" value="{{ old('no_hp') }}" @input="$el.value = $el.value.replace(/[^0-9]/g, '')" class="py-3 px-4 block w-full border border-gray-200 rounded-lg text-sm font-mono focus:border-blue-500 focus:ring-blue-500" placeholder="08xxx..." minlength="8" required>
                        </div>

                        <div>
                            <label class="block text-sm font-medium mb-2">Tanggal Lahir <span class="text-red-500">*</span></label>
                            <div class="relative"
                                 x-data="prelineBirthDatePicker(tanggalLahir, (val) => { tanggalLahir = val; tanggalLahirError = ''; })"
                                 @click.outside="isOpen = false"
                                 @keydown.escape.window="isOpen = false">
                                <input type="hidden" name="tanggal_lahir" :value="tanggalLahir">

                                <button type="button"
                                        @click="toggleCalendar()"
                                        class="py-3 px-4 w-full inline-flex items-center justify-between gap-x-2 text-sm rounded-lg border bg-white text-left transition-colors cursor-pointer focus:outline-hidden focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                                        :class="tanggalLahirError ? 'border-red-500 text-gray-800' : (isOpen ? 'border-blue-500 ring-1 ring-blue-500 text-gray-800' : 'border-gray-200 text-gray-800 hover:border-gray-300')">
                                    <span :class="selectedDate ? 'text-gray-800 font-medium' : 'text-gray-400'" x-text="formattedDisplayDate"></span>
                                    <svg class="size-4 shrink-0 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <rect width="18" height="18" x="3" y="4" rx="2" ry="2"/>
                                        <line x1="16" x2="16" y1="2" y2="6"/>
                                        <line x1="8" x2="8" y1="2" y2="6"/>
                                        <line x1="3" x2="21" y1="10" y2="10"/>
                                    </svg>
                                </button>

                                <p x-show="tanggalLahirError" x-text="tanggalLahirError" style="display: none;" class="mt-1.5 text-xs text-red-600"></p>

                                <!-- Preline UI Calendar Dropdown -->
                                <div x-show="isOpen"
                                     x-transition:enter="transition ease-out duration-150"
                                     x-transition:enter-start="opacity-0 translate-y-1 scale-98"
                                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                     x-transition:leave="transition ease-in duration-100"
                                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                     x-transition:leave-end="opacity-0 translate-y-1 scale-98"
                                     class="absolute left-0 mt-2 z-50 bg-white border border-gray-200 shadow-xl rounded-2xl p-4 w-72 sm:w-80 max-w-[calc(100vw-2rem)]"
                                     style="display: none;">

                                    <div class="flex items-center justify-between pb-3 mb-2 border-b border-gray-100">
                                        <div class="flex items-center gap-1">
                                            <select x-model.number="currentMonth" @change="renderDays()" class="text-xs font-bold text-gray-800 bg-transparent border-0 rounded p-1 hover:bg-gray-100 focus:ring-0 cursor-pointer">
                                                <template x-for="(monthName, idx) in monthNames" :key="idx">
                                                    <option :value="idx" x-text="monthName" :selected="currentMonth === idx"></option>
                                                </template>
                                            </select>
                                            <select x-model.number="currentYear" @change="renderDays()" class="text-xs font-bold text-gray-800 bg-transparent border-0 rounded p-1 hover:bg-gray-100 focus:ring-0 cursor-pointer">
                                                <template x-for="y in availableYears" :key="y">
                                                    <option :value="y" x-text="y" :selected="currentYear === y"></option>
                                                </template>
                                            </select>
                                        </div>
                                        <div class="inline-flex items-center gap-0.5">
                                            <button type="button" @click="prevMonth()" title="Bulan Sebelumnya" class="size-7 inline-flex justify-center items-center rounded-lg text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-colors cursor-pointer">
                                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" /></svg>
                                            </button>
                                            <button type="button" @click="nextMonth()" title="Bulan Berikutnya" class="size-7 inline-flex justify-center items-center rounded-lg text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-colors cursor-pointer">
                                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-7 gap-1 text-center mb-1">
                                        <span class="text-[11px] font-semibold text-gray-400 py-1">Min</span>
                                        <span class="text-[11px] font-semibold text-gray-400 py-1">Sen</span>
                                        <span class="text-[11px] font-semibold text-gray-400 py-1">Sel</span>
                                        <span class="text-[11px] font-semibold text-gray-400 py-1">Rab</span>
                                        <span class="text-[11px] font-semibold text-gray-400 py-1">Kam</span>
                                        <span class="text-[11px] font-semibold text-gray-400 py-1">Jum</span>
                                        <span class="text-[11px] font-semibold text-gray-400 py-1">Sab</span>
                                    </div>

                                    <div class="grid grid-cols-7 gap-1 text-center text-xs">
                                        <template x-for="blank in leadingDays" :key="'blank-'+blank">
                                            <div class="size-8"></div>
                                        </template>
                                        <template x-for="day in daysInMonth" :key="'day-'+day">
                                            <button type="button"
                                                    @click="!isFuture(day) && selectDay(day)"
                                                    :disabled="isFuture(day)"
                                                    class="size-8 mx-auto flex items-center justify-center rounded-lg text-xs font-medium transition-all"
                                                    :class="{
                                                        'bg-blue-600 text-white font-bold shadow-xs hover:bg-blue-700 cursor-pointer': isSelected(day),
                                                        'ring-1 ring-blue-500 font-bold text-blue-700 bg-blue-50 hover:bg-blue-100 cursor-pointer': isToday(day) && !isSelected(day),
                                                        'text-gray-300 cursor-not-allowed': isFuture(day),
                                                        'text-gray-800 hover:bg-gray-100 hover:text-gray-900 cursor-pointer': !isSelected(day) && !isToday(day) && !isFuture(day)
                                                    }"
                                                    x-text="day">
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium mb-2">Jenis Kelamin <span class="text-red-500">*</span></label>
                            <select name="jenis_kelamin" class="py-3 px-4 block w-full border border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:ring-blue-500" required>
                                <option value="" disabled selected>Pilih...</option>
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium mb-2">Alamat Lengkap</label>
                            <textarea name="alamat" rows="3" class="py-3 px-4 block w-full border border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:ring-blue-500"></textarea>
                        </div>
                    </div>
                </div>
            </template>

            <!-- Submit Button -->
            <div class="mt-8 flex justify-end gap-x-2">
                <a href="{{ route('admin.prb.index') }}" class="py-2.5 px-4 inline-flex items-center gap-x-2 text-sm font-medium rounded-lg border border-gray-200 bg-white text-gray-800 shadow-sm hover:bg-gray-50 disabled:opacity-50">
                    Batal
                </a>
                <button type="submit" x-show="status === 'found' || status === 'not_found'" class="py-2.5 px-4 inline-flex items-center gap-x-2 text-sm font-semibold rounded-lg border border-transparent bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-50">
                    Daftarkan sebagai Peserta PRB
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
function prbRegistration() {
    return {
        nik: '{{ old('nik', '') }}',
        tanggalLahir: '{{ old('tanggal_lahir', '') }}',
        tanggalLahirError: '',
        status: 'idle', // idle, found, not_found, already_prb
        isChecking: false,
        patientData: {},

        init() {
            if (this.nik && this.nik.length === 16) {
                this.checkNik();
            }
        },

        resetState() {
            this.status = 'idle';
            this.patientData = {};
            this.tanggalLahirError = '';
        },

        handleSubmit(event) {
            if (this.status === 'not_found' && !this.tanggalLahir) {
                event.preventDefault();
                this.tanggalLahirError = 'Tanggal lahir wajib dipilih.';
            }
        },

        async checkNik() {
            if (this.nik.length !== 16) return;
            
            this.isChecking = true;
            this.resetState();

            try {
                const response = await fetch(`{{ route('admin.prb.check-nik') }}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ nik: this.nik })
                });

                const result = await response.json();
                
                if (result.found) {
                    this.patientData = result.data;
                    this.status = result.is_prb ? 'already_prb' : 'found';
                } else {
                    this.status = 'not_found';
                }
            } catch (error) {
                console.error('Error checking NIK:', error);
                alert('Terjadi kesalahan saat mengecek NIK. Silakan coba lagi.');
            } finally {
                this.isChecking = false;
            }
        }
    }
}

function prelineBirthDatePicker(initialDate, onChange) {
    const today = new Date();
    const todayYear = today.getFullYear();
    const todayStr = todayYear + '-' + String(today.getMonth() + 1).padStart(2, '0') + '-' + String(today.getDate()).padStart(2, '0');

    let initYear = todayYear;
    let initMonth = today.getMonth();
    const selected = initialDate || '';

    if (selected && selected.includes('-')) {
        const parts = selected.split('-');
        if (parts.length === 3) {
            initYear = parseInt(parts[0], 10);
            initMonth = parseInt(parts[1], 10) - 1;
        }
    }

    const monthNames = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];

    const availableYears = [];
    for (let y = todayYear; y >= 1900; y--) {
        availableYears.push(y);
    }

    return {
        isOpen: false,
        selectedDate: selected,
        todayStr: todayStr,
        todayYear: todayYear,
        currentYear: initYear,
        currentMonth: initMonth,
        monthNames: monthNames,
        availableYears: availableYears,
        leadingDays: [],
        daysInMonth: [],

        init() {
            this.renderDays();
        },

        get formattedDisplayDate() {
            if (!this.selectedDate || !this.selectedDate.includes('-')) {
                return 'Pilih tanggal lahir...';
            }
            const p = this.selectedDate.split('-');
            const d = parseInt(p[2], 10);
            const m = parseInt(p[1], 10) - 1;
            const y = p[0];
            return d + ' ' + (this.monthNames[m] || p[1]) + ' ' + y;
        },

        toggleCalendar() {
            this.isOpen = !this.isOpen;
            if (this.isOpen) {
                this.renderDays();
            }
        },

        renderDays() {
            const firstDayIndex = new Date(this.currentYear, this.currentMonth, 1).getDay();
            const totalDays = new Date(this.currentYear, this.currentMonth + 1, 0).getDate();

            this.leadingDays = Array.from({ length: firstDayIndex }, (_, i) => i);
            this.daysInMonth = Array.from({ length: totalDays }, (_, i) => i + 1);
        },

        prevMonth() {
            if (this.currentMonth === 0) {
                if (this.currentYear <= 1900) return;
                this.currentMonth = 11;
                this.currentYear--;
            } else {
                this.currentMonth--;
            }
            this.renderDays();
        },

        nextMonth() {
            if (this.currentMonth === 11) {
                if (this.currentYear >= this.todayYear) return;
                this.currentMonth = 0;
                this.currentYear++;
            } else {
                this.currentMonth++;
            }
            this.renderDays();
        },

        getDateStr(day) {
            const m = String(this.currentMonth + 1).padStart(2, '0');
            const d = String(day).padStart(2, '0');
            return this.currentYear + '-' + m + '-' + d;
        },

        isSelected(day) {
            return this.selectedDate === this.getDateStr(day);
        },

        isToday(day) {
            return this.todayStr === this.getDateStr(day);
        },

        isFuture(day) {
            return this.getDateStr(day) > this.todayStr;
        },

        selectDay(day) {
            const dateStr = this.getDateStr(day);
            this.selectedDate = dateStr;
            if (typeof onChange === 'function') {
                onChange(dateStr);
            }
            this.isOpen = false;
        }
    };
}
</script>
@endpush
@endsection

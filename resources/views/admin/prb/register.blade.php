@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header Page -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-gray-200">
        <div>
            <div class="flex items-center gap-2 text-xs text-gray-500 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-blue-600 transition-colors">Dashboard</a>
                <span>/</span>
                <a href="{{ route('admin.prb.index') }}" class="hover:text-blue-600 transition-colors">Program Rujuk Balik</a>
                <span>/</span>
                <a href="{{ route('admin.prb.laporan.index') }}" class="hover:text-blue-600 transition-colors">Laporan</a>
                <span>/</span>
                <span class="text-gray-700 font-medium">Buku Register</span>
            </div>
            <h1 class="text-2xl font-bold text-gray-900 sm:text-3xl">Buku Register Pasien PRB</h1>
            <p class="mt-1 text-sm text-gray-600">
                Rekap serah terima obat pasien PRB yang datang mengambil obat di Puskesmas.
            </p>
        </div>

        <!-- Tombol Aksi -->
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.prb.laporan.index') }}" class="py-2 px-3.5 inline-flex items-center gap-x-1.5 text-xs font-semibold rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 transition-colors">
                Kembali ke Laporan
            </a>

            @php
                $cetakParams = request()->all();
            @endphp
            <a href="{{ route('admin.prb.register.export', $cetakParams) }}"
               class="py-2 px-3.5 inline-flex items-center gap-x-1.5 text-xs font-semibold rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 transition-colors">
                Export Excel
            </a>
            <a href="{{ route('admin.prb.register.cetak', array_merge($cetakParams, ['autoprint' => 1])) }}"
               target="_blank"
               class="py-2 px-4 inline-flex items-center gap-x-1.5 text-xs font-semibold rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition-colors">
                Cetak Lembar Register (A4/F4)
            </a>
        </div>
    </div>

    <!-- Filter Card & Periode Selector -->
    <div class="bg-white border border-gray-200 rounded-xl shadow-2xs p-5" x-data="{ currentMode: '{{ $mode }}' }">
        <form action="{{ route('admin.prb.register') }}" method="GET" class="space-y-4">
            <!-- Mode Switcher Tabs -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-gray-100">
                <span class="text-xs font-semibold text-gray-600">Periode Register</span>

                <div class="inline-flex p-1 bg-gray-100 border border-gray-200 rounded-lg self-start sm:self-auto">
                    <button type="button"
                        @click="currentMode = 'harian'"
                        class="py-1.5 px-3 text-xs font-medium rounded-md transition-colors cursor-pointer"
                        :class="currentMode === 'harian' ? 'bg-white text-gray-900 shadow-2xs font-semibold' : 'text-gray-600 hover:text-gray-900'">
                        Harian
                    </button>

                    <button type="button"
                        @click="currentMode = 'bulan'"
                        class="py-1.5 px-3 text-xs font-medium rounded-md transition-colors cursor-pointer"
                        :class="currentMode === 'bulan' ? 'bg-white text-gray-900 shadow-2xs font-semibold' : 'text-gray-600 hover:text-gray-900'">
                        Bulanan
                    </button>

                    <button type="button"
                        @click="currentMode = 'rentang'"
                        class="py-1.5 px-3 text-xs font-medium rounded-md transition-colors cursor-pointer"
                        :class="currentMode === 'rentang' ? 'bg-white text-gray-900 shadow-2xs font-semibold' : 'text-gray-600 hover:text-gray-900'">
                        Rentang Tanggal
                    </button>
                </div>
            </div>

            <input type="hidden" name="mode" :value="currentMode">

            <!-- Filter Inputs Area -->
            <div class="flex flex-col lg:flex-row lg:items-end gap-3.5 pt-1">
                <!-- Mode: Harian -->
                <div class="shrink-0" x-show="currentMode === 'harian'">
                    <label class="block text-xs font-medium text-gray-700 mb-1.5 whitespace-nowrap">
                        Tanggal Kedatangan
                    </label>
                    <div class="inline-flex items-center gap-1.5">
                        <div class="relative w-44 sm:w-48"
                             x-data="registerPrelineDatePicker('{{ $tanggal }}')"
                             @click.outside="isOpen = false"
                             @keydown.escape.window="isOpen = false">
                            <input type="hidden" name="tanggal" :value="selectedDate">
                            <button type="button"
                                    @click="toggleCalendar()"
                                    class="py-2.5 px-3 w-full inline-flex items-center justify-between gap-x-2 text-xs font-medium rounded-lg border bg-white text-left transition-colors cursor-pointer focus:outline-hidden focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                                    :class="isOpen ? 'border-blue-500 ring-1 ring-blue-500' : 'border-gray-300 hover:border-gray-400'">
                                <span :class="selectedDate ? 'text-gray-800' : 'text-gray-400'" x-text="formattedDisplayDate"></span>
                                <svg class="size-3.5 shrink-0 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                            </button>

                            <div x-show="isOpen"
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="opacity-0 translate-y-1 scale-98"
                                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave="transition ease-in duration-100"
                                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave-end="opacity-0 translate-y-1 scale-98"
                                 class="absolute left-0 mt-1.5 z-50 bg-white border border-gray-200 shadow-xl rounded-2xl p-4 w-72 max-w-[calc(100vw-2rem)]"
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
                                        <button type="button" @click="prevMonth()" title="Bulan Sebelumnya" class="size-7 inline-flex justify-center items-center rounded-lg text-gray-600 hover:bg-gray-100 cursor-pointer"><svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" /></svg></button>
                                        <button type="button" @click="nextMonth()" title="Bulan Berikutnya" class="size-7 inline-flex justify-center items-center rounded-lg text-gray-600 hover:bg-gray-100 cursor-pointer"><svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg></button>
                                    </div>
                                </div>
                                <div class="grid grid-cols-7 gap-1 text-center mb-1">
                                    <span class="text-[11px] font-semibold text-gray-400 py-1">Min</span><span class="text-[11px] font-semibold text-gray-400 py-1">Sen</span><span class="text-[11px] font-semibold text-gray-400 py-1">Sel</span><span class="text-[11px] font-semibold text-gray-400 py-1">Rab</span><span class="text-[11px] font-semibold text-gray-400 py-1">Kam</span><span class="text-[11px] font-semibold text-gray-400 py-1">Jum</span><span class="text-[11px] font-semibold text-gray-400 py-1">Sab</span>
                                </div>
                                <div class="grid grid-cols-7 gap-1 text-center text-xs">
                                    <template x-for="blank in leadingDays" :key="'blank-'+blank"><div class="size-8"></div></template>
                                    <template x-for="day in daysInMonth" :key="'day-'+day">
                                        <button type="button" @click="selectDay(day)" class="size-8 mx-auto flex items-center justify-center rounded-lg text-xs font-medium transition-all cursor-pointer" :class="{'bg-blue-600 text-white font-bold shadow-xs hover:bg-blue-700': isSelected(day), 'ring-1 ring-blue-500 font-bold text-blue-700 bg-blue-50 hover:bg-blue-100': isToday(day) && !isSelected(day), 'text-gray-800 hover:bg-gray-100': !isSelected(day) && !isToday(day)}" x-text="day"></button>
                                    </template>
                                </div>
                                <div class="mt-3 pt-2 border-t border-gray-100 flex items-center justify-end text-[11px]">
                                    <button type="button" @click="selectToday()" class="text-blue-600 hover:text-blue-800 font-semibold cursor-pointer">Hari Ini</button>
                                </div>
                            </div>
                        </div>

                        <button type="button"
                                onclick="this.form.querySelector('input[name=tanggal]').value = '{{ now()->toDateString() }}'; this.form.submit();"
                                class="py-2.5 px-3 text-xs font-semibold rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 whitespace-nowrap transition-colors cursor-pointer"
                                title="Set ke Hari Ini ({{ now()->isoFormat('D MMMM Y') }})">
                            Hari Ini
                        </button>
                    </div>
                </div>

                <!-- Mode: Bulanan -->
                <div class="shrink-0" x-show="currentMode === 'bulan'">
                    <label class="block text-xs font-medium text-gray-700 mb-1.5 whitespace-nowrap">
                        Bulan & Tahun
                    </label>
                    <div class="inline-flex items-center gap-1.5">
                        <select name="bulan" class="py-2.5 px-3 block w-40 border border-gray-300 rounded-lg text-xs font-medium text-gray-800 bg-white focus:border-blue-500 focus:ring-blue-500">
                            @foreach($namaBulanIndo as $num => $namaB)
                                <option value="{{ $num }}" {{ $bulan == $num ? 'selected' : '' }}>
                                    {{ $namaB }}
                                </option>
                            @endforeach
                        </select>
                        <select name="tahun" class="py-2.5 px-3 block w-28 border border-gray-300 rounded-lg text-xs font-medium text-gray-800 bg-white focus:border-blue-500 focus:ring-blue-500">
                            @for($y = now()->year + 1; $y >= 2024; $y--)
                                <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                </div>

                <!-- Mode: Rentang Tanggal -->
                <div class="shrink-0" x-show="currentMode === 'rentang'">
                    <label class="block text-xs font-medium text-gray-700 mb-1.5 whitespace-nowrap">
                        Rentang Tanggal
                    </label>
                    <div class="inline-flex items-center gap-1.5">
                        <div class="relative w-36 sm:w-40"
                             x-data="registerPrelineDatePicker('{{ $tanggalMulai }}')"
                             @click.outside="isOpen = false"
                             @keydown.escape.window="isOpen = false">
                            <input type="hidden" name="tanggal_mulai" :value="selectedDate">
                            <button type="button"
                                    @click="toggleCalendar()"
                                    class="py-2.5 px-3 w-full inline-flex items-center justify-between gap-x-1.5 text-xs font-medium rounded-lg border bg-white text-left transition-colors cursor-pointer focus:outline-hidden focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                                    :class="isOpen ? 'border-blue-500 ring-1 ring-blue-500' : 'border-gray-300 hover:border-gray-400'">
                                <span :class="selectedDate ? 'text-gray-800' : 'text-gray-400'" x-text="formattedDisplayDate"></span>
                                <svg class="size-3.5 shrink-0 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                            </button>
                            <div x-show="isOpen"
                                 class="absolute left-0 mt-1.5 z-50 bg-white border border-gray-200 shadow-xl rounded-2xl p-4 w-72 max-w-[calc(100vw-2rem)]"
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
                                        <button type="button" @click="prevMonth()" class="size-7 inline-flex justify-center items-center rounded-lg text-gray-600 hover:bg-gray-100 cursor-pointer"><svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" /></svg></button>
                                        <button type="button" @click="nextMonth()" class="size-7 inline-flex justify-center items-center rounded-lg text-gray-600 hover:bg-gray-100 cursor-pointer"><svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg></button>
                                    </div>
                                </div>
                                <div class="grid grid-cols-7 gap-1 text-center mb-1">
                                    <span class="text-[11px] font-semibold text-gray-400 py-1">Min</span><span class="text-[11px] font-semibold text-gray-400 py-1">Sen</span><span class="text-[11px] font-semibold text-gray-400 py-1">Sel</span><span class="text-[11px] font-semibold text-gray-400 py-1">Rab</span><span class="text-[11px] font-semibold text-gray-400 py-1">Kam</span><span class="text-[11px] font-semibold text-gray-400 py-1">Jum</span><span class="text-[11px] font-semibold text-gray-400 py-1">Sab</span>
                                </div>
                                <div class="grid grid-cols-7 gap-1 text-center text-xs">
                                    <template x-for="blank in leadingDays" :key="'blank-'+blank"><div class="size-8"></div></template>
                                    <template x-for="day in daysInMonth" :key="'day-'+day">
                                        <button type="button" @click="selectDay(day)" class="size-8 mx-auto flex items-center justify-center rounded-lg text-xs font-medium transition-all cursor-pointer" :class="{'bg-blue-600 text-white font-bold shadow-xs hover:bg-blue-700': isSelected(day), 'ring-1 ring-blue-500 font-bold text-blue-700 bg-blue-50 hover:bg-blue-100': isToday(day) && !isSelected(day), 'text-gray-800 hover:bg-gray-100': !isSelected(day) && !isToday(day)}" x-text="day"></button>
                                    </template>
                                </div>
                                <div class="mt-3 pt-2 border-t border-gray-100 flex items-center justify-end text-[11px]">
                                    <button type="button" @click="selectToday()" class="text-blue-600 hover:text-blue-800 font-semibold cursor-pointer">Hari Ini</button>
                                </div>
                            </div>
                        </div>

                        <span class="text-xs text-gray-400 px-0.5">s/d</span>

                        <div class="relative w-36 sm:w-40"
                             x-data="registerPrelineDatePicker('{{ $tanggalAkhir }}')"
                             @click.outside="isOpen = false"
                             @keydown.escape.window="isOpen = false">
                            <input type="hidden" name="tanggal_akhir" :value="selectedDate">
                            <button type="button"
                                    @click="toggleCalendar()"
                                    class="py-2.5 px-3 w-full inline-flex items-center justify-between gap-x-1.5 text-xs font-medium rounded-lg border bg-white text-left transition-colors cursor-pointer focus:outline-hidden focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                                    :class="isOpen ? 'border-blue-500 ring-1 ring-blue-500' : 'border-gray-300 hover:border-gray-400'">
                                <span :class="selectedDate ? 'text-gray-800' : 'text-gray-400'" x-text="formattedDisplayDate"></span>
                                <svg class="size-3.5 shrink-0 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                            </button>
                            <div x-show="isOpen"
                                 class="absolute left-0 sm:left-auto sm:right-0 mt-1.5 z-50 bg-white border border-gray-200 shadow-xl rounded-2xl p-4 w-72 max-w-[calc(100vw-2rem)]"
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
                                        <button type="button" @click="prevMonth()" class="size-7 inline-flex justify-center items-center rounded-lg text-gray-600 hover:bg-gray-100 cursor-pointer"><svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" /></svg></button>
                                        <button type="button" @click="nextMonth()" class="size-7 inline-flex justify-center items-center rounded-lg text-gray-600 hover:bg-gray-100 cursor-pointer"><svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg></button>
                                    </div>
                                </div>
                                <div class="grid grid-cols-7 gap-1 text-center mb-1">
                                    <span class="text-[11px] font-semibold text-gray-400 py-1">Min</span><span class="text-[11px] font-semibold text-gray-400 py-1">Sen</span><span class="text-[11px] font-semibold text-gray-400 py-1">Sel</span><span class="text-[11px] font-semibold text-gray-400 py-1">Rab</span><span class="text-[11px] font-semibold text-gray-400 py-1">Kam</span><span class="text-[11px] font-semibold text-gray-400 py-1">Jum</span><span class="text-[11px] font-semibold text-gray-400 py-1">Sab</span>
                                </div>
                                <div class="grid grid-cols-7 gap-1 text-center text-xs">
                                    <template x-for="blank in leadingDays" :key="'blank-'+blank"><div class="size-8"></div></template>
                                    <template x-for="day in daysInMonth" :key="'day-'+day">
                                        <button type="button" @click="selectDay(day)" class="size-8 mx-auto flex items-center justify-center rounded-lg text-xs font-medium transition-all cursor-pointer" :class="{'bg-blue-600 text-white font-bold shadow-xs hover:bg-blue-700': isSelected(day), 'ring-1 ring-blue-500 font-bold text-blue-700 bg-blue-50 hover:bg-blue-100': isToday(day) && !isSelected(day), 'text-gray-800 hover:bg-gray-100': !isSelected(day) && !isToday(day)}" x-text="day"></button>
                                    </template>
                                </div>
                                <div class="mt-3 pt-2 border-t border-gray-100 flex items-center justify-end text-[11px]">
                                    <button type="button" @click="selectToday()" class="text-blue-600 hover:text-blue-800 font-semibold cursor-pointer">Hari Ini</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Search Input -->
                <div class="flex-1 min-w-[240px]">
                    <label class="block text-xs font-medium text-gray-700 mb-1.5">Pencarian Pasien / Obat</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 start-0 flex items-center pointer-events-none ps-3.5 text-gray-400">
                            <svg class="size-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                            </svg>
                        </div>
                        <input type="text" name="search" value="{{ $search }}" class="py-2.5 ps-10 pe-3 block w-full border border-gray-300 rounded-lg text-xs text-gray-800 bg-white focus:border-blue-500 focus:ring-blue-500" placeholder="Nama pasien, NIK, No. BPJS, atau nama obat...">
                    </div>
                </div>

                <!-- Action Filter Buttons -->
                <div class="shrink-0 flex items-center gap-2 pt-2 lg:pt-0">
                    <button type="submit" class="py-2.5 px-4 inline-flex items-center text-xs font-semibold rounded-lg bg-blue-600 hover:bg-blue-700 text-white transition-colors cursor-pointer">
                        Terapkan
                    </button>
                    @if(request()->hasAny(['tanggal', 'bulan', 'tahun', 'tanggal_mulai', 'tanggal_akhir', 'search', 'mode']))
                        <a href="{{ route('admin.prb.register') }}" class="py-2.5 px-3 inline-flex items-center text-xs font-semibold rounded-lg bg-white hover:bg-gray-50 text-gray-700 border border-gray-300 transition-colors">
                            Reset
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    <!-- Ringkasan Statistik -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Periode Aktif</p>
            <p class="text-lg font-bold text-gray-900 mt-1">{{ $periodeLabel }}</p>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Total Pasien Hadir</p>
            <p class="text-2xl font-bold text-gray-900 mt-1">
                {{ $totalPasien }} <span class="text-xs font-medium text-gray-500">orang</span>
            </p>
            <p class="text-xs text-gray-500 mt-0.5">{{ $totalKunjungan }} kali pengambilan obat</p>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Total Butir Obat Diberikan</p>
            <p class="text-2xl font-bold text-gray-900 mt-1">
                {{ number_format($totalButirObat, 0, ',', '.') }} <span class="text-xs font-medium text-gray-500">butir / unit</span>
            </p>
            <p class="text-xs text-gray-500 mt-0.5">Dari seluruh resep periode ini</p>
        </div>
    </div>

    <!-- Tabel Register Pasien Rujuk Balik -->
    <div class="bg-white border border-gray-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-gray-900">Register Pengambilan Obat PRB</h2>
                <p class="text-xs text-gray-500 mt-0.5">
                    Periode: {{ $periodeLabel }}
                </p>
            </div>
            <span class="text-xs font-medium text-gray-500">
                {{ $riwayatList->total() }} data
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left text-xs">
                <thead class="bg-gray-50 text-gray-600 font-semibold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th scope="col" class="py-3 px-3 text-center w-12">No</th>
                        <th scope="col" class="py-3 px-3 text-center w-24">Tgl</th>
                        <th scope="col" class="py-3 px-4 min-w-[180px]">Pasien</th>
                        <th scope="col" class="py-3 px-4 min-w-[160px]">Diagnosa</th>
                        <th scope="col" class="py-3 px-4 min-w-[300px]">Obat & Signa</th>
                        <th scope="col" class="py-3 px-4 min-w-[180px]">Alamat / No. HP</th>
                        <th scope="col" class="py-3 px-3 text-center w-16">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($riwayatList as $index => $r)
                        @php
                            $pasien = $r->pasienPrb?->pasien;
                            $rowNum = $riwayatList->firstItem() ? $riwayatList->firstItem() + $index : $index + 1;
                        @endphp
                        <tr class="hover:bg-gray-50 transition-colors">
                            <!-- No -->
                            <td class="py-3.5 px-3 text-center text-gray-500 font-mono align-top">
                                {{ $rowNum }}
                            </td>

                            <!-- Tgl -->
                            <td class="py-3.5 px-3 text-center font-mono align-top whitespace-nowrap">
                                <span class="font-medium text-gray-800 block">
                                    {{ $r->tanggal_diambil ? $r->tanggal_diambil->format('d/m/y') : '-' }}
                                </span>
                                <span class="text-[11px] text-gray-400 block">
                                    {{ $r->tanggal_diambil ? $r->tanggal_diambil->translatedFormat('D') : '' }}
                                </span>
                            </td>

                            <!-- Pasien -->
                            <td class="py-3.5 px-4 align-top">
                                <div class="font-semibold text-gray-900 text-sm leading-snug">
                                    {{ $pasien?->nama ?? 'Pasien Tidak Ditemukan' }}
                                </div>
                                <div class="mt-0.5 text-xs font-mono text-gray-500">
                                    {{ $pasien?->no_bpjs ?: ($pasien?->nik ?: '-') }}
                                </div>
                                @if($r->catatan)
                                    <div class="mt-1 text-[11px] text-amber-700">
                                        Catatan: {{ $r->catatan }}
                                    </div>
                                @endif
                            </td>

                            <!-- Diagnosa -->
                            <td class="py-3.5 px-4 align-top text-xs text-gray-700 leading-snug">
                                {{ $r->pasienPrb?->diagnosa ?: '-' }}
                            </td>

                            <!-- Obat & Signa -->
                            <td class="py-3.5 px-4 align-top">
                                @if($r->obatPrb->count() > 0)
                                    <div class="space-y-1.5">
                                        @foreach($r->obatPrb as $obat)
                                            <div class="flex items-baseline justify-between gap-3 border-b border-gray-100 pb-1 last:border-0 last:pb-0">
                                                <div class="min-w-0">
                                                    <span class="font-medium text-gray-900 text-xs">{{ $obat->nama_obat }}</span>
                                                    @if($obat->kategori !== 'prb')
                                                        <span class="ms-1 text-[10px] font-medium text-gray-500">[Non-PRB]</span>
                                                    @endif
                                                    @if($obat->status_pemberian === 'kosong' && $obat->jumlah_kurang)
                                                        <div class="text-[11px] font-semibold text-red-600">
                                                            Hutang pasien: {{ $obat->jumlah_kurang }}
                                                        </div>
                                                    @endif
                                                </div>
                                                <div class="shrink-0 whitespace-nowrap font-mono text-[11px] text-gray-600">
                                                    <span>{{ $obat->signa ?: '1 x 1' }}</span>
                                                    <span class="ms-1.5 font-semibold text-gray-900">({{ $obat->jumlah_obat ?? 30 }})</span>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-gray-400 text-xs">—</span>
                                @endif
                            </td>

                            <!-- Alamat / No. HP -->
                            <td class="py-3.5 px-4 align-top">
                                <div class="text-xs text-gray-800 leading-snug">
                                    {{ $pasien?->alamat ?: '-' }}
                                </div>
                                @if($pasien?->no_hp)
                                    <div class="mt-0.5 font-mono text-[11px] text-gray-500">
                                        {{ $pasien->no_hp }}
                                    </div>
                                @endif
                            </td>

                            <!-- Aksi -->
                            <td class="py-3.5 px-3 text-center align-top">
                                <div class="flex items-center justify-center gap-1">
                                    <a href="{{ route('admin.prb.show', $r->pasien_prb_id) }}" class="p-1.5 text-gray-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="Lihat Detail Pasien">
                                        <svg class="size-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                    </a>
                                    <a href="{{ route('admin.prb.riwayat.edit', $r->id) }}" class="p-1.5 text-gray-400 hover:text-gray-800 hover:bg-gray-100 rounded-lg transition-colors" title="Edit Riwayat Resep">
                                        <svg class="size-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Zm0 0L19.5 7.125" />
                                        </svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center">
                                <p class="text-sm font-semibold text-gray-800">Belum Ada Pasien Mengambil Obat</p>
                                <p class="text-xs text-gray-500 mt-1">
                                    Tidak ditemukan riwayat pengambilan obat PRB pada periode {{ $periodeLabel }}.
                                </p>
                                <div class="mt-4">
                                    <a href="{{ route('admin.prb.index') }}" class="py-2 px-3 text-xs font-semibold rounded-lg bg-white border border-gray-300 text-gray-700 hover:bg-gray-50">
                                        Buka Data Pasien PRB
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($riwayatList->total() > 0)
            <div class="p-4 border-t border-gray-200">
                {{ $riwayatList->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
(function() {
    function registerDatePickerHelper() {
        if (!window.Alpine) return;

        Alpine.data('registerPrelineDatePicker', (initialDate = '') => {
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
            for (let y = todayYear - 5; y <= todayYear + 2; y++) {
                availableYears.push(y);
            }

            return {
                isOpen: false,
                selectedDate: selected,
                todayStr: todayStr,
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
                        return 'Pilih tanggal...';
                    }
                    const p = this.selectedDate.split('-');
                    const d = parseInt(p[2], 10);
                    const m = parseInt(p[1], 10) - 1;
                    const y = p[0];
                    const mName = this.monthNames[m] ? this.monthNames[m].substring(0, 3) : p[1];
                    return d + ' ' + mName + ' ' + y;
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
                        this.currentMonth = 11;
                        this.currentYear--;
                    } else {
                        this.currentMonth--;
                    }
                    this.renderDays();
                },

                nextMonth() {
                    if (this.currentMonth === 11) {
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

                selectDay(day) {
                    this.selectedDate = this.getDateStr(day);
                    this.isOpen = false;
                },

                selectToday() {
                    this.currentYear = todayYear;
                    this.currentMonth = today.getMonth();
                    this.renderDays();
                    this.selectedDate = this.todayStr;
                    this.isOpen = false;
                }
            };
        });
    }

    if (window.Alpine) {
        registerDatePickerHelper();
    } else {
        document.addEventListener('alpine:init', registerDatePickerHelper);
    }
})();
</script>
@endpush

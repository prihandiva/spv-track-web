@props(['action', 'resetUrl', 'tabs' => null, 'activeTab' => null, 'search' => ''])

<div x-data="{ mode: '{{ request('mode', 'all') }}' }" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 sm:p-5 space-y-4">
    <form method="GET" action="{{ $action }}" class="space-y-4">
        @if($activeTab !== null)
            <input type="hidden" name="tab" value="{{ $activeTab }}">
        @endif

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-1.5 p-1 bg-slate-100 rounded-xl overflow-x-auto max-w-full">
                @foreach(['all' => 'Semua', 'harian' => 'Harian', 'mingguan' => 'Mingguan', 'bulanan' => 'Bulanan', 'tahunan' => 'Tahunan', 'range' => 'Rentang Tanggal'] as $mKey => $mLbl)
                    <label class="cursor-pointer">
                        <input type="radio" name="mode" value="{{ $mKey }}" x-model="mode" class="sr-only">
                        <span class="inline-block px-3 py-1.5 rounded-lg text-xs font-bold transition-all whitespace-nowrap"
                              :class="mode === '{{ $mKey }}' ? 'bg-white text-spv-blue shadow-sm' : 'text-slate-600 hover:text-slate-900'">
                            {{ $mLbl }}
                        </span>
                    </label>
                @endforeach
            </div>

            @if($tabs)
                <div class="flex flex-wrap gap-1.5 bg-slate-100 p-1 rounded-xl text-xs font-semibold">
                    @foreach($tabs as $tKey => $tLbl)
                        <a href="{{ route(Route::currentRouteName(), array_merge(request()->query(), ['tab' => $tKey])) }}"
                           class="px-3 py-1.5 rounded-lg {{ $activeTab === $tKey ? 'bg-white text-spv-blue shadow-sm' : 'text-slate-600' }}">
                            {{ $tLbl }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 pt-2 border-t border-slate-100 items-end">
            <div x-show="mode === 'harian'" class="space-y-1">
                <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Tanggal</label>
                <input type="date" name="date" value="{{ request('date', now('Asia/Jakarta')->toDateString()) }}"
                       class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
            </div>

            <div x-show="mode === 'mingguan' || mode === 'range'" class="space-y-1">
                <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ request('start_date', now('Asia/Jakarta')->startOfWeek()->toDateString()) }}"
                       class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
            </div>

            <div x-show="mode === 'mingguan' || mode === 'range'" class="space-y-1">
                <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ request('end_date', now('Asia/Jakarta')->endOfWeek()->toDateString()) }}"
                       class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
            </div>

            <div x-show="mode === 'bulanan'" class="space-y-1">
                <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Bulan</label>
                <select name="month" class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                    @foreach([1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'] as $mNum => $mName)
                        <option value="{{ $mNum }}" @selected((int) request('month', now('Asia/Jakarta')->month) === $mNum)>{{ $mName }}</option>
                    @endforeach
                </select>
            </div>

            <div x-show="mode === 'bulanan' || mode === 'tahunan'" class="space-y-1">
                <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Tahun</label>
                <select name="year" class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                    @for($y = now('Asia/Jakarta')->year; $y >= now('Asia/Jakarta')->year - 4; $y--)
                        <option value="{{ $y }}" @selected((int) request('year', now('Asia/Jakarta')->year) === $y)>Tahun {{ $y }}</option>
                    @endfor
                </select>
            </div>

            <div class="space-y-1">
                <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Kata Kunci</label>
                <input type="text" name="search" value="{{ $search }}" placeholder="Nopol, Driver, Barang, Dokumen..."
                       class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 uppercase">
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="px-4 py-2 rounded-xl bg-spv-blue hover:bg-blue-800 text-white text-xs font-bold shadow-sm transition-all">
                    Terapkan Filter
                </button>
                <a href="{{ $resetUrl }}" class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-semibold">
                    Reset
                </a>
            </div>
        </div>
    </form>
</div>

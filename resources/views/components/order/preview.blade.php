@php
    $stats = ['total_active' => 12, 'waiting_pickup' => 5, 'completed_today' => 8, 'total_month' => 128];
    $orders = collect([
        ['A7K2', '10:45', 'Raka Putra', 'Apple', 'iPhone 13', 'Layar retak', null, 'received'],
        ['B9F4', '10:20', 'Maya Sari', 'Samsung', 'Galaxy S23', 'Baterai cepat habis', 'Dimas', 'in_progress'],
        ['C3N8', '09:30', 'Fajar Adi', 'Xiaomi', 'Redmi Note 12', 'Kamera buram', 'Nadia', 'ready_for_pickup'],
        ['D2R6', '08:15', 'Ayu Lestari', 'OPPO', 'Reno 11', 'Tidak bisa mengisi daya', 'Dimas', 'completed'],
    ])->map(function (array $row): object {
        [$code, $time, $customer, $brand, $model, $complaints, $technician, $status] = $row;

        return (object) [
            'order_number' => 'ORD-'.now()->format('ymd').'-'.$code,
            'created_at' => today()->setTimeFromTimeString($time),
            'customer' => (object) ['name' => $customer],
            'device' => (object) compact('brand', 'model'),
            'complaints' => $complaints,
            'technician' => $technician ? (object) ['name' => $technician] : null,
            'status' => $status,
        ];
    });
    $searchIndex = $orders->map(fn (object $order): array => [
        'status' => $order->status,
        'text' => strtolower(implode(' ', [$order->order_number, $order->customer->name, $order->device->brand, $order->device->model, $order->complaints, $order->technician?->name])),
    ]);
@endphp

<div class="relative mx-auto mt-12 max-w-[1080px] rounded-[26px] border border-white bg-white/50 p-1.5 shadow-[0_24px_70px_-25px_#2457ae45] sm:mt-16 sm:p-3">
    <div class="space-y-4 rounded-[19px] border border-[#d8e4fa] bg-slate-50 p-3 text-left text-slate-800 sm:space-y-5 sm:p-6"
        x-data="{
            search: '', status: '', rows: @js($searchIndex),
            matches(index) {
                const row = this.rows[index];
                return (!this.status || row.status === this.status) && row.text.includes(this.search.trim().toLowerCase());
            }
        }">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-bold tracking-tight text-slate-900 sm:text-2xl">Antrean &amp; Riwayat Order Servis</h2>
            <span class="rounded-lg bg-blue-100 px-3 py-1.5 text-xs font-semibold text-primary-700">Data contoh</span>
        </div>
        <x-order.summary :stats="$stats" compact />
        <div class="flex flex-col justify-between gap-3 rounded-2xl border border-slate-200/80 bg-white p-3 shadow-2xs sm:flex-row sm:p-4">
            <div class="relative w-full sm:max-w-md">
                <i data-lucide="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400"></i>
                <input type="search" x-model="search" autocomplete="off" aria-label="Cari order contoh" placeholder="Cari nota, pelanggan, atau HP..."
                    class="block w-full rounded-xl border border-slate-200 py-3 pr-3 pl-10 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden">
            </div>
            <select aria-label="Filter status order contoh" x-model="status" class="cursor-pointer rounded-lg border border-slate-200 bg-white px-3 py-3 text-sm font-medium text-slate-700 focus:outline-primary-600">
                <option value="">Semua Status</option>
                <option value="received">Menunggu Diagnosa</option>
                <option value="in_progress">Dalam Pengerjaan</option>
                <option value="ready_for_pickup">Siap Diambil</option>
                <option value="completed">Selesai</option>
            </select>
        </div>
        <x-order.queue :orders="$orders" />
        <div x-show="!rows.some((row, index) => matches(index))" x-cloak class="py-4 text-center text-sm text-slate-500">
            Tidak ada order yang cocok.
            <button type="button" class="cursor-pointer rounded-lg px-2 py-1 font-semibold text-primary-600" @click="search = ''; status = ''">Hapus filter</button>
        </div>
    </div>
</div>

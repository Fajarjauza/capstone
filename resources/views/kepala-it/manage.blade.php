<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Manage Laporan: ') }} #{{ $report->id }} - {{ ucfirst($report->kategori) }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Card 1: Detail Laporan -->
            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg">
                <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Detail Laporan Awal</h3>
                </div>
                <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-4">
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Pelapor</p>
                            <p class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $report->nama_pelapor }} ({{ $report->reporter->email }})</p>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Tanggal Pengajuan</p>
                            <p class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ \Carbon\Carbon::parse($report->tanggal_pengajuan)->isoFormat('dddd, D MMMM YYYY, HH:mm') }}</p>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Deskripsi Masalah</p>
                            <p class="mt-1 text-sm text-gray-900 dark:text-gray-100 whitespace-pre-wrap">{{ $report->deskripsi_pengajuan }}</p>
                        </div>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-2">Foto Kerusakan Awal</p>
                        @php
                            $fotoAwalUrl = $report->foto_awal && Storage::disk('public')->exists($report->foto_awal) ? Storage::disk('public')->url($report->foto_awal) : null;
                        @endphp
                        @if($fotoAwalUrl)
                            <img src="{{ $fotoAwalUrl }}" alt="Foto Kerusakan Awal" class="mt-2 rounded-lg max-h-64 border dark:border-gray-700 open-image-modal cursor-pointer" />
                        @else
                            <div class="mt-2 h-40 rounded-lg border border-dashed border-gray-300 dark:border-gray-700 flex items-center justify-center text-sm text-gray-500">Tidak ada foto kerusakan awal</div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Card 2: Status & Tindakan -->
            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg">
                <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Status & Tindakan</h3>
                </div>
                <div class="p-6">
                    <div class="mb-6">
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Status Saat Ini</p>
                        <div class="mt-1"><x-status-badge :status="$report->status" /></div>
                    </div>

                    @if($report->complaint_note)
                        <div class="p-4 mb-6 bg-red-50 dark:bg-red-900/30 rounded-lg border border-red-200 dark:border-red-800">
                            <p class="text-sm font-bold text-red-900 dark:text-red-300">Alasan Komplain dari Pelapor:</p>
                            <p class="mt-1 text-sm text-red-700 dark:text-red-400 whitespace-pre-wrap">{{ $report->complaint_note }}</p>
                        </div>
                    @endif

                    @php
                        $canManage = in_array($report->status, ['pending', 'hold', 'complain']);
                    @endphp

                    @if ($canManage)
                        <form method="POST" action="{{ route('kepala.report.update', $report) }}">
                            @csrf
                            <div class="space-y-6">
                                <div>
                                    <x-input-label for="status" :value="__('Ubah Status Laporan')" />
                                    <select id="status" name="status" class="mt-2 block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                                        <option value="accepted" {{ in_array($report->status, ['accepted', 'complain']) ? 'selected' : '' }}>Accept (Tugaskan/Ulangi)</option>
                                        <option value="hold" {{ $report->status == 'hold' ? 'selected' : '' }}>Hold</option>
                                        <option value="rejected" {{ $report->status == 'rejected' ? 'selected' : '' }}>Reject</option>
                                    </select>
                                </div>
                                <div>
                                    <x-input-label for="assigned_technician_id" :value="__('Tugaskan ke Teknisi')" />
                                    <select id="assigned_technician_id" name="assigned_technician_id" class="mt-2 block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        <option value="">Pilih Teknisi</option>
                                        @foreach ($technicians as $teknisi)
                                            <option value="{{ $teknisi->id }}" {{ $report->assigned_technician_id == $teknisi->id ? 'selected' : '' }}>
                                                {{ $teknisi->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Wajib diisi jika status "Accept".</p>
                                </div>
                                <div>
                                    <x-input-label for="status_note" :value="__('Catatan (Alasan Reject/Hold)')" />
                                    <textarea id="status_note" name="status_note" rows="4" class="mt-2 block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('status_note', $report->status_note) }}</textarea>
                                </div>
                            </div>
                            <div class="flex items-center justify-end gap-3 mt-8">
                                <a href="{{ route('kepala.dashboard') }}" class="text-sm text-gray-600 dark:text-gray-400 hover:underline">Batal</a>
                                <x-primary-button>{{ __('Update Laporan') }}</x-primary-button>
                            </div>
                        </form>
                    @else
                        <div class="space-y-4">
                            @if ($report->assigned_technician_id)
                                <div>
                                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Teknisi yang Ditugaskan</p>
                                    <p class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $report->technician->name ?? 'N/A' }}</p>
                                </div>
                            @endif
                            @if ($report->status_note)
                                <div>
                                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Catatan dari Anda</p>
                                    <p class="mt-1 text-sm text-gray-900 dark:text-gray-100 whitespace-pre-wrap">{{ $report->status_note }}</p>
                                </div>
                            @endif
                            <p class="text-sm text-gray-500 dark:text-gray-400">Laporan ini sedang dalam proses atau sudah selesai dan tidak dapat diubah lagi dari halaman ini.</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Card 3: Hasil Penyelesaian -->
            @if($report->resolution)
            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg">
                <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Hasil Penyelesaian Teknisi</h3>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Waktu Mulai Pengerjaan</p>
                            <p class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $report->start_time ? \Carbon\Carbon::parse($report->start_time)->isoFormat('dddd, D MMMM YYYY, HH:mm') : '-' }}</p>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Waktu Selesai Pengerjaan</p>
                            <p class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $report->end_time ? \Carbon\Carbon::parse($report->end_time)->isoFormat('dddd, D MMMM YYYY, HH:mm') : '-' }}</p>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Durasi Pengerjaan</p>
                            <p class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $report->duration_minutes ? $report->duration_minutes . ' Menit' : '-' }}</p>
                        </div>
                    </div>
                    <div class="mb-6">
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Ringkasan Pekerjaan</p>
                        <div class="mt-2 p-4 bg-gray-50 dark:bg-gray-900/50 rounded-lg border dark:border-gray-700 text-sm text-gray-900 dark:text-gray-100">
                            @if ($report->resolution->barang)
                                <p><strong>Barang:</strong> {{ $report->resolution->barang }} (Jumlah: {{ $report->resolution->qty ?? 1 }})</p>
                            @endif
                            <p class="mt-2 whitespace-pre-wrap">{{ $report->resolution->deskripsi_pekerjaan ?? 'N/A' }}</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-2">Foto Sebelum</p>
                            @php
                                $beforeUrl = $report->resolution->foto_before && Storage::disk('public')->exists($report->resolution->foto_before) ? Storage::disk('public')->url($report->resolution->foto_before) : null;
                            @endphp
                            @if($beforeUrl)
                                <img src="{{ $beforeUrl }}" alt="Foto Sebelum" class="mt-2 rounded-lg border dark:border-gray-700 max-h-96 open-image-modal cursor-pointer" />
                            @else
                                <div class="mt-2 h-48 rounded-lg border border-dashed border-gray-300 dark:border-gray-700 flex items-center justify-center text-sm text-gray-500">Tidak ada foto</div>
                            @endif
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-2">Foto Sesudah</p>
                            @php
                                $afterUrl = $report->resolution->foto_after && Storage::disk('public')->exists($report->resolution->foto_after) ? Storage::disk('public')->url($report->resolution->foto_after) : null;
                            @endphp
                            @if($afterUrl)
                                <img src="{{ $afterUrl }}" alt="Foto Sesudah" class="mt-2 rounded-lg border dark:border-gray-700 max-h-96 open-image-modal cursor-pointer" />
                            @else
                                <div class="mt-2 h-48 rounded-lg border border-dashed border-gray-300 dark:border-gray-700 flex items-center justify-center text-sm text-gray-500">Tidak ada foto</div>
                            @endif
                        </div>
                    </div>
                    @if($report->resolution->rating)
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Rating dari Pelapor</p>
                            <div class="mt-2 flex items-center gap-1">
                                @for($i = 1; $i <= 5; $i++)
                                    <svg class="w-5 h-5 {{ $i <= $report->resolution->rating ? 'text-yellow-400' : 'text-gray-300 dark:text-gray-600' }}" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                    </svg>
                                @endfor
                                <span class="ml-2 text-sm text-gray-600 dark:text-gray-400">({{ $report->resolution->rating }} dari 5)</span>
                            </div>
                            @if($report->resolution->rating_feedback)
                                <p class="mt-2 text-sm text-gray-700 dark:text-gray-300 italic">"{{ $report->resolution->rating_feedback }}"</p>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
            @endif

            <div class="flex justify-start p-6">
                <a href="{{ route('kepala.dashboard') }}" class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg font-medium text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-600 transition">
                    &larr; Kembali ke Dashboard
                </a>
            </div>

        </div>
    </div>

    <!-- Image Modal -->
    <div id="imageModal" class="fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-50 hidden">
        <div class="relative p-4 max-w-3xl max-h-full">
            <button id="closeImageModal" class="absolute top-2 right-2 text-white text-3xl font-bold">&times;</button>
            <img id="modalImage" src="" alt="Enlarged Image" class="max-w-full max-h-[90vh] object-contain">
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const imageModal = document.getElementById('imageModal');
            if (imageModal) {
                const modalImage = document.getElementById('modalImage');
                const closeImageModal = document.getElementById('closeImageModal');

                document.querySelectorAll('.open-image-modal').forEach(img => {
                    img.addEventListener('click', function(e) {
                        e.preventDefault();
                        modalImage.src = this.src;
                        imageModal.classList.remove('hidden');
                    });
                });

                closeImageModal.addEventListener('click', function() {
                    imageModal.classList.add('hidden');
                    modalImage.src = '';
                });

                imageModal.addEventListener('click', function(e) {
                    if (e.target === imageModal) {
                        imageModal.classList.add('hidden');
                        modalImage.src = '';
                    }
                });
            }
        });
    </script>
</x-app-layout>
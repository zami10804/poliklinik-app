<a href="{{ route('admin.export', ['jenis' => $jenis, 'format' => 'excel']) }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl transition">
    <i class="fas fa-file-excel text-sm"></i> Excel
</a>
<a href="{{ route('admin.export', ['jenis' => $jenis, 'format' => 'pdf']) }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-red-600 hover:bg-red-700 text-white text-sm font-semibold rounded-xl transition">
    <i class="fas fa-file-pdf text-sm"></i> PDF
</a>
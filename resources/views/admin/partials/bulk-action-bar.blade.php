<div id="bulkActionBar" class="alert alert-light border border-danger-subtle shadow-sm d-none align-items-center justify-content-between flex-wrap gap-2 py-2 px-3 mb-3">
    <div class="d-flex align-items-center gap-2">
        <span class="badge bg-danger rounded-pill px-3 py-2" id="bulkSelectedCount">0</span>
        <span class="fw-semibold text-dark small">{{ $entityLabel ?? 'data' }} dipilih</span>
    </div>

    <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn btn-sm btn-outline-secondary" id="bulkClearSelection">
            <i class="bi bi-x-lg me-1"></i> Batalkan Pilihan
        </button>

        <form action="{{ $action }}" method="POST" id="bulkDeleteForm" data-entity-label="{{ $entityLabel ?? 'data' }}" class="d-inline">
            @csrf
            @method('DELETE')
            <div id="bulkDeleteInputs"></div>
            <button type="submit" class="btn btn-sm btn-danger">
                <i class="bi bi-trash-fill me-1"></i> Hapus Terpilih
            </button>
        </form>
    </div>
</div>

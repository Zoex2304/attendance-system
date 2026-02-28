
<div class="modal fade" id="deleteConfirmModal" tabindex="-1" role="dialog" aria-labelledby="deleteConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-top" role="document">
        <div class="modal-content elegant-modal shadow-sm">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-semibold" id="deleteConfirmModalLabel">Confirm Deletion</h5>
                <button type="button" class="btn-close" data-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p id="deleteConfirmText">Are you sure you want to delete this schedule? This action cannot be undone.</p>
                <div class="elegant-alert d-flex align-items-start mt-3">
                    <i class="fas fa-exclamation-triangle me-3 text-warning mt-1"></i>
                    <span>This will permanently delete the item and all its associated data.</span>
                </div>
            </div>
            <div class="modal-footer border-0 d-flex justify-content-end">
                <button type="button" class="btn elegant-btn-secondary me-2" data-dismiss="modal">Cancel</button>
                <a href="#" id="deleteConfirmBtn" class="btn elegant-btn-danger">Delete</a>
            </div>
        </div>
    </div>
</div>

<style>
    

    .elegant-modal {
        border-radius: 12px;
        background-color: #ffffff;
        transition: all 0.25s ease-in-out;
    }

    .modal-header {
        padding: 24px 24px 0 24px;
        background-color: transparent;
    }

    .modal-body {
        padding: 16px 24px;
        font-size: 15px;
        color: #333;
    }

    .modal-footer {
        padding: 0 24px 24px 24px;
    }

    .btn-close {
        background: transparent;
        border: none;
        font-size: 1.25rem;
        color: #999;
    }

    .btn-close:hover {
        color: #333;
    }

    .elegant-alert {
        background-color: #fff3cd;
        border-left: 4px solid #ffc107;
        border-radius: 6px;
        padding: 12px;
        font-size: 14px;
    }

    .elegant-btn-secondary {
        background-color: #f4f4f5;
        border: none;
        color: #333;
        border-radius: 6px;
        padding: 8px 16px;
        font-weight: 500;
    }

    .elegant-btn-secondary:hover {
        background-color: #e4e4e7;
    }

    .elegant-btn-danger {
        background-color: #ef4444;
        border: none;
        color: white;
        border-radius: 6px;
        padding: 8px 16px;
        font-weight: 500;
    }

    .elegant-btn-danger:hover {
        background-color: #dc2626;
    }

    .modal-dialog-top {
        margin-top: 60px;
    }

    @media (max-width: 576px) {
        .modal-dialog-top {
            margin-top: 20px;
        }
    }
</style>

<script>
    function showDeleteConfirmation(deleteUrl, itemName = 'item') {
        // Update teks dalam modal dengan nama item
        document.getElementById('deleteConfirmText').textContent =
            `Are you sure you want to delete this ${itemName}? This action cannot be undone.`;

        // Atur tautan tombol Delete
        document.getElementById('deleteConfirmBtn').setAttribute('href', deleteUrl);

        // Tampilkan modal
        $('#deleteConfirmModal').modal('show');

        // Tambahkan event untuk tombol cancel dan tombol close (×)
        $('.modal-footer button[data-dismiss="modal"], .btn-close').on('click', function() {
            $('#deleteConfirmModal').modal('hide');
        });

        // Tutup modal saat klik di luar kontennya
        $('#deleteConfirmModal').on('click', function(e) {
            if ($(e.target).hasClass('modal')) {
                $('#deleteConfirmModal').modal('hide');
            }
        });

        return false; // Cegah default link behavior
    }

    // Inisialisasi saat dokumen siap
    $(document).ready(function() {
        $('#deleteConfirmModal').on('hidden.bs.modal', function() {
            // Reset jika perlu
            $('#deleteConfirmText').text('Are you sure you want to delete this schedule? This action cannot be undone.');
            $('#deleteConfirmBtn').attr('href', '#');
        });
    });
</script>
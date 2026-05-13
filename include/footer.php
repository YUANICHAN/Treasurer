    </main>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteConfirmModal" class="modal-overlay fixed inset-0 bg-black/40 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="modal-box bg-white rounded-3xl w-full max-w-md shadow-2xl overflow-hidden">
        <div class="px-6 py-5 border-b border-stone-100">
            <h3 class="font-display text-xl text-stone-900">Confirm Delete</h3>
            <p class="text-xs text-stone-400 mt-1">This action cannot be undone.</p>
        </div>
        <div class="px-6 py-4">
            <p id="deleteConfirmMessage" class="text-sm text-stone-600"></p>
        </div>
        <div class="px-6 py-4 border-t border-stone-100 flex justify-end gap-2">
            <button onclick="closeDeleteModal()" class="btn-light">Cancel</button>
            <button onclick="confirmDeleteAction()" class="btn-danger">Delete</button>
        </div>
    </div>
</div>

<script src="../assets/js/main.js"></script>
<script>
let deleteConfirmUrl = '';

function openDeleteModal(message, url) {
    deleteConfirmUrl = url;
    document.getElementById('deleteConfirmMessage').textContent = message;
    document.getElementById('deleteConfirmModal').classList.remove('hidden');
    document.getElementById('deleteConfirmModal').classList.add('flex');
}

function closeDeleteModal() {
    document.getElementById('deleteConfirmModal').classList.add('hidden');
    document.getElementById('deleteConfirmModal').classList.remove('flex');
    deleteConfirmUrl = '';
}

function confirmDeleteAction() {
    if (deleteConfirmUrl) {
        window.location.href = deleteConfirmUrl;
    }
}

// Close modal on Escape key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeDeleteModal();
    }
});
</script>
</body>
</html>

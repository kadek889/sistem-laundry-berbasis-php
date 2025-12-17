<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Auto hide alerts
setTimeout(function() {
    document.querySelectorAll('.alert').forEach(function(alert) {
        new bootstrap.Alert(alert).close();
    });
}, 5000);

// Confirm delete
function confirmDelete(message) {
    return confirm(message || 'Yakin ingin menghapus data ini?');
}

// Format rupiah
function formatRupiah(angka) {
    return 'Rp ' + angka.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}
</script>
</body>
</html>

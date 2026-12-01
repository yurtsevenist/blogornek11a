    <footer class="app-footer">
        <div class="float-end d-none d-sm-inline">Yazıhane içerik yönetimi</div>
        <strong>© {{ date('Y') }} Yazıhane.</strong> Tüm hakları saklıdır.
    </footer>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/2.1.4/toastr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.25/dist/sweetalert2.all.min.js"></script>
<script>
    document.addEventListener('submit', function (event) {
        const form = event.target.closest('form[data-swal-confirm]');
        if (!form || form.dataset.confirmed === 'true') return;

        const confirmation = {
            'delete-post': {
                title: 'Yazı silinsin mi?',
                message: form.dataset.swalMessage,
                confirmText: 'Evet, sil'
            },
            'delete-log': {
                title: 'Hata kaydı silinsin mi?',
                message: form.dataset.swalMessage,
                confirmText: 'Evet, sil'
            }
        }[form.dataset.swalConfirm];
        if (!confirmation) return;

        event.preventDefault();
        Swal.fire({
            title: confirmation.title,
            text: confirmation.message,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: confirmation.confirmText,
            cancelButtonText: 'Vazgeç',
            confirmButtonColor: '#dc3545',
            reverseButtons: true,
            focusCancel: true
        }).then(function (result) {
            if (result.isConfirmed) {
                form.dataset.confirmed = 'true';
                HTMLFormElement.prototype.submit.call(form);
            }
        });
    });
</script>
@if (session('toast'))
    <script>
        toastr.options = { closeButton: true, progressBar: true, positionClass: 'toast-top-right', timeOut: 4500 };
        toastr.success(@json(session('toast')));
    </script>
@endif
@stack('scripts')
<script src="{{ asset('admintema/js/adminlte.min.js') }}"></script>
</body>
</html>

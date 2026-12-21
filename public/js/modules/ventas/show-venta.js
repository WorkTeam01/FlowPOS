document.addEventListener('DOMContentLoaded', function () {
    const btnAnular = document.querySelector('.btn-anular-venta');

    if (btnAnular) {
        btnAnular.addEventListener('click', function () {
            const ventaId = this.dataset.id;
            const nombreVenta = this.dataset.nombre;

            Swal.fire({
                titleText: `¿Anular ${nombreVenta}?`,
                text: "Esta acción restaurará el stock de los productos y no se puede deshacer.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: getComputedStyle(document.documentElement).getPropertyValue('--swal-danger').trim() || '#d33',
                cancelButtonColor: getComputedStyle(document.documentElement).getPropertyValue('--swal-cancel').trim() || '#6c757d',
                confirmButtonText: 'Sí, anular',
                cancelButtonText: 'Cancelar',
                input: 'textarea',
                inputLabel: 'Motivo de la anulación',
                inputPlaceholder: 'Escriba por qué se anula esta venta',
                inputAttributes: { maxlength: 255, 'aria-label': 'Motivo de la anulación' },
                inputValidator: (valor) => {
                    if (!valor || !valor.trim()) {
                        return 'Debe indicar el motivo de la anulación.';
                    }
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    submitCsrfForm(`${baseUrl}controllers/ventas/anular_venta.php`, {
                        id: ventaId,
                        motivo: result.value.trim()
                    });
                }
            });
        });
    }
});

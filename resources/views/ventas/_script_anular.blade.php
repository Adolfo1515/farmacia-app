{{-- Anulacion de venta (RF-019). Lo usan el detalle y el listado: formularios con la clase form-anular y data-folio --}}
<script>
    $(function () {
        // Para anular se pide el motivo, que queda en la venta y en la bitacora
        $(document).on('submit', '.form-anular', function (e) {
            e.preventDefault();

            const form = this;

            Swal.fire({
                title: 'Anular venta folio N° ' + $(form).data('folio'),
                text: 'Las unidades volverán a sus lotes de origen. Esta acción no se puede deshacer.',
                icon: 'warning',
                input: 'text',
                inputPlaceholder: 'Motivo de la anulación',
                inputAttributes: { maxlength: 255 },
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Anular venta',
                cancelButtonText: 'Cancelar',
                inputValidator: (valor) => {
                    if (!valor || !valor.trim()) {
                        return 'Debe indicar el motivo.';
                    }
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    $(form).find('input[name="motivo"]').val(result.value.trim());
                    form.submit();
                }
            });
        });
    });
</script>

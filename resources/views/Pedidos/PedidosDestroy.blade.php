<div class="modal fade" id="modal-eliminar" tabindex="-1" aria-labelledby="anular-venta-titulo" aria-describedby="anular-venta-mensaje">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
                        <h2 class="modal-title fs-5" id="anular-venta-titulo">Anular venta</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
            <div class="modal-body">
                <p id="anular-venta-mensaje" class="mb-0">¿Quieres anular esta venta?</p>
            </div>
            <form id="formdelete" method="POST">
                @csrf @method("delete")
                <div class="modal-footer">
                   
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                   
                    <button type="submit" class="btn btn-danger">
                        Anular venta
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

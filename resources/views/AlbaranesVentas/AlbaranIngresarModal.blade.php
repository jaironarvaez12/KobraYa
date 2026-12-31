<!-- Modal Add Event -->
        <div class="modal fade" id="exampleModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog modal-dialog-centered">
                <div class="modal-content radius-16 bg-base">
                    <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
                        <h1 class="modal-title fs-5" id="exampleModalLabel">Confirmar Accion</h1>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body ">
                         <form action="{{ route('albaranesingresarventa',$albaran->id_albaran_venta) }}" method="POST">
                            @csrf
                           
                            <h5>Se restara la cantidad de los articulos a el inventario.</h5>
                            <br>
                            <p><span class="font-weight-bold">NOTA:</span> AL VALIDAR SE CERRARA EL ALBARAN.</p>
                    
                            <div class="modal-footer">
                                <div class="d-flex align-items-center justify-content-center gap-3 mt-24">
                                    <button type="button" class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-40 py-11 radius-8" data-bs-dismiss="modal" >Cerrar</button>

                                    <button type="submit" class="btn btn-primary border border-primary-600 text-md px-24 py-12 radius-8" OnClick="CapturarDatosTabla()"> 
                                        Guardar
                                    </button>
                                </div>
                            </div>
                               
                        </form>
                    </div>
                </div>
            </div>
        </div>
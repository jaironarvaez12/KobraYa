//OBTENER DATOS DE LA TABLA 
function CapturarDatosTabla()
{
    let lista_articulos = [];
    
    document.querySelectorAll('#tabla_articulos tbody tr').forEach(function(e){
        let fila = {
            
            id_pedido: e.querySelector('#id_pedido').innerText,
            fecha_creacion: e.querySelector('#fecha_creacion').innerText,
            id_articulo: e.querySelector('#id_articulo').innerText,
            precio: e.querySelector('#precio').innerText,
            cantidad: e.querySelector('#cantidad').innerText,
            total: e.querySelector('#total').innerText,
           
       
           
        };

       lista_articulos.push(fila);
    });

    
    $('#datos_articulos').val(JSON.stringify(lista_articulos)); //PASA DATOS DE LA TABLA A CAMPO OCULTO APRA ENVIAR POR POST
     console.log(lista_articulos);

   
    return lista_articulos;

}


//OBTENER DATOS DE LA TABLA 
function CapturarDatosTablaVentas()
{
    let lista_articulos = [];
    
    document.querySelectorAll('#tabla_articulos tbody tr').forEach(function(e){
        let fila = {
            
            id_venta: e.querySelector('#id_venta').innerText,
            fecha_creacion: e.querySelector('#fecha_creacion').innerText,
            id_articulo: e.querySelector('#id_articulo').innerText,
            precio: e.querySelector('#precio').innerText,
            cantidad: e.querySelector('#cantidad').innerText,
            total: e.querySelector('#total').innerText,
           
       
           
        };

       lista_articulos.push(fila);
    });

    
    $('#datos_articulos').val(JSON.stringify(lista_articulos)); //PASA DATOS DE LA TABLA A CAMPO OCULTO APRA ENVIAR POR POST
     console.log(lista_articulos);

   
    return lista_articulos;
}
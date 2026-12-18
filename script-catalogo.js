function obtenerCarrito() {
    return JSON.parse(localStorage.getItem('carrito_eirian')) || [];
}

function guardarCarrito(carrito) {
    localStorage.setItem('carrito_eirian', JSON.stringify(carrito));
}

function agregarAlCarrito(producto) {
    var carrito = obtenerCarrito();
    var existente = carrito.find(function (item) {
        return item.id === producto.id;
    });

    if (existente) {
        if (existente.cantidad >= existente.stock) {
            alert('No hay mas stock disponible para este producto.');
            return;
        }
        existente.cantidad += 1;
    } else {
        producto.cantidad = 1;
        carrito.push(producto);
    }

    guardarCarrito(carrito);
    alert('Producto agregado al carrito.');
}

document.addEventListener('DOMContentLoaded', function () {
    var botones = document.querySelectorAll('.btn-agregar');

    botones.forEach(function (boton) {
        boton.addEventListener('click', function () {
            var producto = {
                id: parseInt(boton.dataset.id, 10),
                nombre: boton.dataset.nombre,
                precio: parseFloat(boton.dataset.precio),
                stock: parseInt(boton.dataset.stock, 10),
                imagen: boton.dataset.imagen || ''
            };

            if (producto.stock <= 0) {
                alert('Producto sin stock disponible.');
                return;
            }

            agregarAlCarrito(producto);
        });
    });
});

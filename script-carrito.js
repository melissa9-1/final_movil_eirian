var CLAVE_CARRITO = 'carrito_eirian';

function obtenerCarrito() {
    return JSON.parse(localStorage.getItem(CLAVE_CARRITO)) || [];
}

function guardarCarrito(carrito) {
    localStorage.setItem(CLAVE_CARRITO, JSON.stringify(carrito));
}

function formatoMoneda(valor) {
    return 'S/ ' + Number(valor).toFixed(2);
}

function escaparHTML(valor) {
    return String(valor)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function renderizarCarrito() {
    var contenedor = document.getElementById('lista-carrito');
    var totalElemento = document.getElementById('total-carrito');
    var carrito = obtenerCarrito();
    var total = 0;

    if (!contenedor || !totalElemento) {
        return;
    }

    contenedor.innerHTML = '';

    if (carrito.length === 0) {
        contenedor.innerHTML = '<div class="carrito-vacio"><strong>Tu carrito esta vacio.</strong><span>Agrega flores desde el catalogo para preparar tu pedido.</span></div>';
        totalElemento.textContent = formatoMoneda(0);
        return;
    }

    carrito.forEach(function (producto) {
        var subtotal = producto.precio * producto.cantidad;
        var imagenHTML = producto.imagen
            ? '<img src="' + escaparHTML(producto.imagen) + '" alt="" onerror="this.parentElement.innerHTML=\'<span>Eirian</span>\'">'
            : '<span>Eirian</span>';

        total += subtotal;

        var item = document.createElement('article');
        item.className = 'item-carrito';
        item.innerHTML = ''
            + '<div class="item-imagen">' + imagenHTML + '</div>'
            + '<div class="item-info">'
            + '<h3>' + escaparHTML(producto.nombre) + '</h3>'
            + '<p>' + formatoMoneda(producto.precio) + ' c/u</p>'
            + '<small>Stock disponible: ' + producto.stock + '</small>'
            + '</div>'
            + '<div class="cantidad">'
            + '<button type="button" data-accion="disminuir" data-id="' + producto.id + '">-</button>'
            + '<span>' + producto.cantidad + '</span>'
            + '<button type="button" data-accion="aumentar" data-id="' + producto.id + '">+</button>'
            + '</div>'
            + '<strong>' + formatoMoneda(subtotal) + '</strong>'
            + '<button type="button" class="eliminar" data-accion="eliminar" data-id="' + producto.id + '">Eliminar</button>';

        contenedor.appendChild(item);
    });

    totalElemento.textContent = formatoMoneda(total);
}

function cambiarCantidad(id, accion) {
    var carrito = obtenerCarrito();

    carrito = carrito.filter(function (producto) {
        if (producto.id !== id) {
            return true;
        }

        if (accion === 'aumentar') {
            if (producto.cantidad < producto.stock) {
                producto.cantidad += 1;
            } else {
                alert('No hay mas stock disponible.');
            }
            return true;
        }

        if (accion === 'disminuir') {
            producto.cantidad -= 1;
            return producto.cantidad > 0;
        }

        if (accion === 'eliminar') {
            return false;
        }

        return true;
    });

    guardarCarrito(carrito);
    renderizarCarrito();
}

function obtenerClienteDesdeFormulario(formulario) {
    var datos = new FormData(formulario);
    return {
        dni: datos.get('dni').trim(),
        nombre: datos.get('nombre').trim(),
        apellido: datos.get('apellido').trim(),
        email: datos.get('email').trim(),
        telefono: datos.get('telefono').trim(),
        direccion: datos.get('direccion').trim()
    };
}

document.addEventListener('DOMContentLoaded', function () {
    var lista = document.getElementById('lista-carrito');
    var vaciar = document.getElementById('vaciar-carrito');
    var formPedido = document.getElementById('form-pedido');
    var mensaje = document.getElementById('mensaje-pedido');

    if (formPedido) {
        var telefonoInput = formPedido.querySelector('input[name="telefono"]');
        if (telefonoInput) {
            telefonoInput.addEventListener('input', function () {
                this.value = this.value.replace(/\D/g, '').slice(0, 9);
            });
        }
    }

    renderizarCarrito();

    if (lista) {
        lista.addEventListener('click', function (event) {
            var boton = event.target.closest('button');
            if (!boton || !boton.dataset.accion) {
                return;
            }
            cambiarCantidad(parseInt(boton.dataset.id, 10), boton.dataset.accion);
        });
    }

    if (vaciar) {
        vaciar.addEventListener('click', function () {
            if (confirm('Deseas vaciar el carrito?')) {
                guardarCarrito([]);
                renderizarCarrito();
            }
        });
    }

    if (formPedido) {
        formPedido.addEventListener('submit', function (event) {
            event.preventDefault();
            var carrito = obtenerCarrito();
            var cliente = obtenerClienteDesdeFormulario(formPedido);

            if (!/^\d{9}$/.test(cliente.telefono)) {
                mensaje.textContent = 'El teléfono debe contener exactamente 9 dígitos.';
                mensaje.className = 'mensaje error';
                return;
            }

            if (carrito.length === 0) {
                mensaje.textContent = 'Agrega productos antes de confirmar el pedido.';
                mensaje.className = 'mensaje error';
                return;
            }

            fetch('carrito.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    cliente: obtenerClienteDesdeFormulario(formPedido),
                    carrito: carrito
                })
            })
                .then(function (respuesta) {
                    return respuesta.json();
                })
                .then(function (data) {
                    mensaje.textContent = data.mensaje;
                    mensaje.className = data.ok ? 'mensaje exito' : 'mensaje error';

                    if (data.ok) {
                        guardarCarrito([]);
                        formPedido.reset();
                        renderizarCarrito();
                    }
                })
                .catch(function () {
                    mensaje.textContent = 'No se pudo enviar el pedido.';
                    mensaje.className = 'mensaje error';
                });
        });
    }
});

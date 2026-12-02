import { enviar, pintarContador, avisar } from 'comun';

const tablaCarrito = document.querySelector('.tabla-carrito');

//pintar la respuesta
function redibujar(datos) {
  if (datos.articulos === 0) {
    location.reload();
    return;
  }
  pintarContador(datos.articulos);
  document.querySelector('[data-total]').textContent = datos.total;
  tablaCarrito.querySelectorAll('tr[data-detalle]').forEach((fila) => {
    const dato = datos.filas[fila.dataset.detalle];
    if (!dato) {
      fila.remove();
      return;
    }
    fila.querySelector('[data-subtotal]').textContent = dato.subtotal;
    const cantidad = fila.querySelector('input[name="cantidad"]');
    cantidad.value = dato.cantidad;
    const aviso = fila.querySelector('.error-campo');
    if (aviso && dato.cantidad <= Number(cantidad.max)) {
      aviso.remove();
    }
  });
}

//actualizar cantidad
async function actualizar(formulario) {
  const fila = formulario.closest('tr');
  fila.classList.add('cargando');
  const datos = await enviar(formulario);
  fila.classList.remove('cargando');
  if (!datos) return;
  redibujar(datos);
  if (!datos.ok) {
    avisar('error', datos.mensaje, formulario);
  }
}

//boton - o +
function crearPaso(texto, etiqueta) {
  const boton = document.createElement('button');
  boton.type = 'button';
  boton.className = 'boton boton-borde boton-chico paso';
  boton.textContent = texto;
  boton.setAttribute('aria-label', etiqueta);
  return boton;
}

//botones - y + de una fila
function prepararCantidad(formulario) {
  const cantidad = formulario.querySelector('input[name="cantidad"]');
  formulario.querySelector('button[type="submit"]').hidden = true;
  formulario.classList.add('con-pasos');

  const menos = crearPaso('−', 'Una pieza menos');
  const mas = crearPaso('+', 'Una pieza más');
  cantidad.before(menos);
  cantidad.after(mas);

  let espera;
  const programar = () => {
    clearTimeout(espera);
    espera = setTimeout(() => actualizar(formulario), 400);
  };
  const cambiar = (paso) => {
    const maximo = Number(cantidad.max) || Infinity;
    const valor = (parseInt(cantidad.value, 10) || 0) + paso;
    cantidad.value = Math.max(0, Math.min(maximo, valor));
    programar();
  };

  menos.addEventListener('click', () => cambiar(-1));
  mas.addEventListener('click', () => cambiar(1));
  cantidad.addEventListener('change', programar);
  formulario.addEventListener('submit', (evento) => {
    evento.preventDefault();
    clearTimeout(espera);
    actualizar(formulario);
  });
}

//quitar articulo
function prepararQuitar(formulario) {
  formulario.addEventListener('submit', async (evento) => {
    evento.preventDefault();
    const datos = await enviar(formulario);
    if (!datos) return;
    redibujar(datos);
  });
}

if (tablaCarrito) {
  tablaCarrito.querySelectorAll('form.carrito-cantidad').forEach(prepararCantidad);
  tablaCarrito.querySelectorAll('form.carrito-quitar').forEach(prepararQuitar);
}

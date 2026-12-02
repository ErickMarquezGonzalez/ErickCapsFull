//enviar formulario sin recargar
export async function enviar(formulario) {
  try {
    const respuesta = await fetch(formulario.action, {
      method: 'POST',
      body: new FormData(formulario),
      headers: { Accept: 'application/json' },
      credentials: 'same-origin',
    });
    if (!(respuesta.headers.get('Content-Type') || '').includes('application/json')) {
      throw new Error('La respuesta no es JSON');
    }
    const datos = await respuesta.json();
    if (datos.ir_a) {
      location.href = datos.ir_a;
      return null;
    }
    return datos;
  } catch (error) {
    formulario.submit();
    return null;
  }
}

//contador del carrito
export function pintarContador(articulos) {
  const icono = document.querySelector('.carrito-icono');
  if (!icono) return;
  let contador = icono.querySelector('.contador-carrito');
  if (articulos > 0) {
    if (!contador) {
      contador = document.createElement('span');
      contador.className = 'contador-carrito';
      icono.append(contador);
    }
    contador.textContent = articulos;
  } else if (contador) {
    contador.remove();
  }
}

//aviso junto al formulario
export function avisar(tipo, texto, despues, enlace = null) {
  let caja = despues.nextElementSibling;
  if (!caja || !caja.classList.contains('avisos-js')) {
    caja = document.createElement('div');
    caja.className = 'avisos-js';
    despues.after(caja);
  }
  const aviso = document.createElement('p');
  aviso.className = 'aviso aviso-' + tipo;
  aviso.setAttribute('role', 'status');
  aviso.textContent = texto;
  if (enlace) {
    const a = document.createElement('a');
    a.href = enlace.href;
    a.textContent = enlace.texto;
    aviso.append(' ', a);
  }
  caja.replaceChildren(aviso);
}

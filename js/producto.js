import { enviar, pintarContador, avisar } from 'comun';

const formAgregar = document.querySelector('form.form-agregar');

//agregar al carrito
if (formAgregar) {
  formAgregar.addEventListener('submit', async (evento) => {
    evento.preventDefault();
    const boton = formAgregar.querySelector('button[type="submit"]');
    boton.disabled = true;
    const datos = await enviar(formAgregar);
    boton.disabled = false;
    if (!datos) return;
    if (datos.ok) {
      pintarContador(datos.articulos);
      avisar('exito', datos.mensaje, formAgregar, { href: formAgregar.action, texto: 'Ver carrito' });
    } else {
      avisar('error', datos.mensaje, formAgregar);
    }
  });
}

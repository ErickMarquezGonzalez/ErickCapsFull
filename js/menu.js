//menu desplegable en celular
document.querySelectorAll('[data-menu]').forEach((zona) => {
  const boton = zona.querySelector('.boton-menu');
  if (!boton) return;

  zona.classList.add('con-menu');

  //abrir o cerrar
  function cambiar(abierto) {
    zona.classList.toggle('menu-abierto', abierto);
    boton.setAttribute('aria-expanded', String(abierto));
    boton.setAttribute('aria-label', abierto ? 'Cerrar menú' : 'Abrir menú');
  }

  boton.addEventListener('click', () => {
    cambiar(!zona.classList.contains('menu-abierto'));
  });

  //cerrar con Esc
  document.addEventListener('keydown', (evento) => {
    if (evento.key === 'Escape' && zona.classList.contains('menu-abierto')) {
      cambiar(false);
      boton.focus();
    }
  });

  //cerrar al elegir un enlace
  zona.querySelectorAll('nav a').forEach((enlace) => {
    enlace.addEventListener('click', () => cambiar(false));
  });
});

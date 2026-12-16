// Se carga antes de los estilos para aplicar la preferencia desde el primer cuadro.
(() => {
    'use strict';
    const clave = 'clinica.tema';
    const sistema = window.matchMedia('(prefers-color-scheme: dark)');
    const raiz = document.documentElement;
    let eleccion;

    function actualizar() {
        const tema = eleccion || (sistema.matches ? 'oscuro' : 'claro');
        if (raiz.dataset.tema !== tema) raiz.dataset.tema = tema;
        raiz.dataset.bsTheme = tema === 'oscuro' ? 'dark' : 'light';
        for (const boton of document.querySelectorAll('[data-elegir-tema]')) {
            boton.setAttribute('aria-pressed', String(boton.dataset.elegirTema === tema));
        }
    }

    function leer() {
        try {
            const valor = localStorage.getItem(clave);
            eleccion = ['claro', 'oscuro'].includes(valor) ? valor : null;
        } catch {
            // Sin almacenamiento, la elección sigue disponible en esta página.
        }
        actualizar();
    }

    leer();
    sistema.addEventListener('change', actualizar);
    window.addEventListener('storage', evento => {
        if (evento.key === clave || evento.key === null) leer();
    });
    window.addEventListener('pageshow', evento => {
        if (evento.persisted) leer();
    });
    document.addEventListener('DOMContentLoaded', () => {
        actualizar();
        for (const boton of document.querySelectorAll('[data-elegir-tema]')) {
            boton.addEventListener('click', () => {
                eleccion = boton.dataset.elegirTema;
                actualizar();
                try {
                    localStorage.setItem(clave, eleccion);
                } catch {
                    // El navegador puede bloquear la persistencia.
                }
            });
        }
    });
})();

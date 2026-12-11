/**
 * sidebar-activo.js - Marca como activo el enlace del menú lateral que
 * corresponde a la página actual y abre su grupo. Se carga justo después del
 * <nav> para que el estado esté listo antes del primer pintado.
 *
 * Un enlace a archivo (create.php) coincide solo con esa página; un enlace a
 * carpeta (views/ventas) coincide con cualquier página de esa carpeta, de modo
 * que show.php o update.php mantienen activo su listado. Gana el más específico.
 */
(function () {
    const menu = document.querySelector('.main-sidebar .nav-sidebar');
    if (!menu) return;

    const normalizar = (ruta) => ruta.replace(/\/index\.php$/, '').replace(/\/+$/, '');
    const actual = normalizar(window.location.pathname);

    let mejor = null;
    let mejorLargo = -1;

    menu.querySelectorAll('a.nav-link[href]').forEach((enlace) => {
        const destino = enlace.getAttribute('href');
        if (!destino || destino === '#') return;

        const ruta = normalizar(new URL(destino, window.location.href).pathname);
        const esArchivo = /\.php$/.test(ruta);
        const coincide = esArchivo
            ? actual === ruta
            : actual === ruta || actual.startsWith(ruta + '/');

        // El dashboard (raíz de la app) solo coincide exacto, no con todo lo demás.
        const esRaiz = ruta === normalizar(new URL(baseUrl || '/', window.location.href).pathname);
        if (esRaiz && actual !== ruta) return;

        if (coincide && ruta.length + (esArchivo ? 1000 : 0) > mejorLargo) {
            mejor = enlace;
            mejorLargo = ruta.length + (esArchivo ? 1000 : 0);
        }
    });

    if (!mejor) return;

    mejor.classList.add('active');
    mejor.setAttribute('aria-current', 'page');

    const grupo = mejor.closest('.nav-treeview');
    if (grupo) {
        const item = grupo.closest('.nav-item');
        item.classList.add('menu-open');
        const cabecera = item.querySelector(':scope > a.nav-link');
        if (cabecera) cabecera.classList.add('active');
    }
})();

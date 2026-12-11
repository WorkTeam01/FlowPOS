# Identidad visual de FlowPOS

Guía de una página para usar el logo. Los archivos viven en `public/img/`.

## Concepto

Un ticket de venta con borde dentado y la F recortada. El ticket dice "punto de venta" sin dibujar una caja registradora, y la F lo ata al nombre.

## Archivos

| Archivo                                                                                        | Uso                                                                                                                               |
| ---------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------- |
| `logo_flowpos.svg`                                                                             | Marca sola en azul, para fondos claros (barra lateral, barra superior móvil).                                                     |
| `logo_flowpos_blanco.svg`                                                                      | Marca sola en blanco, para fondos oscuros o de color.                                                                             |
| `logo_flowpos_horizontal.svg`                                                                  | Marca + palabra, para fondos claros (login).                                                                                      |
| `logo_flowpos_horizontal_blanco.svg`                                                           | Marca + palabra en blanco, para fondos oscuros.                                                                                   |
| `logo_flowpos_horizontal_neutro.svg`                                                           | Marca + palabra con colores legibles sobre fondo claro **y** oscuro; para sitios donde no se sabe el fondo (fallback del README). |
| `logo_flowpos_negro.png`                                                                       | Marca en negro, para impresión monocromática (pie del recibo térmico).                                                            |
| `favicon.svg`, `favicon.ico`                                                                   | Corte simplificado para pestañas (4 dientes, F más grande). No usarlo en tamaños grandes.                                         |
| `apple-touch-icon.png`, `icon-192.png`, `icon-512.png`, `maskable-512.png`, `site.webmanifest` | Iconos de móvil y "agregar a pantalla de inicio".                                                                                 |

## Color

| Rol                                 | Valor                 | Contraste                             |
| ----------------------------------- | --------------------- | ------------------------------------- |
| Azul de marca                       | `#0056b3`             | 7:1 sobre blanco                      |
| Tinta (palabra "Flow")              | `#1f2d3d`             | 13:1 sobre blanco                     |
| Azul sobre fondos oscuros y neutros | `#1f6feb`             | ~4,9:1 sobre blanco y sobre `#0d1117` |
| Blanco / negro                      | `#ffffff` / `#000000` | versiones de un color                 |

El azul de marca es el mismo que usan los botones y las insignias de la aplicación.

## Espacio libre

Alrededor del logo, al menos el ancho del tallo de la F (≈ 18 % del alto del ticket). Sin textos ni bordes dentro de esa zona.

## Tamaños mínimos (probados)

- Marca sola completa: 24 px de alto en pantalla.
- Favicon: 16 px (usar `favicon.svg`/`favicon.ico`, no la marca completa).
- Horizontal: 96 px de ancho en pantalla.
- Impresión térmica: marca en negro de 8 mm.

## Imagen para redes (social preview)

`docs/social-preview.png` (1280×640, ~33 KB; fuente en `social-preview.svg`, con el texto en trazados): lockup blanco centrado sobre el azul de marca, una línea de descripción y un borde dentado de ticket al pie. Se sube a mano en GitHub, Settings, Social preview. Deja un margen de unos 280 px a cada lado: LinkedIn recorta a 1,91:1 y otras plataformas recortan los bordes.

## Qué logo va dónde

- El documento del negocio (recibo) lleva el logo **del negocio** arriba (columna `empresa.imagen`) y la marca de FlowPOS pequeña al pie, "Generado con FlowPOS".
- La aplicación usa la marca de FlowPOS (barra lateral, barra superior en móvil, login, favicon).

## No hacer

- No estirar, rotar ni inclinar.
- No cambiar los colores fuera de los de esta guía ni añadir sombras o degradados.
- No poner el azul sobre fondos azules ni la versión azul sobre fondos oscuros: usar la blanca.
- No usar la marca completa como favicon ni el corte de favicon a tamaño grande.
- No redibujar la palabra con otra tipografía: la palabra está convertida a trazados (Inter ExtraBold, licencia libre).

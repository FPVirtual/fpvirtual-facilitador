# Cambios

## 0.2.1 — 2026-12-16

- El icono para plegar/desplegar el bloque pasa a la izquierda del título, con el mismo chevron y
  un tamaño similar al de las secciones del curso (antes era un triángulo pequeño a la derecha).

## 0.2 — 2026-12-16

- **Inactividad corregida**: solo alumnado real. Se excluye a quien tenga un nombre de usuario con
  los prefijos configurados (`prof` por defecto) o un rol de profesorado, gestión o jefatura en
  cualquier contexto. Antes, en el curso «Jefaturas Virtuales» (jefaturas matriculadas como
  estudiantes) o en cursos con profesorado matriculado como alumnado, aparecían docentes.
- **Inactividad del centro para jefaturas**: en el curso «Jefaturas Virtuales», cada jefatura ve el
  alumnado de su centro sin actividad en NINGUNO de los módulos en los que está matriculado, con
  detalle por estudiante y descarga en CSV. La gestión del sitio puede elegir cualquier centro.
- **Altas**: nueva sección con el alumnado del curso ordenado de la última alta a la primera
  (nombre, apellidos y fecha). Muestra 4 filas con desplazamiento. Las altas nuevas desde la última
  visita del docente se resaltan hasta que las ve.
- **Bloque plegable**: se puede dejar en una única línea (título, resúmenes y Ayuda) o desplegar.
  Se recuerda por usuario.
- Enlace **Ayuda** arriba a la derecha, con el origen del plugin y la extensión de Chrome.
- Nuevos ajustes: `excludedprefixes`, `jefaturascourse` y `recentdays`.

## 0.1 — 2026-12-16

Primera versión (alfa).

- Bloque `block_fpfacilitador`, visible solo para profesorado, gestores, administradores y jefatura
  de estudios.
- Instancias fijas en todos los cursos y en el Área personal. El tipo de bloque está protegido y
  una tarea nocturna mantiene la configuración.
- En el curso, el bloque se coloca encima del listado de contenidos.
- **Inactividad**: tres filtros, borrador en `local_mail` con el alumnado en CCO e historial común
  del curso con detección automática del envío.
- **Foros**: mensajes sin leer de todos los cursos, con dos peticiones simultáneas como máximo y
  sin marcar nada como leído.
- Versión e icono Creative Commons abajo a la derecha.

# Facilitador FP Virtual (`block_fpfacilitador`)

Bloque de Moodle para el profesorado de FP Virtual Aragón. Reúne en el propio curso
herramientas que hasta ahora ofrecía la extensión de Chrome «Facilitador fpvirtualaragon».

> **Origen.** Este plugin es una implementación basada en el plugin (extensión de Chrome)
> **Facilitador fpvirtualaragon** de **Esther Agullo Fidel**. Se ha reescrito como plugin de
> Moodle en PHP: los datos se calculan en el servidor con las APIs de Moodle en lugar de
> leerse de la página del navegador.
>
> La funcionalidad de **Inactividad** de aquella extensión se basaba a su vez en la idea del
> proyecto [Moodle-Notificador-de-Inactividad](https://github.com/Profexzgz/Moodle-Notificador-de-Inactividad)
> de [Profexzgz](https://github.com/Profexzgz).

Versión **0.2** (alfa). Compatible con **Moodle 4.5 a 5.3**.

## Qué hace

El bloque muestra dos entradas.

### Inactividad (solo en los cursos)

- Cuenta el alumnado del curso con tres filtros: **más de 10 días** sin acceder, **entre 7 y 10
  días** y **nunca han accedido**. Los límites se pueden configurar.
- Los datos salen de `{user_lastaccess}` y solo incluyen matrículas activas, usuarios no
  suspendidos y los roles de alumnado configurados. No depende de `private-reports/docentes.php`.
- Desde la página *Revisar y avisar*, el docente prepara un **borrador** en el correo interno
  (`local_mail`) con el alumnado del filtro en **CCO**. **El correo no se envía**: el docente lo
  revisa y pulsa «Enviar».
- **Historial** común a todo el profesorado del curso, guardado en la base de datos de Moodle. Un
  aviso cuenta como enviado cuando el borrador deja de serlo en `local_mail`, sin tener que
  confirmarlo a mano. Por defecto se excluye a quien ya recibió un aviso o tiene un borrador pendiente.

### Inactividad del centro (curso «Jefaturas Virtuales»)

- Al entrar en el curso de jefaturas, cada jefatura ve el alumnado de **su centro** que no ha
  entrado en **ninguno** de los módulos (cursos visibles del centro) en los que está matriculado.
  Se usa su acceso más reciente a cualquiera de ellos, con los mismos tres filtros.
- El centro es la categoría raíz en la que la persona tiene el rol de jefatura (en la categoría o en
  uno de sus cursos), igual que en `local_gestionprof`. La gestión del sitio puede elegir cualquier centro.
- Detalle por estudiante (módulos y último acceso a cada uno) y descarga en CSV.

### Altas (solo en los cursos)

- Lista el alumnado del curso de la **última alta a la primera**, con nombre, apellidos y fecha de alta.
- Se ven **4 filas**; para ver el resto hay que desplazarse.
- Las altas producidas desde la última visita del docente aparecen resaltadas como «Nueva». Al ver la
  sección (bloque desplegado) se registra la visita, y en la siguiente solo queda el listado. La
  primera vez se marcan como nuevas las de los últimos 7 días (`recentdays`).

### Quién cuenta como alumnado

Matrícula activa, cuenta no suspendida y rol de alumnado en el curso. **Nunca se incluye profesorado**:
se excluye a quien tenga un nombre de usuario con los prefijos configurados (`prof` por defecto) o un
rol de profesorado, gestión o jefatura en cualquier contexto.

### Bloque plegable

El bloque puede quedar en **una única línea** (título, resumen de inactividad, altas nuevas, foros y
Ayuda) o desplegarse con toda la información. Cada usuario mantiene su elección.

### Foros (en los cursos y en el Área personal)

- Lista los cursos del usuario con `core_course_get_enrolled_courses_by_timeline_classification`.
- Consulta cada curso con `block_fpfacilitador_get_course_forums`, con **2 peticiones a la vez
  como máximo**.
- Los contadores son los mismos que los del índice de foros de Moodle
  (`forum_tp_count_forum_unread_posts`). **No se marca nada como leído.**
- Los foros sin seguimiento aparecen como «Sin seguimiento» y no suman en el total.
- Opción por usuario para consultar automáticamente al abrir la página.

Abajo a la derecha del bloque se muestran, en pequeño, la **versión** y el **icono de la licencia
Creative Commons** (configurable; por defecto CC BY-NC-SA 4.0).

## Quién lo ve

Solo quien tiene la capacidad `block/fpfacilitador:view`:

| Rol | Cómo la obtiene |
| --- | --- |
| Profesorado (`editingteacher`, `teacher`) | Arquetipo |
| Gestor (`manager`) y administradores | Arquetipo / administrador |
| Jefatura de estudios (`jefatura-estudios`) | Se le concede al instalar y en la tarea nocturna (ajuste `jefaturarole`) |

El alumnado no la tiene, así que para él el bloque no existe. En el Área personal el bloque aparece
si el usuario tiene la capacidad en el sistema o en al menos un curso.

Preparar avisos requiere `block/fpfacilitador:notify` y borrar el historial
`block/fpfacilitador:managehistory`.

## Bloque obligatorio y no eliminable

- No se añade curso a curso. El plugin crea dos **instancias fijas en el contexto del sistema**
  (`showinsubcontexts = 1`): una para `course-view-*`, que aparece en **todos** los cursos
  (también en los nuevos), y otra para `my-index` (Área personal).
- El profesorado no tiene permisos en el contexto del sistema, así que no puede borrarlas,
  moverlas ni ocultarlas. El bloque no se puede ocultar (`instance_can_be_hidden`).
- El tipo de bloque queda **protegido** (`$CFG->undeletableblocktypes`), como al pulsar
  «Proteger» en *Administración del sitio > Plugins > Bloques*.
- La tarea programada `\block_fpfacilitador\task\ensure_setup` (cada noche) vuelve a crear las
  instancias si faltan y comprueba la protección.
- Boost y Moove solo tienen la región lateral `side-pre`, que en Moodle 4.x/5.x está dentro de un
  cajón cerrado. Por eso, en la página del curso, un pequeño módulo JavaScript **coloca el bloque
  encima del listado de contenidos**. Se puede desactivar en los ajustes («Posición en el curso»).

## Requisitos

- Moodle 4.5 (`2024100700`) a 5.3.
- Para los avisos: plugin de correo interno [`local_mail`](https://moodle.org/plugins/local_mail)
  2.x (probado con la API de las versiones 2.15 a 2.18). Sin él, el bloque funciona pero no
  permite preparar avisos.
- `local_mail` solo deja escribir en los cursos en los que el usuario está matriculado.

## Instalación

La carpeta del plugin es `blocks/fpfacilitador`. En Moodle 5.1 y posteriores el código de los
plugins está bajo `public/`, así que la ruta es `public/blocks/fpfacilitador`.

```bash
# Moodle 4.5
git clone https://github.com/FPVirtual/fpvirtual-facilitador.git /ruta/a/moodle/blocks/fpfacilitador
# Moodle 5.1 a 5.3
git clone https://github.com/FPVirtual/fpvirtual-facilitador.git /ruta/a/moodle/public/blocks/fpfacilitador
```

Después, ve a **Administración del sitio > Notificaciones**. La instalación protege el bloque, crea
sus instancias y concede la capacidad a la jefatura.

## Configuración

Ruta: **Administración del sitio > Plugins > Bloques > Facilitador FP Virtual**.

| Ajuste | Por defecto | Uso |
| --- | --- | --- |
| `position` | Encima de los contenidos | Posición en la página del curso |
| `license` | CC BY-NC-SA 4.0 | Licencia que se muestra junto a la versión |
| `jefaturarole` | `jefatura-estudios` | Rol de jefatura de estudios |
| `studentroles` | Roles de arquetipo *student* | Quién cuenta como alumnado |
| `excludedprefixes` | `prof` | Prefijos de usuario que nunca son alumnado |
| `jefaturascourse` | (vacío) | Curso de jefaturas; si está vacío se usa `local_gestionprof/cursojefaturas` o `jefaturas_virtuales` |
| `mindays` / `maxdays` | 7 / 10 | Límites de los filtros de inactividad |
| `recentdays` | 7 | Altas marcadas como nuevas la primera vez |
| `defaultsubject` / `defaultmessage` | Textos de la extensión | Aviso por defecto; `[NombreDelMódulo]` se sustituye por el curso |

## Diferencias con la extensión de Chrome

- **Inactividad.** El informe `docentes.php` decía «entre 7 y 10 días» pero en realidad filtraba
  entre 5 y 9. Aquí el filtro intermedio es de 7 a 10 días y el de «más de 10» empieza en 11, ambos
  en días naturales.
- **Avisos.** El borrador se crea en el servidor con la API de `local_mail`, en lugar de rellenar el
  formulario simulando clics. El envío se detecta solo.
- **Historial.** Está en la base de datos y es común al curso, no en el navegador de cada docente.
- **Foros.** Se consultan con las funciones internas de Moodle, sin interpretar el HTML de
  `/mod/forum/index.php`, que en Moodle 5.x redirige a la nueva página de actividades.

## Licencia

Código: GNU GPL v3 o posterior (ver [LICENSE](LICENSE)). Los iconos de licencia son los botones
oficiales de Creative Commons.

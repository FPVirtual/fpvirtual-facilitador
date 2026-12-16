<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Cadenas en español.
 *
 * @package    block_fpfacilitador
 * @copyright  2026 FP Virtual Aragón
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['allalreadynotified'] = 'Los {$a} estudiantes de este filtro ya constan como avisados o tienen un borrador pendiente. Marca «Incluir estudiantes ya avisados» si necesitas repetir el aviso.';
$string['clearhistory'] = 'Borrar el historial de este curso';
$string['clearhistory_confirm'] = '¿Borrar todo el historial de avisos de inactividad de «{$a}»? Los estudiantes ya avisados podrían volver a recibir un aviso.';
$string['days'] = 'Días';
$string['defaultmessage'] = 'Mensaje por defecto';
$string['defaultmessage_value'] = 'Buenos días,

Hemos observado que llevas varios días sin acceder al módulo [NombreDelMódulo]. Te animamos a entrar en Moodle y retomar la actividad. Si tienes alguna dificultad, ponte en contacto con el profesorado.

Un saludo.';
$string['defaultsubject'] = 'Asunto por defecto';
$string['defaultsubject_value'] = 'Seguimiento de actividad en [NombreDelMódulo]';
$string['discarddraft'] = 'Descartar';
$string['draftcreated'] = 'Borrador preparado con {$a->count} estudiantes en CCO ({$a->excluded} omitidos por estar ya avisados). Revísalo y pulsa «Enviar».';
$string['draftdiscarded'] = 'Se ha quitado el borrador del historial. El borrador del correo no se ha borrado.';
$string['errormailnotavailable'] = 'El correo interno (plugin local_mail 2.x) no está instalado, así que no se pueden preparar avisos.';
$string['errormailnotenrolled'] = 'Solo puedes escribir en el correo de los cursos en los que estás matriculado.';
$string['filter'] = 'Filtro';
$string['filter_high'] = 'Más de {$a->max} días sin acceder';
$string['filter_mid'] = 'Entre {$a->min} y {$a->max} días sin acceder';
$string['filter_never'] = 'Nunca han accedido';
$string['fpfacilitador:addinstance'] = 'Añadir un bloque Facilitador';
$string['fpfacilitador:managehistory'] = 'Borrar el historial de avisos de inactividad';
$string['fpfacilitador:myaddinstance'] = 'Añadir un bloque Facilitador al Área personal';
$string['fpfacilitador:notify'] = 'Preparar avisos de inactividad';
$string['fpfacilitador:view'] = 'Ver el bloque Facilitador';
$string['forums'] = 'Foros';
$string['forums_auto'] = 'Consultar automáticamente al abrir la página';
$string['forums_check'] = 'Consultar foros';
$string['forums_courseerror'] = 'No se ha podido consultar este curso.';
$string['forums_desc'] = 'Mensajes sin leer en los foros de todos tus cursos.';
$string['forums_discovering'] = 'Buscando tus cursos…';
$string['forums_filter_all'] = 'Todos los foros';
$string['forums_filter_pending'] = 'Pendientes y sin seguimiento';
$string['forums_none'] = 'Sin foros accesibles en este curso.';
$string['forums_note'] = 'Solo se leen los contadores de Moodle: consultar no marca nada como leído. Abrir un mensaje sí puede hacerlo.';
$string['forums_nothingpending'] = 'No hay mensajes pendientes en los foros consultados.';
$string['forums_partial'] = 'Resultado parcial';
$string['forums_progress'] = 'Consultando cursos: {$a->done} de {$a->total}…';
$string['forums_refresh'] = 'Actualizar';
$string['forums_reviewed'] = '{$a->done} de {$a->total} cursos revisados';
$string['forums_show'] = 'Mostrar foros';
$string['forums_summary'] = '{$a} mensajes sin leer detectados';
$string['forums_untracked'] = 'Sin seguimiento';
$string['forums_untracked_notice'] = '{$a} foro(s) sin contador verificable (seguimiento desactivado). No se incluyen en el total.';
$string['history'] = 'Historial de avisos';
$string['history_desc'] = 'Un aviso queda registrado cuando el borrador se envía de verdad desde el correo. El historial es común a todo el profesorado del curso.';
$string['historycleared'] = 'Se ha borrado el historial de este curso.';
$string['inactivity'] = 'Inactividad';
$string['inactivity_desc'] = 'Estudiantes de este curso que no han entrado en él recientemente. No incluye profesorado.';
$string['inactivity_page_desc'] = 'Estudiantes de «{$a}» sin acceso reciente. El aviso se prepara como borrador en el correo del curso, con el alumnado en CCO: no se envía automáticamente.';
$string['includealready'] = 'Incluir estudiantes ya avisados';
$string['includealready_desc'] = 'Desactivado por defecto: evita enviar avisos repetidos al mismo estudiante.';
$string['jefaturarole'] = 'Rol de jefatura de estudios';
$string['jefaturarole_desc'] = 'Nombre corto del rol de jefatura de estudios. El bloque le concede una vez la capacidad «Ver el bloque Facilitador», al instalarse y en la tarea nocturna.';
$string['lastaccess'] = 'Último acceso al curso';
$string['license'] = 'Licencia Creative Commons';
$string['license_desc'] = 'Licencia que se muestra, junto a la versión, abajo a la derecha del bloque.';
$string['maxdays'] = 'Límite superior (días)';
$string['maxdays_desc'] = 'Quien lleve más de estos días sin acceder aparece en el filtro «Más de … días».';
$string['message'] = 'Mensaje';
$string['mindays'] = 'Límite inferior (días)';
$string['mindays_desc'] = 'Quien lleve entre estos días y el límite superior sin acceder aparece en el filtro intermedio.';
$string['never'] = 'Nunca';
$string['nohistory'] = 'No se ha enviado ningún aviso en este curso.';
$string['norecipients'] = 'No hay estudiantes en el filtro elegido. No se ha preparado ningún borrador.';
$string['nostudents'] = 'No hay estudiantes en este filtro.';
$string['noticeheading'] = 'Aviso por correo';
$string['noticehelp'] = 'Se prepara un borrador en el correo del curso con el alumnado de este filtro en CCO, para no revelar sus identidades entre sí. Comprueba destinatarios y texto y pulsa «Enviar» en el correo.';
$string['notices'] = 'Avisos de inactividad';
$string['noticestatus'] = 'Aviso';
$string['opendraft'] = 'Abrir borrador';
$string['openinactivity'] = 'Revisar y avisar';
$string['pendingdrafts'] = 'Borradores pendientes';
$string['pendingdrafts_desc'] = 'Borradores preparados que aún no se han enviado. Su alumnado queda fuera de nuevos avisos hasta que se envíen o se descarten.';
$string['placeholderhelp'] = 'El marcador [NombreDelMódulo] se sustituye por el nombre del curso.';
$string['pluginname'] = 'Facilitador FP Virtual';
$string['position'] = 'Posición en el curso';
$string['position_content'] = 'Encima de los contenidos del curso';
$string['position_desc'] = 'Dónde se muestra el bloque en la página del curso. En el Área personal siempre aparece al principio del contenido principal.';
$string['position_region'] = 'En el cajón de bloques';
$string['preparedraft'] = 'Preparar borrador en el correo';
$string['privacy:metadata:notice'] = 'Avisos de inactividad preparados desde el bloque, un registro por estudiante.';
$string['privacy:metadata:notice:courseid'] = 'Curso del aviso.';
$string['privacy:metadata:notice:filter'] = 'Filtro de inactividad en el que estaba el estudiante.';
$string['privacy:metadata:notice:messageid'] = 'Mensaje del correo interno que contiene el aviso.';
$string['privacy:metadata:notice:senderid'] = 'Docente que preparó el aviso.';
$string['privacy:metadata:notice:status'] = 'Estado: borrador, enviado o descartado.';
$string['privacy:metadata:notice:studentid'] = 'Estudiante avisado.';
$string['privacy:metadata:notice:timecreated'] = 'Cuándo se preparó el borrador.';
$string['privacy:metadata:notice:timesent'] = 'Cuándo se envió el aviso.';
$string['privacy:metadata:preference:forumsauto'] = 'Si el panel de foros se consulta automáticamente.';
$string['recipients'] = 'Destinatarios';
$string['sender'] = 'Preparado por';
$string['sentdate'] = 'Enviado el';
$string['settings_access'] = 'Acceso';
$string['settings_access_desc'] = 'El bloque solo se muestra a quien tiene la capacidad «Ver el bloque Facilitador»: profesorado, gestores, administradores y el rol de jefatura de estudios.';
$string['settings_display'] = 'Presentación';
$string['settings_inactivity'] = 'Inactividad';
$string['status_notified'] = 'Avisado el {$a}';
$string['status_pending'] = 'Borrador pendiente';
$string['student'] = 'Estudiante';
$string['studentroles'] = 'Roles de alumnado';
$string['studentroles_desc'] = 'Solo se tienen en cuenta los usuarios con alguno de estos roles en el curso.';
$string['subject'] = 'Asunto';
$string['task_ensure_setup'] = 'Mantener el bloque Facilitador en cursos y Área personal';
$string['toomanyrecipients'] = 'Más de 500 estudiantes. Revisa el filtro.';
$string['unknownuser'] = 'Usuario desconocido';
$string['help'] = 'Ayuda';
$string['help_title'] = 'Ayuda del Facilitador FP Virtual';
$string['help_origin_heading'] = 'De dónde viene este bloque';
$string['help_origin'] = 'Este bloque es una implementación para Moodle basada en la extensión de Chrome «Facilitador fpvirtualaragon», creada por Esther Agullo Fidel. Recoge dentro de Moodle algunas de sus herramientas para que estén disponibles en todos los cursos sin instalar nada en el navegador.';
$string['help_features_heading'] = 'Qué incluye el bloque';
$string['help_feature_inactivity'] = 'Inactividad: alumnado que no accede al curso desde hace tiempo y aviso por el correo interno, preparado como borrador con el alumnado en CCO.';
$string['help_feature_forums'] = 'Foros: mensajes sin leer en los foros de todos tus cursos, sin marcarlos como leídos.';
$string['help_extension_heading'] = 'La extensión de Chrome tiene más utilidades';
$string['help_extension'] = 'La extensión original ofrece muchas más herramientas que este bloque, por ejemplo:';
$string['help_extension_tasks'] = 'Tareas: fechas de entrega y límite, y creación de rúbricas desde texto o CSV.';
$string['help_extension_grading'] = 'Corrección: calificar rúbricas con un clic, ver la nota provisional y reutilizar plantillas de retroalimentación.';
$string['help_extension_quizzes'] = 'Cuestionarios: fechas de apertura y cierre, preparación para imprimir y PDF continuo.';
$string['help_extension_bulk'] = 'Acciones masivas: descarga de los informes de todos los cuestionarios de una sección.';
$string['help_extension_visibility'] = 'Visibilidad: ocultar actividades ocultas, notificaciones y mensajes de la barra superior.';
$string['help_extension_link'] = 'Ver la extensión en Chrome Web Store';
$string['help_credits'] = 'La funcionalidad de Inactividad se inspira también en el proyecto «Moodle Notificador de Inactividad» de Profexzgz.';
$string['centreinactivity'] = 'Inactividad del centro';
$string['centreinactivity_desc'] = 'Estudiantes de tu centro sin actividad en ninguno de los módulos en los que están matriculados. No incluye profesorado.';
$string['opencentre'] = 'Ver el listado del centro';
$string['centre_page_desc'] = 'Estudiantes del centro que no han entrado en NINGUNO de los módulos (cursos visibles del centro) en los que están matriculados. Se toma su acceso más reciente a cualquiera de ellos. No incluye profesorado ni jefaturas.';
$string['centre'] = 'Centro';
$string['show'] = 'Mostrar';
$string['downloadcsv'] = 'Descargar CSV';
$string['modules'] = 'Módulos';
$string['lastaccessany'] = 'Último acceso a cualquier módulo';
$string['viewmodules'] = 'Ver módulos';
$string['studentmodules_desc'] = 'Módulos de «{$a}» en los que está matriculado y último acceso a cada uno.';
$string['privacy:metadata:preference:collapsed'] = 'Si el bloque se muestra plegado en una sola línea.';
$string['excludedprefixes'] = 'Prefijos de usuario excluidos';
$string['excludedprefixes_desc'] = 'Los usuarios cuyo nombre de usuario empiece por alguno de estos prefijos (separados por comas) nunca se consideran alumnado. Además se excluye siempre a quien tenga un rol de profesorado, gestión o jefatura.';
$string['jefaturascourse'] = 'Curso de jefaturas';
$string['jefaturascourse_desc'] = 'Nombre corto del curso «Jefaturas Virtuales». Si se deja vacío se usa el ajuste cursojefaturas de local_gestionprof o, si no existe, el curso jefaturas_virtuales. En ese curso el bloque muestra la inactividad del centro de cada jefatura.';
$string['enrolments'] = 'Altas';
$string['enrolments_desc'] = 'Alumnado del curso, de la última alta a la primera.';
$string['enrolments_new'] = 'Altas nuevas';
$string['enrolments_newbadge'] = 'Nueva';
$string['enrolments_newnotice'] = '{$a} alta(s) nueva(s) desde tu última visita.';
$string['enrolments_none'] = 'No hay alumnado matriculado en este curso.';
$string['enrolments_total'] = '{$a} estudiantes. Desplázate para ver el resto.';
$string['enroldate'] = 'Fecha de alta';
$string['recentdays'] = 'Altas recientes (días)';
$string['recentdays_desc'] = 'La primera vez que un docente abre la sección Altas de un curso, se marcan como nuevas las altas de estos últimos días. Después, las producidas desde su última visita.';
$string['privacy:metadata:seen'] = 'Última vez que el docente vio las altas de un curso.';
$string['privacy:metadata:seen:userid'] = 'Docente.';
$string['privacy:metadata:seen:courseid'] = 'Curso.';
$string['privacy:metadata:seen:timeseen'] = 'Cuándo vio las altas por última vez.';

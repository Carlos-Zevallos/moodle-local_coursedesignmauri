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
 * Spanish language strings for local_coursedesignmauri.
 *
 * @package    local_coursedesignmauri
 * @copyright  2026 Mauri Course Design
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Diseño de Curso Mauri';
$string['coursedesignmauri:apply'] = 'Aplicar plantilla de curso en un curso';
$string['coursedesignmauri:manage'] = 'Crear y administrar plantillas de curso';

$string['usetemplate'] = 'Usar plantilla';
$string['usetemplatebutton'] = 'USAR PLANTILLA';
$string['managetemplates'] = 'Administrar plantillas de curso';
$string['createtemplate'] = 'Crear nueva plantilla';
$string['edittemplate'] = 'Editar plantilla';
$string['templategeneral'] = 'Datos de la plantilla';
$string['templatename'] = 'Nombre de la plantilla';
$string['templatedescription'] = 'Descripción';
$string['isdefault'] = 'Plantilla predeterminada';
$string['defaultbadge'] = 'Predeterminada';
$string['makedefault'] = 'Marcar como predeterminada';
$string['notemplates'] = 'No hay plantillas de curso registradas.';
$string['confirmdelete'] = '¿Está seguro de que desea eliminar esta plantilla?';
$string['templatesaved'] = 'La plantilla de curso se guardó correctamente.';
$string['templatedeleted'] = 'Plantilla de curso eliminada.';
$string['templatedefaultset'] = 'Plantilla predeterminada actualizada.';
$string['templatenotfound'] = 'La plantilla solicitada no existe.';

$string['applypagetitle'] = 'Usar plantilla: {$a}';
$string['applyheading'] = 'Aplicar plantilla al curso';
$string['applyintro'] = 'Seleccione si desea estructurar el curso por unidades o por semanas (17 semanas de clases automáticas), personalice el anuncio editable de "Bienvenidos al curso" y cargue el archivo de Sílabo.';
$string['applytemplatebtn'] = 'Aplicar plantilla al curso';

$string['selecttemplateheader'] = 'Plantilla base';
$string['savedtemplate'] = 'Plantilla guardada';
$string['savedtemplate_help'] = 'Seleccione una plantilla guardada para precargar el anuncio de bienvenida, el sílabo y la estructura predeterminada.';

$string['structureheader'] = 'Estructura del curso';
$string['structuretype'] = 'Modo de creación';
$string['structuretype_help'] = 'Elija si el curso se organizará por semanas (crea automáticamente 17 semanas de clases) o por unidades.';
$string['structureweeks'] = 'Por semanas (17 semanas automáticas)';
$string['structureunits'] = 'Por unidades';
$string['structureunitsdefault'] = 'Por unidades (4 unidades por defecto)';
$string['structuretabs'] = 'Pestañas (por docente)';
$string['structuretiles'] = 'Mosaico (por docente)';
$string['substructuretype'] = 'Organización dentro de cada docente';
$string['substructuretype_help'] = 'Elija si dentro de cada pestaña o mosaico se activarán automáticamente 17 semanas de clases o se trabajará por unidades (4 unidades por defecto).';
$string['multipleteacherslabel'] = 'Docentes detectados';
$string['multipleteachersdesc'] = 'Se detectaron <strong>{$a->count} docentes</strong> en este curso ({$a->names}). Solo están disponibles los formatos de Pestaña y Mosaico.';
$string['tabsautocreatedlabel'] = 'Distribución en pestañas';
$string['tabsautocreateddesc'] = 'Se creará una pestaña principal con el nombre de cada uno de los <strong>{$a->count} docentes</strong>, además de una única bienvenida y un único Sílabo en General. ({$a->engine})';
$string['tilesautocreatedlabel'] = 'Distribución en mosaicos';
$string['tilesautocreateddesc'] = 'Se creará un mosaico con el nombre de cada uno de los <strong>{$a->count} docentes</strong>, además de una única bienvenida y un único Sílabo en General. ({$a->engine})';
$string['multiweeksautocreateddesc'] = 'Al elegir "Por semanas", se activarán automáticamente <strong>{$a} semanas de clases</strong> (Semana 1 hasta Semana 17) dentro de cada docente.';
$string['engine_onetopic'] = 'Usando formato nativo Temas en pestañas (format_onetopic)';
$string['engine_tiles'] = 'Usando formato nativo Mosaicos (format_tiles)';
$string['engine_builtin_tabs'] = 'Usando vista integrada en Pestañas';
$string['engine_builtin_tiles'] = 'Usando vista integrada en Mosaicos';
$string['errormultiteacherrequired'] = 'Se requiere más de un usuario con rol docente en el curso para usar los formatos de Pestaña o Mosaico.';
$string['errorsyllabusrequired'] = 'Debe cargar el archivo del Sílabo de forma obligatoria para poder aplicar la configuración de la plantilla.';
$string['teachersectiontitle'] = '{$a}';
$string['teacherweeklabel'] = '{$a->teacher} - Semana {$a->week}';
$string['backtotiles'] = '← Volver a mosaicos';
$string['allweeks'] = 'Todas las semanas';
$string['allunits'] = 'Todas las unidades';
$string['weekshort'] = 'S';
$string['weekprefix'] = 'Semana';
$string['unitprefix'] = 'Unidad';
$string['tilemeta'] = '{$a} semanas de clases';
$string['opentile'] = 'Ingresar';
$string['appliedtabsmsg'] = 'Formato en pestañas aplicado correctamente: se creó la bienvenida y el Sílabo único en General, y {$a->teachers} pestañas principales de docentes con {$a->children} cada una.';
$string['appliedtilesmsg'] = 'Formato en mosaicos aplicado correctamente: se creó la bienvenida y el Sílabo único en General, y {$a->teachers} mosaicos de docentes con {$a->children} cada uno.';
$string['weeksautocreatedlabel'] = 'Semanas a crear';
$string['weeksautocreateddesc'] = 'Al elegir "Por semanas", se crearán automáticamente <strong>{$a} semanas de clases</strong> (Semana 1 hasta Semana 17).';
$string['nameweeks'] = 'Nombrar secciones como Semana 1 ... Semana 17';
$string['nameweeks_help'] = 'Si está marcado, las secciones se titularán "Semana 1", "Semana 2", etc. Si se desmarca, Moodle calculará las fechas semanales según la fecha de inicio del curso.';
$string['unitcount'] = 'Cantidad de unidades';
$string['unitcount_help'] = 'Indique cuántas unidades (de 1 a 30) se crearán en el curso.';
$string['errorunitcount'] = 'La cantidad de unidades debe estar entre 1 y 30.';
$string['weeklabel'] = 'Semana {$a}';
$string['unitlabel'] = 'Unidad {$a}';
$string['structureweekssummary'] = 'Por semanas ({$a} semanas)';
$string['structureunitssummary'] = 'Por unidades ({$a} unidades)';

$string['welcomeheader'] = '1. Anuncio inicial (Editable)';
$string['welcometitle'] = 'Título del anuncio';
$string['welcomecontent'] = 'Contenido del anuncio';
$string['welcomecontent_help'] = 'Este anuncio aparecerá al inicio del curso y los docentes podrán modificarlo libremente desde Moodle en cualquier momento.';

$string['syllabusheader'] = '2. Archivo de Sílabo';
$string['syllabustitle'] = 'Título del recurso';
$string['syllabusintro'] = 'Indicaciones / descripción';
$string['syllabusfile'] = 'Cargar archivo de Sílabo (Obligatorio)';
$string['syllabusfile_help'] = 'Debe subir obligatoriamente el archivo oficial del sílabo. Esta carga es requerida en todos los formatos; de lo contrario no podrá crear la configuración.';

$string['existingheader'] = 'Elementos existentes en el curso';
$string['existingaction'] = 'Si ya existen elementos de la plantilla';
$string['existingactionupdate'] = 'Actualizar los elementos existentes (recomendado, conserva el sílabo ya subido si no carga uno nuevo)';
$string['existingactionappend'] = 'Crear nuevos elementos al inicio del curso';

$string['defaulttemplatename'] = 'Plantilla Estándar de Curso';
$string['defaulttemplatedesc'] = 'Plantilla base con anuncio editable de Bienvenidos al curso, archivo Sílabo y estructura de 17 semanas o unidades.';
$string['defaultwelcometitle'] = 'Bienvenidos al curso';
$string['defaultwelcomebody'] = 'Estimados estudiantes, les damos la más cordial bienvenida a esta asignatura. En este espacio encontrarán el sílabo, los materiales de estudio y las actividades programadas.';
$string['defaultwelcomehint'] = '(Docente: haga clic en Editar → Editar ajustes para personalizar este anuncio.)';
$string['addinstitutionallogo'] = 'Agrega tu logo institucional';
$string['addschoollogo'] = 'Agrega tu logo de escuela';
$string['institutionallogoalt'] = 'Logo institucional';
$string['schoollogoalt'] = 'Logo de escuela';
$string['welcomelogoslayout'] = 'Vista previa de recuadros de logos';
$string['welcomelogoslayoutdesc'] = 'Ambos logos se muestran arriba al mismo nivel y el mensaje de bienvenida debajo. Arrastra una imagen en cada recuadro o directamente en el curso.';
$string['logoinstitutional'] = 'Logo institucional (izquierda)';
$string['logoinstitutional_help'] = 'Arrastra y suelta aquí el logo institucional (o suéltalo directamente en el recuadro izquierdo dentro de la bienvenida del curso). Se ajusta al recuadro sin distorsionar la imagen.';
$string['logoschool'] = 'Logo de escuela (derecha)';
$string['logoschool_help'] = 'Arrastra y suelta aquí el logo de escuela (o suéltalo directamente en el recuadro derecho dentro de la bienvenida del curso). Se ajusta al recuadro sin distorsionar la imagen.';
$string['logodrophint'] = 'Arrastra una imagen aquí o haz clic para seleccionar tu logo';
$string['errorinvalidlogoimage'] = 'Por favor selecciona una imagen válida (PNG, JPG, GIF o WEBP).';
$string['errorlogosdisabled'] = 'Los recuadros de logos en la bienvenida están deshabilitados por el administrador.';
$string['enablelogos'] = 'Habilitar recuadros de logos en la bienvenida';
$string['enablelogos_desc'] = 'Si está activado, los docentes podrán agregar o arrastrar el logo institucional y el logo de escuela en la bienvenida. Desactívelo si no es necesario agregar logos.';
$string['logosstatusenabled'] = 'Recuadros de logos en la bienvenida: Habilitados.';
$string['logosstatusdisabled'] = 'Recuadros de logos en la bienvenida: Deshabilitados (solo se muestra el anuncio de bienvenida).';
$string['enablelogosbtn'] = 'Habilitar logos';
$string['disablelogosbtn'] = 'Deshabilitar logos';
$string['pluginsettings'] = 'Configurar logos (Ajustes)';
$string['logosstatusenabledmsg'] = 'Se habilitaron los recuadros de logos en la bienvenida.';
$string['logosstatusdisabledmsg'] = 'Se deshabilitaron los recuadros de logos en la bienvenida.';

$string['licenseapiurl'] = 'URL del servidor de licencias (API HTTPS)';
$string['licenseapiurl_desc'] = 'URL HTTPS del servidor externo de verificación de licencias para validar suscripciones activas.';
$string['licensekey'] = 'Clave de licencia de suscripción';
$string['licensekey_desc'] = 'Ingresa tu clave de licencia del plan Mensual o Premium Anual para desbloquear el anuncio de bienvenida con logos y la organización multidocente (Pestañas / Mosaicos).';
$string['errorinvalidlicenseurl'] = 'La URL del servidor de licencias debe ser una URL HTTPS válida.';
$string['errorlicenseserverunreachable'] = 'No se pudo conectar con el servidor remoto de verificación de licencias.';
$string['errorlicenseinvalidresponse'] = 'El servidor remoto de licencias devolvió una respuesta no válida.';
$string['errorlicenseinvalidkey'] = 'La clave de licencia ingresada no es válida o ha expirado.';
$string['errorlicensemultiteacher'] = 'Las configuraciones multidocente en Pestañas y Mosaicos requieren una suscripción activa verificada con el servidor de licencias.';
$string['errorlicensewelcome'] = 'El anuncio editable de Bienvenida y los recuadros de logos requieren una suscripción activa verificada con el servidor de licencias.';
$string['licensevalidstatus'] = 'Suscripción activa verificada remotamente (Plan: {$a}). Todas las funciones desbloqueadas.';
$string['licensefreestatus'] = 'Plan gratuito activo (estructura de 17 semanas / unidades y Sílabo). Configura una clave de licencia verificada en los ajustes para desbloquear Bienvenida con logos y Pestañas / Mosaicos.';
$string['licensesettingsbtn'] = 'Configurar licencia';
$string['verifylicensebtn'] = 'Verificar licencia ahora';
$string['licenseverifyokmsg'] = 'Licencia verificada correctamente con el servidor remoto (Plan: {$a}).';
$string['licenseverifynone'] = 'No se confirmó una licencia activa válida. Configura la URL HTTPS del servidor y la clave en los ajustes del plugin.';
$string['premiumfeaturelabel'] = 'Función de pago';
$string['multipleteacherslockeddesc'] = 'Se detectaron <strong>{$a->count} docentes</strong> ({$a->names}). La organización multidocente por Pestañas o Mosaicos requiere una suscripción mensual o anual activa verificada en los ajustes del plugin; siguen disponibles los modos Por semanas y Por unidades.';
$string['welcomelockeddesc'] = 'El anuncio editable de "Bienvenidos al curso" y los recuadros arrastrables de logos requieren una suscripción mensual o anual activa verificada en Administración del sitio → Extensiones → Extensiones locales → Diseño de Curso Mauri.';

$string['defaultsyllabustitle'] = 'Sílabo';
$string['defaultsyllabusintro'] = '<p>Descargue el sílabo oficial del curso. <strong>(Docente: edite este recurso para cargar o actualizar el archivo del sílabo.)</strong></p>';

$string['appliedweeksmsg'] = '{$a} semanas de clases';
$string['appliedunitsmsg'] = '{$a} unidades';
$string['templateappliedsuccess'] = 'Plantilla aplicada correctamente: se crearon {$a}, el anuncio editable de bienvenida y el recurso Sílabo.';
$string['templateappliedsuccessfree'] = 'Plantilla aplicada en modo gratuito: se crearon {$a} y el recurso Sílabo. (El anuncio de bienvenida requiere licencia activa.)';

$string['privacy:metadata:local_coursedesignmauri'] = 'Almacena las definiciones de plantillas de curso creadas o modificadas por los usuarios.';
$string['privacy:metadata:local_coursedesignmauri:usermodified'] = 'ID del usuario que creó o modificó la plantilla por última vez.';
$string['privacy:metadata:local_coursedesignmauri:timecreated'] = 'Fecha de creación de la plantilla.';
$string['privacy:metadata:local_coursedesignmauri:timemodified'] = 'Fecha de última modificación de la plantilla.';
$string['privacy:metadata:local_coursedesignmauri_crs'] = 'Almacena la distribución de pestañas o mosaicos por docente en cada curso.';
$string['privacy:metadata:local_coursedesignmauri_crs:courseid'] = 'ID del curso que utiliza la distribución multi-docente.';
$string['privacy:metadata:local_coursedesignmauri_crs:layoutjson'] = 'Estructura JSON que asocia los IDs y nombres de docentes matriculados con sus secciones.';
$string['privacy:metadata:local_coursedesignmauri_crs:timemodified'] = 'Fecha de última actualización de la distribución del curso.';
$string['privacy:metadata:license_server'] = 'Envía la clave de licencia configurada y la URL base de Moodle al servidor remoto de verificación de licencias configurado por el administrador.';
$string['privacy:metadata:license_server:siteurl'] = 'URL base del sitio Moodle ($CFG->wwwroot) usada para validar la suscripción.';
$string['privacy:metadata:license_server:licensekey'] = 'Clave de licencia comercial configurada por el administrador del sitio.';

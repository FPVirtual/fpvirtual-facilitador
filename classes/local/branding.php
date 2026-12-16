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

namespace block_fpfacilitador\local;

/**
 * Versión y licencia Creative Commons que se muestran abajo a la derecha.
 *
 * @package    block_fpfacilitador
 * @copyright  2026 FP Virtual Aragón
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class branding {
    /** @var string[] Licencias admitidas. */
    public const LICENSES = ['by', 'by-sa', 'by-nc', 'by-nc-sa'];

    /** @var string Extensión de Chrome en la que se basa el plugin. */
    public const EXTENSION_URL = 'https://chromewebstore.google.com/detail/abpofjlabipkaacmbcffbfcijkmmplkj';

    /** @var string Licencia por defecto. */
    public const DEFAULT_LICENSE = 'by-nc-sa';

    /**
     * Datos para el pie: versión, nombre, enlace e icono de la licencia.
     *
     * @return array
     */
    public static function footer_data(): array {
        global $OUTPUT;

        $license = get_config('block_fpfacilitador', 'license');
        if (!in_array($license, self::LICENSES, true)) {
            $license = self::DEFAULT_LICENSE;
        }
        $info = \core_plugin_manager::instance()->get_plugin_info('block_fpfacilitador');
        return [
            'release' => $info->release ?? '',
            'licensename' => 'CC ' . strtoupper($license) . ' 4.0',
            'licenseurl' => "https://creativecommons.org/licenses/{$license}/4.0/deed.es",
            'licenseicon' => $OUTPUT->image_url('cc_' . str_replace('-', '_', $license), 'block_fpfacilitador')->out(false),
        ];
    }
}

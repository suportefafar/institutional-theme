<?php
/** Bootstrap do tema FAFAR Institucional. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

foreach ( array(
    'setup', 'seo', 'helpers', 'template-tags', 'responsive-tables', 'assets', 'shortcodes', 'banner', 'integrations',
    'modules/ppgcf', 'modules/ppgca', 'modules/ppgmaf', 'modules/ppgact', 'modules/cemed', 'modules/cemed-blog', 'modules/e-book', 'modules/ementas',
    'modules/curricular-matrix', 'modules/cenex-permissions', 'modules/admin-access', 'modules/registration-pages', 'modules/auditorium-reservations', 'modules/ppgmaf-registration', 'dynamic-pages',
) as $module ) {
    require_once __DIR__ . '/inc/' . $module . '.php';
}

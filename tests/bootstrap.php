<?php
/**
 * Minimal PHPUnit bootstrap: no WordPress test suite is needed, so we
 * exercise DMF_Files directly. It has no WordPress function dependencies and
 * supports the DMF_TESTING escape hatch.
 */

define( 'DMF_TESTING', true );

require_once __DIR__ . '/../includes/class-dmf-files.php';
require_once __DIR__ . '/../includes/class-dmf-report.php';

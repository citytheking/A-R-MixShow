<?php
// Runtime protection for public entry points. Configure PHP itself as well, so
// startup and entry-point parse errors are protected before this file runs.
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
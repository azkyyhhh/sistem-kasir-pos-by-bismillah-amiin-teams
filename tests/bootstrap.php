<?php

declare(strict_types=1);

// Test berjalan di CLI: jangan kirim cookie sesi, cukup mulai sesi in-memory.
ini_set('session.use_cookies', '0');
ini_set('session.cache_limiter', '');

require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/backend/auth.php';

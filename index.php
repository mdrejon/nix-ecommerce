<?php

/*
 * Shared-hosting fallback front controller.
 *
 * When the domain's document root is this project folder, the root .htaccess sends every
 * request to public/ and this file is never used. It only runs if the server ignores
 * .htaccess rewrites, and then simply boots the real front controller — no paths to edit.
 */
require __DIR__.'/public/index.php';

<?php
/** POST /admin/logout (con CSRF). */
AdminAuth::requireLogin();
AdminAuth::logout();
Http::redirect('/admin/login');

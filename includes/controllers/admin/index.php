<?php
/** /admin → primera sección del menú. */
AdminAuth::requireLogin();
Http::redirect(AdminModules::home());

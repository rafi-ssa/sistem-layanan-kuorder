<?php

return [
    'admin_emails' => array_filter(array_map('trim', explode(',', env('KUORDER_ADMIN_EMAILS', 'admin@kuorder.id')))),
];
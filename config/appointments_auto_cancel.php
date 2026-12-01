<?php

return [
    'enabled' => filter_var(
        env('APPOINTMENTS_AUTO_CANCEL_ENABLED', true),
        FILTER_VALIDATE_BOOLEAN
    ),
];

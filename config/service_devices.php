<?php

return [
    'simulation_enabled' => env('SERVICE_DEVICE_SIMULATION_ENABLED', in_array(env('APP_ENV'), ['local', 'testing'], true)),
];

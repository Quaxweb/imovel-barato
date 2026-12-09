<?php

/**
 * API Service: Get properties with same address
 * Returns properties located at the same address as the given property
 */

require __DIR__ . '/../../config.php';
require APP_CONTROLLERS . 'ImovelController.php';

use App\Controllers\ImovelController;

// Call the controller method
ImovelController::getImoveisSameAddress();
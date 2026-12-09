<?php

/**
 * API Service: Get properties in same neighborhood
 * Returns properties located in the same neighborhood as the given property
 */

require __DIR__ . '/../../config.php';
require APP_CONTROLLERS . 'ImovelController.php';

use App\Controllers\ImovelController;

// Call the controller method
ImovelController::getImoveisSameNeighborhood();

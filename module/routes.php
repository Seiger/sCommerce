<?php

use Illuminate\Support\Facades\Route;
use Seiger\sCommerce\Controllers\ManagerModuleController;
use Seiger\sCommerce\Services\ManagerUrl;

// Only register in the group created by Core::registerRoutingModule. The legacy
// execute_module processor may also evaluate the registry's file as module code.
if (defined('IN_MANAGER_MODE') && IN_MANAGER_MODE === true && isset($router)
    && $router->getLastGroupPrefix() === 'modules/' . md5(ManagerUrl::MODULE)) {
    Route::match(['GET', 'POST'], '/', ManagerModuleController::class)->name('sCommerce.manager');
}

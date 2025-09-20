<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

/**
 * Base Controller
 *
 * This is the base controller class that all other controllers extend.
 * It provides common functionality and traits for authorization and validation.
 */
class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;
}

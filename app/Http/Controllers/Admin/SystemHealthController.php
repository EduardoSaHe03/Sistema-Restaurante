<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SystemHealthService;
use Illuminate\View\View;

class SystemHealthController extends Controller
{
    public function index(SystemHealthService $service): View
    {
        return view('admin.system-health.index', [
            'health' => $service->check(),
        ]);
    }
}

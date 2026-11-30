<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ContentAudit;
use Illuminate\View\View;

/** Score de complétude du contenu et suggestions d'amélioration. */
class ContentAuditController extends Controller
{
    public function __invoke(ContentAudit $audit): View
    {
        return view('admin.content-audit', $audit->run());
    }
}

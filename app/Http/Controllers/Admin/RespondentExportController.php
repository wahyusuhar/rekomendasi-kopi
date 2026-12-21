<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\RespondentExportService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RespondentExportController extends Controller
{
    public function __invoke(RespondentExportService $export): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'hasil-responden-');
        $export->write($path);

        return response()
            ->download($path, 'hasil-responden-'.now()->format('Y-m-d').'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend();
    }
}

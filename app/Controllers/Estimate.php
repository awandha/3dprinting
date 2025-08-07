<?php

namespace App\Controllers;

use App\Services\EstimateService;

class Estimate extends BaseController
{
    public function index($filename = null)
    {
        if (!$filename) {
            return $this->response->setJSON(['error' => 'Filename not provided']);
        }

        $service = new EstimateService();
        $result = $service->estimateFromFile($filename);

        return $this->response->setJSON($result);
    }
}

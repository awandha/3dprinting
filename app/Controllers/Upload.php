<?php

namespace App\Controllers;
use CodeIgniter\Controller;
use App\Services\EstimateService;

class Upload extends Controller
{
    public function index()
    {
        return view('upload_form');
    }

    public function uploadFile()
    {
        $file = $this->request->getFile('model_file');

        if ($file->isValid() && !$file->hasMoved()) {
            $randomName = pathinfo($file->getRandomName(), PATHINFO_FILENAME);
            $forcedName = $randomName . '.stl';

            $file->move(WRITEPATH . 'uploads', $forcedName);

            return redirect()->to('/upload/preview/' . $forcedName);
        }

        return 'Upload failed';
    }

    // public function preview($filename)
    // {
    //     return view('preview_model', ['filename' => $filename]);
    // }

    public function preview($filename)
    {
        $estimateService = new EstimateService();
        $estimation = $estimateService->analyzeModel($filename);

        $data = [
            'filename'   => $filename,
            'estimation' => $estimation,
        ];

        return view('preview_model', $data);
    }

    public function serveFile($filename)
    {
        $filePath = WRITEPATH . 'uploads/' . $filename;

        if (!file_exists($filePath)) {
            return $this->response->setStatusCode(404)->setBody('File not found');
        }

        return $this->response
            ->setHeader('Content-Type', 'application/octet-stream')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody(file_get_contents($filePath));
    }
}

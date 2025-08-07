<?php

namespace App\Controllers;

use CodeIgniter\HTTP\Response;
use CodeIgniter\RESTful\ResourceController;

class FilePreview extends ResourceController
{
    public function stl($filename = null)
    {
        $path = WRITEPATH . 'uploads/' . basename($filename);

        if (!is_file($path)) {
            return $this->failNotFound('File not found.');
        }

        // Set appropriate headers
        return response()
            ->setHeader('Content-Type', 'model/stl')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody(file_get_contents($path));
    }
}

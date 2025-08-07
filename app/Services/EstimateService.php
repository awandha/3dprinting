<?php

namespace App\Services;

class EstimateService
{
    protected string $slicerPath = '"C:\Program Files\Prusa3D\PrusaSlicer\prusa-slicer-console.exe"';
    protected string $configPath;
    protected string $uploadDir;
    protected string $gcodeDir;

    public function __construct()
    {
        $this->configPath = APPPATH . 'Config/prusaslicer_config.ini';
        $this->uploadDir  = WRITEPATH . 'uploads/';
        $this->gcodeDir   = WRITEPATH . 'gcode/';

        if (!is_dir($this->gcodeDir)) {
            mkdir($this->gcodeDir, 0777, true);
        }
    }

    public function estimate(string $filename): array
    {
        $stlPath   = $this->uploadDir . $filename;
        $gcodePath = $this->gcodeDir . pathinfo($filename, PATHINFO_FILENAME) . '.gcode';

        if (!file_exists($stlPath)) {
            return ['error' => 'STL file not found'];
        }

        // === STEP 1: Get model info from STL using --info
        $infoCmd = escapeshellcmd($this->slicerPath) .
            ' --info --load ' . escapeshellarg($this->configPath) . ' ' . escapeshellarg($stlPath);
        exec($infoCmd, $infoOutput, $infoReturnCode);

        if ($infoReturnCode !== 0 || empty($infoOutput)) {
            return [
                'error' => 'Failed to extract model info',
                'command' => $infoCmd,
                'output' => $infoOutput,
            ];
        }

        // Parse STL metadata
        $info = [];
        foreach ($infoOutput as $line) {
            if (strpos($line, '=') !== false) {
                [$key, $value] = explode('=', $line, 2);
                $info[trim($key)] = trim($value);
            }
        }

        // === STEP 2: Generate G-code to get print estimates
        $gcodeCmd = escapeshellcmd($this->slicerPath) .
            ' --load ' . escapeshellarg($this->configPath) .
            ' --output ' . escapeshellarg($gcodePath) . ' ' . escapeshellarg($stlPath);
        exec($gcodeCmd, $gcodeOutput, $gcodeReturnCode);

        if ($gcodeReturnCode !== 0) {
            return [
                'error' => 'Slicing failed',
                'command' => $gcodeCmd,
                'output' => $gcodeOutput,
            ];
        }

        if (!file_exists($gcodePath)) {
            return ['error' => 'G-code file not generated'];
        }

        // Parse G-code estimates
        $estimates = [
            'print_time' => 'Unknown',
            'filament_used_mm' => 0,
            'filament_used_g' => 0,
        ];

        $gcodeLines = file($gcodePath);
        foreach ($gcodeLines as $line) {
            if (strpos($line, '; estimated printing time') !== false) {
                $estimates['print_time'] = trim(preg_replace('/.*= /', '', $line));
            }
            if (strpos($line, '; filament used [mm]') !== false) {
                $estimates['filament_used_mm'] = (float) filter_var($line, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
            }
            if (strpos($line, '; filament used [g]') !== false) {
                $estimates['filament_used_g'] = (float) filter_var($line, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
            }
        }

        // === Combine both info + estimate
        return array_merge($info, $estimates);
    }

    // public function analyzeModel(string $filename): array
    // {
    //     $stlPath = $this->uploadDir . $filename;

    //     $cmd = $this->slicerPath .
    //         ' --info --load ' . escapeshellarg($this->configPath) . ' ' .
    //         escapeshellarg($stlPath);

    //     exec($cmd, $output, $returnCode);

    //     if ($returnCode !== 0) {
    //         return [
    //             'error' => 'Model analysis failed',
    //             'output' => $output,
    //             'command' => $cmd,
    //         ];
    //     }

    //     $data = [];
    //     foreach ($output as $line) {
    //         if (preg_match('/^(.+?) = (.+)$/', trim($line), $matches)) {
    //             $key = trim($matches[1]);
    //             $value = is_numeric($matches[2]) ? (float)$matches[2] : trim($matches[2]);
    //             $data[$key] = $value;
    //         }
    //     }

    //     if (isset($data['volume'])) {
    //         $data['volume_cm3'] = round($data['volume'] / 1000, 2); // optional
    //     }

    //     return $data;
    // }

    public function analyzeModelAndSlice(string $filename): array
    {
        $stlPath   = $this->uploadDir . $filename;
        $config    = escapeshellarg($this->configPath);

        // Analyze with --info
        $cmdInfo = $this->slicerPath .
        ' --info --load ' . $config . ' ' . escapeshellarg($stlPath);

        exec($cmdInfo, $infoOutput, $infoCode);

        if ($infoCode !== 0) {
            return ['error' => 'Model analysis failed', 'output' => $infoOutput];
        }

        $result = [];
        foreach ($infoOutput as $line) {
            if (preg_match('/^(.+?)\s*=\s*(.+)$/', trim($line), $matches)) {
                $key = trim($matches[1]);
                $value = trim($matches[2]);

                $key = str_replace(' ', '_', strtolower($key)); // e.g. "size_x"
                $result[$key] = is_numeric($value) ? floatval($value) : $value;
            }
        }

        // Calculate weight (PLA density = 1.24 g/cm³)
        if (isset($result['volume'])) {
            $result['volume_cm3'] = $result['volume'] / 1000; // mm³ to cm³
            $result['weight_g'] = round($result['volume_cm3'] * 1.24, 2);
        }

        // Slice to get time estimate
        $gcodePath = $this->gcodeDir . pathinfo($filename, PATHINFO_FILENAME) . '.gcode';

        $cmdSlice = 'winpty ' . $this->slicerPath .
            ' --load ' . $config .
            ' --output ' . escapeshellarg($gcodePath) . ' ' . escapeshellarg($stlPath);

        exec($cmdSlice, $sliceOutput, $sliceCode);

        if ($sliceCode !== 0 || !file_exists($gcodePath)) {
            $result['print_time'] = 'Unknown';
            $result['slicing_error'] = true;
            $result['slicer_output'] = $sliceOutput;
        } else {
            $gcodeLines = file($gcodePath);
            foreach ($gcodeLines as $line) {
                if (strpos($line, '; estimated printing time') !== false) {
                    $result['print_time'] = trim(preg_replace('/.*= /', '', $line));
                    break;
                }
            }
        }

        return $result;
    }

    public function analyzeModel(string $filename): array
    {
        $stlPath = $this->uploadDir . $filename;

        $cmd = $this->slicerPath .
            ' --info --load ' . escapeshellarg($this->configPath) . ' ' .
            escapeshellarg($stlPath);

        exec($cmd, $output, $returnCode);

        if ($returnCode !== 0) {
            return [
                'error' => 'Model analysis failed',
                'output' => $output,
                'command' => $cmd,
            ];
        }

        $data = [];
        foreach ($output as $line) {
            if (preg_match('/^(.+?) = (.+)$/', trim($line), $matches)) {
                $key = trim($matches[1]);
                $value = is_numeric($matches[2]) ? (float)$matches[2] : trim($matches[2]);
                $data[$key] = $value;
            }
        }

        if (isset($data['volume'])) {
            // Volume in cm³
            $volume_cm3 = $data['volume'] / 1000;
            $data['volume_cm3'] = round($volume_cm3, 2);

            // Estimate weight (grams), assuming PLA ~ 1.24 g/cm³
            $density = 1.24; // g/cm³
            $data['weight_g'] = round($volume_cm3 * $density, 2);

            // Estimate print time (minutes), assuming avg 8 mm³/sec
            $volumetric_speed = 8.0; // mm³/s
            $time_seconds = $data['volume'] / $volumetric_speed;
            $data['print_time_minutes'] = round($time_seconds / 60, 2);

            // Optional: human-readable print time
            $hours = floor($data['print_time_minutes'] / 60);
            $minutes = round($data['print_time_minutes'] % 60);
            $data['print_time_human'] = sprintf("%02dh %02dm", $hours, $minutes);
        }

        return $data;
    }
}

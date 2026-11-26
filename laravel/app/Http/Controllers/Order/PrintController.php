<?php

namespace App\Http\Controllers\Order;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class PrintController extends Controller
{
    private function checkToken(Request $request): void
    {
        $token = (string) env('PRINT_TOKEN');

        abort_if(
            $token === '' || ! hash_equals($token, (string) $request->header('X-Print-Token')),
            401
        );
    }

    public function checkttn(Request $request)
    {
        $this->checkToken($request);

        $dir = storage_path('app/ttn');

        $files = collect(File::isDirectory($dir) ? File::files($dir) : [])
            ->filter(fn ($f) => strtolower($f->getExtension()) === 'pdf')
            ->sortBy(fn ($f) => $f->getMTime())
            ->map(fn ($f) => $f->getFilename())
            ->values();

        return response()->json([
            'status' => 200,
            'files'  => $files,
        ]);
    }

    private function ttnPath(string $key): string
    {
        // Тільки безпечні імена: букви, цифри, - _ . і розширення .pdf
        abort_unless(preg_match('/^[A-Za-z0-9_-]+\.pdf$/i', $key), 400, 'Bad file name');

        $path = storage_path('app/ttn/' . $key);
        abort_unless(is_file($path), 404, 'File not found');

        return $path;
    }

    public function printed(Request $request, $key)
    {
        $this->checkToken($request);

        return response()->download($this->ttnPath($key), $key, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function done(Request $request, $key)
    {
        return response()->json(['status' => 200]);
    }
}
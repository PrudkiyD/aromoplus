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

    public function printed(Request $request, $key)
    {
        return response()->json(['status' => 200]);
    }

    public function done(Request $request, $key)
    {
        return response()->json(['status' => 200]);
    }
}
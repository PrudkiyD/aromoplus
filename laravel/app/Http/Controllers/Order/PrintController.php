<?php

namespace App\Http\Controllers\Order;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class PrintController extends Controller
{
    /**
     * Список ТТН у черзі (від найстаріших до найновіших).
     * GET /order/check-ttn
     */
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

    /**
     * Віддати файл ТТН.
     * GET /order/printed/{key}
     */
    public function printed(Request $request, $key)
    {
        $this->checkToken($request);

        return response()->download($this->ttnPath($key), $key, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    /**
     * Видалити файл ТТН після успішної обробки.
     * GET /order/done/{key}
     */
    public function done(Request $request, $key)
    {
        $this->checkToken($request);

        $path = $this->validKey($key);

        if (! is_file($path)) {
            // Файлу вже немає: вважаємо, що все гаразд, щоб скрипт не застряг
            return response()->json(['status' => 200, 'deleted' => false]);
        }

        if (! @unlink($path)) {
            Log::error("TTN: не вдалося видалити {$key}");
            abort(500, 'Cannot delete file');
        }

        Log::info("TTN: видалено {$key}");

        return response()->json(['status' => 200, 'deleted' => true]);
    }

    // ================= Допоміжні методи =================

    /**
     * Перевірка токена із заголовка X-Print-Token.
     */
    private function checkToken(Request $request): void
    {
        $token = (string) env('PRINT_TOKEN');

        abort_if(
            $token === '' || ! hash_equals($token, (string) $request->header('X-Print-Token')),
            401
        );
    }

    /**
     * Перевіряє ім'я файлу і повертає повний шлях (без перевірки існування).
     */
    private function validKey(string $key): string
    {
        abort_unless(preg_match('/^[A-Za-z0-9_-]+\.pdf$/i', $key), 400, 'Bad file name');

        return storage_path('app/ttn/' . $key);
    }

    /**
     * Повертає шлях до існуючого файлу або 404.
     */
    private function ttnPath(string $key): string
    {
        $path = $this->validKey($key);
        abort_unless(is_file($path), 404, 'File not found');

        return $path;
    }
}
<?php

namespace App\Services;

use App\Models\Exception;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ExceptionRecorder
{
    private bool $recording = false;

    public function record(Throwable $e): void
    {
        // Evita bucles si falla el propio registro.
        if ($this->recording) {
            return;
        }

        $this->recording = true;

        try {
            $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();

            Exception::create([
                'class' => $e::class,
                'message' => Str::limit($this->message($e), 2000),
                'code' => (string) $e->getCode(),
                'file' => Str::after($e->getFile(), base_path().DIRECTORY_SEPARATOR),
                'line' => $e->getLine(),
                'trace' => $this->trace($e),
                'method' => $request?->method(),
                // Sin query string: puede contener tokens.
                'url' => $request ? Str::limit($request->url(), 2000, '') : null,
                'user_id' => auth()->id(),
            ]);
        } catch (Throwable $failure) {
            Log::warning('No se pudo guardar la excepción en base de datos: '.$failure::class);
        } finally {
            $this->recording = false;
        }
    }

    /**
     * El mensaje de QueryException incluye los valores de la consulta (emails,
     * hashes...), así que se guarda el error original del motor.
     */
    private function message(Throwable $e): string
    {
        if ($e instanceof QueryException) {
            return $e->getPrevious()?->getMessage() ?? 'Error de base de datos';
        }

        return $e->getMessage();
    }

    /** Traza sin argumentos, para no guardar contraseñas ni datos personales. */
    private function trace(Throwable $e): string
    {
        return collect($e->getTrace())
            ->take(40)
            ->map(fn (array $frame, int $i) => sprintf(
                '#%d %s(%s): %s%s%s()',
                $i,
                Str::after($frame['file'] ?? '[interno]', base_path().DIRECTORY_SEPARATOR),
                $frame['line'] ?? '-',
                $frame['class'] ?? '',
                $frame['type'] ?? '',
                $frame['function'] ?? '',
            ))
            ->implode("\n");
    }
}

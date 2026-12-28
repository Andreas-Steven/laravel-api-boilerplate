<?php

declare(strict_types=1);

namespace App\Shared\Request;

use Illuminate\Http\Request;

/**
 * Request Data Parser
 *
 * Menggabungkan query string dan request body menjadi satu sumber data
 * untuk RequestParams — padanan versi PSR-7 di proyek Yii3.
 */
final class RequestDataParser implements DataParserInterface
{
    public function __construct(private readonly Request $request) {}

    public function all(): array
    {
        $query = $this->request->query->all();
        $body = $this->request->request->all();

        // JSON body
        if ($this->request->isJson()) {
            $json = $this->request->json()->all();
            if (is_array($json)) {
                $body = array_merge($body, $json);
            }
        }

        return array_merge($query, $body);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $data = $this->all();

        return $data[$key] ?? $default;
    }
}

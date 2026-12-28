<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Shared\ValueObject\Message;
use App\Support\MessageTranslator;
use Illuminate\Http\JsonResponse;

/**
 * API Response Factory
 *
 * Membungkus semua response dalam envelope konsisten:
 * { code, success, message, data[, meta] } — padanan ResponseFactory +
 * presenter pattern di proyek Yii3.
 */
final class ApiResponseFactory
{
    /**
     * Response sukses tanpa meta.
     */
    public static function success(
        mixed $data = null,
        ?Message $message = null,
        int $code = 200,
    ): JsonResponse {
        return new JsonResponse(
            data: [
                'code' => $code,
                'success' => true,
                'message' => $message !== null
                    ? MessageTranslator::translate($message, 'success')
                    : null,
                'data' => $data,
            ],
            status: $code,
        );
    }

    /**
     * Response sukses dengan meta (pagination, dsb).
     *
     * @param  array<string, mixed>  $meta
     */
    public static function successWithMeta(
        mixed $data,
        array $meta,
        ?Message $message = null,
        int $code = 200,
    ): JsonResponse {
        return new JsonResponse(
            data: [
                'code' => $code,
                'success' => true,
                'message' => $message !== null
                    ? MessageTranslator::translate($message, 'success')
                    : null,
                'data' => $data,
                'meta' => $meta,
            ],
            status: $code,
        );
    }

    /**
     * Response gagal.
     */
    public static function fail(
        ?Message $message = null,
        int $code = 400,
        mixed $data = null,
    ): JsonResponse {
        return new JsonResponse(
            data: [
                'code' => $code,
                'success' => false,
                'message' => $message !== null
                    ? MessageTranslator::translate($message, 'error')
                    : null,
                'data' => $data,
            ],
            status: $code,
        );
    }

    /**
     * Response validasi gagal — errors dalam bentuk flat list
     * [{field, message}, ...].
     *
     * @param  array<string, array<int, string>>|array<int, array{field: string, message: string}>  $errors
     */
    public static function validationFailed(
        array $errors,
        ?Message $message = null,
        int $code = 422,
    ): JsonResponse {
        $flattened = [];

        foreach ($errors as $field => $messages) {
            if (is_array($messages)) {
                foreach ($messages as $msg) {
                    $flattened[] = [
                        'field' => (string) $field,
                        'message' => $msg,
                    ];
                }
            } elseif (is_string($messages)) {
                $flattened[] = [
                    'field' => (string) $field,
                    'message' => $messages,
                ];
            }
        }

        return new JsonResponse(
            data: [
                'code' => $code,
                'success' => false,
                'message' => $message !== null
                    ? MessageTranslator::translate($message, 'error')
                    : MessageTranslator::translate(
                        Message::create('validation.failed'),
                        'error'
                    ),
                'data' => [
                    'errors' => $flattened,
                ],
            ],
            status: $code,
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Galat aturan bisnis yang aman ditampilkan ke pengguna.
 */
class BusinessException extends Exception
{
    /**
     * @param  array<string, array<int, string>>  $errors
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        string $message,
        private readonly string $errorCode = 'BUSINESS_RULE',
        private readonly int $httpStatus = Response::HTTP_UNPROCESSABLE_ENTITY,
        private readonly array $errors = [],
        private readonly array $meta = [],
    ) {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }

    public function httpStatus(): int
    {
        return $this->httpStatus;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * @return array<string, mixed>
     */
    public function meta(): array
    {
        return $this->meta;
    }

    public function render(Request $request): ?JsonResponse
    {
        if (! $request->is('api/*') && ! $request->expectsJson()) {
            return null;
        }

        return response()->json(array_filter([
            'success' => false,
            'message' => $this->getMessage(),
            'code' => $this->errorCode,
            'errors' => $this->errors ?: null,
            'meta' => $this->meta ?: null,
        ], static fn ($value) => $value !== null), $this->httpStatus);
    }

    public static function notFound(string $message = 'Data tidak ditemukan.'): self
    {
        return new self($message, 'NOT_FOUND', Response::HTTP_NOT_FOUND);
    }

    public static function forbidden(string $message = 'Anda tidak berwenang melakukan tindakan ini.'): self
    {
        return new self($message, 'FORBIDDEN', Response::HTTP_FORBIDDEN);
    }

    public static function conflict(string $message, string $code = 'CONFLICT'): self
    {
        return new self($message, $code, Response::HTTP_CONFLICT);
    }

    /**
     * @param  array<string, array<int, string>>  $errors
     */
    public static function validation(string $message, array $errors = []): self
    {
        return new self($message, 'VALIDATION_ERROR', Response::HTTP_UNPROCESSABLE_ENTITY, $errors);
    }
}

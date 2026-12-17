<?php

namespace App\Logging;

use App\Services\Support\SensitiveDataRedactor;
use Illuminate\Log\Logger;
use Monolog\LogRecord;
use Throwable;

class RedactSensitiveLogs
{
    public function __construct(private readonly SensitiveDataRedactor $redactor) {}

    public function __invoke(Logger $logger): void
    {
        $monolog = $logger->getLogger();

        if (! method_exists($monolog, 'pushProcessor')) {
            return;
        }

        $monolog->pushProcessor(function (LogRecord $record): LogRecord {
            return $record->with(
                message: $this->redactor->redactValue($record->message),
                context: $this->sanitizeContext($record->context),
                extra: $this->sanitizeContext($record->extra),
            );
        });
    }

    /**
     * @param  array<mixed>  $context
     * @return array<mixed>
     */
    private function sanitizeContext(array $context): array
    {
        $sanitized = [];

        foreach ($context as $key => $value) {
            if (is_string($key) && $this->redactor->isSensitiveKey($key)) {
                $sanitized[$key] = SensitiveDataRedactor::REDACTED;

                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = $this->sanitizeContext($value);

                continue;
            }

            if ($value instanceof Throwable) {
                $sanitized[$key] = [
                    'exception' => get_class($value),
                    'message' => $this->redactor->redactValue($value->getMessage()),
                ];

                continue;
            }

            $sanitized[$key] = $this->redactor->redactValue($value);
        }

        return $sanitized;
    }
}

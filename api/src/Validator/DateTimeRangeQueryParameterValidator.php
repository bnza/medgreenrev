<?php

namespace App\Validator;

use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class DateTimeRangeQueryParameterValidator
{
    private const string MESSAGE = 'Date-time filter values must be valid dates or timestamps; the between operator is not supported.';

    /**
     * @param mixed $value A scalar, list, or comparison-operator map from the query string
     */
    public static function validate(mixed $value, ExecutionContextInterface $context): void
    {
        if (null === $value) {
            return;
        }

        if (!is_array($value)) {
            if (!self::isDateTime($value)) {
                self::addViolation($context);
            }

            return;
        }

        if (array_is_list($value)) {
            foreach ($value as $item) {
                if (!self::isDateTime($item)) {
                    self::addViolation($context);

                    return;
                }
            }

            return;
        }

        foreach ($value as $operator => $operand) {
            if (!in_array($operator, ['gt', 'gte', 'lt', 'lte', 'ne'], true) || !self::isDateTime($operand)) {
                self::addViolation($context);

                return;
            }
        }
    }

    private static function isDateTime(mixed $value): bool
    {
        if (!is_string($value) || '' === $value) {
            return false;
        }

        foreach ([
            '!Y-m-d\\TH:i:sP',
            '!Y-m-d\\TH:i:s.uP',
            '!Y-m-d\\TH:i:s.vP',
            '!Y-m-d\\TH:i:s\\Z',
            '!Y-m-d\\TH:i:s.u\\Z',
            '!Y-m-d\\TH:i:s.v\\Z',
            '!Y-m-d\\TH:i:s',
            '!Y-m-d H:i:s',
            '!Y-m-d',
        ] as $format) {
            try {
                $dateTime = \DateTimeImmutable::createFromFormat($format, $value);
            } catch (\ValueError) {
                return false;
            }

            if (false === $dateTime) {
                continue;
            }

            $errors = \DateTimeImmutable::getLastErrors();
            if (false === $errors || (0 === $errors['warning_count'] && 0 === $errors['error_count'])) {
                return true;
            }
        }

        return false;
    }

    private static function addViolation(ExecutionContextInterface $context): void
    {
        $context->buildViolation(self::MESSAGE)->addViolation();
    }
}

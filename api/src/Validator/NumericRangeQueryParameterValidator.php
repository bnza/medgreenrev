<?php

namespace App\Validator;

use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class NumericRangeQueryParameterValidator
{
    private const string MESSAGE = 'Numeric filter values must be integers; between values must contain two integer bounds separated by "..".';
    private const string MIN_INTEGER = '-2147483648';
    private const string MAX_INTEGER = '2147483647';

    public static function validate(mixed $value, ExecutionContextInterface $context): void
    {
        if (null === $value) {
            return;
        }

        if (!is_array($value)) {
            if (!self::isInteger($value)) {
                self::addViolation($context);
            }

            return;
        }

        if (array_is_list($value)) {
            foreach ($value as $item) {
                if (!self::isInteger($item)) {
                    self::addViolation($context);

                    return;
                }
            }

            return;
        }

        foreach ($value as $operator => $operand) {
            if ('between' === $operator) {
                if (!is_string($operand)) {
                    self::addViolation($context);

                    return;
                }

                $bounds = explode('..', $operand);
                if (2 !== count($bounds) || !self::isInteger($bounds[0]) || !self::isInteger($bounds[1])) {
                    self::addViolation($context);

                    return;
                }

                continue;
            }

            if (in_array($operator, ['gt', 'gte', 'lt', 'lte', 'ne'], true) && !self::isInteger($operand)) {
                self::addViolation($context);

                return;
            }
        }
    }

    private static function isInteger(mixed $value): bool
    {
        if (is_int($value)) {
            return $value >= (int) self::MIN_INTEGER && $value <= (int) self::MAX_INTEGER;
        }

        if (!is_string($value) || 1 !== preg_match('/^[+-]?\d+$/D', $value)) {
            return false;
        }

        $negative = str_starts_with($value, '-');
        $digits = ltrim($value, '+-');
        $digits = ltrim($digits, '0');

        if ('' === $digits) {
            return true;
        }

        $limit = $negative ? substr(self::MIN_INTEGER, 1) : self::MAX_INTEGER;

        return strlen($digits) < strlen($limit)
            || (strlen($digits) === strlen($limit) && strcmp($digits, $limit) <= 0);
    }

    private static function addViolation(ExecutionContextInterface $context): void
    {
        $context->buildViolation(self::MESSAGE)->addViolation();
    }
}

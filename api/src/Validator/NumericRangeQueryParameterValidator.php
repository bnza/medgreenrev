<?php

namespace App\Validator;

use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class NumericRangeQueryParameterValidator
{
    private const string MESSAGE = 'Numeric filter values must be integers; between values must contain two integer bounds separated by "..".';
    private const string SMALL_INTEGER_MESSAGE = 'Numeric filter values must be integers between -32768 and 32767; between values must contain two integer bounds separated by "..".';
    private const string MIN_INTEGER = '-2147483648';
    private const string MAX_INTEGER = '2147483647';
    private const string MIN_SMALL_INTEGER = '-32768';
    private const string MAX_SMALL_INTEGER = '32767';

    public static function validate(mixed $value, ExecutionContextInterface $context): void
    {
        self::validateRange($value, $context, false);
    }

    public static function validateSmallInteger(mixed $value, ExecutionContextInterface $context): void
    {
        self::validateRange($value, $context, true);
    }

    public static function validateSmallIntegerExact(mixed $value, ExecutionContextInterface $context): void
    {
        if (null === $value) {
            return;
        }

        foreach (is_array($value) ? $value : [$value] as $item) {
            if (!self::isInteger($item, true)) {
                self::addViolation($context, true);

                return;
            }
        }
    }

    private static function validateRange(mixed $value, ExecutionContextInterface $context, bool $smallInteger): void
    {
        if (null === $value) {
            return;
        }

        if (!is_array($value)) {
            if (!self::isInteger($value, $smallInteger)) {
                self::addViolation($context, $smallInteger);
            }

            return;
        }

        if (array_is_list($value)) {
            foreach ($value as $item) {
                if (!self::isInteger($item, $smallInteger)) {
                    self::addViolation($context, $smallInteger);

                    return;
                }
            }

            return;
        }

        foreach ($value as $operator => $operand) {
            if ($smallInteger && (is_int($operator) || (is_string($operator) && ctype_digit($operator)))) {
                if (!self::isInteger($operand, true)) {
                    self::addViolation($context, true);

                    return;
                }

                continue;
            }

            if ('between' === $operator) {
                if (!is_string($operand)) {
                    self::addViolation($context, $smallInteger);

                    return;
                }

                $bounds = explode('..', $operand);
                if (2 !== count($bounds) || !self::isInteger($bounds[0], $smallInteger) || !self::isInteger($bounds[1], $smallInteger)) {
                    self::addViolation($context, $smallInteger);

                    return;
                }

                continue;
            }

            if (in_array($operator, ['gt', 'gte', 'lt', 'lte', 'ne'], true) && !self::isInteger($operand, $smallInteger)) {
                self::addViolation($context, $smallInteger);

                return;
            }
        }
    }

    private static function isInteger(mixed $value, bool $smallInteger): bool
    {
        if (is_int($value)) {
            $value = (string) $value;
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

        $min = $smallInteger ? self::MIN_SMALL_INTEGER : self::MIN_INTEGER;
        $max = $smallInteger ? self::MAX_SMALL_INTEGER : self::MAX_INTEGER;
        $limit = $negative ? substr($min, 1) : $max;

        return strlen($digits) < strlen($limit)
            || (strlen($digits) === strlen($limit) && strcmp($digits, $limit) <= 0);
    }

    private static function addViolation(ExecutionContextInterface $context, bool $smallInteger): void
    {
        $context->buildViolation($smallInteger ? self::SMALL_INTEGER_MESSAGE : self::MESSAGE)->addViolation();
    }
}

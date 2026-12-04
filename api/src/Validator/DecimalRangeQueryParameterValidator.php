<?php

namespace App\Validator;

use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class DecimalRangeQueryParameterValidator
{
    private const string MESSAGE = 'Numeric filter values must be valid decimals; between values must contain two decimal bounds separated by "..".';
    private const string DECIMAL_PATTERN = '/^[+-]?(?:\d+(?:\.\d*)?|\.\d+)$/D';
    private const int MAX_LENGTH = 128;

    public static function validate(mixed $value, ExecutionContextInterface $context): void
    {
        if (null === $value) {
            return;
        }

        if (!is_array($value)) {
            if (!self::isDecimal($value)) {
                self::addViolation($context);
            }

            return;
        }

        if (array_is_list($value)) {
            foreach ($value as $item) {
                if (!self::isDecimal($item)) {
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
                if (2 !== count($bounds) || !self::isDecimal($bounds[0]) || !self::isDecimal($bounds[1])) {
                    self::addViolation($context);

                    return;
                }

                continue;
            }

            if (in_array($operator, ['gt', 'gte', 'lt', 'lte', 'ne'], true) && !self::isDecimal($operand)) {
                self::addViolation($context);

                return;
            }
        }
    }

    private static function isDecimal(mixed $value): bool
    {
        if (is_int($value) || (is_float($value) && is_finite($value))) {
            return true;
        }

        return is_string($value)
            && strlen($value) <= self::MAX_LENGTH
            && 1 === preg_match(self::DECIMAL_PATTERN, $value);
    }

    private static function addViolation(ExecutionContextInterface $context): void
    {
        $context->buildViolation(self::MESSAGE)->addViolation();
    }
}
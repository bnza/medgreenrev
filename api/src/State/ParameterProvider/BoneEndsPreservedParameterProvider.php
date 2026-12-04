<?php

namespace App\State\ParameterProvider;

use ApiPlatform\Metadata\Exception\InvalidArgumentException;
use ApiPlatform\Metadata\IriConverterInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Parameter;
use ApiPlatform\State\ParameterNotFound;
use ApiPlatform\State\ParameterProviderInterface;
use App\Entity\Vocabulary\Zoo\BoneEndPreserved;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final readonly class BoneEndsPreservedParameterProvider implements ParameterProviderInterface
{
    public function __construct(private IriConverterInterface $iriConverter)
    {
    }

    public function provide(Parameter $parameter, array $parameters = [], array $context = []): ?Operation
    {
        $value = $parameter->getValue();
        if (null === $value || $value instanceof ParameterNotFound) {
            return $context['operation'] ?? null;
        }

        if (is_array($value)) {
            $isList = array_is_list($value);
            foreach ($value as $key => $item) {
                if ($isList || in_array($key, ['and', 'any'], true)) {
                    $value[$key] = $this->resolveValue($item, $isList);
                }
            }
        } else {
            $value = $this->resolveValue($value, true);
        }

        $parameter->setValue($value);

        return $context['operation'] ?? null;
    }

    private function resolveValue(mixed $value, bool $exact): int|string|null
    {
        if (is_int($value) || (is_string($value) && preg_match('/^[+-]?\d+$/D', $value))) {
            return $this->smallInteger($value, $exact);
        }

        if (!is_string($value) || '' === $value) {
            return null;
        }

        try {
            $resource = $this->iriConverter->getResourceFromIri($value, ['fetch_data' => false, 'map_resource' => false]);
        } catch (InvalidArgumentException) {
            return $exact ? -1 : null;
        }

        if (!$resource instanceof BoneEndPreserved) {
            throw new UnprocessableEntityHttpException('The IRI must identify a bone end preserved.');
        }

        return isset($resource->id) ? $this->smallInteger($resource->id, $exact) : ($exact ? -1 : null);
    }

    private function smallInteger(int|string $value, bool $exact): ?int
    {
        $number = (int) $value;

        return $number >= 0 && $number <= 32767 ? $number : ($exact ? -1 : null);
    }
}
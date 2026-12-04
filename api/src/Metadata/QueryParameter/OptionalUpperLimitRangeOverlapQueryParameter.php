<?php

namespace App\Metadata\QueryParameter;

use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Parameter as OpenApiParameter;
use App\Doctrine\Filter\Parameter\OptionalUpperLimitRangeOverlapParameterFilter;
use App\Validator\NumericRangeQueryParameterValidator;
use Symfony\Component\Validator\Constraints as Assert;

final class OptionalUpperLimitRangeOverlapQueryParameter extends QueryParameter
{
    public function __construct(string $property, string $upperProperty)
    {
        $openApi = [new OpenApiParameter(name: $property, in: 'query', schema: ['type' => 'integer'])];
        foreach (['gt', 'gte', 'lt', 'lte', 'between'] as $operator) {
            $openApi[] = new OpenApiParameter(
                name: "{$property}[{$operator}]",
                in: 'query',
                schema: ['type' => 'between' === $operator ? 'string' : 'integer'],
            );
        }

        parent::__construct(
            schema: ['type' => 'integer'],
            openApi: $openApi,
            filter: new OptionalUpperLimitRangeOverlapParameterFilter(),
            property: $property,
            constraints: [new Assert\Callback([NumericRangeQueryParameterValidator::class, 'validate'])],
            filterContext: ['lowerProperty' => $property, 'upperProperty' => $upperProperty],
        );
    }
}

<?php

namespace App\Metadata\QueryParameter;

use ApiPlatform\Doctrine\Orm\Filter\ChainFilter;
use ApiPlatform\Doctrine\Orm\Filter\ComparisonFilter;
use ApiPlatform\Doctrine\Orm\Filter\ExactFilter;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Parameter as OpenApiParameter;
use App\Validator\DecimalRangeQueryParameterValidator;
use Symfony\Component\Validator\Constraints as Assert;

final class DecimalRangeQueryParameter extends QueryParameter
{
    public function __construct(
        string $property,
        OpenApiParameter|false|null $openApi = null,
        ?false $hydra = null,
    ) {
        parent::__construct(
            schema: ['type' => 'string'],
            openApi: $openApi,
            filter: new ChainFilter([new ExactFilter(), new ComparisonFilter(new ExactFilter())]),
            property: $property,
            hydra: $hydra,
            constraints: [new Assert\Callback([DecimalRangeQueryParameterValidator::class, 'validate'])],
            castToNativeType: false,
        );
    }
}

<?php

namespace App\Metadata\QueryParameter;

use ApiPlatform\Doctrine\Orm\Filter\ExactFilter;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Parameter as OpenApiParameter;

final class IntegerExactQueryParameter extends QueryParameter
{
    public function __construct(
        string $property,
        OpenApiParameter|false|null $openApi = null,
        ?false $hydra = null,
    ) {
        parent::__construct(
            schema: ['type' => 'integer'],
            openApi: $openApi,
            filter: new ExactFilter(),
            property: $property,
            hydra: $hydra,
            castToArray: false,
        );
    }
}

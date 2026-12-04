<?php

namespace App\Metadata\QueryParameter;

use ApiPlatform\Doctrine\Orm\Filter\ExactFilter;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Parameter as OpenApiParameter;
use App\Validator\NumericRangeQueryParameterValidator;
use Symfony\Component\Validator\Constraints as Assert;

final class IntegerExactQueryParameter extends QueryParameter
{
    /** @param bool $smallInteger restrict values to PostgreSQL SMALLINT (-32768 to 32767) */
    public function __construct(
        string $property,
        OpenApiParameter|false|null $openApi = null,
        ?false $hydra = null,
        bool $smallInteger = false,
    ) {
        parent::__construct(
            schema: ['type' => 'integer'],
            openApi: $openApi,
            filter: new ExactFilter(),
            property: $property,
            hydra: $hydra,
            constraints: $smallInteger ? [new Assert\Callback([NumericRangeQueryParameterValidator::class, 'validateSmallIntegerExact'])] : null,
            castToArray: false,
            castToNativeType: $smallInteger ? false : null,
        );
    }
}

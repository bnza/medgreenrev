<?php

namespace App\Metadata\QueryParameter;

use ApiPlatform\Doctrine\Orm\Filter\IriFilter;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Parameter as OpenApiParameter;
use Symfony\Component\Validator\Constraints as Assert;

final class IriQueryParameter extends QueryParameter
{
    /**
     * @param class-string $targetClass
     */
    public function __construct(
        string $property,
        string $targetClass,
        OpenApiParameter|false|null $openApi = null,
        ?false $hydra = null,
    ) {
        parent::__construct(
            schema: ['type' => 'string'],
            openApi: $openApi,
            filter: new IriFilter(),
            property: $property,
            hydra: $hydra,
            constraints: [new Assert\AtLeastOneOf([
                new Assert\Type($targetClass),
                new Assert\All(new Assert\Type($targetClass)),
            ])],
            castToArray: false,
        );
    }
}

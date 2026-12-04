<?php

namespace App\Entity\Vocabulary\Sample;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use App\Metadata\QueryParameter\UnaccentedQueryParameter;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ORM\Table(
    name: 'sample_types',
    schema: 'vocabulary'
)]
#[ApiResource(
    shortName: 'VocSampleType',
    operations: [
        new GetCollection(
            uriTemplate: '/sample/types',
            order: ['value' => 'ASC'],
            parameters: [
                'value' => new UnaccentedQueryParameter(property: 'value'),
            ],
        ),
        new Get(
            uriTemplate: '/sample/types/{id}',
        ),
    ],
    routePrefix: 'vocabulary',
    paginationEnabled: false
)]
class Type
{
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'smallint')]
    #[ApiProperty(required: true)]
    public int $id;

    #[ORM\Column(type: 'string', unique: true)]
    #[Groups([
        'sample_stratigraphic_unit:samples:acl:read',
        'sample:acl:read',
        'sample:export',
    ])]
    public string $code;

    #[ORM\Column(type: 'string', unique: true)]
    #[Groups([
        'sample_stratigraphic_unit:samples:acl:read',
        'sample:acl:read',
        'sample:export',
    ])]
    #[ApiProperty(required: true)]
    public string $value;
}

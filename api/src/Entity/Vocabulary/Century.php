<?php

namespace App\Entity\Vocabulary;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use App\Metadata\QueryParameter\ExactStringQueryParameter;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ORM\Table(
    name: 'centuries',
    schema: 'vocabulary'
)]
#[ApiResource(
    shortName: 'VocCentury',
    description: 'Century vocabulary.',
    operations: [
        new GetCollection(
            uriTemplate: '/centuries',
            order: ['id' => 'ASC'],
            parameters: [
                'value' => new ExactStringQueryParameter(property: 'value'),
            ],
        ),
        new Get(
            uriTemplate: '/centuries/{id}',
        ),
    ],
    routePrefix: 'vocabulary',
    paginationEnabled: false
)]
class Century
{
    #[ORM\Id,
        ORM\Column(type: 'smallint')]
    #[ApiProperty(required: true)]
    public int $id;

    #[ORM\Column(type: 'string', unique: true)]
    #[ApiProperty(required: true)]
    #[Groups([
        'history_written_source:acl:read',
        'history_written_source:export',
    ])]
    public string $value;

    #[ORM\Column(type: 'smallint')]
    #[ApiProperty(required: true)]
    #[Groups([
        'history_written_source:acl:read',
        'history_written_source:export',
    ])]
    public int $chronologyLower;

    #[ORM\Column(type: 'smallint')]
    #[ApiProperty(required: true)]
    #[Groups([
        'history_written_source:acl:read',
        'history_written_source:export',
    ])]
    public int $chronologyUpper;
}

<?php

namespace App\Entity\Data\View\List;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use App\Metadata\QueryParameter\PartialStringQueryParameter;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(
    name: 'vw_zoo_taxonomy_families',
    schema: 'vocabulary'
)]
#[ApiResource(
    shortName: 'ListVocZooTaxonomyFamily',
    operations: [
        new Get(
            uriTemplate: '/zoo/taxonomy_families/{id}',
        ),
        new GetCollection(
            uriTemplate: '/zoo/taxonomy_families',
            parameters: [
                'value' => new PartialStringQueryParameter(property: 'value'),
            ],
        ),
    ],
    routePrefix: 'list/vocabulary',
    order: ['value' => 'ASC'],
)]
class VocabularyZooFamilyView
{
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'IDENTITY'),
        ORM\Column(type: 'string', unique: true)]
    #[ApiProperty(required: true)]
    public readonly string $id;

    #[ORM\Column(type: 'string')]
    public readonly string $value;
}

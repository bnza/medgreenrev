<?php

namespace App\Entity\Vocabulary\Botany;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\QueryParameter;
use App\Doctrine\Filter\SearchPropertyAliasFilter;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ORM\Table(
    name: 'botany_elements',
    schema: 'vocabulary'
)]
#[ORM\UniqueConstraint(columns: ['value'])]
#[ApiResource(
    shortName: 'VocBotanyElement',
    operations: [
        new Get(
            uriTemplate: '/botany/elements/{id}',
        ),
        new GetCollection(
            uriTemplate: '/botany/elements',
            order: ['value' => 'ASC'],
            parameters: [
                'search' => new QueryParameter(
                    filter: new SearchPropertyAliasFilter(properties: ['search' => 'value']),
                    property: 'search',
                ),
            ],
        ),
    ],
    routePrefix: 'vocabulary',
    paginationEnabled: false
)]
class Element
{
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'smallint')]
    #[ApiProperty(required: true)]
    private int $id;

    #[ORM\Column(type: 'string')]
    #[ApiProperty(required: true)]
    #[Groups([
        'botany_charcoal:export',
        'botany_seed:export',
    ])]
    private string $value;

    public function getId(): int
    {
        return $this->id;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function setValue(string $value): Element
    {
        $this->value = $value;

        return $this;
    }
}

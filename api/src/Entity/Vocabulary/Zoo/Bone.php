<?php

namespace App\Entity\Vocabulary\Zoo;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\QueryParameter;
use App\Doctrine\Filter\BoneTeethFilter;
use App\Doctrine\Filter\SearchPropertyAliasFilter;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ORM\Table(
    name: 'zoo_bones',
    schema: 'vocabulary'
)]
#[ORM\UniqueConstraint(columns: ['code'])]
#[ORM\UniqueConstraint(columns: ['value'])]
#[ApiResource(
    shortName: 'VocZooBone',
    operations: [
        new Get(
            uriTemplate: '/zoo/bones/{id}',
        ),
        new GetCollection(
            uriTemplate: '/zoo/bones',
            order: ['value' => 'ASC'],
            parameters: [
                'search' => new QueryParameter(
                    filter: new SearchPropertyAliasFilter(properties: ['search' => 'value']),
                    property: 'search',
                ),
                'teeth' => new QueryParameter(
                    filter: new BoneTeethFilter(properties: ['teeth' => null]),
                    property: 'teeth',
                ),
            ],
        ),
    ],
    routePrefix: 'vocabulary',
    paginationEnabled: false
)]
class Bone
{
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'smallint')]
    #[ApiProperty(required: true)]
    private int $id;

    #[ORM\Column(type: 'string')]
    #[Groups([
        'zoo_bone:export',
        'zoo_tooth:export',
    ])]
    private string $code;

    #[ORM\Column(type: 'string')]
    #[ApiProperty(required: true)]
    #[Groups([
        'zoo_bone:export',
        'zoo_tooth:export',
    ])]
    private string $value;

    public function getId(): int
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): Bone
    {
        $this->code = $code;

        return $this;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function setValue(string $value): Bone
    {
        $this->value = $value;

        return $this;
    }
}

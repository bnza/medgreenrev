<?php

namespace App\Entity\Vocabulary\Zoo;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\QueryParameter;
use App\Doctrine\Filter\SearchMultiPropertyAliasFilter;
use App\Metadata\QueryParameter\ArrayQueryParameter;
use App\Metadata\QueryParameter\IntegerExactQueryParameter;
use App\Metadata\QueryParameter\RequestedOrderQueryParameter;
use App\Repository\ZooTaxonomyRepository;
use App\Validator as AppAssert;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ZooTaxonomyRepository::class)]
#[ORM\Table(
    name: 'zoo_taxonomy',
    schema: 'vocabulary'
)]
#[ORM\UniqueConstraint(columns: ['code'])]
#[ORM\UniqueConstraint(columns: ['value'])]
#[ORM\UniqueConstraint(columns: ['english_name'])]
#[ApiResource(
    shortName: 'VocZooTaxonomy',
    operations: [
        new GetCollection(
            uriTemplate: '/vocabulary/zoo/taxonomies',
            paginationEnabled: true,
            paginationItemsPerPage: 100,
            paginationClientItemsPerPage: true,
            order: ['id' => 'ASC'],
            parameters: [
                'id' => new IntegerExactQueryParameter(property: 'id'),
                'id[]' => new ArrayQueryParameter(property: 'id', itemsSchema: ['type' => 'integer']),
                'search' => new QueryParameter(
                    filter: new SearchMultiPropertyAliasFilter(properties: ['search' => ['value', 'englishName']]),
                    property: 'search',
                ),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[code]' => new RequestedOrderQueryParameter(property: 'code'),
                'order[value]' => new RequestedOrderQueryParameter(property: 'value'),
                'order[englishName]' => new RequestedOrderQueryParameter(property: 'englishName'),
                'order[spanishName]' => new RequestedOrderQueryParameter(property: 'spanishName'),
                'order[class]' => new RequestedOrderQueryParameter(property: 'class'),
                'order[family]' => new RequestedOrderQueryParameter(property: 'family'),
            ],
        ),
        new GetCollection(
            uriTemplate: '/data/vocabulary/zoo/taxonomies',
            paginationEnabled: true,
            order: ['id' => 'DESC'],
            normalizationContext: ['groups' => ['voc_zoo_taxonomy:acl:read']],
            parameters: [
                'id' => new IntegerExactQueryParameter(property: 'id'),
                'id[]' => new ArrayQueryParameter(property: 'id', itemsSchema: ['type' => 'integer']),
                'search' => new QueryParameter(
                    filter: new SearchMultiPropertyAliasFilter(properties: ['search' => ['value', 'englishName']]),
                    property: 'search',
                ),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[code]' => new RequestedOrderQueryParameter(property: 'code'),
                'order[value]' => new RequestedOrderQueryParameter(property: 'value'),
                'order[englishName]' => new RequestedOrderQueryParameter(property: 'englishName'),
                'order[spanishName]' => new RequestedOrderQueryParameter(property: 'spanishName'),
                'order[class]' => new RequestedOrderQueryParameter(property: 'class'),
                'order[family]' => new RequestedOrderQueryParameter(property: 'family'),
            ],
        ),
        new Get(
            uriTemplate: '/vocabulary/zoo/taxonomies/{id}',
        ),
        new Post(
            uriTemplate: '/vocabulary/zoo/taxonomies',
            denormalizationContext: ['groups' => ['voc_zoo_taxonomy:create']],
            securityPostDenormalize: 'is_granted("create", object)',
            validationContext: ['groups' => ['validation:voc_zoo_taxonomy:create']],
        ),
        new Patch(
            uriTemplate: '/vocabulary/zoo/taxonomies/{id}',
            denormalizationContext: ['groups' => ['voc_zoo_taxonomy:update']],
            security: 'is_granted("update", object)',
            validationContext: ['groups' => ['validation:voc_zoo_taxonomy:update']],
        ),
        new Delete(
            uriTemplate: '/vocabulary/zoo/taxonomies/{id}',
            security: 'is_granted("delete", object)',
            validationContext: ['groups' => ['validation:voc_zoo_taxonomy:delete']],
            validate: true
        ),
    ],
    normalizationContext: ['groups' => ['voc_zoo_taxonomy:read']],
    paginationEnabled: false,
)]
#[UniqueEntity(
    fields: ['value'],
    message: 'Duplicate taxonomy value: {{ value }}.',
    groups: ['validation:voc_zoo_taxonomy:create']
)]
#[UniqueEntity(
    fields: ['code'],
    message: 'Duplicate taxonomy code: {{ value }}.',
    groups: ['validation:voc_zoo_taxonomy:create']
)]
#[UniqueEntity(
    fields: ['englishName'],
    message: 'Duplicate taxonomy english name: {{ value }}.',
    groups: ['validation:voc_zoo_taxonomy:create']
)]
#[AppAssert\NotReferenced(self::class, message: 'Cannot delete the taxonomy because it is referenced by: {{ classes }}.', groups: ['validation:voc_zoo_taxonomy:delete'])]
class Taxonomy
{
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'smallint')]
    #[Groups([
        'voc_zoo_taxonomy:read',
        'voc_zoo_taxonomy:acl:read',
    ])]
    #[ApiProperty(required: true)]
    private int $id;

    #[ORM\Column(type: 'string')]
    #[Groups([
        'voc_zoo_taxonomy:read',
        'voc_zoo_taxonomy:acl:read',
        'voc_zoo_taxonomy:create',
        'voc_history_animal:acl:read',
        'zoo_bone:export',
        'zoo_tooth:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:voc_zoo_taxonomy:create',
    ])]
    #[ApiProperty(required: true)]
    private string $code;

    #[ORM\Column(type: 'string')]
    #[Groups([
        'voc_zoo_taxonomy:read',
        'voc_zoo_taxonomy:acl:read',
        'voc_zoo_taxonomy:create',
        'voc_history_animal:acl:read',
        'history_animal:export',
        'zoo_bone:export',
        'zoo_tooth:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:voc_zoo_taxonomy:create',
    ])]
    #[ApiProperty(required: true)]
    private string $value;

    #[ORM\Column(type: 'string')]
    #[Groups([
        'voc_zoo_taxonomy:read',
        'voc_zoo_taxonomy:acl:read',
        'voc_zoo_taxonomy:create',
        'voc_zoo_taxonomy:update',
        'voc_history_animal:acl:read',
        'history_animal:export',
        'zoo_bone:export',
        'zoo_tooth:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:voc_zoo_taxonomy:create',
    ])]
    #[ApiProperty(required: true)]
    private string $englishName;

    #[ORM\Column(type: 'string')]
    #[Groups([
        'voc_zoo_taxonomy:read',
        'voc_zoo_taxonomy:acl:read',
        'voc_zoo_taxonomy:create',
        'voc_zoo_taxonomy:update',
        'voc_history_animal:acl:read',
        'history_animal:export',
        'zoo_bone:export',
        'zoo_tooth:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:voc_zoo_taxonomy:create',
    ])]
    #[ApiProperty(required: true)]
    private string $spanishName;

    #[ORM\Column(type: 'string')]
    #[Groups([
        'voc_zoo_taxonomy:read',
        'voc_zoo_taxonomy:acl:read',
        'voc_zoo_taxonomy:create',
        'voc_zoo_taxonomy:update',
        'voc_history_animal:acl:read',
        'history_animal:export',
        'zoo_bone:export',
        'zoo_tooth:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:voc_zoo_taxonomy:create',
    ])]
    #[ApiProperty(required: true)]
    private string $class;
    #[ORM\Column(type: 'string', nullable: true)]
    #[Groups([
        'voc_zoo_taxonomy:read',
        'voc_zoo_taxonomy:acl:read',
        'voc_zoo_taxonomy:create',
        'voc_zoo_taxonomy:update',
        'voc_history_animal:acl:read',
        'history_animal:export',
        'zoo_bone:export',
        'zoo_tooth:export',
    ])]
    private ?string $family = null;

    public function getId(): int
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): Taxonomy
    {
        $this->code = $code;

        return $this;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function setValue(string $value): Taxonomy
    {
        $this->value = $value;

        return $this;
    }

    public function getEnglishName(): string
    {
        return $this->englishName;
    }

    public function setEnglishName(string $englishName): Taxonomy
    {
        $this->englishName = mb_strtolower($englishName);

        return $this;
    }

    public function getSpanishName(): string
    {
        return $this->spanishName;
    }

    public function setSpanishName(string $spanishName): Taxonomy
    {
        $this->spanishName = mb_strtolower($spanishName);

        return $this;
    }

    public function getClass(): string
    {
        return $this->class;
    }

    public function setClass(string $class): Taxonomy
    {
        $this->class = $class;

        return $this;
    }

    public function getFamily(): ?string
    {
        return $this->family;
    }

    public function setFamily(?string $family): Taxonomy
    {
        $this->family = $family;

        return $this;
    }
}

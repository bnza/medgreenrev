<?php

namespace App\Entity\Data\Join;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\Post;
use App\Entity\Data\ArchaeologicalSite;
use App\Entity\Data\Sample;
use App\Entity\Data\StratigraphicUnit;
use App\Entity\Vocabulary\MediaObject\Type as MediaObjectType;
use App\Entity\Vocabulary\Sample\Type as SampleType;
use App\Metadata\QueryParameter\ArrayQueryParameter;
use App\Metadata\QueryParameter\BooleanQueryParameter;
use App\Metadata\QueryParameter\DateTimeRangeQueryParameter;
use App\Metadata\QueryParameter\ExactStringQueryParameter;
use App\Metadata\QueryParameter\ExistsQueryParameter;
use App\Metadata\QueryParameter\IntegerRangeQueryParameter;
use App\Metadata\QueryParameter\IriQueryParameter;
use App\Metadata\QueryParameter\PartialStringQueryParameter;
use App\Metadata\QueryParameter\RequestedOrderQueryParameter;
use App\Metadata\QueryParameter\UnaccentedQueryParameter;
use App\Validator as AppAssert;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(
    name: 'sample_stratigraphic_units',
)]
#[ApiResource(
    operations: [
        new Get(),
        new GetCollection(
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            parameters: [
                // ------ mediaObject subresource (prefix: `stratigraphicUnit.mediaObjects.mediaObject`)
                'exists[stratigraphicUnit.mediaObjects.mediaObject.description]' => new ExistsQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.description'),
                'stratigraphicUnit.mediaObjects.mediaObject.description' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.description'),
                'stratigraphicUnit.mediaObjects.mediaObject.mimeType' => new PartialStringQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.mimeType'),
                'stratigraphicUnit.mediaObjects.mediaObject.originalFilename' => new PartialStringQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.originalFilename'),
                'stratigraphicUnit.mediaObjects.mediaObject.public' => new BooleanQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.public'),
                'stratigraphicUnit.mediaObjects.mediaObject.sha256' => new ExactStringQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.sha256'),
                'stratigraphicUnit.mediaObjects.mediaObject.sha256[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.sha256'),
                'stratigraphicUnit.mediaObjects.mediaObject.size' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.size'),
                'stratigraphicUnit.mediaObjects.mediaObject.size[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.size', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.mediaObjects.mediaObject.type' => new IriQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.type', targetClass: MediaObjectType::class),
                'stratigraphicUnit.mediaObjects.mediaObject.type.group' => new ExactStringQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.type.group'),
                'stratigraphicUnit.mediaObjects.mediaObject.type.group[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.type.group'),
                'stratigraphicUnit.mediaObjects.mediaObject.type[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.type'),
                'stratigraphicUnit.mediaObjects.mediaObject.uploadDate' => new DateTimeRangeQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.uploadDate'),
                'stratigraphicUnit.mediaObjects.mediaObject.uploadDate[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.uploadDate'),
                'stratigraphicUnit.mediaObjects.mediaObject.uploadedBy.email' => new PartialStringQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.uploadedBy.email'),
                // ------
                // ------ stratigraphicUnit subresource (prefix: `stratigraphicUnit`)
                'exists[stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'exists[stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
                'exists[stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'stratigraphicUnit.description'),
                'exists[stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'stratigraphicUnit.interpretation'),
                'stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
                'stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.description' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.description'),
                'stratigraphicUnit.interpretation' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.interpretation'),
                'stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.number'),
                'stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.site' => new IriQueryParameter(property: 'stratigraphicUnit.site', targetClass: ArchaeologicalSite::class),
                'stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.site'),
                'stratigraphicUnit.year' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.year'),
                'stratigraphicUnit.year[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.year', itemsSchema: ['type' => 'integer']),
                // ------
                'exists[sample.description]' => new ExistsQueryParameter(property: 'sample.description'),
                'exists[stratigraphicUnit.mediaObjects]' => new ExistsQueryParameter(property: 'stratigraphicUnit.mediaObjects'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[sample.number]' => new RequestedOrderQueryParameter(property: 'sample.number'),
                'order[sample.site.code]' => new RequestedOrderQueryParameter(property: 'sample.site.code'),
                'order[sample.year]' => new RequestedOrderQueryParameter(property: 'sample.year'),
                'order[stratigraphicUnit.number]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.number'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[stratigraphicUnit.year]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.year'),
                'sample' => new IriQueryParameter(property: 'sample', targetClass: Sample::class),
                'sample[]' => new ArrayQueryParameter(property: 'sample'),
                'sample.description' => new UnaccentedQueryParameter(property: 'sample.description'),
                'sample.number' => new IntegerRangeQueryParameter(property: 'sample.number'),
                'sample.number[]' => new ArrayQueryParameter(property: 'sample.number', itemsSchema: ['type' => 'integer']),
                'sample.site' => new IriQueryParameter(property: 'sample.site', targetClass: ArchaeologicalSite::class),
                'sample.site[]' => new ArrayQueryParameter(property: 'sample.site'),
                'sample.site.code' => new ExactStringQueryParameter(property: 'sample.site.code'),
                'sample.site.code[]' => new ArrayQueryParameter(property: 'sample.site.code'),
                'sample.type' => new IriQueryParameter(property: 'sample.type', targetClass: SampleType::class),
                'sample.type[]' => new ArrayQueryParameter(property: 'sample.type'),
                'sample.year' => new IntegerRangeQueryParameter(property: 'sample.year'),
                'sample.year[]' => new ArrayQueryParameter(property: 'sample.year', itemsSchema: ['type' => 'integer']),
            ],
        ),
        new GetCollection(
            uriTemplate: '/stratigraphic_units/{parentId}/samples',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            uriVariables: [
                'parentId' => new Link(
                    toProperty: 'stratigraphicUnit',
                    fromClass: StratigraphicUnit::class,
                ),
            ],
            normalizationContext: [
                'groups' => ['sample_stratigraphic_unit:samples:acl:read', 'sample:acl:read'],
            ],
            parameters: [
                // ------ mediaObject subresource (prefix: `stratigraphicUnit.mediaObjects.mediaObject`)
                'exists[stratigraphicUnit.mediaObjects.mediaObject.description]' => new ExistsQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.description'),
                'stratigraphicUnit.mediaObjects.mediaObject.description' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.description'),
                'stratigraphicUnit.mediaObjects.mediaObject.mimeType' => new PartialStringQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.mimeType'),
                'stratigraphicUnit.mediaObjects.mediaObject.originalFilename' => new PartialStringQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.originalFilename'),
                'stratigraphicUnit.mediaObjects.mediaObject.public' => new BooleanQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.public'),
                'stratigraphicUnit.mediaObjects.mediaObject.sha256' => new ExactStringQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.sha256'),
                'stratigraphicUnit.mediaObjects.mediaObject.sha256[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.sha256'),
                'stratigraphicUnit.mediaObjects.mediaObject.size' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.size'),
                'stratigraphicUnit.mediaObjects.mediaObject.size[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.size', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.mediaObjects.mediaObject.type' => new IriQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.type', targetClass: MediaObjectType::class),
                'stratigraphicUnit.mediaObjects.mediaObject.type.group' => new ExactStringQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.type.group'),
                'stratigraphicUnit.mediaObjects.mediaObject.type.group[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.type.group'),
                'stratigraphicUnit.mediaObjects.mediaObject.type[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.type'),
                'stratigraphicUnit.mediaObjects.mediaObject.uploadDate' => new DateTimeRangeQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.uploadDate'),
                'stratigraphicUnit.mediaObjects.mediaObject.uploadDate[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.uploadDate'),
                'stratigraphicUnit.mediaObjects.mediaObject.uploadedBy.email' => new PartialStringQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.uploadedBy.email'),
                // ------
                // ------ stratigraphicUnit subresource (prefix: `stratigraphicUnit`)
                'exists[stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'exists[stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
                'exists[stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'stratigraphicUnit.description'),
                'exists[stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'stratigraphicUnit.interpretation'),
                'stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
                'stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.description' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.description'),
                'stratigraphicUnit.interpretation' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.interpretation'),
                'stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.number'),
                'stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.site' => new IriQueryParameter(property: 'stratigraphicUnit.site', targetClass: ArchaeologicalSite::class),
                'stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.site'),
                'stratigraphicUnit.year' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.year'),
                'stratigraphicUnit.year[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.year', itemsSchema: ['type' => 'integer']),
                // ------
                'exists[sample.description]' => new ExistsQueryParameter(property: 'sample.description'),
                'exists[stratigraphicUnit.mediaObjects]' => new ExistsQueryParameter(property: 'stratigraphicUnit.mediaObjects'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[sample.number]' => new RequestedOrderQueryParameter(property: 'sample.number'),
                'order[sample.site.code]' => new RequestedOrderQueryParameter(property: 'sample.site.code'),
                'order[sample.year]' => new RequestedOrderQueryParameter(property: 'sample.year'),
                'order[stratigraphicUnit.number]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.number'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[stratigraphicUnit.year]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.year'),
                'sample' => new IriQueryParameter(property: 'sample', targetClass: Sample::class),
                'sample[]' => new ArrayQueryParameter(property: 'sample'),
                'sample.description' => new UnaccentedQueryParameter(property: 'sample.description'),
                'sample.number' => new IntegerRangeQueryParameter(property: 'sample.number'),
                'sample.number[]' => new ArrayQueryParameter(property: 'sample.number', itemsSchema: ['type' => 'integer']),
                'sample.site' => new IriQueryParameter(property: 'sample.site', targetClass: ArchaeologicalSite::class),
                'sample.site[]' => new ArrayQueryParameter(property: 'sample.site'),
                'sample.site.code' => new ExactStringQueryParameter(property: 'sample.site.code'),
                'sample.site.code[]' => new ArrayQueryParameter(property: 'sample.site.code'),
                'sample.type' => new IriQueryParameter(property: 'sample.type', targetClass: SampleType::class),
                'sample.type[]' => new ArrayQueryParameter(property: 'sample.type'),
                'sample.year' => new IntegerRangeQueryParameter(property: 'sample.year'),
                'sample.year[]' => new ArrayQueryParameter(property: 'sample.year', itemsSchema: ['type' => 'integer']),
            ],
        ),
        new GetCollection(
            uriTemplate: '/samples/{parentId}/stratigraphic_units',
            formats: ['csv' => 'text/csv', 'jsonld' => 'application/ld+json'],
            uriVariables: [
                'parentId' => new Link(
                    toProperty: 'sample',
                    fromClass: Sample::class,
                ),
            ],
            normalizationContext: [
                'groups' => ['sample_stratigraphic_unit:stratigraphic_units:acl:read', 'sus:acl:read'],
            ],
            parameters: [
                // ------ mediaObject subresource (prefix: `stratigraphicUnit.mediaObjects.mediaObject`)
                'exists[stratigraphicUnit.mediaObjects.mediaObject.description]' => new ExistsQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.description'),
                'stratigraphicUnit.mediaObjects.mediaObject.description' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.description'),
                'stratigraphicUnit.mediaObjects.mediaObject.mimeType' => new PartialStringQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.mimeType'),
                'stratigraphicUnit.mediaObjects.mediaObject.originalFilename' => new PartialStringQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.originalFilename'),
                'stratigraphicUnit.mediaObjects.mediaObject.public' => new BooleanQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.public'),
                'stratigraphicUnit.mediaObjects.mediaObject.sha256' => new ExactStringQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.sha256'),
                'stratigraphicUnit.mediaObjects.mediaObject.sha256[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.sha256'),
                'stratigraphicUnit.mediaObjects.mediaObject.size' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.size'),
                'stratigraphicUnit.mediaObjects.mediaObject.size[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.size', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.mediaObjects.mediaObject.type' => new IriQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.type', targetClass: MediaObjectType::class),
                'stratigraphicUnit.mediaObjects.mediaObject.type.group' => new ExactStringQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.type.group'),
                'stratigraphicUnit.mediaObjects.mediaObject.type.group[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.type.group'),
                'stratigraphicUnit.mediaObjects.mediaObject.type[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.type'),
                'stratigraphicUnit.mediaObjects.mediaObject.uploadDate' => new DateTimeRangeQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.uploadDate'),
                'stratigraphicUnit.mediaObjects.mediaObject.uploadDate[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.uploadDate'),
                'stratigraphicUnit.mediaObjects.mediaObject.uploadedBy.email' => new PartialStringQueryParameter(property: 'stratigraphicUnit.mediaObjects.mediaObject.uploadedBy.email'),
                // ------
                // ------ stratigraphicUnit subresource (prefix: `stratigraphicUnit`)
                'exists[stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'exists[stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
                'exists[stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'stratigraphicUnit.description'),
                'exists[stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'stratigraphicUnit.interpretation'),
                'stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
                'stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.description' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.description'),
                'stratigraphicUnit.interpretation' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.interpretation'),
                'stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.number'),
                'stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.site' => new IriQueryParameter(property: 'stratigraphicUnit.site', targetClass: ArchaeologicalSite::class),
                'stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.site'),
                'stratigraphicUnit.year' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.year'),
                'stratigraphicUnit.year[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.year', itemsSchema: ['type' => 'integer']),
                // ------
                'exists[sample.description]' => new ExistsQueryParameter(property: 'sample.description'),
                'exists[stratigraphicUnit.mediaObjects]' => new ExistsQueryParameter(property: 'stratigraphicUnit.mediaObjects'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[sample.number]' => new RequestedOrderQueryParameter(property: 'sample.number'),
                'order[sample.site.code]' => new RequestedOrderQueryParameter(property: 'sample.site.code'),
                'order[sample.year]' => new RequestedOrderQueryParameter(property: 'sample.year'),
                'order[stratigraphicUnit.number]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.number'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[stratigraphicUnit.year]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.year'),
                'sample' => new IriQueryParameter(property: 'sample', targetClass: Sample::class),
                'sample[]' => new ArrayQueryParameter(property: 'sample'),
                'sample.description' => new UnaccentedQueryParameter(property: 'sample.description'),
                'sample.number' => new IntegerRangeQueryParameter(property: 'sample.number'),
                'sample.number[]' => new ArrayQueryParameter(property: 'sample.number', itemsSchema: ['type' => 'integer']),
                'sample.site' => new IriQueryParameter(property: 'sample.site', targetClass: ArchaeologicalSite::class),
                'sample.site[]' => new ArrayQueryParameter(property: 'sample.site'),
                'sample.site.code' => new ExactStringQueryParameter(property: 'sample.site.code'),
                'sample.site.code[]' => new ArrayQueryParameter(property: 'sample.site.code'),
                'sample.type' => new IriQueryParameter(property: 'sample.type', targetClass: SampleType::class),
                'sample.type[]' => new ArrayQueryParameter(property: 'sample.type'),
                'sample.year' => new IntegerRangeQueryParameter(property: 'sample.year'),
                'sample.year[]' => new ArrayQueryParameter(property: 'sample.year', itemsSchema: ['type' => 'integer']),
            ],
        ),
        new Post(
            securityPostDenormalize: 'is_granted("create", object)',
            validationContext: ['groups' => ['validation:sample_stratigraphic_unit:create']],
        ),
        new Delete(
            security: 'is_granted("delete", object)',
            validationContext: ['groups' => ['validation:sample_stratigraphic_unit:delete']],
            validate: true,
        ),
    ],
    routePrefix: 'data',
    normalizationContext: [
        'groups' => ['sample_stratigraphic_unit:acl:read', 'sample:acl:read', 'sus:acl:read'],
    ],
    order: ['id' => 'DESC'],
)]
#[UniqueEntity(
    fields: ['sample', 'stratigraphicUnit'],
    message: 'Duplicate [sample, stratigraphic unit] combination.',
    groups: ['validation:sample_stratigraphic_unit:create']
)]
#[AppAssert\BelongToTheSameSite(groups: ['validation:sample_stratigraphic_unit:create'])]
#[AppAssert\NotLastJoinEntry(
    joinCollection: 'sampleStratigraphicUnits',
    parentProperty: 'sample',
    groups: ['validation:sample_stratigraphic_unit:delete'],
)]
class SampleStratigraphicUnit
{
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint', unique: true)]
    #[Groups([
        'sample_stratigraphic_unit:acl:read',
        'sample_stratigraphic_unit:stratigraphic_units:acl:read',
        'sample_stratigraphic_unit:samples:acl:read',
    ])]
    #[ApiProperty(required: true)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Sample::class, inversedBy: 'sampleStratigraphicUnits')]
    #[ORM\JoinColumn(name: 'sample_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    #[Groups([
        'sample_stratigraphic_unit:acl:read',
        'sample_stratigraphic_unit:samples:acl:read',
        'sample_stratigraphic_unit:samples:export',
    ])]
    #[Assert\NotBlank(groups: ['validation:sample_stratigraphic_unit:create'])]
    private ?Sample $sample = null;

    #[ORM\ManyToOne(targetEntity: StratigraphicUnit::class, inversedBy: 'stratigraphicUnitSamples')]
    #[ORM\JoinColumn(name: 'su_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    #[Groups([
        'sample_stratigraphic_unit:acl:read',
        'sample_stratigraphic_unit:stratigraphic_units:acl:read',
        'sample_stratigraphic_unit:stratigraphic_units:export',
    ])]
    #[Assert\NotBlank(groups: ['validation:sample_stratigraphic_unit:create'])]
    private ?StratigraphicUnit $stratigraphicUnit = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSample(): ?Sample
    {
        return $this->sample;
    }

    public function setSample(?Sample $sample): SampleStratigraphicUnit
    {
        $this->sample = $sample;

        return $this;
    }

    public function getStratigraphicUnit(): ?StratigraphicUnit
    {
        return $this->stratigraphicUnit;
    }

    public function setStratigraphicUnit(?StratigraphicUnit $stratigraphicUnit): SampleStratigraphicUnit
    {
        $this->stratigraphicUnit = $stratigraphicUnit;

        return $this;
    }
}

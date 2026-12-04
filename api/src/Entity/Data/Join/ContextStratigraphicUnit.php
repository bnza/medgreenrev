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
use App\Entity\Data\Context;
use App\Entity\Data\StratigraphicUnit;
use App\Entity\Vocabulary\MediaObject\Type as MediaObjectType;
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
use Doctrine\ORM\Mapping\SequenceGenerator;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(
    name: 'context_stratigraphic_units',
)]
#[ORM\UniqueConstraint(columns: ['su_id', 'context_id'])]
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
                'context' => new IriQueryParameter(property: 'context', targetClass: Context::class),
                'context[]' => new ArrayQueryParameter(property: 'context'),
                'context.name' => new PartialStringQueryParameter(property: 'context.name'),
                'context.site' => new IriQueryParameter(property: 'context.site', targetClass: ArchaeologicalSite::class),
                'context.site[]' => new ArrayQueryParameter(property: 'context.site'),
                'context.site.code' => new ExactStringQueryParameter(property: 'context.site.code'),
                'context.site.code[]' => new ArrayQueryParameter(property: 'context.site.code'),
                'context.type' => new ExactStringQueryParameter(property: 'context.type'),
                'context.type[]' => new ArrayQueryParameter(property: 'context.type'),
                'context.description' => new UnaccentedQueryParameter(property: 'context.description'),
                'exists[context.description]' => new ExistsQueryParameter(property: 'context.description'),
                'exists[stratigraphicUnit.mediaObjects]' => new ExistsQueryParameter(property: 'stratigraphicUnit.mediaObjects'),
                'order[context.name]' => new RequestedOrderQueryParameter(property: 'context.name'),
                'order[context.site.code]' => new RequestedOrderQueryParameter(property: 'context.site.code'),
                'order[context.type]' => new RequestedOrderQueryParameter(property: 'context.type'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
            ],
        ),
        new GetCollection(
            uriTemplate: '/stratigraphic_units/{parentId}/contexts',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            uriVariables: [
                'parentId' => new Link(
                    toProperty: 'stratigraphicUnit',
                    fromClass: StratigraphicUnit::class,
                ),
            ],
            normalizationContext: [
                'groups' => ['context_stratigraphic_unit:contexts:acl:read', 'context:acl:read'],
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
                'context' => new IriQueryParameter(property: 'context', targetClass: Context::class),
                'context[]' => new ArrayQueryParameter(property: 'context'),
                'context.name' => new PartialStringQueryParameter(property: 'context.name'),
                'context.site' => new IriQueryParameter(property: 'context.site', targetClass: ArchaeologicalSite::class),
                'context.site[]' => new ArrayQueryParameter(property: 'context.site'),
                'context.site.code' => new ExactStringQueryParameter(property: 'context.site.code'),
                'context.site.code[]' => new ArrayQueryParameter(property: 'context.site.code'),
                'context.type' => new ExactStringQueryParameter(property: 'context.type'),
                'context.type[]' => new ArrayQueryParameter(property: 'context.type'),
                'context.description' => new UnaccentedQueryParameter(property: 'context.description'),
                'exists[context.description]' => new ExistsQueryParameter(property: 'context.description'),
                'exists[stratigraphicUnit.mediaObjects]' => new ExistsQueryParameter(property: 'stratigraphicUnit.mediaObjects'),
                'order[context.name]' => new RequestedOrderQueryParameter(property: 'context.name'),
                'order[context.site.code]' => new RequestedOrderQueryParameter(property: 'context.site.code'),
                'order[context.type]' => new RequestedOrderQueryParameter(property: 'context.type'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
            ],
        ),
        new GetCollection(
            uriTemplate: '/contexts/{parentId}/stratigraphic_units',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            uriVariables: [
                'parentId' => new Link(
                    toProperty: 'context',
                    fromClass: Context::class,
                ),
            ],
            normalizationContext: [
                'groups' => ['context_stratigraphic_unit:stratigraphic_units:acl:read', 'sus:acl:read'],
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
                'context' => new IriQueryParameter(property: 'context', targetClass: Context::class),
                'context[]' => new ArrayQueryParameter(property: 'context'),
                'context.name' => new PartialStringQueryParameter(property: 'context.name'),
                'context.site' => new IriQueryParameter(property: 'context.site', targetClass: ArchaeologicalSite::class),
                'context.site[]' => new ArrayQueryParameter(property: 'context.site'),
                'context.site.code' => new ExactStringQueryParameter(property: 'context.site.code'),
                'context.site.code[]' => new ArrayQueryParameter(property: 'context.site.code'),
                'context.type' => new ExactStringQueryParameter(property: 'context.type'),
                'context.type[]' => new ArrayQueryParameter(property: 'context.type'),
                'context.description' => new UnaccentedQueryParameter(property: 'context.description'),
                'exists[context.description]' => new ExistsQueryParameter(property: 'context.description'),
                'exists[stratigraphicUnit.mediaObjects]' => new ExistsQueryParameter(property: 'stratigraphicUnit.mediaObjects'),
                'order[context.name]' => new RequestedOrderQueryParameter(property: 'context.name'),
                'order[context.site.code]' => new RequestedOrderQueryParameter(property: 'context.site.code'),
                'order[context.type]' => new RequestedOrderQueryParameter(property: 'context.type'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
            ],
        ),
        new Post(
            securityPostDenormalize: 'is_granted("create", object)',
            validationContext: ['groups' => ['validation:context_stratigraphic_unit:create']],
        ),
        new Delete(
            security: 'is_granted("delete", object)',
            validationContext: ['groups' => ['validation:context_stratigraphic_unit:delete']],
            validate: true,
        ),
    ],
    routePrefix: 'data',
    normalizationContext: [
        'groups' => ['context_stratigraphic_unit:acl:read'],
    ],
    order: ['id' => 'DESC'],
)]
#[UniqueEntity(
    fields: ['context', 'stratigraphicUnit'],
    message: 'Duplicate [context, stratigraphic unit] combination.',
    groups: ['validation:context_stratigraphic_unit:create'])]
#[AppAssert\BelongToTheSameSite(groups: ['validation:context_stratigraphic_unit:create'])]
#[AppAssert\NotLastJoinEntry(
    joinCollection: 'contextStratigraphicUnits',
    parentProperty: 'context',
    groups: ['validation:context_stratigraphic_unit:delete'],
)]
class ContextStratigraphicUnit
{
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint', unique: true)]
    #[SequenceGenerator(sequenceName: 'context_id_seq')]
    #[Groups([
        'context_stratigraphic_unit:acl:read',
        'context_stratigraphic_unit:contexts:acl:read',
        'context_stratigraphic_unit:stratigraphic_units:acl:read',
    ])]
    #[ApiProperty(required: true)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: StratigraphicUnit::class, inversedBy: 'stratigraphicUnitContexts')]
    #[ORM\JoinColumn(name: 'su_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    #[Groups([
        'context_stratigraphic_unit:acl:read',
        'context_stratigraphic_unit:stratigraphic_units:acl:read',
        'context_stratigraphic_unit:stratigraphic_units:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:context_stratigraphic_unit:create',
    ])]
    private ?StratigraphicUnit $stratigraphicUnit = null;

    #[ORM\ManyToOne(targetEntity: Context::class, inversedBy: 'contextStratigraphicUnits')]
    #[ORM\JoinColumn(name: 'context_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    #[Groups([
        'context_stratigraphic_unit:acl:read',
        'context_stratigraphic_unit:contexts:acl:read',
        'context_stratigraphic_unit:contexts:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:context_stratigraphic_unit:create',
    ])]
    private ?Context $context = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): ContextStratigraphicUnit
    {
        $this->id = $id;

        return $this;
    }

    public function getStratigraphicUnit(): ?StratigraphicUnit
    {
        return $this->stratigraphicUnit;
    }

    public function setStratigraphicUnit(?StratigraphicUnit $stratigraphicUnit): ContextStratigraphicUnit
    {
        $this->stratigraphicUnit = $stratigraphicUnit;

        return $this;
    }

    public function getContext(): ?Context
    {
        return $this->context;
    }

    public function setContext(?Context $context): ContextStratigraphicUnit
    {
        $this->context = $context;

        return $this;
    }
}

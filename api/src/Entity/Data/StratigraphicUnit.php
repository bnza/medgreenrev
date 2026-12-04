<?php

namespace App\Entity\Data;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\QueryParameter;
use App\Dto\Output\WfsGetFeatureCollectionExtentMatched;
use App\Dto\Output\WfsGetFeatureCollectionNumberMatched;
use App\Entity\Data\Botany\Charcoal;
use App\Entity\Data\Botany\Seed;
use App\Entity\Data\Join\ContextStratigraphicUnit;
use App\Entity\Data\Join\MediaObject\MediaObjectStratigraphicUnit;
use App\Entity\Data\Join\SampleStratigraphicUnit;
use App\Entity\Data\View\Code\StratigraphicUnitCodeView;
use App\Entity\Data\Zoo\Bone;
use App\Entity\Data\Zoo\Tooth;
use App\Entity\Vocabulary\MediaObject\Type as MediaObjectType;
use App\Metadata\ExportFeatureCollection;
use App\Metadata\GetAggregatedFeatureCollection;
use App\Metadata\QueryParameter\ArrayQueryParameter;
use App\Metadata\QueryParameter\BooleanQueryParameter;
use App\Metadata\QueryParameter\DateTimeRangeQueryParameter;
use App\Metadata\QueryParameter\ExactStringQueryParameter;
use App\Metadata\QueryParameter\ExistsQueryParameter;
use App\Metadata\QueryParameter\GrantedParentSiteQueryParameter;
use App\Metadata\QueryParameter\IntegerRangeQueryParameter;
use App\Metadata\QueryParameter\IriQueryParameter;
use App\Metadata\QueryParameter\PartialStringQueryParameter;
use App\Metadata\QueryParameter\RequestedOrderQueryParameter;
use App\Metadata\QueryParameter\UnaccentedQueryParameter;
use App\Repository\StratigraphicUnitRepository;
use App\State\GeoserverAggregatedExtentMatchedProvider;
use App\State\GeoserverAggregatedNumberMatchedProvider;
use App\Validator as AppAssert;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\SequenceGenerator;
use Doctrine\ORM\Mapping\Table;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[Entity(repositoryClass: StratigraphicUnitRepository::class)]
#[Table(
    name: 'sus',
)]
#[ORM\UniqueConstraint(columns: ['site_id', 'year', 'number'])]
#[ApiResource(
    operations: [
        new Get(
            uriTemplate: '/data/stratigraphic_units/{id}',
        ),
        new GetCollection(
            uriTemplate: '/data/stratigraphic_units',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            parameters: [
                // ------ mediaObject subresource (prefix: `mediaObjects.mediaObject`)
                'exists[mediaObjects.mediaObject.description]' => new ExistsQueryParameter(property: 'mediaObjects.mediaObject.description'),
                'mediaObjects.mediaObject.description' => new UnaccentedQueryParameter(property: 'mediaObjects.mediaObject.description'),
                'mediaObjects.mediaObject.mimeType' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.mimeType'),
                'mediaObjects.mediaObject.originalFilename' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.originalFilename'),
                'mediaObjects.mediaObject.public' => new BooleanQueryParameter(property: 'mediaObjects.mediaObject.public'),
                'mediaObjects.mediaObject.sha256' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.sha256'),
                'mediaObjects.mediaObject.sha256[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.sha256'),
                'mediaObjects.mediaObject.size' => new IntegerRangeQueryParameter(property: 'mediaObjects.mediaObject.size', hydra: false),
                'mediaObjects.mediaObject.size[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.size', itemsSchema: ['type' => 'integer']),
                'mediaObjects.mediaObject.type' => new IriQueryParameter(property: 'mediaObjects.mediaObject.type', targetClass: MediaObjectType::class),
                'mediaObjects.mediaObject.type.group' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.type.group'),
                'mediaObjects.mediaObject.type.group[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type.group'),
                'mediaObjects.mediaObject.type[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type'),
                'mediaObjects.mediaObject.uploadDate' => new DateTimeRangeQueryParameter(property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadDate[]' => new QueryParameter(schema: ['type' => 'string'], property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadedBy.email' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.uploadedBy.email'),
                // ------
                'site' => new IriQueryParameter(property: 'site', targetClass: ArchaeologicalSite::class),
                'site[]' => new ArrayQueryParameter(property: 'site'),
                'area' => new ExactStringQueryParameter(property: 'area'),
                'area[]' => new ArrayQueryParameter(property: 'area'),
                'building' => new ExactStringQueryParameter(property: 'building'),
                'building[]' => new ArrayQueryParameter(property: 'building'),
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower'),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper'),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnitContexts.context' => new IriQueryParameter(property: 'stratigraphicUnitContexts.context', targetClass: Context::class),
                'stratigraphicUnitContexts.context[]' => new ArrayQueryParameter(property: 'stratigraphicUnitContexts.context'),
                'stratigraphicUnitSamples.sample' => new IriQueryParameter(property: 'stratigraphicUnitSamples.sample', targetClass: Sample::class),
                'stratigraphicUnitSamples.sample[]' => new ArrayQueryParameter(property: 'stratigraphicUnitSamples.sample'),
                'stratigraphicUnitContexts.context.name' => new PartialStringQueryParameter(property: 'stratigraphicUnitContexts.context.name'),
                'number' => new IntegerRangeQueryParameter(property: 'number'),
                'number[]' => new ArrayQueryParameter(property: 'number', itemsSchema: ['type' => 'integer']),
                'year' => new IntegerRangeQueryParameter(property: 'year'),
                'year[]' => new ArrayQueryParameter(property: 'year', itemsSchema: ['type' => 'integer']),
                'description' => new UnaccentedQueryParameter(property: 'description'),
                'interpretation' => new UnaccentedQueryParameter(property: 'interpretation'),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower'),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper'),
                'exists[description]' => new ExistsQueryParameter(property: 'description'),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects'),
                'granted' => new GrantedParentSiteQueryParameter(),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[area]' => new RequestedOrderQueryParameter(property: 'area'),
                'order[building]' => new RequestedOrderQueryParameter(property: 'building'),
                'order[year]' => new RequestedOrderQueryParameter(property: 'year'),
                'order[number]' => new RequestedOrderQueryParameter(property: 'number'),
                'order[site.code]' => new RequestedOrderQueryParameter(property: 'site.code'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'search' => new QueryParameter(
                    filter: 'app.filter.su_code_search',
                    property: 'codeView.code',
                ),
            ],
        ),
        new GetCollection(
            uriTemplate: '/data/archaeological_sites/{parentId}/stratigraphic_units',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            uriVariables: [
                'parentId' => new Link(
                    toProperty: 'site',
                    fromClass: ArchaeologicalSite::class,
                ),
            ],
            parameters: [
                // ------ mediaObject subresource (prefix: `mediaObjects.mediaObject`)
                'exists[mediaObjects.mediaObject.description]' => new ExistsQueryParameter(property: 'mediaObjects.mediaObject.description'),
                'mediaObjects.mediaObject.description' => new UnaccentedQueryParameter(property: 'mediaObjects.mediaObject.description'),
                'mediaObjects.mediaObject.mimeType' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.mimeType'),
                'mediaObjects.mediaObject.originalFilename' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.originalFilename'),
                'mediaObjects.mediaObject.public' => new BooleanQueryParameter(property: 'mediaObjects.mediaObject.public'),
                'mediaObjects.mediaObject.sha256' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.sha256'),
                'mediaObjects.mediaObject.sha256[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.sha256'),
                'mediaObjects.mediaObject.size' => new IntegerRangeQueryParameter(property: 'mediaObjects.mediaObject.size', hydra: false),
                'mediaObjects.mediaObject.size[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.size', itemsSchema: ['type' => 'integer']),
                'mediaObjects.mediaObject.type' => new IriQueryParameter(property: 'mediaObjects.mediaObject.type', targetClass: MediaObjectType::class),
                'mediaObjects.mediaObject.type.group' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.type.group'),
                'mediaObjects.mediaObject.type.group[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type.group'),
                'mediaObjects.mediaObject.type[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type'),
                'mediaObjects.mediaObject.uploadDate' => new DateTimeRangeQueryParameter(property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadDate[]' => new QueryParameter(schema: ['type' => 'string'], property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadedBy.email' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.uploadedBy.email'),
                // ------
                'site' => new IriQueryParameter(property: 'site', targetClass: ArchaeologicalSite::class),
                'site[]' => new ArrayQueryParameter(property: 'site'),
                'area' => new ExactStringQueryParameter(property: 'area'),
                'area[]' => new ArrayQueryParameter(property: 'area'),
                'building' => new ExactStringQueryParameter(property: 'building'),
                'building[]' => new ArrayQueryParameter(property: 'building'),
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower'),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper'),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnitContexts.context' => new IriQueryParameter(property: 'stratigraphicUnitContexts.context', targetClass: Context::class),
                'stratigraphicUnitContexts.context[]' => new ArrayQueryParameter(property: 'stratigraphicUnitContexts.context'),
                'stratigraphicUnitSamples.sample' => new IriQueryParameter(property: 'stratigraphicUnitSamples.sample', targetClass: Sample::class),
                'stratigraphicUnitSamples.sample[]' => new ArrayQueryParameter(property: 'stratigraphicUnitSamples.sample'),
                'stratigraphicUnitContexts.context.name' => new PartialStringQueryParameter(property: 'stratigraphicUnitContexts.context.name'),
                'number' => new IntegerRangeQueryParameter(property: 'number'),
                'number[]' => new ArrayQueryParameter(property: 'number', itemsSchema: ['type' => 'integer']),
                'year' => new IntegerRangeQueryParameter(property: 'year'),
                'year[]' => new ArrayQueryParameter(property: 'year', itemsSchema: ['type' => 'integer']),
                'description' => new UnaccentedQueryParameter(property: 'description'),
                'interpretation' => new UnaccentedQueryParameter(property: 'interpretation'),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower'),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper'),
                'exists[description]' => new ExistsQueryParameter(property: 'description'),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects'),
                'granted' => new GrantedParentSiteQueryParameter(),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[area]' => new RequestedOrderQueryParameter(property: 'area'),
                'order[building]' => new RequestedOrderQueryParameter(property: 'building'),
                'order[year]' => new RequestedOrderQueryParameter(property: 'year'),
                'order[number]' => new RequestedOrderQueryParameter(property: 'number'),
                'order[site.code]' => new RequestedOrderQueryParameter(property: 'site.code'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'search' => new QueryParameter(
                    filter: 'app.filter.su_code_search',
                    property: 'codeView.code',
                ),
            ]
        ),
        new Delete(
            uriTemplate: '/data/stratigraphic_units/{id}',
            security: 'is_granted("delete", object)',
            validationContext: ['groups' => ['validation:su:delete']],
            validate: true
        ),
        new Patch(
            uriTemplate: '/data/stratigraphic_units/{id}',
            security: 'is_granted("update", object)',
        ),
        new Post(
            uriTemplate: '/data/stratigraphic_units',
            securityPostDenormalize: 'is_granted("create", object)',
            validationContext: ['groups' => ['validation:su:create']],
        ),
        new GetAggregatedFeatureCollection(
            uriTemplate: '/features/stratigraphic_units.{_format}',
            typeName: 'mgr:archaeological_sites',
            parentAccessor: 'site',
            entityTypeName: 'mgr:stratigraphic_units',
            parameters: [
                // ------ mediaObject subresource (prefix: `mediaObjects.mediaObject`)
                'exists[mediaObjects.mediaObject.description]' => new ExistsQueryParameter(property: 'mediaObjects.mediaObject.description'),
                'mediaObjects.mediaObject.description' => new UnaccentedQueryParameter(property: 'mediaObjects.mediaObject.description'),
                'mediaObjects.mediaObject.mimeType' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.mimeType'),
                'mediaObjects.mediaObject.originalFilename' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.originalFilename'),
                'mediaObjects.mediaObject.public' => new BooleanQueryParameter(property: 'mediaObjects.mediaObject.public'),
                'mediaObjects.mediaObject.sha256' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.sha256'),
                'mediaObjects.mediaObject.sha256[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.sha256'),
                'mediaObjects.mediaObject.size' => new IntegerRangeQueryParameter(property: 'mediaObjects.mediaObject.size', hydra: false),
                'mediaObjects.mediaObject.size[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.size', itemsSchema: ['type' => 'integer']),
                'mediaObjects.mediaObject.type' => new IriQueryParameter(property: 'mediaObjects.mediaObject.type', targetClass: MediaObjectType::class),
                'mediaObjects.mediaObject.type.group' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.type.group'),
                'mediaObjects.mediaObject.type.group[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type.group'),
                'mediaObjects.mediaObject.type[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type'),
                'mediaObjects.mediaObject.uploadDate' => new DateTimeRangeQueryParameter(property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadDate[]' => new QueryParameter(schema: ['type' => 'string'], property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadedBy.email' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.uploadedBy.email'),
                // ------
                'site' => new IriQueryParameter(property: 'site', targetClass: ArchaeologicalSite::class),
                'site[]' => new ArrayQueryParameter(property: 'site'),
                'area' => new ExactStringQueryParameter(property: 'area'),
                'area[]' => new ArrayQueryParameter(property: 'area'),
                'building' => new ExactStringQueryParameter(property: 'building'),
                'building[]' => new ArrayQueryParameter(property: 'building'),
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower'),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper'),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnitContexts.context' => new IriQueryParameter(property: 'stratigraphicUnitContexts.context', targetClass: Context::class),
                'stratigraphicUnitContexts.context[]' => new ArrayQueryParameter(property: 'stratigraphicUnitContexts.context'),
                'stratigraphicUnitSamples.sample' => new IriQueryParameter(property: 'stratigraphicUnitSamples.sample', targetClass: Sample::class),
                'stratigraphicUnitSamples.sample[]' => new ArrayQueryParameter(property: 'stratigraphicUnitSamples.sample'),
                'stratigraphicUnitContexts.context.name' => new PartialStringQueryParameter(property: 'stratigraphicUnitContexts.context.name'),
                'number' => new IntegerRangeQueryParameter(property: 'number'),
                'number[]' => new ArrayQueryParameter(property: 'number', itemsSchema: ['type' => 'integer']),
                'year' => new IntegerRangeQueryParameter(property: 'year'),
                'year[]' => new ArrayQueryParameter(property: 'year', itemsSchema: ['type' => 'integer']),
                'description' => new UnaccentedQueryParameter(property: 'description'),
                'interpretation' => new UnaccentedQueryParameter(property: 'interpretation'),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower'),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper'),
                'exists[description]' => new ExistsQueryParameter(property: 'description'),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects'),
                'granted' => new GrantedParentSiteQueryParameter(),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[area]' => new RequestedOrderQueryParameter(property: 'area'),
                'order[building]' => new RequestedOrderQueryParameter(property: 'building'),
                'order[year]' => new RequestedOrderQueryParameter(property: 'year'),
                'order[number]' => new RequestedOrderQueryParameter(property: 'number'),
                'order[site.code]' => new RequestedOrderQueryParameter(property: 'site.code'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
            ],
        ),
        new Get(
            uriTemplate: '/features/number_matched/stratigraphic_units',
            defaults: ['typeName' => 'mgr:archaeological_sites', 'parentAccessor' => 'site'],
            normalizationContext: ['groups' => ['wfs_number_matched:read']],
            output: WfsGetFeatureCollectionNumberMatched::class,
            provider: GeoserverAggregatedNumberMatchedProvider::class,
            parameters: [
                // ------ mediaObject subresource (prefix: `mediaObjects.mediaObject`)
                'exists[mediaObjects.mediaObject.description]' => new ExistsQueryParameter(property: 'mediaObjects.mediaObject.description', hydra: false),
                'mediaObjects.mediaObject.description' => new UnaccentedQueryParameter(property: 'mediaObjects.mediaObject.description', hydra: false),
                'mediaObjects.mediaObject.mimeType' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.mimeType', hydra: false),
                'mediaObjects.mediaObject.originalFilename' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.originalFilename', hydra: false),
                'mediaObjects.mediaObject.public' => new BooleanQueryParameter(property: 'mediaObjects.mediaObject.public', hydra: false),
                'mediaObjects.mediaObject.sha256' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.sha256', hydra: false),
                'mediaObjects.mediaObject.sha256[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.sha256'),
                'mediaObjects.mediaObject.size' => new IntegerRangeQueryParameter(property: 'mediaObjects.mediaObject.size', hydra: false),
                'mediaObjects.mediaObject.size[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.size', itemsSchema: ['type' => 'integer']),
                'mediaObjects.mediaObject.type' => new IriQueryParameter(property: 'mediaObjects.mediaObject.type', targetClass: MediaObjectType::class, hydra: false),
                'mediaObjects.mediaObject.type.group' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.type.group', hydra: false),
                'mediaObjects.mediaObject.type.group[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type.group'),
                'mediaObjects.mediaObject.type[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type'),
                'mediaObjects.mediaObject.uploadDate' => new DateTimeRangeQueryParameter(property: 'mediaObjects.mediaObject.uploadDate', hydra: false),
                'mediaObjects.mediaObject.uploadDate[]' => new QueryParameter(schema: ['type' => 'string'], property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadedBy.email' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.uploadedBy.email', hydra: false),
                // ------
                'site' => new IriQueryParameter(property: 'site', targetClass: ArchaeologicalSite::class, hydra: false),
                'site[]' => new ArrayQueryParameter(property: 'site'),
                'area' => new ExactStringQueryParameter(property: 'area', hydra: false),
                'area[]' => new ArrayQueryParameter(property: 'area'),
                'building' => new ExactStringQueryParameter(property: 'building', hydra: false),
                'building[]' => new ArrayQueryParameter(property: 'building'),
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower', hydra: false),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper', hydra: false),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnitContexts.context' => new IriQueryParameter(property: 'stratigraphicUnitContexts.context', targetClass: Context::class, hydra: false),
                'stratigraphicUnitContexts.context[]' => new ArrayQueryParameter(property: 'stratigraphicUnitContexts.context'),
                'stratigraphicUnitSamples.sample' => new IriQueryParameter(property: 'stratigraphicUnitSamples.sample', targetClass: Sample::class, hydra: false),
                'stratigraphicUnitSamples.sample[]' => new ArrayQueryParameter(property: 'stratigraphicUnitSamples.sample'),
                'stratigraphicUnitContexts.context.name' => new PartialStringQueryParameter(property: 'stratigraphicUnitContexts.context.name', hydra: false),
                'number' => new IntegerRangeQueryParameter(property: 'number', hydra: false),
                'number[]' => new ArrayQueryParameter(property: 'number', itemsSchema: ['type' => 'integer']),
                'year' => new IntegerRangeQueryParameter(property: 'year', hydra: false),
                'year[]' => new ArrayQueryParameter(property: 'year', itemsSchema: ['type' => 'integer']),
                'description' => new UnaccentedQueryParameter(property: 'description', hydra: false),
                'interpretation' => new UnaccentedQueryParameter(property: 'interpretation', hydra: false),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower', hydra: false),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper', hydra: false),
                'exists[description]' => new ExistsQueryParameter(property: 'description', hydra: false),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects', hydra: false),
                'granted' => new GrantedParentSiteQueryParameter(hydra: false),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[area]' => new RequestedOrderQueryParameter(property: 'area'),
                'order[building]' => new RequestedOrderQueryParameter(property: 'building'),
                'order[year]' => new RequestedOrderQueryParameter(property: 'year'),
                'order[number]' => new RequestedOrderQueryParameter(property: 'number'),
                'order[site.code]' => new RequestedOrderQueryParameter(property: 'site.code'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
            ],
        ),
        new Get(
            uriTemplate: '/features/extent_matched/stratigraphic_units',
            defaults: ['typeName' => 'mgr:archaeological_sites', 'parentAccessor' => 'site'],
            normalizationContext: ['groups' => ['wfs_extent_matched:read']],
            output: WfsGetFeatureCollectionExtentMatched::class,
            provider: GeoserverAggregatedExtentMatchedProvider::class,
            parameters: [
                // ------ mediaObject subresource (prefix: `mediaObjects.mediaObject`)
                'exists[mediaObjects.mediaObject.description]' => new ExistsQueryParameter(property: 'mediaObjects.mediaObject.description', hydra: false),
                'mediaObjects.mediaObject.description' => new UnaccentedQueryParameter(property: 'mediaObjects.mediaObject.description', hydra: false),
                'mediaObjects.mediaObject.mimeType' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.mimeType', hydra: false),
                'mediaObjects.mediaObject.originalFilename' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.originalFilename', hydra: false),
                'mediaObjects.mediaObject.public' => new BooleanQueryParameter(property: 'mediaObjects.mediaObject.public', hydra: false),
                'mediaObjects.mediaObject.sha256' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.sha256', hydra: false),
                'mediaObjects.mediaObject.sha256[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.sha256'),
                'mediaObjects.mediaObject.size' => new IntegerRangeQueryParameter(property: 'mediaObjects.mediaObject.size', hydra: false),
                'mediaObjects.mediaObject.size[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.size', itemsSchema: ['type' => 'integer']),
                'mediaObjects.mediaObject.type' => new IriQueryParameter(property: 'mediaObjects.mediaObject.type', targetClass: MediaObjectType::class, hydra: false),
                'mediaObjects.mediaObject.type.group' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.type.group', hydra: false),
                'mediaObjects.mediaObject.type.group[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type.group'),
                'mediaObjects.mediaObject.type[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type'),
                'mediaObjects.mediaObject.uploadDate' => new DateTimeRangeQueryParameter(property: 'mediaObjects.mediaObject.uploadDate', hydra: false),
                'mediaObjects.mediaObject.uploadDate[]' => new QueryParameter(schema: ['type' => 'string'], property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadedBy.email' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.uploadedBy.email', hydra: false),
                // ------
                'site' => new IriQueryParameter(property: 'site', targetClass: ArchaeologicalSite::class, hydra: false),
                'site[]' => new ArrayQueryParameter(property: 'site'),
                'area' => new ExactStringQueryParameter(property: 'area', hydra: false),
                'area[]' => new ArrayQueryParameter(property: 'area'),
                'building' => new ExactStringQueryParameter(property: 'building', hydra: false),
                'building[]' => new ArrayQueryParameter(property: 'building'),
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower', hydra: false),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper', hydra: false),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnitContexts.context' => new IriQueryParameter(property: 'stratigraphicUnitContexts.context', targetClass: Context::class, hydra: false),
                'stratigraphicUnitContexts.context[]' => new ArrayQueryParameter(property: 'stratigraphicUnitContexts.context'),
                'stratigraphicUnitSamples.sample' => new IriQueryParameter(property: 'stratigraphicUnitSamples.sample', targetClass: Sample::class, hydra: false),
                'stratigraphicUnitSamples.sample[]' => new ArrayQueryParameter(property: 'stratigraphicUnitSamples.sample'),
                'stratigraphicUnitContexts.context.name' => new PartialStringQueryParameter(property: 'stratigraphicUnitContexts.context.name', hydra: false),
                'number' => new IntegerRangeQueryParameter(property: 'number', hydra: false),
                'number[]' => new ArrayQueryParameter(property: 'number', itemsSchema: ['type' => 'integer']),
                'year' => new IntegerRangeQueryParameter(property: 'year', hydra: false),
                'year[]' => new ArrayQueryParameter(property: 'year', itemsSchema: ['type' => 'integer']),
                'description' => new UnaccentedQueryParameter(property: 'description', hydra: false),
                'interpretation' => new UnaccentedQueryParameter(property: 'interpretation', hydra: false),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower', hydra: false),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper', hydra: false),
                'exists[description]' => new ExistsQueryParameter(property: 'description', hydra: false),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects', hydra: false),
                'granted' => new GrantedParentSiteQueryParameter(hydra: false),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[area]' => new RequestedOrderQueryParameter(property: 'area'),
                'order[building]' => new RequestedOrderQueryParameter(property: 'building'),
                'order[year]' => new RequestedOrderQueryParameter(property: 'year'),
                'order[number]' => new RequestedOrderQueryParameter(property: 'number'),
                'order[site.code]' => new RequestedOrderQueryParameter(property: 'site.code'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
            ],
        ),
        new ExportFeatureCollection(
            uriTemplate: '/features/export/stratigraphic_units',
            typeName: 'mgr:stratigraphic_units',
            parameters: [
                // ------ mediaObject subresource (prefix: `mediaObjects.mediaObject`)
                'exists[mediaObjects.mediaObject.description]' => new ExistsQueryParameter(property: 'mediaObjects.mediaObject.description'),
                'mediaObjects.mediaObject.description' => new UnaccentedQueryParameter(property: 'mediaObjects.mediaObject.description'),
                'mediaObjects.mediaObject.mimeType' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.mimeType'),
                'mediaObjects.mediaObject.originalFilename' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.originalFilename'),
                'mediaObjects.mediaObject.public' => new BooleanQueryParameter(property: 'mediaObjects.mediaObject.public'),
                'mediaObjects.mediaObject.sha256' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.sha256'),
                'mediaObjects.mediaObject.sha256[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.sha256'),
                'mediaObjects.mediaObject.size' => new IntegerRangeQueryParameter(property: 'mediaObjects.mediaObject.size', hydra: false),
                'mediaObjects.mediaObject.size[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.size', itemsSchema: ['type' => 'integer']),
                'mediaObjects.mediaObject.type' => new IriQueryParameter(property: 'mediaObjects.mediaObject.type', targetClass: MediaObjectType::class),
                'mediaObjects.mediaObject.type.group' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.type.group'),
                'mediaObjects.mediaObject.type.group[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type.group'),
                'mediaObjects.mediaObject.type[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type'),
                'mediaObjects.mediaObject.uploadDate' => new DateTimeRangeQueryParameter(property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadDate[]' => new QueryParameter(schema: ['type' => 'string'], property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadedBy.email' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.uploadedBy.email'),
                // ------
                'site' => new IriQueryParameter(property: 'site', targetClass: ArchaeologicalSite::class),
                'site[]' => new ArrayQueryParameter(property: 'site'),
                'area' => new ExactStringQueryParameter(property: 'area'),
                'area[]' => new ArrayQueryParameter(property: 'area'),
                'building' => new ExactStringQueryParameter(property: 'building'),
                'building[]' => new ArrayQueryParameter(property: 'building'),
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower'),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper'),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnitContexts.context' => new IriQueryParameter(property: 'stratigraphicUnitContexts.context', targetClass: Context::class),
                'stratigraphicUnitContexts.context[]' => new ArrayQueryParameter(property: 'stratigraphicUnitContexts.context'),
                'stratigraphicUnitSamples.sample' => new IriQueryParameter(property: 'stratigraphicUnitSamples.sample', targetClass: Sample::class),
                'stratigraphicUnitSamples.sample[]' => new ArrayQueryParameter(property: 'stratigraphicUnitSamples.sample'),
                'stratigraphicUnitContexts.context.name' => new PartialStringQueryParameter(property: 'stratigraphicUnitContexts.context.name'),
                'number' => new IntegerRangeQueryParameter(property: 'number'),
                'number[]' => new ArrayQueryParameter(property: 'number', itemsSchema: ['type' => 'integer']),
                'year' => new IntegerRangeQueryParameter(property: 'year'),
                'year[]' => new ArrayQueryParameter(property: 'year', itemsSchema: ['type' => 'integer']),
                'description' => new UnaccentedQueryParameter(property: 'description'),
                'interpretation' => new UnaccentedQueryParameter(property: 'interpretation'),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower'),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper'),
                'exists[description]' => new ExistsQueryParameter(property: 'description'),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects'),
                'granted' => new GrantedParentSiteQueryParameter(),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[area]' => new RequestedOrderQueryParameter(property: 'area'),
                'order[building]' => new RequestedOrderQueryParameter(property: 'building'),
                'order[year]' => new RequestedOrderQueryParameter(property: 'year'),
                'order[number]' => new RequestedOrderQueryParameter(property: 'number'),
                'order[site.code]' => new RequestedOrderQueryParameter(property: 'site.code'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
            ],
        ),
    ],
    normalizationContext: ['groups' => ['sus:acl:read']],
    denormalizationContext: ['groups' => ['su:create']],
    order: ['id' => 'DESC'],
)]
#[UniqueEntity(
    fields: ['site', 'year', 'number'],
    message: 'Duplicate [site, year, number] combination.',
    groups: ['validation:su:create']
)]
#[AppAssert\NotReferenced(StratigraphicUnit::class, message: 'Cannot delete the stratigraphic unit because it is referenced by: {{ classes }}.', groups: ['validation:su:delete'])]
class StratigraphicUnit
{
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint', unique: true)]
    #[SequenceGenerator(sequenceName: 'context_id_seq')]
    #[Groups([
        'sus:acl:read',
        'sus:export',
        'context_stratigraphic_unit:acl:read',
        'microstratigraphic_unit:acl:read',
    ])]
    #[ApiProperty(required: true)]
    private int $id;

    #[ORM\ManyToOne(targetEntity: ArchaeologicalSite::class)]
    #[ORM\JoinColumn(name: 'site_id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'abs_dating_analysis:read',
        'botany_charcoal:acl:read',
        'botany_charcoal:export',
        'botany_seed:acl:read',
        'botany_seed:export',
        'individual:acl:read',
        'individual:export',
        'microstratigraphic_unit:acl:read',
        'microstratigraphic_unit:export',
        'pottery:export',
        'pottery:acl:read',
        'su:create',
        'sus:acl:read',
        'sus:export',
        'zoo_bone:acl:read',
        'zoo_bone:export',
        'zoo_tooth:acl:read',
        'zoo_tooth:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:su:create',
    ])]
    #[ApiProperty(required: true)]
    private ArchaeologicalSite $site;

    #[ORM\Column(type: 'string', nullable: true)]
    #[Groups([
        'su:create',
        'sus:acl:read',
        'context_stratigraphic_unit:acl:read',
        'sus:export',
    ])]
    private ?string $area = null;

    #[ORM\Column(type: 'string', nullable: true)]
    #[Groups([
        'su:create',
        'sus:acl:read',
        'context_stratigraphic_unit:acl:read',
        'sus:export',
    ])]
    private ?string $building = null;

    #[ORM\Column(type: 'integer')]
    #[Groups([
        'su:create',
        'sus:acl:read',
        'sus:export',
    ])]
    #[Assert\AtLeastOneOf([
        new Assert\EqualTo(value: 0, groups: ['validation:su:create']),
        new Assert\Sequentially([
            new Assert\GreaterThanOrEqual(value: 2000),
            new AppAssert\IsLessThanOrEqualToCurrentYear(),
        ],
            groups: ['validation:su:create']),
    ],
        groups: ['validation:su:create']
    )]
    private int $year = 0;

    #[ORM\Column(type: 'integer')]
    #[Groups([
        'su:create',
        'sus:acl:read',
        'sus:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:su:create',
    ])]
    #[Assert\Positive(groups: [
        'validation:su:create',
    ])]
    #[ApiProperty(required: true)]
    private int $number;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups([
        'su:create',
        'sus:acl:read',
        'sus:export',
    ])]
    private string $description;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups([
        'su:create',
        'sus:acl:read',
        'context_stratigraphic_unit:acl:read',
        'sus:export',
    ])]
    private string $interpretation;

    #[ORM\Column(type: 'smallint', nullable: true)]
    #[Groups([
        'su:create',
        'sus:acl:read',
        'sus:export',
    ])]
    #[Assert\GreaterThanOrEqual(value: -32768, groups: ['validation:su:create'])]
    #[AppAssert\IsLessThanOrEqualToCurrentYear(groups: ['validation:su:create'])]
    #[Assert\LessThanOrEqual(propertyPath: 'chronologyUpper', groups: ['validation:su:create'])]
    private ?int $chronologyLower = null;

    #[ORM\Column(type: 'smallint', nullable: true)]
    #[Groups([
        'su:create',
        'sus:acl:read',
        'sus:export',
    ])]
    #[Assert\GreaterThanOrEqual(value: -32768, groups: ['validation:su:create'])]
    #[AppAssert\IsLessThanOrEqualToCurrentYear(groups: ['validation:su:create'])]
    #[Assert\GreaterThanOrEqual(propertyPath: 'chronologyLower', groups: ['validation:su:create'])]
    private ?int $chronologyUpper = null;

    #[ORM\OneToMany(targetEntity: Charcoal::class, mappedBy: 'stratigraphicUnit')]
    private Collection $botanyCharcoals;
    #[ORM\OneToMany(targetEntity: Seed::class, mappedBy: 'stratigraphicUnit')]
    private Collection $botanySeeds;

    #[ORM\OneToMany(targetEntity: Individual::class, mappedBy: 'stratigraphicUnit')]
    private Collection $individuals;

    #[ORM\OneToMany(
        targetEntity: MediaObjectStratigraphicUnit::class,
        mappedBy: 'item',
        orphanRemoval: true
    )]
    private Collection $mediaObjects;

    #[ORM\OneToMany(targetEntity: MicrostratigraphicUnit::class, mappedBy: 'stratigraphicUnit')]
    private Collection $microstratigraphicUnits;

    #[ORM\OneToMany(targetEntity: Pottery::class, mappedBy: 'stratigraphicUnit')]
    private Collection $potteries;

    #[ORM\OneToMany(targetEntity: ContextStratigraphicUnit::class, mappedBy: 'stratigraphicUnit')]
    private Collection $stratigraphicUnitContexts;

    #[ORM\OneToMany(targetEntity: SampleStratigraphicUnit::class, mappedBy: 'stratigraphicUnit')]
    private Collection $stratigraphicUnitSamples;

    #[ORM\OneToMany(targetEntity: Bone::class, mappedBy: 'stratigraphicUnit')]
    private Collection $zooBones;

    #[ORM\OneToMany(targetEntity: Tooth::class, mappedBy: 'stratigraphicUnit')]
    private Collection $zooTeeth;
    #[ORM\OneToOne(
        targetEntity: StratigraphicUnitCodeView::class,
        mappedBy: 'stratigraphicUnit'
    )]
    private ?StratigraphicUnitCodeView $codeView = null;

    public function __construct()
    {
        $this->botanyCharcoals = new ArrayCollection();
        $this->botanySeeds = new ArrayCollection();
        $this->individuals = new ArrayCollection();
        $this->mediaObjects = new ArrayCollection();
        $this->microstratigraphicUnits = new ArrayCollection();
        $this->potteries = new ArrayCollection();
        $this->stratigraphicUnitContexts = new ArrayCollection();
        $this->stratigraphicUnitSamples = new ArrayCollection();
        $this->zooBones = new ArrayCollection();
        $this->zooTeeth = new ArrayCollection();
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getSite(): ArchaeologicalSite
    {
        return $this->site;
    }

    public function setSite(ArchaeologicalSite $site): StratigraphicUnit
    {
        $this->site = $site;

        return $this;
    }

    public function getArea(): ?string
    {
        return $this->area;
    }

    public function setArea(?string $area): StratigraphicUnit
    {
        $this->area = $area ?? null;

        return $this;
    }

    public function getBuilding(): ?string
    {
        return $this->building;
    }

    public function setBuilding(?string $building): StratigraphicUnit
    {
        $this->building = $building ?? null;

        return $this;
    }

    public function getYear(): int
    {
        return $this->year;
    }

    public function setYear(int $year): StratigraphicUnit
    {
        $this->year = $year;

        return $this;
    }

    public function getNumber(): int
    {
        return $this->number;
    }

    public function setNumber(int $number): StratigraphicUnit
    {
        $this->number = $number;

        return $this;
    }

    public function getChronologyLower(): ?int
    {
        return $this->chronologyLower;
    }

    public function setChronologyLower(?int $chronologyLower): StratigraphicUnit
    {
        $this->chronologyLower = $chronologyLower;

        return $this;
    }

    public function getChronologyUpper(): ?int
    {
        return $this->chronologyUpper;
    }

    public function setChronologyUpper(?int $chronologyUpper): StratigraphicUnit
    {
        $this->chronologyUpper = $chronologyUpper;

        return $this;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): StratigraphicUnit
    {
        $this->description = $description;

        return $this;
    }

    public function getBotanyCharcoals(): Collection
    {
        return $this->botanyCharcoals;
    }

    public function setBotanyCharcoals(Collection $botanyCharcoals): StratigraphicUnit
    {
        $this->botanyCharcoals = $botanyCharcoals;

        return $this;
    }

    public function getBotanySeeds(): Collection
    {
        return $this->botanySeeds;
    }

    public function setBotanySeeds(Collection $botanySeeds): StratigraphicUnit
    {
        $this->botanySeeds = $botanySeeds;

        return $this;
    }

    public function getInterpretation(): string
    {
        return $this->interpretation;
    }

    public function setInterpretation(string $interpretation): StratigraphicUnit
    {
        $this->interpretation = $interpretation;

        return $this;
    }

    public function getIndividuals(): Collection
    {
        return $this->individuals;
    }

    public function setIndividuals(Collection $individuals): StratigraphicUnit
    {
        $this->individuals = $individuals;

        return $this;
    }

    public function getMicrostratigraphicUnits(): Collection
    {
        return $this->microstratigraphicUnits;
    }

    public function setMicrostratigraphicUnits(Collection $microstratigraphicUnits): StratigraphicUnit
    {
        $this->microstratigraphicUnits = $microstratigraphicUnits;

        return $this;
    }

    public function getPotteries(): Collection
    {
        return $this->potteries;
    }

    public function setPotteries(Collection $potteries): StratigraphicUnit
    {
        $this->potteries = $potteries;

        return $this;
    }

    public function getStratigraphicUnitContexts(): Collection
    {
        return $this->stratigraphicUnitContexts;
    }

    public function setStratigraphicUnitContexts(Collection $stratigraphicUnitContexts): StratigraphicUnit
    {
        $this->stratigraphicUnitContexts = $stratigraphicUnitContexts;

        return $this;
    }

    public function getStratigraphicUnitSamples(): Collection
    {
        return $this->stratigraphicUnitSamples;
    }

    public function setStratigraphicUnitSamples(Collection $stratigraphicUnitSamples): StratigraphicUnit
    {
        $this->stratigraphicUnitSamples = $stratigraphicUnitSamples;

        return $this;
    }

    public function getZooBones(): Collection
    {
        return $this->zooBones;
    }

    public function setZooBones(Collection $zooBones): StratigraphicUnit
    {
        $this->zooBones = $zooBones;

        return $this;
    }

    public function getZooTeeth(): Collection
    {
        return $this->zooTeeth;
    }

    public function setZooTeeth(Collection $zooTeeth): StratigraphicUnit
    {
        $this->zooTeeth = $zooTeeth;

        return $this;
    }

    #[Groups([
        'abs_dating_analysis:read',
        'botany_charcoal:acl:read',
        'botany_charcoal:export',
        'botany_seed:acl:read',
        'botany_seed:export',
        'individual:acl:read',
        'individual:export',
        'sus:acl:read',
        'context_stratigraphic_unit:acl:read',
        'microstratigraphic_unit:acl:read',
        'microstratigraphic_unit:export',
        'pottery:acl:read',
        'pottery:export',
        'stratigraphic_unit_relationship:read',
        'zoo_bone:acl:read',
        'zoo_bone:export',
        'zoo_tooth:acl:read',
        'zoo_tooth:export',
    ])]
    #[ApiProperty(required: true)]
    public function getCode(): string
    {
        return $this->codeView->getCode();
    }
}

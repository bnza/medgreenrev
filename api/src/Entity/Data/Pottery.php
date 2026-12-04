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
use App\Entity\Data\Join\Analysis\AnalysisPottery;
use App\Entity\Data\Join\MediaObject\MediaObjectPottery;
use App\Entity\Data\Join\PotteryDecoration;
use App\Entity\Data\View\Code\PotteryCodeView;
use App\Entity\Vocabulary\Analysis\Type as AnalysisType;
use App\Entity\Vocabulary\CulturalContext;
use App\Entity\Vocabulary\MediaObject\Type as MediaObjectType;
use App\Entity\Vocabulary\Pottery\Decoration;
use App\Entity\Vocabulary\Pottery\FunctionalForm;
use App\Entity\Vocabulary\Pottery\FunctionalGroup;
use App\Entity\Vocabulary\Pottery\Shape;
use App\Entity\Vocabulary\Pottery\SurfaceTreatment;
use App\Metadata\ExportFeatureCollection;
use App\Metadata\GetAggregatedFeatureCollection;
use App\Metadata\QueryParameter\ArrayQueryParameter;
use App\Metadata\QueryParameter\BooleanQueryParameter;
use App\Metadata\QueryParameter\DateTimeRangeQueryParameter;
use App\Metadata\QueryParameter\ExactStringQueryParameter;
use App\Metadata\QueryParameter\ExistsQueryParameter;
use App\Metadata\QueryParameter\GrantedParentStratigraphicUnitQueryParameter;
use App\Metadata\QueryParameter\IntegerExactQueryParameter;
use App\Metadata\QueryParameter\IntegerRangeQueryParameter;
use App\Metadata\QueryParameter\IriQueryParameter;
use App\Metadata\QueryParameter\PartialStringQueryParameter;
use App\Metadata\QueryParameter\RequestedOrderQueryParameter;
use App\Metadata\QueryParameter\UnaccentedQueryParameter;
use App\State\GeoserverAggregatedExtentMatchedProvider;
use App\State\GeoserverAggregatedNumberMatchedProvider;
use App\State\SiteChildCollectionProvider;
use App\Util\EntityOneToManyRelationshipSynchronizer;
use App\Validator as AppAssert;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: \App\Repository\PotteryRepository::class)]
#[ORM\Table(
    name: 'potteries',
)]
#[AppAssert\NotReferenced(self::class, message: 'Cannot delete the pottery because it is referenced by: {{ classes }}.', groups: ['validation:pottery:delete'])]
#[ApiResource(
    operations: [
        new Get(
            uriTemplate: '/data/potteries/{id}',
        ),
        new GetCollection(
            uriTemplate: '/data/potteries',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            parameters: [
                // ------ analyses subresource (prefix: `analyses.analysis`)
                'analyses.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.identifier' => new PartialStringQueryParameter(property: 'analyses.analysis.identifier'),
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory'),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible'),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status'),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary'),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: AnalysisType::class),
                'analyses.analysis.type[]' => new ArrayQueryParameter(property: 'analyses.analysis.type'),
                'analyses.analysis.type.code' => new ExactStringQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.code[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.group' => new ExactStringQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.type.group[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.year' => new IntegerRangeQueryParameter(property: 'analyses.analysis.year'),
                'analyses.analysis.year[]' => new ArrayQueryParameter(property: 'analyses.analysis.year', itemsSchema: ['type' => 'integer']),
                'exists[analyses.analysis.laboratory]' => new ExistsQueryParameter(property: 'analyses.analysis.laboratory'),
                'exists[analyses.analysis.responsible]' => new ExistsQueryParameter(property: 'analyses.analysis.responsible'),
                'exists[analyses.analysis.summary]' => new ExistsQueryParameter(property: 'analyses.analysis.summary'),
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
                'mediaObjects.mediaObject.uploadDate[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadedBy.email' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.uploadedBy.email'),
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
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary'),
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower'),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper'),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'culturalContext' => new IriQueryParameter(property: 'culturalContext', targetClass: CulturalContext::class),
                'culturalContext[]' => new ArrayQueryParameter(property: 'culturalContext'),
                'decorationMotif' => new PartialStringQueryParameter(property: 'decorationMotif'),
                'decorations.decoration' => new IriQueryParameter(property: 'decorations.decoration', targetClass: Decoration::class),
                'decorations.decoration[]' => new ArrayQueryParameter(property: 'decorations.decoration'),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses'),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower'),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper'),
                'exists[culturalContext]' => new ExistsQueryParameter(property: 'culturalContext'),
                'exists[decorationMotif]' => new ExistsQueryParameter(property: 'decorationMotif'),
                'exists[innerColor]' => new ExistsQueryParameter(property: 'innerColor'),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'exists[outerColor]' => new ExistsQueryParameter(property: 'outerColor'),
                'exists[shape]' => new ExistsQueryParameter(property: 'shape'),
                'exists[surfaceTreatment]' => new ExistsQueryParameter(property: 'surfaceTreatment'),
                'functionalForm' => new IriQueryParameter(property: 'functionalForm', targetClass: FunctionalForm::class),
                'functionalForm[]' => new ArrayQueryParameter(property: 'functionalForm'),
                'functionalForm.functionalGroup' => new IriQueryParameter(property: 'functionalForm.functionalGroup', targetClass: FunctionalGroup::class),
                'functionalForm.functionalGroup[]' => new ArrayQueryParameter(property: 'functionalForm.functionalGroup'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(),
                'innerColor' => new PartialStringQueryParameter(property: 'innerColor'),
                'inventory' => new PartialStringQueryParameter(property: 'inventory'),
                'notes' => new PartialStringQueryParameter(property: 'notes'),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[culturalContext.id]' => new RequestedOrderQueryParameter(property: 'culturalContext.id'),
                'order[functionalForm.functionalGroup.value]' => new RequestedOrderQueryParameter(property: 'functionalForm.functionalGroup.value'),
                'order[functionalForm.value]' => new RequestedOrderQueryParameter(property: 'functionalForm.value'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[innerColor]' => new RequestedOrderQueryParameter(property: 'innerColor'),
                'order[inventory]' => new RequestedOrderQueryParameter(property: 'inventory'),
                'order[outerColor]' => new RequestedOrderQueryParameter(property: 'outerColor'),
                'order[shape.value]' => new RequestedOrderQueryParameter(property: 'shape.value'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[surfaceTreatment.value]' => new RequestedOrderQueryParameter(property: 'surfaceTreatment.value'),
                'outerColor' => new PartialStringQueryParameter(property: 'outerColor'),
                'search' => new QueryParameter(
                    filter: 'app.filter.pottery_code_search',
                    property: 'codeView.code',
                ),
                'shape' => new IriQueryParameter(property: 'shape', targetClass: Shape::class),
                'shape[]' => new ArrayQueryParameter(property: 'shape'),
                'stratigraphicUnit' => new IriQueryParameter(property: 'stratigraphicUnit', targetClass: StratigraphicUnit::class),
                'stratigraphicUnit[]' => new ArrayQueryParameter(property: 'stratigraphicUnit'),
                'surfaceTreatment' => new IriQueryParameter(property: 'surfaceTreatment', targetClass: SurfaceTreatment::class),
                'surfaceTreatment[]' => new ArrayQueryParameter(property: 'surfaceTreatment'),
            ],
        ),
        new GetCollection(
            uriTemplate: '/data/stratigraphic_units/{parentId}/potteries',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            uriVariables: [
                'parentId' => new Link(
                    toProperty: 'stratigraphicUnit',
                    fromClass: StratigraphicUnit::class,
                ),
            ],
            parameters: [
                // ------ analyses subresource (prefix: `analyses.analysis`)
                'analyses.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.identifier' => new PartialStringQueryParameter(property: 'analyses.analysis.identifier'),
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory'),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible'),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status'),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary'),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: AnalysisType::class),
                'analyses.analysis.type[]' => new ArrayQueryParameter(property: 'analyses.analysis.type'),
                'analyses.analysis.type.code' => new ExactStringQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.code[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.group' => new ExactStringQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.type.group[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.year' => new IntegerRangeQueryParameter(property: 'analyses.analysis.year'),
                'analyses.analysis.year[]' => new ArrayQueryParameter(property: 'analyses.analysis.year', itemsSchema: ['type' => 'integer']),
                'exists[analyses.analysis.laboratory]' => new ExistsQueryParameter(property: 'analyses.analysis.laboratory'),
                'exists[analyses.analysis.responsible]' => new ExistsQueryParameter(property: 'analyses.analysis.responsible'),
                'exists[analyses.analysis.summary]' => new ExistsQueryParameter(property: 'analyses.analysis.summary'),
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
                'mediaObjects.mediaObject.uploadDate[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadedBy.email' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.uploadedBy.email'),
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
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary'),
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower'),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper'),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'culturalContext' => new IriQueryParameter(property: 'culturalContext', targetClass: CulturalContext::class),
                'culturalContext[]' => new ArrayQueryParameter(property: 'culturalContext'),
                'decorationMotif' => new PartialStringQueryParameter(property: 'decorationMotif'),
                'decorations.decoration' => new IriQueryParameter(property: 'decorations.decoration', targetClass: Decoration::class),
                'decorations.decoration[]' => new ArrayQueryParameter(property: 'decorations.decoration'),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses'),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower'),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper'),
                'exists[culturalContext]' => new ExistsQueryParameter(property: 'culturalContext'),
                'exists[decorationMotif]' => new ExistsQueryParameter(property: 'decorationMotif'),
                'exists[innerColor]' => new ExistsQueryParameter(property: 'innerColor'),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'exists[outerColor]' => new ExistsQueryParameter(property: 'outerColor'),
                'exists[shape]' => new ExistsQueryParameter(property: 'shape'),
                'exists[surfaceTreatment]' => new ExistsQueryParameter(property: 'surfaceTreatment'),
                'functionalForm' => new IriQueryParameter(property: 'functionalForm', targetClass: FunctionalForm::class),
                'functionalForm[]' => new ArrayQueryParameter(property: 'functionalForm'),
                'functionalForm.functionalGroup' => new IriQueryParameter(property: 'functionalForm.functionalGroup', targetClass: FunctionalGroup::class),
                'functionalForm.functionalGroup[]' => new ArrayQueryParameter(property: 'functionalForm.functionalGroup'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(),
                'innerColor' => new PartialStringQueryParameter(property: 'innerColor'),
                'inventory' => new PartialStringQueryParameter(property: 'inventory'),
                'notes' => new PartialStringQueryParameter(property: 'notes'),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[culturalContext.id]' => new RequestedOrderQueryParameter(property: 'culturalContext.id'),
                'order[functionalForm.functionalGroup.value]' => new RequestedOrderQueryParameter(property: 'functionalForm.functionalGroup.value'),
                'order[functionalForm.value]' => new RequestedOrderQueryParameter(property: 'functionalForm.value'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[innerColor]' => new RequestedOrderQueryParameter(property: 'innerColor'),
                'order[inventory]' => new RequestedOrderQueryParameter(property: 'inventory'),
                'order[outerColor]' => new RequestedOrderQueryParameter(property: 'outerColor'),
                'order[shape.value]' => new RequestedOrderQueryParameter(property: 'shape.value'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[surfaceTreatment.value]' => new RequestedOrderQueryParameter(property: 'surfaceTreatment.value'),
                'outerColor' => new PartialStringQueryParameter(property: 'outerColor'),
                'search' => new QueryParameter(
                    filter: 'app.filter.pottery_code_search',
                    property: 'codeView.code',
                ),
                'shape' => new IriQueryParameter(property: 'shape', targetClass: Shape::class),
                'shape[]' => new ArrayQueryParameter(property: 'shape'),
                'stratigraphicUnit' => new IriQueryParameter(property: 'stratigraphicUnit', targetClass: StratigraphicUnit::class),
                'stratigraphicUnit[]' => new ArrayQueryParameter(property: 'stratigraphicUnit'),
                'surfaceTreatment' => new IriQueryParameter(property: 'surfaceTreatment', targetClass: SurfaceTreatment::class),
                'surfaceTreatment[]' => new ArrayQueryParameter(property: 'surfaceTreatment'),
            ],
        ),
        new GetCollection(
            uriTemplate: '/data/archaeological_sites/{parentId}/potteries',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            uriVariables: [
                'parentId' => new Link(
                    fromClass: ArchaeologicalSite::class,
                ),
            ],
            provider: SiteChildCollectionProvider::class,
            parameters: [
                // ------ analyses subresource (prefix: `analyses.analysis`)
                'analyses.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.identifier' => new PartialStringQueryParameter(property: 'analyses.analysis.identifier'),
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory'),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible'),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status'),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary'),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: AnalysisType::class),
                'analyses.analysis.type[]' => new ArrayQueryParameter(property: 'analyses.analysis.type'),
                'analyses.analysis.type.code' => new ExactStringQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.code[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.group' => new ExactStringQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.type.group[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.year' => new IntegerRangeQueryParameter(property: 'analyses.analysis.year'),
                'analyses.analysis.year[]' => new ArrayQueryParameter(property: 'analyses.analysis.year', itemsSchema: ['type' => 'integer']),
                'exists[analyses.analysis.laboratory]' => new ExistsQueryParameter(property: 'analyses.analysis.laboratory'),
                'exists[analyses.analysis.responsible]' => new ExistsQueryParameter(property: 'analyses.analysis.responsible'),
                'exists[analyses.analysis.summary]' => new ExistsQueryParameter(property: 'analyses.analysis.summary'),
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
                'mediaObjects.mediaObject.uploadDate[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadedBy.email' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.uploadedBy.email'),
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
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary'),
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower'),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper'),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'culturalContext' => new IriQueryParameter(property: 'culturalContext', targetClass: CulturalContext::class),
                'culturalContext[]' => new ArrayQueryParameter(property: 'culturalContext'),
                'decorationMotif' => new PartialStringQueryParameter(property: 'decorationMotif'),
                'decorations.decoration' => new IriQueryParameter(property: 'decorations.decoration', targetClass: Decoration::class),
                'decorations.decoration[]' => new ArrayQueryParameter(property: 'decorations.decoration'),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses'),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower'),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper'),
                'exists[culturalContext]' => new ExistsQueryParameter(property: 'culturalContext'),
                'exists[decorationMotif]' => new ExistsQueryParameter(property: 'decorationMotif'),
                'exists[innerColor]' => new ExistsQueryParameter(property: 'innerColor'),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'exists[outerColor]' => new ExistsQueryParameter(property: 'outerColor'),
                'exists[shape]' => new ExistsQueryParameter(property: 'shape'),
                'exists[surfaceTreatment]' => new ExistsQueryParameter(property: 'surfaceTreatment'),
                'functionalForm' => new IriQueryParameter(property: 'functionalForm', targetClass: FunctionalForm::class),
                'functionalForm[]' => new ArrayQueryParameter(property: 'functionalForm'),
                'functionalForm.functionalGroup' => new IriQueryParameter(property: 'functionalForm.functionalGroup', targetClass: FunctionalGroup::class),
                'functionalForm.functionalGroup[]' => new ArrayQueryParameter(property: 'functionalForm.functionalGroup'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(),
                'innerColor' => new PartialStringQueryParameter(property: 'innerColor'),
                'inventory' => new PartialStringQueryParameter(property: 'inventory'),
                'notes' => new PartialStringQueryParameter(property: 'notes'),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[culturalContext.id]' => new RequestedOrderQueryParameter(property: 'culturalContext.id'),
                'order[functionalForm.functionalGroup.value]' => new RequestedOrderQueryParameter(property: 'functionalForm.functionalGroup.value'),
                'order[functionalForm.value]' => new RequestedOrderQueryParameter(property: 'functionalForm.value'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[innerColor]' => new RequestedOrderQueryParameter(property: 'innerColor'),
                'order[inventory]' => new RequestedOrderQueryParameter(property: 'inventory'),
                'order[outerColor]' => new RequestedOrderQueryParameter(property: 'outerColor'),
                'order[shape.value]' => new RequestedOrderQueryParameter(property: 'shape.value'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[surfaceTreatment.value]' => new RequestedOrderQueryParameter(property: 'surfaceTreatment.value'),
                'outerColor' => new PartialStringQueryParameter(property: 'outerColor'),
                'search' => new QueryParameter(
                    filter: 'app.filter.pottery_code_search',
                    property: 'codeView.code',
                ),
                'shape' => new IriQueryParameter(property: 'shape', targetClass: Shape::class),
                'shape[]' => new ArrayQueryParameter(property: 'shape'),
                'stratigraphicUnit' => new IriQueryParameter(property: 'stratigraphicUnit', targetClass: StratigraphicUnit::class),
                'stratigraphicUnit[]' => new ArrayQueryParameter(property: 'stratigraphicUnit'),
                'surfaceTreatment' => new IriQueryParameter(property: 'surfaceTreatment', targetClass: SurfaceTreatment::class),
                'surfaceTreatment[]' => new ArrayQueryParameter(property: 'surfaceTreatment'),
            ],
        ),
        new Delete(
            uriTemplate: '/data/potteries/{id}',
            security: 'is_granted("delete", object)',
            validationContext: ['groups' => ['validation:pottery:delete']],
            validate: true,
        ),
        new Patch(
            uriTemplate: '/data/potteries/{id}',
            security: 'is_granted("update", object)',
        ),
        new Post(
            uriTemplate: '/data/potteries',
            securityPostDenormalize: 'is_granted("create", object)',
            validationContext: ['groups' => ['validation:pottery:create']],
        ),
        new GetAggregatedFeatureCollection(
            uriTemplate: '/features/potteries.{_format}',
            typeName: 'mgr:archaeological_sites',
            parentAccessor: 'stratigraphicUnit.site',
            entityTypeName: 'mgr:potteries',
            propertyNames: ['id', 'code', 'name'],
            parameters: [
                // ------ analyses subresource (prefix: `analyses.analysis`)
                'analyses.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analyses.analysis.createdBy.email', hydra: false),
                'analyses.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.identifier' => new PartialStringQueryParameter(property: 'analyses.analysis.identifier', hydra: false),
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory', hydra: false),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible', hydra: false),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status', hydra: false),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary', hydra: false),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: AnalysisType::class, hydra: false),
                'analyses.analysis.type[]' => new ArrayQueryParameter(property: 'analyses.analysis.type'),
                'analyses.analysis.type.code' => new ExactStringQueryParameter(property: 'analyses.analysis.type.code', hydra: false),
                'analyses.analysis.type.code[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.group' => new ExactStringQueryParameter(property: 'analyses.analysis.type.group', hydra: false),
                'analyses.analysis.type.group[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.year' => new IntegerRangeQueryParameter(property: 'analyses.analysis.year', hydra: false),
                'analyses.analysis.year[]' => new ArrayQueryParameter(property: 'analyses.analysis.year', itemsSchema: ['type' => 'integer']),
                'exists[analyses.analysis.laboratory]' => new ExistsQueryParameter(property: 'analyses.analysis.laboratory', hydra: false),
                'exists[analyses.analysis.responsible]' => new ExistsQueryParameter(property: 'analyses.analysis.responsible', hydra: false),
                'exists[analyses.analysis.summary]' => new ExistsQueryParameter(property: 'analyses.analysis.summary', hydra: false),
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
                'mediaObjects.mediaObject.uploadDate[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadedBy.email' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.uploadedBy.email', hydra: false),
                // ------ stratigraphicUnit subresource (prefix: `stratigraphicUnit`)
                'exists[stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyLower', hydra: false),
                'exists[stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyUpper', hydra: false),
                'exists[stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'stratigraphicUnit.description', hydra: false),
                'exists[stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'stratigraphicUnit.interpretation', hydra: false),
                'stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'stratigraphicUnit.area', hydra: false),
                'stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'stratigraphicUnit.building', hydra: false),
                'stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower', hydra: false),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper', hydra: false),
                'stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.description' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.description', hydra: false),
                'stratigraphicUnit.interpretation' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.interpretation', hydra: false),
                'stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.number', hydra: false),
                'stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.site' => new IriQueryParameter(property: 'stratigraphicUnit.site', targetClass: ArchaeologicalSite::class, hydra: false),
                'stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.site'),
                'stratigraphicUnit.year' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.year', hydra: false),
                'stratigraphicUnit.year[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.year', itemsSchema: ['type' => 'integer']),
                // ------
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary', hydra: false),
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower', hydra: false),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper', hydra: false),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'culturalContext' => new IriQueryParameter(property: 'culturalContext', targetClass: CulturalContext::class, hydra: false),
                'culturalContext[]' => new ArrayQueryParameter(property: 'culturalContext'),
                'decorationMotif' => new PartialStringQueryParameter(property: 'decorationMotif', hydra: false),
                'decorations.decoration' => new IriQueryParameter(property: 'decorations.decoration', targetClass: Decoration::class, hydra: false),
                'decorations.decoration[]' => new ArrayQueryParameter(property: 'decorations.decoration'),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses', hydra: false),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary', hydra: false),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower', hydra: false),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper', hydra: false),
                'exists[culturalContext]' => new ExistsQueryParameter(property: 'culturalContext', hydra: false),
                'exists[decorationMotif]' => new ExistsQueryParameter(property: 'decorationMotif', hydra: false),
                'exists[innerColor]' => new ExistsQueryParameter(property: 'innerColor', hydra: false),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects', hydra: false),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes', hydra: false),
                'exists[outerColor]' => new ExistsQueryParameter(property: 'outerColor', hydra: false),
                'exists[shape]' => new ExistsQueryParameter(property: 'shape', hydra: false),
                'exists[surfaceTreatment]' => new ExistsQueryParameter(property: 'surfaceTreatment', hydra: false),
                'functionalForm' => new IriQueryParameter(property: 'functionalForm', targetClass: FunctionalForm::class, hydra: false),
                'functionalForm[]' => new ArrayQueryParameter(property: 'functionalForm'),
                'functionalForm.functionalGroup' => new IriQueryParameter(property: 'functionalForm.functionalGroup', targetClass: FunctionalGroup::class, hydra: false),
                'functionalForm.functionalGroup[]' => new ArrayQueryParameter(property: 'functionalForm.functionalGroup'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(hydra: false),
                'innerColor' => new PartialStringQueryParameter(property: 'innerColor', hydra: false),
                'inventory' => new PartialStringQueryParameter(property: 'inventory', hydra: false),
                'notes' => new PartialStringQueryParameter(property: 'notes', hydra: false),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[culturalContext.id]' => new RequestedOrderQueryParameter(property: 'culturalContext.id'),
                'order[functionalForm.functionalGroup.value]' => new RequestedOrderQueryParameter(property: 'functionalForm.functionalGroup.value'),
                'order[functionalForm.value]' => new RequestedOrderQueryParameter(property: 'functionalForm.value'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[innerColor]' => new RequestedOrderQueryParameter(property: 'innerColor'),
                'order[inventory]' => new RequestedOrderQueryParameter(property: 'inventory'),
                'order[outerColor]' => new RequestedOrderQueryParameter(property: 'outerColor'),
                'order[shape.value]' => new RequestedOrderQueryParameter(property: 'shape.value'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[surfaceTreatment.value]' => new RequestedOrderQueryParameter(property: 'surfaceTreatment.value'),
                'outerColor' => new PartialStringQueryParameter(property: 'outerColor', hydra: false),
                'search' => new QueryParameter(
                    filter: 'app.filter.pottery_code_search',
                    property: 'codeView.code',
                    hydra: false,
                ),
                'shape' => new IriQueryParameter(property: 'shape', targetClass: Shape::class, hydra: false),
                'shape[]' => new ArrayQueryParameter(property: 'shape'),
                'stratigraphicUnit' => new IriQueryParameter(property: 'stratigraphicUnit', targetClass: StratigraphicUnit::class, hydra: false),
                'stratigraphicUnit[]' => new ArrayQueryParameter(property: 'stratigraphicUnit'),
                'surfaceTreatment' => new IriQueryParameter(property: 'surfaceTreatment', targetClass: SurfaceTreatment::class, hydra: false),
                'surfaceTreatment[]' => new ArrayQueryParameter(property: 'surfaceTreatment'),
            ],
        ),
        new Get(
            uriTemplate: '/features/number_matched/potteries',
            defaults: ['typeName' => 'mgr:archaeological_sites', 'parentAccessor' => 'stratigraphicUnit.site'],
            normalizationContext: ['groups' => ['wfs_number_matched:read']],
            output: WfsGetFeatureCollectionNumberMatched::class,
            provider: GeoserverAggregatedNumberMatchedProvider::class,
            parameters: [
                // ------ analyses subresource (prefix: `analyses.analysis`)
                'analyses.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analyses.analysis.createdBy.email', hydra: false),
                'analyses.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.identifier' => new PartialStringQueryParameter(property: 'analyses.analysis.identifier', hydra: false),
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory', hydra: false),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible', hydra: false),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status', hydra: false),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary', hydra: false),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: AnalysisType::class, hydra: false),
                'analyses.analysis.type[]' => new ArrayQueryParameter(property: 'analyses.analysis.type'),
                'analyses.analysis.type.code' => new ExactStringQueryParameter(property: 'analyses.analysis.type.code', hydra: false),
                'analyses.analysis.type.code[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.group' => new ExactStringQueryParameter(property: 'analyses.analysis.type.group', hydra: false),
                'analyses.analysis.type.group[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.year' => new IntegerRangeQueryParameter(property: 'analyses.analysis.year', hydra: false),
                'analyses.analysis.year[]' => new ArrayQueryParameter(property: 'analyses.analysis.year', itemsSchema: ['type' => 'integer']),
                'exists[analyses.analysis.laboratory]' => new ExistsQueryParameter(property: 'analyses.analysis.laboratory', hydra: false),
                'exists[analyses.analysis.responsible]' => new ExistsQueryParameter(property: 'analyses.analysis.responsible', hydra: false),
                'exists[analyses.analysis.summary]' => new ExistsQueryParameter(property: 'analyses.analysis.summary', hydra: false),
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
                'mediaObjects.mediaObject.uploadDate[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadedBy.email' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.uploadedBy.email', hydra: false),
                // ------ stratigraphicUnit subresource (prefix: `stratigraphicUnit`)
                'exists[stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyLower', hydra: false),
                'exists[stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyUpper', hydra: false),
                'exists[stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'stratigraphicUnit.description', hydra: false),
                'exists[stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'stratigraphicUnit.interpretation', hydra: false),
                'stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'stratigraphicUnit.area', hydra: false),
                'stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'stratigraphicUnit.building', hydra: false),
                'stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower', hydra: false),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper', hydra: false),
                'stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.description' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.description', hydra: false),
                'stratigraphicUnit.interpretation' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.interpretation', hydra: false),
                'stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.number', hydra: false),
                'stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.site' => new IriQueryParameter(property: 'stratigraphicUnit.site', targetClass: ArchaeologicalSite::class, hydra: false),
                'stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.site'),
                'stratigraphicUnit.year' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.year', hydra: false),
                'stratigraphicUnit.year[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.year', itemsSchema: ['type' => 'integer']),
                // ------
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary', hydra: false),
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower', hydra: false),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper', hydra: false),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'culturalContext' => new IriQueryParameter(property: 'culturalContext', targetClass: CulturalContext::class, hydra: false),
                'culturalContext[]' => new ArrayQueryParameter(property: 'culturalContext'),
                'decorationMotif' => new PartialStringQueryParameter(property: 'decorationMotif', hydra: false),
                'decorations.decoration' => new IriQueryParameter(property: 'decorations.decoration', targetClass: Decoration::class, hydra: false),
                'decorations.decoration[]' => new ArrayQueryParameter(property: 'decorations.decoration'),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses', hydra: false),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary', hydra: false),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower', hydra: false),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper', hydra: false),
                'exists[culturalContext]' => new ExistsQueryParameter(property: 'culturalContext', hydra: false),
                'exists[decorationMotif]' => new ExistsQueryParameter(property: 'decorationMotif', hydra: false),
                'exists[innerColor]' => new ExistsQueryParameter(property: 'innerColor', hydra: false),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects', hydra: false),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes', hydra: false),
                'exists[outerColor]' => new ExistsQueryParameter(property: 'outerColor', hydra: false),
                'exists[shape]' => new ExistsQueryParameter(property: 'shape', hydra: false),
                'exists[surfaceTreatment]' => new ExistsQueryParameter(property: 'surfaceTreatment', hydra: false),
                'functionalForm' => new IriQueryParameter(property: 'functionalForm', targetClass: FunctionalForm::class, hydra: false),
                'functionalForm[]' => new ArrayQueryParameter(property: 'functionalForm'),
                'functionalForm.functionalGroup' => new IriQueryParameter(property: 'functionalForm.functionalGroup', targetClass: FunctionalGroup::class, hydra: false),
                'functionalForm.functionalGroup[]' => new ArrayQueryParameter(property: 'functionalForm.functionalGroup'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(hydra: false),
                'innerColor' => new PartialStringQueryParameter(property: 'innerColor', hydra: false),
                'inventory' => new PartialStringQueryParameter(property: 'inventory', hydra: false),
                'notes' => new PartialStringQueryParameter(property: 'notes', hydra: false),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[culturalContext.id]' => new RequestedOrderQueryParameter(property: 'culturalContext.id'),
                'order[functionalForm.functionalGroup.value]' => new RequestedOrderQueryParameter(property: 'functionalForm.functionalGroup.value'),
                'order[functionalForm.value]' => new RequestedOrderQueryParameter(property: 'functionalForm.value'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[innerColor]' => new RequestedOrderQueryParameter(property: 'innerColor'),
                'order[inventory]' => new RequestedOrderQueryParameter(property: 'inventory'),
                'order[outerColor]' => new RequestedOrderQueryParameter(property: 'outerColor'),
                'order[shape.value]' => new RequestedOrderQueryParameter(property: 'shape.value'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[surfaceTreatment.value]' => new RequestedOrderQueryParameter(property: 'surfaceTreatment.value'),
                'outerColor' => new PartialStringQueryParameter(property: 'outerColor', hydra: false),
                'search' => new QueryParameter(
                    filter: 'app.filter.pottery_code_search',
                    property: 'codeView.code',
                    hydra: false,
                ),
                'shape' => new IriQueryParameter(property: 'shape', targetClass: Shape::class, hydra: false),
                'shape[]' => new ArrayQueryParameter(property: 'shape'),
                'stratigraphicUnit' => new IriQueryParameter(property: 'stratigraphicUnit', targetClass: StratigraphicUnit::class, hydra: false),
                'stratigraphicUnit[]' => new ArrayQueryParameter(property: 'stratigraphicUnit'),
                'surfaceTreatment' => new IriQueryParameter(property: 'surfaceTreatment', targetClass: SurfaceTreatment::class, hydra: false),
                'surfaceTreatment[]' => new ArrayQueryParameter(property: 'surfaceTreatment'),
            ],
        ),
        new Get(
            uriTemplate: '/features/extent_matched/potteries',
            defaults: ['typeName' => 'mgr:archaeological_sites', 'parentAccessor' => 'stratigraphicUnit.site'],
            normalizationContext: ['groups' => ['wfs_extent_matched:read']],
            output: WfsGetFeatureCollectionExtentMatched::class,
            provider: GeoserverAggregatedExtentMatchedProvider::class,
            parameters: [
                // ------ analyses subresource (prefix: `analyses.analysis`)
                'analyses.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analyses.analysis.createdBy.email', hydra: false),
                'analyses.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.identifier' => new PartialStringQueryParameter(property: 'analyses.analysis.identifier', hydra: false),
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory', hydra: false),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible', hydra: false),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status', hydra: false),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary', hydra: false),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: AnalysisType::class, hydra: false),
                'analyses.analysis.type[]' => new ArrayQueryParameter(property: 'analyses.analysis.type'),
                'analyses.analysis.type.code' => new ExactStringQueryParameter(property: 'analyses.analysis.type.code', hydra: false),
                'analyses.analysis.type.code[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.group' => new ExactStringQueryParameter(property: 'analyses.analysis.type.group', hydra: false),
                'analyses.analysis.type.group[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.year' => new IntegerRangeQueryParameter(property: 'analyses.analysis.year', hydra: false),
                'analyses.analysis.year[]' => new ArrayQueryParameter(property: 'analyses.analysis.year', itemsSchema: ['type' => 'integer']),
                'exists[analyses.analysis.laboratory]' => new ExistsQueryParameter(property: 'analyses.analysis.laboratory', hydra: false),
                'exists[analyses.analysis.responsible]' => new ExistsQueryParameter(property: 'analyses.analysis.responsible', hydra: false),
                'exists[analyses.analysis.summary]' => new ExistsQueryParameter(property: 'analyses.analysis.summary', hydra: false),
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
                'mediaObjects.mediaObject.uploadDate[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadedBy.email' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.uploadedBy.email', hydra: false),
                // ------ stratigraphicUnit subresource (prefix: `stratigraphicUnit`)
                'exists[stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyLower', hydra: false),
                'exists[stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyUpper', hydra: false),
                'exists[stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'stratigraphicUnit.description', hydra: false),
                'exists[stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'stratigraphicUnit.interpretation', hydra: false),
                'stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'stratigraphicUnit.area', hydra: false),
                'stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'stratigraphicUnit.building', hydra: false),
                'stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower', hydra: false),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper', hydra: false),
                'stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.description' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.description', hydra: false),
                'stratigraphicUnit.interpretation' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.interpretation', hydra: false),
                'stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.number', hydra: false),
                'stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.site' => new IriQueryParameter(property: 'stratigraphicUnit.site', targetClass: ArchaeologicalSite::class, hydra: false),
                'stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.site'),
                'stratigraphicUnit.year' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.year', hydra: false),
                'stratigraphicUnit.year[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.year', itemsSchema: ['type' => 'integer']),
                // ------
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary', hydra: false),
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower', hydra: false),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper', hydra: false),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'culturalContext' => new IriQueryParameter(property: 'culturalContext', targetClass: CulturalContext::class, hydra: false),
                'culturalContext[]' => new ArrayQueryParameter(property: 'culturalContext'),
                'decorationMotif' => new PartialStringQueryParameter(property: 'decorationMotif', hydra: false),
                'decorations.decoration' => new IriQueryParameter(property: 'decorations.decoration', targetClass: Decoration::class, hydra: false),
                'decorations.decoration[]' => new ArrayQueryParameter(property: 'decorations.decoration'),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses', hydra: false),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary', hydra: false),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower', hydra: false),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper', hydra: false),
                'exists[culturalContext]' => new ExistsQueryParameter(property: 'culturalContext', hydra: false),
                'exists[decorationMotif]' => new ExistsQueryParameter(property: 'decorationMotif', hydra: false),
                'exists[innerColor]' => new ExistsQueryParameter(property: 'innerColor', hydra: false),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects', hydra: false),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes', hydra: false),
                'exists[outerColor]' => new ExistsQueryParameter(property: 'outerColor', hydra: false),
                'exists[shape]' => new ExistsQueryParameter(property: 'shape', hydra: false),
                'exists[surfaceTreatment]' => new ExistsQueryParameter(property: 'surfaceTreatment', hydra: false),
                'functionalForm' => new IriQueryParameter(property: 'functionalForm', targetClass: FunctionalForm::class, hydra: false),
                'functionalForm[]' => new ArrayQueryParameter(property: 'functionalForm'),
                'functionalForm.functionalGroup' => new IriQueryParameter(property: 'functionalForm.functionalGroup', targetClass: FunctionalGroup::class, hydra: false),
                'functionalForm.functionalGroup[]' => new ArrayQueryParameter(property: 'functionalForm.functionalGroup'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(hydra: false),
                'innerColor' => new PartialStringQueryParameter(property: 'innerColor', hydra: false),
                'inventory' => new PartialStringQueryParameter(property: 'inventory', hydra: false),
                'notes' => new PartialStringQueryParameter(property: 'notes', hydra: false),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[culturalContext.id]' => new RequestedOrderQueryParameter(property: 'culturalContext.id'),
                'order[functionalForm.functionalGroup.value]' => new RequestedOrderQueryParameter(property: 'functionalForm.functionalGroup.value'),
                'order[functionalForm.value]' => new RequestedOrderQueryParameter(property: 'functionalForm.value'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[innerColor]' => new RequestedOrderQueryParameter(property: 'innerColor'),
                'order[inventory]' => new RequestedOrderQueryParameter(property: 'inventory'),
                'order[outerColor]' => new RequestedOrderQueryParameter(property: 'outerColor'),
                'order[shape.value]' => new RequestedOrderQueryParameter(property: 'shape.value'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[surfaceTreatment.value]' => new RequestedOrderQueryParameter(property: 'surfaceTreatment.value'),
                'outerColor' => new PartialStringQueryParameter(property: 'outerColor', hydra: false),
                'search' => new QueryParameter(
                    filter: 'app.filter.pottery_code_search',
                    property: 'codeView.code',
                    hydra: false,
                ),
                'shape' => new IriQueryParameter(property: 'shape', targetClass: Shape::class, hydra: false),
                'shape[]' => new ArrayQueryParameter(property: 'shape'),
                'stratigraphicUnit' => new IriQueryParameter(property: 'stratigraphicUnit', targetClass: StratigraphicUnit::class, hydra: false),
                'stratigraphicUnit[]' => new ArrayQueryParameter(property: 'stratigraphicUnit'),
                'surfaceTreatment' => new IriQueryParameter(property: 'surfaceTreatment', targetClass: SurfaceTreatment::class, hydra: false),
                'surfaceTreatment[]' => new ArrayQueryParameter(property: 'surfaceTreatment'),
            ],
        ),
        new ExportFeatureCollection(
            uriTemplate: '/features/export/potteries',
            typeName: 'mgr:potteries',
            parameters: [
                // ------ analyses subresource (prefix: `analyses.analysis`)
                'analyses.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analyses.analysis.createdBy.email', hydra: false),
                'analyses.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.identifier' => new PartialStringQueryParameter(property: 'analyses.analysis.identifier', hydra: false),
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory', hydra: false),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible', hydra: false),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status', hydra: false),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary', hydra: false),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: AnalysisType::class, hydra: false),
                'analyses.analysis.type[]' => new ArrayQueryParameter(property: 'analyses.analysis.type'),
                'analyses.analysis.type.code' => new ExactStringQueryParameter(property: 'analyses.analysis.type.code', hydra: false),
                'analyses.analysis.type.code[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.group' => new ExactStringQueryParameter(property: 'analyses.analysis.type.group', hydra: false),
                'analyses.analysis.type.group[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.year' => new IntegerRangeQueryParameter(property: 'analyses.analysis.year', hydra: false),
                'analyses.analysis.year[]' => new ArrayQueryParameter(property: 'analyses.analysis.year', itemsSchema: ['type' => 'integer']),
                'exists[analyses.analysis.laboratory]' => new ExistsQueryParameter(property: 'analyses.analysis.laboratory', hydra: false),
                'exists[analyses.analysis.responsible]' => new ExistsQueryParameter(property: 'analyses.analysis.responsible', hydra: false),
                'exists[analyses.analysis.summary]' => new ExistsQueryParameter(property: 'analyses.analysis.summary', hydra: false),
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
                'mediaObjects.mediaObject.uploadDate[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadedBy.email' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.uploadedBy.email', hydra: false),
                // ------ stratigraphicUnit subresource (prefix: `stratigraphicUnit`)
                'exists[stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyLower', hydra: false),
                'exists[stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyUpper', hydra: false),
                'exists[stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'stratigraphicUnit.description', hydra: false),
                'exists[stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'stratigraphicUnit.interpretation', hydra: false),
                'stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'stratigraphicUnit.area', hydra: false),
                'stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'stratigraphicUnit.building', hydra: false),
                'stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower', hydra: false),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper', hydra: false),
                'stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.description' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.description', hydra: false),
                'stratigraphicUnit.interpretation' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.interpretation', hydra: false),
                'stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.number', hydra: false),
                'stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.site' => new IriQueryParameter(property: 'stratigraphicUnit.site', targetClass: ArchaeologicalSite::class, hydra: false),
                'stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.site'),
                'stratigraphicUnit.year' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.year', hydra: false),
                'stratigraphicUnit.year[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.year', itemsSchema: ['type' => 'integer']),
                // ------
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary', hydra: false),
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower', hydra: false),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper', hydra: false),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'culturalContext' => new IriQueryParameter(property: 'culturalContext', targetClass: CulturalContext::class, hydra: false),
                'culturalContext[]' => new ArrayQueryParameter(property: 'culturalContext'),
                'decorationMotif' => new PartialStringQueryParameter(property: 'decorationMotif', hydra: false),
                'decorations.decoration' => new IriQueryParameter(property: 'decorations.decoration', targetClass: Decoration::class, hydra: false),
                'decorations.decoration[]' => new ArrayQueryParameter(property: 'decorations.decoration'),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses', hydra: false),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary', hydra: false),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower', hydra: false),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper', hydra: false),
                'exists[culturalContext]' => new ExistsQueryParameter(property: 'culturalContext', hydra: false),
                'exists[decorationMotif]' => new ExistsQueryParameter(property: 'decorationMotif', hydra: false),
                'exists[innerColor]' => new ExistsQueryParameter(property: 'innerColor', hydra: false),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects', hydra: false),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes', hydra: false),
                'exists[outerColor]' => new ExistsQueryParameter(property: 'outerColor', hydra: false),
                'exists[shape]' => new ExistsQueryParameter(property: 'shape', hydra: false),
                'exists[surfaceTreatment]' => new ExistsQueryParameter(property: 'surfaceTreatment', hydra: false),
                'functionalForm' => new IriQueryParameter(property: 'functionalForm', targetClass: FunctionalForm::class, hydra: false),
                'functionalForm[]' => new ArrayQueryParameter(property: 'functionalForm'),
                'functionalForm.functionalGroup' => new IriQueryParameter(property: 'functionalForm.functionalGroup', targetClass: FunctionalGroup::class, hydra: false),
                'functionalForm.functionalGroup[]' => new ArrayQueryParameter(property: 'functionalForm.functionalGroup'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(hydra: false),
                'innerColor' => new PartialStringQueryParameter(property: 'innerColor', hydra: false),
                'inventory' => new PartialStringQueryParameter(property: 'inventory', hydra: false),
                'notes' => new PartialStringQueryParameter(property: 'notes', hydra: false),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[culturalContext.id]' => new RequestedOrderQueryParameter(property: 'culturalContext.id'),
                'order[functionalForm.functionalGroup.value]' => new RequestedOrderQueryParameter(property: 'functionalForm.functionalGroup.value'),
                'order[functionalForm.value]' => new RequestedOrderQueryParameter(property: 'functionalForm.value'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[innerColor]' => new RequestedOrderQueryParameter(property: 'innerColor'),
                'order[inventory]' => new RequestedOrderQueryParameter(property: 'inventory'),
                'order[outerColor]' => new RequestedOrderQueryParameter(property: 'outerColor'),
                'order[shape.value]' => new RequestedOrderQueryParameter(property: 'shape.value'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[surfaceTreatment.value]' => new RequestedOrderQueryParameter(property: 'surfaceTreatment.value'),
                'outerColor' => new PartialStringQueryParameter(property: 'outerColor', hydra: false),
                'search' => new QueryParameter(
                    filter: 'app.filter.pottery_code_search',
                    property: 'codeView.code',
                    hydra: false,
                ),
                'shape' => new IriQueryParameter(property: 'shape', targetClass: Shape::class, hydra: false),
                'shape[]' => new ArrayQueryParameter(property: 'shape'),
                'stratigraphicUnit' => new IriQueryParameter(property: 'stratigraphicUnit', targetClass: StratigraphicUnit::class, hydra: false),
                'stratigraphicUnit[]' => new ArrayQueryParameter(property: 'stratigraphicUnit'),
                'surfaceTreatment' => new IriQueryParameter(property: 'surfaceTreatment', targetClass: SurfaceTreatment::class, hydra: false),
                'surfaceTreatment[]' => new ArrayQueryParameter(property: 'surfaceTreatment'),
            ],
        ),
    ],
    normalizationContext: ['groups' => ['pottery:acl:read']],
    denormalizationContext: ['groups' => ['pottery:create']],
    order: ['id' => 'DESC'],
)]
#[AppAssert\IsUniqueInSite(groups: ['validation:pottery:create'])]
class Pottery
{
    #[ORM\OneToOne(
        targetEntity: PotteryCodeView::class,
        mappedBy: 'pottery',
    )]
    private ?PotteryCodeView $codeView = null;
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint', unique: true)]
    #[Groups([
        'pottery:acl:read',
        'pottery:export',
    ])]
    #[ApiProperty(required: true)]
    private int $id;

    #[ORM\ManyToOne(targetEntity: StratigraphicUnit::class, inversedBy: 'potteries')]
    #[ORM\JoinColumn(name: 'stratigraphic_unit_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'pottery:acl:read',
        'pottery:create',
        'pottery:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:pottery:create',
    ])]
    #[ApiProperty(required: true)]
    private StratigraphicUnit $stratigraphicUnit;

    #[ORM\Column(type: 'string')]
    #[Groups([
        'pottery:acl:read',
        'pottery:create',
        'pottery:export',
        'pottery_analysis:acl:read',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:pottery:create',
    ])]
    #[ApiProperty(required: true)]
    private string $inventory;

    /** @var Collection<PotteryDecoration> */
    #[ORM\OneToMany(
        targetEntity: PotteryDecoration::class,
        mappedBy: 'pottery',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    #[Groups([
        'pottery:acl:read',
        'pottery:create',
    ])]
    // see ArchaologicalSite::culturalContexts for explanation
    #[ApiProperty(
        readableLink: true,
        writableLink: false,
        nativeType: new Type\CollectionType(
            new Type\GenericType(
                new Type\ObjectType(Collection::class),
                new Type\ObjectType(Decoration::class),
            ),
        ),
    )]
    private Collection $decorations;

    /** @var Collection<AnalysisPottery> */
    #[ORM\OneToMany(
        targetEntity: AnalysisPottery::class,
        mappedBy: 'subject',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    private Collection $analyses;

    #[ORM\ManyToOne(targetEntity: SurfaceTreatment::class)]
    #[ORM\JoinColumn(name: 'surface_treatment_id', referencedColumnName: 'id', nullable: true, onDelete: 'RESTRICT')]
    #[Groups([
        'pottery:acl:read',
        'pottery:create',
        'pottery:export',
    ])]
    private ?SurfaceTreatment $surfaceTreatment = null;

    #[ORM\Column(type: 'string', nullable: true)]
    #[Groups([
        'pottery:acl:read',
        'pottery:create',
        'pottery:export',
    ])]
    private ?string $innerColor;

    #[ORM\Column(type: 'string', nullable: true)]
    #[Groups([
        'pottery:acl:read',
        'pottery:create',
        'pottery:export',
    ])]
    private ?string $outerColor;

    #[ORM\Column(type: 'string', nullable: true)]
    #[Groups([
        'pottery:acl:read',
        'pottery:create',
        'pottery:export',
    ])]
    private ?string $decorationMotif;

    #[ORM\ManyToOne(targetEntity: CulturalContext::class)]
    #[ORM\JoinColumn(name: 'cultural_context_id', referencedColumnName: 'id', nullable: true, onDelete: 'RESTRICT')]
    #[Groups([
        'pottery:acl:read',
        'pottery:create',
        'pottery:export',
    ])]
    private ?CulturalContext $culturalContext;

    #[ORM\Column(type: 'integer', nullable: true)]
    #[Groups([
        'pottery:acl:read',
        'pottery:create',
        'pottery:export',
    ])]
    #[Assert\GreaterThanOrEqual(value: -32768, groups: ['validation:pottery:create'])]
    #[AppAssert\IsLessThanOrEqualToCurrentYear(groups: ['validation:pottery:create'])]
    #[Assert\LessThanOrEqual(propertyPath: 'chronologyUpper', groups: ['validation:pottery:create'])]
    private ?int $chronologyLower;

    #[ORM\Column(type: 'integer', nullable: true)]
    #[Groups([
        'pottery:acl:read',
        'pottery:create',
        'pottery:export',
    ])]
    #[Assert\GreaterThanOrEqual(value: -32768, groups: ['validation:pottery:create'])]
    #[AppAssert\IsLessThanOrEqualToCurrentYear(groups: ['validation:pottery:create'])]
    #[Assert\GreaterThanOrEqual(propertyPath: 'chronologyLower', groups: ['validation:pottery:create'])]
    private ?int $chronologyUpper;

    #[ORM\ManyToOne(targetEntity: Shape::class)]
    #[ORM\JoinColumn(name: 'part_id', referencedColumnName: 'id', nullable: true, onDelete: 'RESTRICT')]
    #[Groups([
        'pottery:acl:read',
        'pottery:create',
        'pottery:export',
    ])]
    private ?Shape $shape;

    #[ORM\ManyToOne(targetEntity: FunctionalForm::class)]
    #[ORM\JoinColumn(name: 'functional_form_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'pottery:acl:read',
        'pottery:create',
        'pottery:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:pottery:create',
    ])]
    #[ApiProperty(required: true)]
    private FunctionalForm $functionalForm;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups([
        'pottery:acl:read',
        'pottery:create',
        'pottery:export',
    ])]
    private ?string $notes;

    #[ORM\OneToMany(
        targetEntity: MediaObjectPottery::class,
        mappedBy: 'item',
        orphanRemoval: true
    )]
    private Collection $mediaObjects;

    private EntityOneToManyRelationshipSynchronizer $decorationsSynchronizer;

    public function __construct()
    {
        $this->analyses = new ArrayCollection();
        $this->decorations = new ArrayCollection();
        $this->mediaObjects = new ArrayCollection();
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): Pottery
    {
        $this->id = $id;

        return $this;
    }

    public function getStratigraphicUnit(): StratigraphicUnit
    {
        return $this->stratigraphicUnit;
    }

    public function setStratigraphicUnit(StratigraphicUnit $stratigraphicUnit): Pottery
    {
        $this->stratigraphicUnit = $stratigraphicUnit;

        return $this;
    }

    public function getInventory(): string
    {
        return $this->inventory;
    }

    public function setInventory(string $inventory): Pottery
    {
        $this->inventory = $inventory;

        return $this;
    }

    public function getCulturalContext(): ?CulturalContext
    {
        return $this->culturalContext;
    }

    public function setCulturalContext(?CulturalContext $culturalContext): Pottery
    {
        $this->culturalContext = $culturalContext;

        return $this;
    }

    public function getChronologyLower(): ?int
    {
        return $this->chronologyLower;
    }

    public function setChronologyLower(?int $chronologyLower): Pottery
    {
        $this->chronologyLower = $chronologyLower;

        return $this;
    }

    public function getChronologyUpper(): ?int
    {
        return $this->chronologyUpper;
    }

    public function setChronologyUpper(?int $chronologyUpper): Pottery
    {
        $this->chronologyUpper = $chronologyUpper;

        return $this;
    }

    public function getShape(): ?Shape
    {
        return $this->shape;
    }

    public function setShape(?Shape $shape): Pottery
    {
        $this->shape = $shape;

        return $this;
    }

    public function getFunctionalForm(): FunctionalForm
    {
        return $this->functionalForm;
    }

    public function setFunctionalForm(FunctionalForm $functionalForm): Pottery
    {
        $this->functionalForm = $functionalForm;

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): Pottery
    {
        $this->notes = $notes ?? null;

        return $this;
    }

    public function getSurfaceTreatment(): ?SurfaceTreatment
    {
        return $this->surfaceTreatment;
    }

    public function setSurfaceTreatment(?SurfaceTreatment $surfaceTreatment): Pottery
    {
        $this->surfaceTreatment = $surfaceTreatment;

        return $this;
    }

    public function getInnerColor(): ?string
    {
        return $this->innerColor;
    }

    public function setInnerColor(?string $innerColor): Pottery
    {
        $this->innerColor = $innerColor ?? null;

        return $this;
    }

    public function getOuterColor(): ?string
    {
        return $this->outerColor;
    }

    public function setOuterColor(?string $outerColor): Pottery
    {
        $this->outerColor = $outerColor ?? null;

        return $this;
    }

    public function getDecorationMotif(): ?string
    {
        return $this->decorationMotif;
    }

    public function setDecorationMotif(?string $decorationMotif): Pottery
    {
        $this->decorationMotif = $decorationMotif ?? null;

        return $this;
    }

    public function getMediaObjects(): Collection
    {
        return $this->mediaObjects;
    }

    public function setMediaObjects(Collection $mediaObjects): Pottery
    {
        $this->mediaObjects = $mediaObjects;

        return $this;
    }

    #[Groups([
        'pottery:acl:read',
    ])]
    public function getDecorations(): Collection
    {
        return $this->decorations->map(function ($potteryDecoration) {
            return $potteryDecoration->getDecoration();
        });
    }

    protected function getDecorationsSynchronizer(): EntityOneToManyRelationshipSynchronizer
    {
        if (!isset($this->decorationsSynchronizer)) {
            $this->decorationsSynchronizer = new EntityOneToManyRelationshipSynchronizer(
                $this->decorations,
                PotteryDecoration::class,
                'pottery',
                'decoration'
            );
        }

        return $this->decorationsSynchronizer;
    }

    #[Groups([
        'pottery:create',
    ])]
    public function setDecorations(array|Collection $decorations): Pottery
    {
        // Handle direct Collection assignment - used internally by Doctrine
        if ($decorations instanceof Collection) {
            $this->decorations = $decorations;

            return $this;
        }

        $this->getDecorationsSynchronizer()->synchronize($decorations, $this);

        return $this;
    }

    public function getAnalyses(): Collection
    {
        return $this->analyses;
    }

    public function setAnalyses(Collection $analyses): Pottery
    {
        $this->analyses = $analyses;

        return $this;
    }

    #[Groups([
        'pottery:acl:read',
    ])]
    public function getCode(): string
    {
        return $this->codeView->getCode();
    }
}

<?php

namespace App\Entity\Data\View;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use App\Entity\Data\Analysis;
use App\Entity\Data\ArchaeologicalSite;
use App\Entity\Data\StratigraphicUnit;
use App\Metadata\QueryParameter\ArrayQueryParameter;
use App\Metadata\QueryParameter\DecimalRangeQueryParameter;
use App\Metadata\QueryParameter\ExactStringQueryParameter;
use App\Metadata\QueryParameter\ExistsQueryParameter;
use App\Metadata\QueryParameter\IntegerRangeQueryParameter;
use App\Metadata\QueryParameter\IriQueryParameter;
use App\Metadata\QueryParameter\PartialStringQueryParameter;
use App\Metadata\QueryParameter\RequestedOrderQueryParameter;
use App\Metadata\QueryParameter\UnaccentedQueryParameter;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ORM\Table(
    name: 'vw_abs_dating_analyses',
)]
#[ApiResource(
    shortName: 'AbsDatingAnalysis',
    operations: [
        new Get(
            uriTemplate: '/analyses/absolute_dating/{id}',
            requirements: ['id' => '\d+']
        ),
        new GetCollection(
            uriTemplate: '/analyses/absolute_dating',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            order: ['id' => 'DESC'],
            parameters: [
                // ------ analysis subresource (prefix: `analysis`)
                'analysis.identifier' => new PartialStringQueryParameter(property: 'analysis.identifier'),
                'analysis.laboratory' => new UnaccentedQueryParameter(property: 'analysis.laboratory'),
                'analysis.responsible' => new UnaccentedQueryParameter(property: 'analysis.responsible'),
                'analysis.type.value' => new ExactStringQueryParameter(property: 'analysis.type.value'),
                'analysis.type.value[]' => new ArrayQueryParameter(property: 'analysis.type.value'),
                'analysis.year' => new IntegerRangeQueryParameter(property: 'analysis.year'),
                'analysis.year[]' => new ArrayQueryParameter(property: 'analysis.year', itemsSchema: ['type' => 'integer']),
                // ------
                // ------ stratigraphicUnit subresource (prefix: `stratigraphicUnit`)
                'stratigraphicUnit' => new IriQueryParameter(property: 'stratigraphicUnit', targetClass: StratigraphicUnit::class),
                'stratigraphicUnit[]' => new ArrayQueryParameter(property: 'stratigraphicUnit'),
                'stratigraphicUnit.site' => new IriQueryParameter(property: 'stratigraphicUnit.site', targetClass: ArchaeologicalSite::class),
                'stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.site'),
                // ------
                'datingLower' => new IntegerRangeQueryParameter(property: 'datingLower'),
                'datingLower[]' => new ArrayQueryParameter(property: 'datingLower', itemsSchema: ['type' => 'integer']),
                'datingUpper' => new IntegerRangeQueryParameter(property: 'datingUpper'),
                'datingUpper[]' => new ArrayQueryParameter(property: 'datingUpper', itemsSchema: ['type' => 'integer']),
                'error' => new IntegerRangeQueryParameter(property: 'error'),
                'error[]' => new ArrayQueryParameter(property: 'error', itemsSchema: ['type' => 'integer']),
                'exists[probability]' => new ExistsQueryParameter(property: 'probability'),
                'order[analysis.identifier]' => new RequestedOrderQueryParameter(property: 'analysis.identifier'),
                'order[analysis.laboratory]' => new RequestedOrderQueryParameter(property: 'analysis.laboratory'),
                'order[analysis.responsible]' => new RequestedOrderQueryParameter(property: 'analysis.responsible'),
                'order[analysis.status]' => new RequestedOrderQueryParameter(property: 'analysis.status'),
                'order[analysis.type.value]' => new RequestedOrderQueryParameter(property: 'analysis.type.value'),
                'order[analysis.year]' => new RequestedOrderQueryParameter(property: 'analysis.year'),
                'order[calibrationCurve]' => new RequestedOrderQueryParameter(property: 'calibrationCurve'),
                'order[datingLower]' => new RequestedOrderQueryParameter(property: 'datingLower'),
                'order[datingUpper]' => new RequestedOrderQueryParameter(property: 'datingUpper'),
                'order[error]' => new RequestedOrderQueryParameter(property: 'error'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[probability]' => new RequestedOrderQueryParameter(property: 'probability'),
                'order[resourceLabel]' => new RequestedOrderQueryParameter(property: 'resourceLabel'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[uncalibratedDating]' => new RequestedOrderQueryParameter(property: 'uncalibratedDating'),
                'probability' => new DecimalRangeQueryParameter(property: 'probability'),
                'probability[]' => new ArrayQueryParameter(property: 'probability'),
                'uncalibratedDating' => new IntegerRangeQueryParameter(property: 'uncalibratedDating'),
                'uncalibratedDating[]' => new ArrayQueryParameter(property: 'uncalibratedDating', itemsSchema: ['type' => 'integer']),
            ],
        ),
        new GetCollection(
            uriTemplate: '/analyses/{parentId}/absolute_dating',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            uriVariables: [
                'parentId' => new Link(
                    toProperty: 'analysis',
                    fromClass: Analysis::class,
                ),
            ],
            requirements: ['parentId' => '\d+'],
            parameters: [
                // ------ analysis subresource (prefix: `analysis`)
                'analysis.identifier' => new PartialStringQueryParameter(property: 'analysis.identifier'),
                'analysis.laboratory' => new UnaccentedQueryParameter(property: 'analysis.laboratory'),
                'analysis.responsible' => new UnaccentedQueryParameter(property: 'analysis.responsible'),
                'analysis.type.value' => new ExactStringQueryParameter(property: 'analysis.type.value'),
                'analysis.type.value[]' => new ArrayQueryParameter(property: 'analysis.type.value'),
                'analysis.year' => new IntegerRangeQueryParameter(property: 'analysis.year'),
                'analysis.year[]' => new ArrayQueryParameter(property: 'analysis.year', itemsSchema: ['type' => 'integer']),
                // ------
                // ------ stratigraphicUnit subresource (prefix: `stratigraphicUnit`)
                'stratigraphicUnit' => new IriQueryParameter(property: 'stratigraphicUnit', targetClass: StratigraphicUnit::class),
                'stratigraphicUnit[]' => new ArrayQueryParameter(property: 'stratigraphicUnit'),
                'stratigraphicUnit.site' => new IriQueryParameter(property: 'stratigraphicUnit.site', targetClass: ArchaeologicalSite::class),
                'stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.site'),
                // ------
                'datingLower' => new IntegerRangeQueryParameter(property: 'datingLower'),
                'datingLower[]' => new ArrayQueryParameter(property: 'datingLower', itemsSchema: ['type' => 'integer']),
                'datingUpper' => new IntegerRangeQueryParameter(property: 'datingUpper'),
                'datingUpper[]' => new ArrayQueryParameter(property: 'datingUpper', itemsSchema: ['type' => 'integer']),
                'error' => new IntegerRangeQueryParameter(property: 'error'),
                'error[]' => new ArrayQueryParameter(property: 'error', itemsSchema: ['type' => 'integer']),
                'exists[probability]' => new ExistsQueryParameter(property: 'probability'),
                'order[analysis.identifier]' => new RequestedOrderQueryParameter(property: 'analysis.identifier'),
                'order[analysis.laboratory]' => new RequestedOrderQueryParameter(property: 'analysis.laboratory'),
                'order[analysis.responsible]' => new RequestedOrderQueryParameter(property: 'analysis.responsible'),
                'order[analysis.status]' => new RequestedOrderQueryParameter(property: 'analysis.status'),
                'order[analysis.type.value]' => new RequestedOrderQueryParameter(property: 'analysis.type.value'),
                'order[analysis.year]' => new RequestedOrderQueryParameter(property: 'analysis.year'),
                'order[calibrationCurve]' => new RequestedOrderQueryParameter(property: 'calibrationCurve'),
                'order[datingLower]' => new RequestedOrderQueryParameter(property: 'datingLower'),
                'order[datingUpper]' => new RequestedOrderQueryParameter(property: 'datingUpper'),
                'order[error]' => new RequestedOrderQueryParameter(property: 'error'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[probability]' => new RequestedOrderQueryParameter(property: 'probability'),
                'order[resourceLabel]' => new RequestedOrderQueryParameter(property: 'resourceLabel'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[uncalibratedDating]' => new RequestedOrderQueryParameter(property: 'uncalibratedDating'),
                'probability' => new DecimalRangeQueryParameter(property: 'probability'),
                'probability[]' => new ArrayQueryParameter(property: 'probability'),
                'uncalibratedDating' => new IntegerRangeQueryParameter(property: 'uncalibratedDating'),
                'uncalibratedDating[]' => new ArrayQueryParameter(property: 'uncalibratedDating', itemsSchema: ['type' => 'integer']),
            ],
        ),
    ],
    routePrefix: 'data',
    normalizationContext: [
        'groups' => ['abs_dating_analysis:read'],
    ]
)]
class AbsDatingAnalysisView
{
    #[ORM\Id,
        ORM\Column(type: 'bigint', unique: true)]
    #[Groups(['abs_dating_analysis:read'])]
    #[ApiProperty(required: true)]
    private int $id;

    #[ORM\ManyToOne(targetEntity: StratigraphicUnit::class)]
    #[Groups(['abs_dating_analysis:read'])]
    private StratigraphicUnit $stratigraphicUnit;

    #[ORM\ManyToOne(targetEntity: Analysis::class)]
    #[Groups(['abs_dating_analysis:read'])]
    private Analysis $analysis;

    #[ORM\Column(type: 'bigint')]
    #[Groups(['abs_dating_analysis:read'])]
    private int $subjectId;

    #[ORM\Column(type: 'string')]
    #[Groups(['abs_dating_analysis:read'])]
    private string $subjectType;

    #[ORM\Column(type: 'string')]
    #[Groups(['abs_dating_analysis:read'])]
    private string $resourceLabel;

    #[ORM\Column(type: 'smallint')]
    #[Groups(['abs_dating_analysis:read'])]
    protected int $datingLower;

    #[ORM\Column(type: 'smallint')]
    #[Groups(['abs_dating_analysis:read'])]
    protected int $datingUpper;

    #[ORM\Column(type: 'smallint')]
    #[Groups(['abs_dating_analysis:read'])]
    protected int $uncalibratedDating;

    #[ORM\Column(type: 'smallint')]
    #[Groups(['abs_dating_analysis:read'])]
    protected int $error;

    #[ORM\Column(type: 'string')]
    #[Groups(['abs_dating_analysis:read'])]
    protected string $calibrationCurve;

    #[ORM\Column(type: 'decimal', precision: 4, scale: 1, nullable: true)]
    #[Groups(['abs_dating_analysis:read'])]
    protected ?string $probability = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['abs_dating_analysis:read'])]
    protected string $notes;

    public function getId(): int
    {
        return $this->id;
    }

    public function getAnalysis(): Analysis
    {
        return $this->analysis;
    }

    public function setAnalysis(Analysis $analysis): AbsDatingAnalysisView
    {
        $this->analysis = $analysis;

        return $this;
    }

    public function getSubjectId(): int
    {
        return $this->subjectId;
    }

    public function setSubjectId(int $subjectId): AbsDatingAnalysisView
    {
        $this->subjectId = $subjectId;

        return $this;
    }

    public function getSubjectType(): string
    {
        return $this->subjectType;
    }

    public function setSubjectType(string $subjectType): AbsDatingAnalysisView
    {
        $this->subjectType = $subjectType;

        return $this;
    }

    public function getResourceLabel(): string
    {
        return $this->resourceLabel;
    }

    public function setResourceLabel(string $resourceLabel): AbsDatingAnalysisView
    {
        $this->resourceLabel = $resourceLabel;

        return $this;
    }

    public function getStratigraphicUnit(): StratigraphicUnit
    {
        return $this->stratigraphicUnit;
    }

    public function setStratigraphicUnit(StratigraphicUnit $stratigraphicUnit): AbsDatingAnalysisView
    {
        $this->stratigraphicUnit = $stratigraphicUnit;

        return $this;
    }

    public function getDatingLower(): int
    {
        return $this->datingLower;
    }

    public function setDatingLower(int $datingLower): AbsDatingAnalysisView
    {
        $this->datingLower = $datingLower;

        return $this;
    }

    public function getDatingUpper(): int
    {
        return $this->datingUpper;
    }

    public function setDatingUpper(int $datingUpper): AbsDatingAnalysisView
    {
        $this->datingUpper = $datingUpper;

        return $this;
    }

    public function getUncalibratedDating(): int
    {
        return $this->uncalibratedDating;
    }

    public function setUncalibratedDating(int $uncalibratedDating): AbsDatingAnalysisView
    {
        $this->uncalibratedDating = $uncalibratedDating;

        return $this;
    }

    public function getError(): int
    {
        return $this->error;
    }

    public function setError(int $error): AbsDatingAnalysisView
    {
        $this->error = $error;

        return $this;
    }

    public function getCalibrationCurve(): string
    {
        return $this->calibrationCurve;
    }

    public function setCalibrationCurve(string $calibrationCurve): AbsDatingAnalysisView
    {
        $this->calibrationCurve = $calibrationCurve;

        return $this;
    }

    public function getProbability(): ?string
    {
        return $this->probability;
    }

    public function setProbability(?string $probability): AbsDatingAnalysisView
    {
        $this->probability = $probability;

        return $this;
    }

    public function getNotes(): string
    {
        return $this->notes;
    }

    public function setNotes(string $notes): AbsDatingAnalysisView
    {
        $this->notes = $notes;

        return $this;
    }
}

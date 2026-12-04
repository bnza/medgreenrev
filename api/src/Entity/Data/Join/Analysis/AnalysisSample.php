<?php

namespace App\Entity\Data\Join\Analysis;

use ApiPlatform\Metadata\ApiProperty;
use App\Entity\Data\Analysis;
use App\Entity\Data\ArchaeologicalSite;
use App\Entity\Data\Join\Analysis\AbsDating\AbsDatingAnalysisJoin;
use App\Entity\Data\Join\Analysis\AbsDating\AbsDatingAnalysisSample;
use App\Entity\Data\Sample;
use App\Entity\Data\StratigraphicUnit;
use App\Entity\Vocabulary\Analysis\Type as AnalysisType;
use App\Entity\Vocabulary\Sample\Type as SampleType;
use App\Metadata\Attribute\ApiAnalysisJoinResource;
use App\Metadata\QueryParameter\ArrayQueryParameter;
use App\Metadata\QueryParameter\ExactStringQueryParameter;
use App\Metadata\QueryParameter\ExistsQueryParameter;
use App\Metadata\QueryParameter\IntegerExactQueryParameter;
use App\Metadata\QueryParameter\IntegerRangeQueryParameter;
use App\Metadata\QueryParameter\IriQueryParameter;
use App\Metadata\QueryParameter\PartialStringQueryParameter;
use App\Metadata\QueryParameter\PartialUnaccentedQueryParameter;
use App\Metadata\QueryParameter\RequestedOrderQueryParameter;
use App\Metadata\QueryParameter\UnaccentedQueryParameter;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\SequenceGenerator;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(
    name: 'analysis_samples',
)]
#[ORM\AssociationOverrides([
    new ORM\AssociationOverride(
        name: 'analysis',
        inversedBy: 'subjectSamples'
    ),
])]
#[ApiAnalysisJoinResource(
    subjectClass: Sample::class,
    templateParentResourceName: 'samples',
    itemNormalizationGroups: ['analysis_sample:acl:read', 'sample:acl:read'],
    parameters: [
        'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
        'order[analysis.identifier]' => new RequestedOrderQueryParameter(property: 'analysis.identifier'),
        'order[analysis.type.group]' => new RequestedOrderQueryParameter(property: 'analysis.type.group'),
        'order[analysis.type.value]' => new RequestedOrderQueryParameter(property: 'analysis.type.value'),
        // ------ analysis subresource (prefix: `analysis`)
        'analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analysis.createdBy.email'),
        'analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analysis.createdBy.email'),
        'analysis.identifier' => new PartialStringQueryParameter(property: 'analysis.identifier'),
        'analysis.identifier[]' => new ArrayQueryParameter(property: 'analysis.identifier'),
        'analysis.laboratory' => new PartialStringQueryParameter(property: 'analysis.laboratory'),
        'analysis.laboratory[]' => new ArrayQueryParameter(property: 'analysis.laboratory'),
        'analysis.responsible' => new PartialStringQueryParameter(property: 'analysis.responsible'),
        'analysis.responsible[]' => new ArrayQueryParameter(property: 'analysis.responsible'),
        'analysis.status' => new IntegerExactQueryParameter(property: 'analysis.status'),
        'analysis.status[]' => new ArrayQueryParameter(property: 'analysis.status', itemsSchema: ['type' => 'integer']),
        'analysis.summary' => new PartialUnaccentedQueryParameter(property: 'analysis.summary'),
        'analysis.type' => new IriQueryParameter(property: 'analysis.type', targetClass: AnalysisType::class),
        'analysis.type[]' => new ArrayQueryParameter(property: 'analysis.type'),
        'analysis.type.code' => new ExactStringQueryParameter(property: 'analysis.type.code'),
        'analysis.type.code[]' => new ArrayQueryParameter(property: 'analysis.type.code'),
        'analysis.type.group' => new ExactStringQueryParameter(property: 'analysis.type.group'),
        'analysis.type.group[]' => new ArrayQueryParameter(property: 'analysis.type.group'),
        'analysis.year' => new IntegerRangeQueryParameter(property: 'analysis.year'),
        'analysis.year[]' => new ArrayQueryParameter(property: 'analysis.year', itemsSchema: ['type' => 'integer']),
        // ------
        'exists[analysis.laboratory]' => new ExistsQueryParameter(property: 'analysis.laboratory'),
        'exists[analysis.responsible]' => new ExistsQueryParameter(property: 'analysis.responsible'),
        'exists[analysis.summary]' => new ExistsQueryParameter(property: 'analysis.summary'),
        'exists[summary]' => new ExistsQueryParameter(property: 'summary'),
        'summary' => new UnaccentedQueryParameter(property: 'summary'),
        // ------ stratigraphicUnit subresource (prefix: `subject.sampleStratigraphicUnits.stratigraphicUnit`)
        'exists[subject.sampleStratigraphicUnits.stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'subject.sampleStratigraphicUnits.stratigraphicUnit.chronologyLower'),
        'exists[subject.sampleStratigraphicUnits.stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'subject.sampleStratigraphicUnits.stratigraphicUnit.chronologyUpper'),
        'exists[subject.sampleStratigraphicUnits.stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'subject.sampleStratigraphicUnits.stratigraphicUnit.description'),
        'exists[subject.sampleStratigraphicUnits.stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'subject.sampleStratigraphicUnits.stratigraphicUnit.interpretation'),
        'subject.sampleStratigraphicUnits.stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'subject.sampleStratigraphicUnits.stratigraphicUnit.area'),
        'subject.sampleStratigraphicUnits.stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'subject.sampleStratigraphicUnits.stratigraphicUnit.area'),
        'subject.sampleStratigraphicUnits.stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'subject.sampleStratigraphicUnits.stratigraphicUnit.building'),
        'subject.sampleStratigraphicUnits.stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'subject.sampleStratigraphicUnits.stratigraphicUnit.building'),
        'subject.sampleStratigraphicUnits.stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'subject.sampleStratigraphicUnits.stratigraphicUnit.chronologyLower'),
        'subject.sampleStratigraphicUnits.stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'subject.sampleStratigraphicUnits.stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
        'subject.sampleStratigraphicUnits.stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'subject.sampleStratigraphicUnits.stratigraphicUnit.chronologyUpper'),
        'subject.sampleStratigraphicUnits.stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'subject.sampleStratigraphicUnits.stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
        'subject.sampleStratigraphicUnits.stratigraphicUnit.description' => new UnaccentedQueryParameter(property: 'subject.sampleStratigraphicUnits.stratigraphicUnit.description'),
        'subject.sampleStratigraphicUnits.stratigraphicUnit.interpretation' => new UnaccentedQueryParameter(property: 'subject.sampleStratigraphicUnits.stratigraphicUnit.interpretation'),
        'subject.sampleStratigraphicUnits.stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'subject.sampleStratigraphicUnits.stratigraphicUnit.number'),
        'subject.sampleStratigraphicUnits.stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'subject.sampleStratigraphicUnits.stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
        'subject.sampleStratigraphicUnits.stratigraphicUnit.site' => new IriQueryParameter(property: 'subject.sampleStratigraphicUnits.stratigraphicUnit.site', targetClass: ArchaeologicalSite::class),
        'subject.sampleStratigraphicUnits.stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'subject.sampleStratigraphicUnits.stratigraphicUnit.site'),
        'subject.sampleStratigraphicUnits.stratigraphicUnit.year' => new IntegerRangeQueryParameter(property: 'subject.sampleStratigraphicUnits.stratigraphicUnit.year'),
        'subject.sampleStratigraphicUnits.stratigraphicUnit.year[]' => new ArrayQueryParameter(property: 'subject.sampleStratigraphicUnits.stratigraphicUnit.year', itemsSchema: ['type' => 'integer']),
        // ------
        'order[subject.codeView.code]' => new RequestedOrderQueryParameter(property: 'subject.codeView.code'),
        'subject.site' => new IriQueryParameter(property: 'subject.site', targetClass: ArchaeologicalSite::class),
        'subject.site[]' => new ArrayQueryParameter(property: 'subject.site'),
        'subject.sampleStratigraphicUnits.stratigraphicUnit' => new IriQueryParameter(property: 'subject.sampleStratigraphicUnits.stratigraphicUnit', targetClass: StratigraphicUnit::class),
        'subject.sampleStratigraphicUnits.stratigraphicUnit[]' => new ArrayQueryParameter(property: 'subject.sampleStratigraphicUnits.stratigraphicUnit'),
        'subject.type' => new IriQueryParameter(property: 'subject.type', targetClass: SampleType::class),
        'subject.type[]' => new ArrayQueryParameter(property: 'subject.type'),
        'subject.year' => new IntegerRangeQueryParameter(property: 'subject.year'),
        'subject.number' => new IntegerRangeQueryParameter(property: 'subject.number'),
        'subject.year[]' => new ArrayQueryParameter(property: 'subject.year', itemsSchema: ['type' => 'integer']),
        'subject.number[]' => new ArrayQueryParameter(property: 'subject.number', itemsSchema: ['type' => 'integer']),
        'subject.description' => new UnaccentedQueryParameter(property: 'subject.description'),
        'exists[subject.description]' => new ExistsQueryParameter(property: 'subject.description'),
    ],
)]
class AnalysisSample extends BaseAnalysisJoin
{
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint', unique: true)]
    #[SequenceGenerator(sequenceName: 'analysis_join_id_seq')]
    #[Groups([
        'analysis_join:acl:read',
        'analysis_sample:acl:read',
        'analysis_sample:export',
    ])]
    #[ApiProperty(required: true)]
    protected int $id;

    #[ORM\ManyToOne(targetEntity: Sample::class, inversedBy: 'analyses')]
    #[ORM\JoinColumn(name: 'subject_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'analysis_sample:acl:read',
        'analysis_sample:export',
        'analysis_join:acl:read',
        'analysis_join:create',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:analysis_join:create',
    ])]
    private Sample $subject;

    #[ORM\OneToOne(targetEntity: AbsDatingAnalysisSample::class, mappedBy: 'analysis', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[Groups([
        'analysis_sample:acl:read',
        'analysis_sample:export',
        'analysis_join:acl:read',
        'analysis_join:create',
        'analysis_join:update',
    ])]
    private ?AbsDatingAnalysisJoin $absDatingAnalysis;

    public function getSubject(): ?Sample
    {
        return $this->subject;
    }

    public function setSubject(?Sample $subject): self
    {
        $this->subject = $subject;

        return $this;
    }

    public function getAbsDatingAnalysis(): ?AbsDatingAnalysisJoin
    {
        return $this->absDatingAnalysis;
    }

    public function setAbsDatingAnalysis(?AbsDatingAnalysisJoin $absDatingAnalysis): self
    {
        $this->absDatingAnalysis = $absDatingAnalysis;
        $absDatingAnalysis?->setAnalysis($this);

        return $this;
    }

    public static function getPermittedAnalysisTypes(): array
    {
        return array_keys(
            array_filter(Analysis::TYPES, fn ($type) => in_array($type['group'], [
                Analysis::GROUP_ABS_DATING,
                Analysis::GROUP_MATERIAL_ANALYSIS,
            ]))
        );
    }
}

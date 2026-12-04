<?php

namespace App\Entity\Data\Join\Analysis;

use ApiPlatform\Metadata\ApiProperty;
use App\Entity\Data\Analysis;
use App\Entity\Data\ArchaeologicalSite;
use App\Entity\Data\Individual;
use App\Entity\Data\Join\Analysis\AbsDating\AbsDatingAnalysisIndividual;
use App\Entity\Data\Join\Analysis\AbsDating\AbsDatingAnalysisJoin;
use App\Entity\Vocabulary\Analysis\Type as AnalysisType;
use App\Entity\Vocabulary\Individual\Age;
use App\Entity\Vocabulary\Individual\Sex;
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
    name: 'analysis_individuals',
)]
#[ORM\AssociationOverrides([
    new ORM\AssociationOverride(
        name: 'analysis',
        inversedBy: 'subjectIndividuals'
    ),
])]
#[ApiAnalysisJoinResource(
    subjectClass: Individual::class,
    templateParentResourceName: 'individuals',
    itemNormalizationGroups: ['analysis_individual:acl:read', 'individual:acl:read'],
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
        'exists[subject.notes]' => new ExistsQueryParameter(property: 'subject.notes'),
        'summary' => new UnaccentedQueryParameter(property: 'summary'),
        // ------ stratigraphicUnit subresource (prefix: `subject.stratigraphicUnit`)
        'exists[subject.stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'subject.stratigraphicUnit.chronologyLower'),
        'exists[subject.stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'subject.stratigraphicUnit.chronologyUpper'),
        'exists[subject.stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'subject.stratigraphicUnit.description'),
        'exists[subject.stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'subject.stratigraphicUnit.interpretation'),
        'subject.stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'subject.stratigraphicUnit.area'),
        'subject.stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'subject.stratigraphicUnit.area'),
        'subject.stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'subject.stratigraphicUnit.building'),
        'subject.stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'subject.stratigraphicUnit.building'),
        'subject.stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'subject.stratigraphicUnit.chronologyLower'),
        'subject.stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'subject.stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
        'subject.stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'subject.stratigraphicUnit.chronologyUpper'),
        'subject.stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'subject.stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
        'subject.stratigraphicUnit.description' => new UnaccentedQueryParameter(property: 'subject.stratigraphicUnit.description'),
        'subject.stratigraphicUnit.interpretation' => new UnaccentedQueryParameter(property: 'subject.stratigraphicUnit.interpretation'),
        'subject.stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'subject.stratigraphicUnit.number'),
        'subject.stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'subject.stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
        'subject.stratigraphicUnit.site' => new IriQueryParameter(property: 'subject.stratigraphicUnit.site', targetClass: ArchaeologicalSite::class),
        'subject.stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'subject.stratigraphicUnit.site'),
        'subject.stratigraphicUnit.year' => new IntegerRangeQueryParameter(property: 'subject.stratigraphicUnit.year'),
        'subject.stratigraphicUnit.year[]' => new ArrayQueryParameter(property: 'subject.stratigraphicUnit.year', itemsSchema: ['type' => 'integer']),
        // ------
        'order[subject.identifier]' => new RequestedOrderQueryParameter(property: 'subject.identifier'),
        'subject.sex' => new IriQueryParameter(property: 'subject.sex', targetClass: Sex::class),
        'subject.identifier' => new PartialStringQueryParameter(property: 'subject.identifier'),
        'subject.sex[]' => new ArrayQueryParameter(property: 'subject.sex'),
        'subject.identifier[]' => new ArrayQueryParameter(property: 'subject.identifier'),
        'subject.age' => new IriQueryParameter(property: 'subject.age', targetClass: Age::class),
        'subject.age[]' => new ArrayQueryParameter(property: 'subject.age'),
        'exists[subject.age]' => new ExistsQueryParameter(property: 'subject.age'),
        'exists[subject.sex]' => new ExistsQueryParameter(property: 'subject.sex'),
        'subject.notes' => new UnaccentedQueryParameter(property: 'subject.notes'),
    ],
)]
class AnalysisIndividual extends BaseAnalysisJoin
{
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint', unique: true)]
    #[SequenceGenerator(sequenceName: 'analysis_join_id_seq')]
    #[ApiProperty(required: true)]
    protected int $id;

    #[ORM\ManyToOne(targetEntity: Individual::class, inversedBy: 'analyses')]
    #[ORM\JoinColumn(name: 'subject_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'analysis_join:acl:read',
        'analysis_individual:export',
        'analysis_join:create',
        'individual:acl:read',
    ])]
    #[Assert\NotBlank(groups: ['validation:analysis_join:create'])]
    private ?Individual $subject = null;

    #[ORM\OneToOne(targetEntity: AbsDatingAnalysisIndividual::class, mappedBy: 'analysis', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[Groups([
        'analysis_individual:acl:read',
        'analysis_individual:export',
        'analysis_join:acl:read',
        'analysis_join:create',
        'analysis_join:update',
    ])]
    private ?AbsDatingAnalysisJoin $absDatingAnalysis;

    public function getSubject(): ?Individual
    {
        return $this->subject;
    }

    public function setSubject(?Individual $subject): self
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
            array_filter(
                Analysis::TYPES,
                fn ($type) => in_array(
                    $type['group'],
                    [
                        Analysis::GROUP_ABS_DATING,
                        Analysis::GROUP_MICROSCOPE,
                        Analysis::GROUP_MATERIAL_ANALYSIS,
                    ]
                )
            )
        );
    }
}

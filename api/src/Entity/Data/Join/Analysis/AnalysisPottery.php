<?php

namespace App\Entity\Data\Join\Analysis;

use ApiPlatform\Metadata\ApiProperty;
use App\Entity\Data\Analysis;
use App\Entity\Data\ArchaeologicalSite;
use App\Entity\Data\Join\Analysis\AbsDating\AbsDatingAnalysisJoin;
use App\Entity\Data\Join\Analysis\AbsDating\AbsDatingAnalysisPottery;
use App\Entity\Data\Pottery;
use App\Entity\Vocabulary\Analysis\Type as AnalysisType;
use App\Entity\Vocabulary\CulturalContext;
use App\Entity\Vocabulary\Pottery\Decoration;
use App\Entity\Vocabulary\Pottery\FunctionalForm;
use App\Entity\Vocabulary\Pottery\FunctionalGroup;
use App\Entity\Vocabulary\Pottery\Shape;
use App\Entity\Vocabulary\Pottery\SurfaceTreatment;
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
    name: 'analysis_potteries',
)]
#[ORM\AssociationOverrides([
    new ORM\AssociationOverride(
        name: 'analysis',
        inversedBy: 'subjectPottery'
    ),
])]
#[ApiAnalysisJoinResource(
    subjectClass: Pottery::class,
    templateParentResourceName: 'potteries',
    itemNormalizationGroups: ['analysis_pottery:acl:read', 'pottery:acl:read'],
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
        'order[subject.inventory]' => new RequestedOrderQueryParameter(property: 'subject.inventory'),
        'subject.decorations.decoration' => new IriQueryParameter(property: 'subject.decorations.decoration', targetClass: Decoration::class),
        'subject.decorations.decoration[]' => new ArrayQueryParameter(property: 'subject.decorations.decoration'),
        'subject.inventory' => new PartialStringQueryParameter(property: 'subject.inventory'),
        'subject.inventory[]' => new ArrayQueryParameter(property: 'subject.inventory'),
        'subject.culturalContext' => new IriQueryParameter(property: 'subject.culturalContext', targetClass: CulturalContext::class),
        'subject.culturalContext[]' => new ArrayQueryParameter(property: 'subject.culturalContext'),
        'subject.chronologyLower' => new IntegerRangeQueryParameter(property: 'subject.chronologyLower'),
        'subject.chronologyUpper' => new IntegerRangeQueryParameter(property: 'subject.chronologyUpper'),
        'subject.chronologyLower[]' => new ArrayQueryParameter(property: 'subject.chronologyLower', itemsSchema: ['type' => 'integer']),
        'subject.chronologyUpper[]' => new ArrayQueryParameter(property: 'subject.chronologyUpper', itemsSchema: ['type' => 'integer']),
        'subject.shape' => new IriQueryParameter(property: 'subject.shape', targetClass: Shape::class),
        'subject.shape[]' => new ArrayQueryParameter(property: 'subject.shape'),
        'subject.functionalForm' => new IriQueryParameter(property: 'subject.functionalForm', targetClass: FunctionalForm::class),
        'subject.functionalForm[]' => new ArrayQueryParameter(property: 'subject.functionalForm'),
        'subject.functionalForm.functionalGroup' => new IriQueryParameter(property: 'subject.functionalForm.functionalGroup', targetClass: FunctionalGroup::class),
        'subject.functionalForm.functionalGroup[]' => new ArrayQueryParameter(property: 'subject.functionalForm.functionalGroup'),
        'subject.notes' => new PartialUnaccentedQueryParameter(property: 'subject.notes'),
        'subject.notes[]' => new ArrayQueryParameter(property: 'subject.notes'),
        'subject.surfaceTreatment' => new IriQueryParameter(property: 'subject.surfaceTreatment', targetClass: SurfaceTreatment::class),
        'subject.surfaceTreatment[]' => new ArrayQueryParameter(property: 'subject.surfaceTreatment'),
        'subject.innerColor' => new PartialStringQueryParameter(property: 'subject.innerColor'),
        'subject.innerColor[]' => new ArrayQueryParameter(property: 'subject.innerColor'),
        'subject.outerColor' => new PartialStringQueryParameter(property: 'subject.outerColor'),
        'subject.outerColor[]' => new ArrayQueryParameter(property: 'subject.outerColor'),
        'subject.decorationMotif' => new PartialStringQueryParameter(property: 'subject.decorationMotif'),
        'subject.decorationMotif[]' => new ArrayQueryParameter(property: 'subject.decorationMotif'),
        'exists[subject.culturalContext]' => new ExistsQueryParameter(property: 'subject.culturalContext'),
        'exists[subject.chronologyLower]' => new ExistsQueryParameter(property: 'subject.chronologyLower'),
        'exists[subject.chronologyUpper]' => new ExistsQueryParameter(property: 'subject.chronologyUpper'),
        'exists[subject.innerColor]' => new ExistsQueryParameter(property: 'subject.innerColor'),
        'exists[subject.outerColor]' => new ExistsQueryParameter(property: 'subject.outerColor'),
        'exists[subject.decorationMotif]' => new ExistsQueryParameter(property: 'subject.decorationMotif'),
        'exists[subject.shape]' => new ExistsQueryParameter(property: 'subject.shape'),
        'exists[subject.surfaceTreatment]' => new ExistsQueryParameter(property: 'subject.surfaceTreatment'),
    ],
)]
class AnalysisPottery extends BaseAnalysisJoin
{
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint', unique: true)]
    #[SequenceGenerator(sequenceName: 'analysis_join_id_seq')]
    #[ApiProperty(required: true)]
    protected int $id;

    #[ORM\ManyToOne(targetEntity: Pottery::class, inversedBy: 'analyses')]
    #[ORM\JoinColumn(name: 'subject_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'analysis_join:acl:read',
        'analysis_join:create',
        'pottery:acl:read',
    ])]
    #[Assert\NotBlank(groups: ['validation:analysis_join:create'])]
    private ?Pottery $subject = null;

    #[ORM\OneToOne(targetEntity: AbsDatingAnalysisPottery::class, mappedBy: 'analysis', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[Groups([
        'analysis_pottery:acl:read',
        'analysis_pottery:export',
        'analysis_join:acl:read',
        'analysis_join:create',
        'analysis_join:update',
    ])]
    private ?AbsDatingAnalysisJoin $absDatingAnalysis;

    public function getSubject(): ?Pottery
    {
        return $this->subject;
    }

    public function setSubject(?Pottery $subject): self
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

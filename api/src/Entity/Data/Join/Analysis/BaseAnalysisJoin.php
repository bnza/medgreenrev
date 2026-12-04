<?php

namespace App\Entity\Data\Join\Analysis;

use ApiPlatform\Metadata\ApiProperty;
use App\Entity\Data\Analysis;
use App\Validator as AppAssert;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @template T of object
 */
#[ORM\MappedSuperclass]
#[ORM\UniqueConstraint(columns: ['subject_id', 'analysis_id'])]
#[UniqueEntity(
    fields: ['subject', 'analysis'],
    message: 'Duplicate [subject, analysis] combination.',
    groups: ['validation:analysis_join:create'])]
abstract class BaseAnalysisJoin
{
    /** @return string[] */
    abstract public static function getPermittedAnalysisTypes(): array;

    // You must define #[ORM\Id],  #[ORM\GeneratedValue] and #[ORM\Column] in the subclass to share the same generator
    // For serialization contexts @see MediaObjectJoinApiResource::class
    #[Groups([
        'analysis_join:acl:read',
        'abs_dating_analysis_join:acl:read',
    ])]
    #[ApiProperty(required: true)]
    protected int $id;

    #[ORM\ManyToOne(targetEntity: Analysis::class)]
    #[ORM\JoinColumn(name: 'analysis_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'analysis_join:acl:read',
        'analysis_join:create',
        'analysis_join:export',
        'context_botany_analysis:acl:read',
    ])]
    #[Assert\NotBlank(groups: ['validation:analysis_join:create'])]
    #[AppAssert\PermittedAnalysisType(groups: ['validation:analysis_join:create'])]
    #[ApiProperty(required: true)]
    protected Analysis $analysis;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['analysis_join:acl:read', 'analysis_join:create', 'analysis_join:update', 'analysis_join:export'])]
    protected ?string $summary = null;

    /** @return T */
    abstract public function getSubject(): ?object;

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): static
    {
        $this->id = $id;

        return $this;
    }

    public function getAnalysis(): Analysis
    {
        return $this->analysis;
    }

    public function setAnalysis(Analysis $analysis): static
    {
        $this->analysis = $analysis;

        return $this;
    }

    public function getSummary(): ?string
    {
        return $this->summary;
    }

    public function setSummary(?string $summary): BaseAnalysisJoin
    {
        $this->summary = $summary ?? null;

        return $this;
    }
}

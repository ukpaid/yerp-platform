<?php

namespace Database\Seeders;

use App\Models\AssessmentFramework;
use App\Models\AssessmentScale;
use App\Models\EvidenceType;
use App\Models\ReformScoringQuestion;
use App\Models\ReformScoringSection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AssessmentMethodologySeeder extends Seeder
{
    public function run(): void
    {
        $framework = AssessmentFramework::updateOrCreate(
            ['name' => 'YERP Electoral Reform Assessment Framework', 'version' => '1.0'],
            [
                'description' => 'Evidence-based framework for assessing electoral reform implementation in Nigeria.',
                'active' => true,
            ]
        );

        $scales = [
            ['Fully Achieved', 'fully_achieved', 100, false, 1],
            ['Mostly Achieved', 'mostly_achieved', 75, false, 2],
            ['Partially Achieved', 'partially_achieved', 50, false, 3],
            ['Minimally Achieved', 'minimally_achieved', 25, false, 4],
            ['Not Achieved', 'not_achieved', 0, false, 5],
            ['Not Applicable', 'not_applicable', 0, true, 6],
        ];

        foreach ($scales as [$label, $value, $percentage, $excluded, $order]) {
            AssessmentScale::updateOrCreate(
                ['value' => $value],
                [
                    'label' => $label,
                    'percentage' => $percentage,
                    'excluded' => $excluded,
                    'sort_order' => $order,
                    'active' => true,
                ]
            );
        }

        $evidenceTypes = [
            'Official Gazette',
            'Electoral Act',
            'INEC Regulation',
            'Circular',
            'Budget Document',
            'Court Judgment',
            'Policy Document',
            'Observer Report',
            'Citizen Report',
            'Research Report',
            'News Article',
            'Video',
            'Photo',
            'Website',
            'Press Release',
            'Social Media Post',
            'Meeting Minutes',
            'Public Notice',
            'FOI Response',
        ];

        foreach ($evidenceTypes as $type) {
            EvidenceType::updateOrCreate(
                ['slug' => Str::slug($type)],
                [
                    'name' => $type,
                    'description' => null,
                    'active' => true,
                ]
            );
        }

        $sections = [
            [
                'name' => 'Legal Framework',
                'weight' => 20,
                'sort_order' => 1,
                'questions' => [
                    ['Reform enacted into law', 5],
                    ['Regulations or implementation rules published', 5],
                    ['Commencement date or implementation trigger announced', 5],
                    ['Legal provisions are enforceable and clearly assigned to an institution', 5],
                ],
            ],
            [
                'name' => 'Administrative Readiness',
                'weight' => 25,
                'sort_order' => 2,
                'questions' => [
                    ['Budget allocated for implementation', 5],
                    ['Implementation committee or responsible unit established', 5],
                    ['Operational guidelines issued', 5],
                    ['Staff trained or institutional capacity strengthened', 5],
                    ['Implementation timeline approved and communicated internally', 5],
                ],
            ],
            [
                'name' => 'Public Communication',
                'weight' => 15,
                'sort_order' => 3,
                'questions' => [
                    ['Official public announcement issued', 3],
                    ['Public awareness campaign conducted', 3],
                    ['Official website or digital platform updated', 3],
                    ['Citizen education materials produced', 3],
                    ['Stakeholder engagement conducted', 3],
                ],
            ],
            [
                'name' => 'Operational Evidence',
                'weight' => 30,
                'sort_order' => 4,
                'questions' => [
                    ['Implementation observed in practice', 6],
                    ['Official implementation report available', 6],
                    ['Independent observation confirms implementation', 6],
                    ['Citizen reports support implementation status', 6],
                    ['Monitoring data or field evidence available', 6],
                ],
            ],
            [
                'name' => 'Transparency & Accountability',
                'weight' => 10,
                'sort_order' => 5,
                'questions' => [
                    ['Progress reports published', 2],
                    ['Open data or implementation data available', 2],
                    ['Public dashboard or tracker maintained', 2],
                    ['FOI compliance or public information response available', 2],
                    ['Citizen feedback mechanism exists', 2],
                ],
            ],
        ];

        foreach ($sections as $sectionData) {
            $section = ReformScoringSection::updateOrCreate(
                [
                    'assessment_framework_id' => $framework->id,
                    'slug' => Str::slug($sectionData['name']),
                ],
                [
                    'name' => $sectionData['name'],
                    'weight' => $sectionData['weight'],
                    'description' => null,
                    'sort_order' => $sectionData['sort_order'],
                    'active' => true,
                ]
            );

            foreach ($sectionData['questions'] as $index => [$question, $maxScore]) {
                ReformScoringQuestion::updateOrCreate(
                    [
                        'reform_scoring_section_id' => $section->id,
                        'question' => $question,
                    ],
                    [
                        'max_score' => $maxScore,
                        'guidance' => null,
                        'sort_order' => $index + 1,
                        'active' => true,
                    ]
                );
            }
        }
    }
}

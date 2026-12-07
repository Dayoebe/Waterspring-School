<?php

namespace App\Services\ClassPilot;

use App\Services\ClassPilot\Exceptions\ClassPilotException;
use Illuminate\Support\Facades\Validator;

class ResponseValidator
{
    public function validate(string $feature, array $response): array
    {
        $rules = match ($feature) {
            'lesson' => ['title' => 'required|string|max:200', 'summary' => 'required|string', 'objectives' => 'required|array|min:1', 'sections' => 'required|array|min:1'],
            'assessment' => ['title' => 'required|string|max:200', 'instructions' => 'required|string', 'questions' => 'required|array|min:1', 'questions.*.prompt' => 'required|string', 'questions.*.marks' => 'required|integer|min:1|max:100', 'total_marks' => 'required|integer|min:1'],
            'assignment_questions' => [
                'instructions' => 'required|string|max:20000',
                'questions' => 'required|array|min:1|max:20',
                'questions.*.type' => 'required|in:multiple_choice,multiple_select,true_false,fill_blank,short_answer,long_essay',
                'questions.*.prompt' => 'required|string|max:10000',
                'questions.*.options' => 'present|nullable|array|max:8',
                'questions.*.options.*' => 'string|max:500',
                'questions.*.correct_answers' => 'required|array|min:1|max:8',
                'questions.*.correct_answers.*' => 'required|string|max:10000',
                'questions.*.points' => 'required|numeric|min:0.01|max:100',
                'questions.*.explanation' => 'required|string|max:10000',
                'questions.*.is_required' => 'required|boolean',
            ],
            'practice' => ['title' => 'required|string|max:200', 'questions' => 'required|array|min:1', 'questions.*.prompt' => 'required|string', 'questions.*.answer' => 'required|string', 'questions.*.explanation' => 'required|string'],
            'syllabus' => [
                'description' => 'required|string|max:5000',
                'overview' => 'required|string|max:10000',
                'aims' => 'required|string|max:10000',
                'learning_outcomes' => 'required|string|max:15000',
                'scope_and_sequence' => 'required|string|max:30000',
                'prerequisites' => 'present|nullable|string|max:5000',
                'teaching_methodology' => 'required|string|max:10000',
                'assessment_plan' => 'required|string|max:10000',
                'learning_resources' => 'required|string|max:10000',
                'differentiation' => 'present|nullable|string|max:10000',
                'cross_curricular_links' => 'present|nullable|string|max:10000',
                'homework_policy' => 'present|nullable|string|max:5000',
                'references' => 'present|nullable|string|max:10000',
            ],
            'scheme' => [
                'aim' => 'required|string|max:5000',
                'objectives' => 'required|string|max:10000',
                'teaching_approach' => 'required|string|max:5000',
                'assessment_strategy' => 'required|string|max:5000',
                'resources' => 'required|string|max:5000',
                'learner_support' => 'required|string|max:5000',
            ],
            'scheme_topic' => [
                'aim' => 'required|string|max:5000',
                'objectives' => 'required|string|max:10000',
                'content_outline' => 'required|string|max:10000',
                'teacher_activities' => 'required|string|max:10000',
                'learner_activities' => 'required|string|max:10000',
                'resources' => 'required|string|max:5000',
                'assessment' => 'required|string|max:5000',
                'homework' => 'required|string|max:5000',
            ],
            'club_profile' => [
                'category' => 'required|string|max:80',
                'description' => 'required|string|max:5000',
            ],
            'club_activity' => [
                'description' => 'required|string|max:5000',
            ],
            'club_term_plan' => [
                'objectives' => 'required|string|max:10000',
                'strengths' => 'required|string|max:5000',
                'focus_areas' => 'required|string|max:5000',
                'resources_needed' => 'required|string|max:5000',
                'success_indicators' => 'required|string|max:5000',
            ],
            'club_agenda' => [
                'agenda' => 'required|string|max:10000',
            ],
            'student_recognition_reason' => [
                'reason' => 'required|string|min:20|max:1200',
            ],
            'student_recognition_message' => [
                'message' => 'required|string|min:10|max:500',
            ],
            default => ['answer' => 'required|string|max:30000', 'suggested_next_steps' => 'nullable|array'],
        };

        $validator = Validator::make($response, $rules);
        if ($validator->fails()) {
            throw new ClassPilotException('The AI response was incomplete or malformed. Nothing was saved; please regenerate it.');
        }

        if ($feature === 'assessment') {
            $sum = collect($response['questions'])->sum(fn ($question) => (int) ($question['marks'] ?? 0));
            if ($sum !== (int) $response['total_marks']) {
                throw new ClassPilotException('The generated question marks do not match the stated total. Nothing was saved.');
            }
        }

        if ($feature === 'assignment_questions') {
            foreach ($response['questions'] as $question) {
                $type = $question['type'];
                $options = collect($question['options'] ?? [])->map(fn ($option) => trim((string) $option))->filter()->values();
                $answers = collect($question['correct_answers'] ?? [])->map(fn ($answer) => trim((string) $answer))->filter()->values();

                if (in_array($type, ['multiple_choice', 'multiple_select'], true)) {
                    $validAnswers = $answers->filter(fn ($answer) => $options->containsStrict($answer));
                    if ($options->count() < 2 || $validAnswers->count() !== $answers->count() || ($type === 'multiple_choice' && $answers->count() !== 1)) {
                        throw new ClassPilotException('The AI response contained invalid question options or answers. Nothing was saved; please regenerate it.');
                    }
                }

                if ($type === 'true_false' && ($answers->count() !== 1 || ! in_array($answers->first(), ['True', 'False'], true))) {
                    throw new ClassPilotException('The AI response contained an invalid true-or-false answer. Nothing was saved; please regenerate it.');
                }
            }
        }

        return $response;
    }
}
